<?php

declare(strict_types=1);

namespace App\Storage;

use App\Domain\StoredEvent;
use App\Support\EventMatcher;
use Predis\ClientInterface;

final class RedisEventStorage implements EventStorageInterface
{
    private const string IDS_KEY = 'events:ids';
    private const string SEQ_KEY = 'events:seq';
    private const string EVENT_PREFIX = 'event:';
    private const string COND_PREFIX = 'events:cond:';
    private const string NO_COND_KEY = 'events:no_cond';

    public function __construct(
        private readonly ClientInterface $redis,
    ) {
    }

    public function add(StoredEvent $event): void
    {
        $key = self::EVENT_PREFIX . $event->id;

        $this->redis->hset($key, 'priority', (string) $event->priority);
        $this->redis->hset($key, 'conditions', json_encode($event->conditions, JSON_THROW_ON_ERROR));
        $this->redis->hset($key, 'payload', json_encode($event->payload, JSON_THROW_ON_ERROR));

        $this->redis->sadd(self::IDS_KEY, [(string) $event->id]);

        if ($event->conditions === []) {
            $this->redis->sadd(self::NO_COND_KEY, [(string) $event->id]);
        } else {
            foreach ($event->conditions as $condKey => $condValue) {
                $indexKey = self::COND_PREFIX . $condKey . '=' . self::encodeConditionValue($condValue);
                $this->redis->sadd($indexKey, [(string) $event->id]);
            }
        }
    }

    public function addMany(array $events): void
    {
        foreach ($events as $event) {
            $this->add($event);
        }
    }

    public function clear(): void
    {
        $ids = $this->redis->smembers(self::IDS_KEY);
        if (!is_array($ids)) {
            $ids = [];
        }

        foreach ($ids as $id) {
            $id = (string) $id;
            $this->removeEventFromIndexes($id);
            $this->redis->del([self::EVENT_PREFIX . $id]);
        }

        $this->redis->del([self::IDS_KEY, self::SEQ_KEY, self::NO_COND_KEY]);

        foreach ($this->scanKeys(self::COND_PREFIX . '*') as $orphanKey) {
            $this->redis->del([$orphanKey]);
        }
    }

    public function findBestMatch(array $params): ?StoredEvent
    {
        $candidateIds = $this->resolveCandidateIds($params);

        $best = null;
        foreach ($candidateIds as $id) {
            $event = $this->loadEvent((int) $id);
            if ($event === null) {
                continue;
            }

            if (!EventMatcher::matches($event->conditions, $params)) {
                continue;
            }

            if ($best === null || $event->priority > $best->priority) {
                $best = $event;
            } elseif ($event->priority === $best->priority && $event->id < $best->id) {
                $best = $event;
            }
        }

        return $best;
    }

    public function nextId(): int
    {
        return (int) $this->redis->incr(self::SEQ_KEY);
    }

    /**
     * @param array<string, mixed> $params
     * @return list<string>
     */
    private function resolveCandidateIds(array $params): array
    {
        $noCond = $this->memberIds(self::NO_COND_KEY);

        if ($params === []) {
            return $noCond;
        }

        $indexKeys = [];
        foreach ($params as $key => $value) {
            if (!is_string($key) && !is_int($key)) {
                continue;
            }
            $indexKeys[] = self::COND_PREFIX . (string) $key . '=' . self::encodeConditionValue($value);
        }

        if ($indexKeys === []) {
            return $noCond;
        }

        $union = $this->redis->sunion($indexKeys);
        $union = is_array($union) ? $union : [];

        return $this->normalizeIdList(array_values(array_unique([...$union, ...$noCond])));
    }

    /**
     * @return list<string>
     */
    private function memberIds(string $key): array
    {
        $ids = $this->redis->smembers($key);

        return $this->normalizeIdList(is_array($ids) ? $ids : []);
    }

  /**
   * @param list<mixed> $ids
   *
   * @return list<string>
   */
    private function normalizeIdList(array $ids): array
    {
        $result = [];
        foreach ($ids as $id) {
            $result[] = (string) $id;
        }

        return $result;
    }

    private function loadEvent(int $id): ?StoredEvent
    {
        $raw = $this->redis->hgetall(self::EVENT_PREFIX . $id);
        if (!is_array($raw) || $raw === []) {
            return null;
        }

        $conditions = json_decode($raw['conditions'] ?? '{}', true, 512, JSON_THROW_ON_ERROR);
        $payload = json_decode($raw['payload'] ?? '{}', true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($conditions)) {
            $conditions = [];
        }
        if (!is_array($payload)) {
            $payload = [];
        }

        return new StoredEvent(
            $id,
            (int) ($raw['priority'] ?? 0),
            $conditions,
            $payload,
        );
    }

    private function removeEventFromIndexes(string $id): void
    {
        $raw = $this->redis->hgetall(self::EVENT_PREFIX . $id);
        if (!is_array($raw) || !isset($raw['conditions'])) {
            return;
        }

        $conditions = json_decode($raw['conditions'], true);
        if (!is_array($conditions)) {
            return;
        }

        if ($conditions === []) {
            $this->redis->srem(self::NO_COND_KEY, [$id]);
        } else {
            foreach ($conditions as $condKey => $condValue) {
                $indexKey = self::COND_PREFIX . $condKey . '=' . self::encodeConditionValue($condValue);
                $this->redis->srem($indexKey, [$id]);
            }
        }
    }

    /**
     * @return list<string>
     */
    private function scanKeys(string $pattern): array
    {
        $keys = [];
        $cursor = '0';

        do {
            $reply = $this->redis->scan($cursor, ['MATCH' => $pattern, 'COUNT' => 100]);
            if (!is_array($reply) || count($reply) < 2) {
                break;
            }

            [$cursor, $batch] = $reply;
            if (is_array($batch)) {
                foreach ($batch as $key) {
                    $keys[] = (string) $key;
                }
            }
        } while ($cursor !== '0');

        return $keys;
    }

    private static function encodeConditionValue(mixed $value): string
    {
        return match (true) {
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => (string) $value,
            default => json_encode($value, JSON_THROW_ON_ERROR),
        };
    }
}
<?php

declare(strict_types=1);

namespace Tests\Support;

use Predis\ClientInterface;
use Predis\Command\CommandInterface;

/**
 * Двойник команд Redis, которыми пользуется RedisEventStorage.
 * Реальный сервер для проверки отбора кандидатов не нужен.
 */
final class InMemoryRedisClient implements ClientInterface
{
    /** @var array<string, array<string, string>> */
    private array $hashes = [];

    /** @var array<string, array<string, true>> */
    private array $sets = [];

    /** @var array<string, int> */
    private array $counters = [];

    public function getCommandFactory()
    {
        throw new \LogicException('Фабрика команд в двойнике не используется');
    }

    public function getOptions()
    {
        throw new \LogicException('Опции клиента в двойнике не используются');
    }

    public function connect()
    {
    }

    public function disconnect()
    {
    }

    public function getConnection()
    {
        throw new \LogicException('Соединение в двойнике не используется');
    }

    public function createCommand($method, $arguments = [])
    {
        throw new \LogicException('createCommand в двойнике не используется');
    }

    public function executeCommand(CommandInterface $command)
    {
        throw new \LogicException('executeCommand в двойнике не используется');
    }

    public function __call($method, $arguments)
    {
        return match (strtolower((string) $method)) {
            'hset' => $this->hset($arguments),
            'hgetall' => $this->hgetall($arguments),
            'sadd' => $this->sadd($arguments),
            'srem' => $this->srem($arguments),
            'smembers' => $this->smembers($arguments),
            'sunion' => $this->sunion($arguments),
            'del' => $this->del($arguments),
            'incr' => $this->incr($arguments),
            'scan' => $this->scan($arguments),
            default => throw new \BadMethodCallException('Команда не поддержана двойником: ' . $method),
        };
    }

    /**
     * @param list<mixed> $arguments
     */
    private function hset(array $arguments): int
    {
        $key = (string) $arguments[0];
        $field = (string) $arguments[1];
        $this->hashes[$key][$field] = (string) $arguments[2];

        return 1;
    }

    /**
     * @param list<mixed> $arguments
     *
     * @return array<string, string>
     */
    private function hgetall(array $arguments): array
    {
        $key = (string) $arguments[0];

        return $this->hashes[$key] ?? [];
    }

    /**
     * @param list<mixed> $arguments
     */
    private function sadd(array $arguments): int
    {
        $key = (string) $arguments[0];
        $members = is_array($arguments[1] ?? null) ? $arguments[1] : array_slice($arguments, 1);
        $added = 0;
        foreach ($members as $member) {
            $member = (string) $member;
            if (!isset($this->sets[$key][$member])) {
                $this->sets[$key][$member] = true;
                ++$added;
            }
        }

        return $added;
    }

    /**
     * @param list<mixed> $arguments
     */
    private function srem(array $arguments): int
    {
        $key = (string) $arguments[0];
        $members = is_array($arguments[1] ?? null) ? $arguments[1] : array_slice($arguments, 1);
        $removed = 0;
        foreach ($members as $member) {
            $member = (string) $member;
            if (isset($this->sets[$key][$member])) {
                unset($this->sets[$key][$member]);
                ++$removed;
            }
        }

        return $removed;
    }

    /**
     * @param list<mixed> $arguments
     *
     * @return list<string>
     */
    private function smembers(array $arguments): array
    {
        $key = (string) $arguments[0];

        return array_keys($this->sets[$key] ?? []);
    }

    /**
     * Отсутствующий ключ в объединение не входит и остальные ключи не обнуляет.
     *
     * @param list<mixed> $arguments
     *
     * @return list<string>
     */
    private function sunion(array $arguments): array
    {
        $keys = $arguments[0] ?? [];
        if (!is_array($keys)) {
            $keys = [$keys];
        }

        $members = [];
        foreach ($keys as $key) {
            foreach (array_keys($this->sets[(string) $key] ?? []) as $member) {
                $members[$member] = true;
            }
        }

        return array_keys($members);
    }

    /**
     * @param list<mixed> $arguments
     */
    private function del(array $arguments): int
    {
        $keys = $arguments[0] ?? [];
        if (!is_array($keys)) {
            $keys = [$keys];
        }

        $deleted = 0;
        foreach ($keys as $key) {
            $key = (string) $key;
            $existed = isset($this->hashes[$key]) || isset($this->sets[$key]) || isset($this->counters[$key]);
            unset($this->hashes[$key], $this->sets[$key], $this->counters[$key]);
            if ($existed) {
                ++$deleted;
            }
        }

        return $deleted;
    }

    /**
     * @param list<mixed> $arguments
     */
    private function incr(array $arguments): int
    {
        $key = (string) $arguments[0];
        $this->counters[$key] = ($this->counters[$key] ?? 0) + 1;

        return $this->counters[$key];
    }

    /**
     * @param list<mixed> $arguments
     *
     * @return array{0: string, 1: list<string>}
     */
    private function scan(array $arguments): array
    {
        $options = is_array($arguments[1] ?? null) ? $arguments[1] : [];
        $pattern = (string) ($options['MATCH'] ?? '*');

        $keys = [];
        foreach ([...array_keys($this->hashes), ...array_keys($this->sets), ...array_keys($this->counters)] as $key) {
            if (fnmatch($pattern, $key)) {
                $keys[$key] = true;
            }
        }

        return ['0', array_keys($keys)];
    }
}

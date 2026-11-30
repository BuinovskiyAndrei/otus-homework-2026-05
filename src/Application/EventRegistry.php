<?php

declare(strict_types=1);

namespace App\Application;

use App\Domain\StoredEvent;
use App\Storage\EventStorageInterface;
use App\Storage\RedisEventStorage;

final class EventRegistry
{
    public function __construct(
        private readonly EventStorageInterface $storage,
    ) {
    }

    public function addFromFile(string $path): int
    {
        if (!is_readable($path)) {
            throw new \InvalidArgumentException(sprintf('Файл недоступен для чтения: %s', $path));
        }

        $json = file_get_contents($path);
        if ($json === false) {
            throw new \RuntimeException(sprintf('Не удалось прочитать файл: %s', $path));
        }

        $items = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($items)) {
            throw new \InvalidArgumentException('Ожидается JSON-массив событий');
        }

        $storage = $this->storage;
        if (!$storage instanceof RedisEventStorage) {
            throw new \LogicException('addFromFile требует RedisEventStorage для выдачи id');
        }

        $count = 0;
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $id = $storage->nextId();
            $storage->add(StoredEvent::fromArray($id, $item));
            ++$count;
        }

        return $count;
    }

    public function clear(): void
    {
        $this->storage->clear();
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>|null
     */
    public function match(array $params): ?array
    {
        $event = $this->storage->findBestMatch($params);
        if ($event === null) {
            return null;
        }

        return [
            'id' => $event->id,
            'priority' => $event->priority,
            'conditions' => $event->conditions,
            'event' => $event->payload,
        ];
    }
}
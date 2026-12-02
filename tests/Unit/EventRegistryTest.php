<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\EventRegistry;
use App\Domain\StoredEvent;
use App\Storage\EventStorageInterface;
use PHPUnit\Framework\TestCase;

final class EventRegistryTest extends TestCase
{
    public function testAddFromFileWorksWithStorageThatIsNotRedis(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'events');
        self::assertNotFalse($path);

        try {
            file_put_contents($path, json_encode([
                [
                    'priority' => 4000,
                    'conditions' => ['param1' => 1],
                    'event' => ['name' => 'wide'],
                ],
                [
                    'priority' => 3000,
                    'conditions' => ['param1' => 1, 'param2' => 2],
                    'event' => ['name' => 'narrow'],
                ],
            ], JSON_THROW_ON_ERROR));

            $storage = new MemoryEventStorage();
            $added = (new EventRegistry($storage))->addFromFile($path);

            self::assertSame(2, $added);
            self::assertSame([1, 2], array_keys($storage->events));
            self::assertSame(4000, $storage->events[1]->priority);
            self::assertSame(3000, $storage->events[2]->priority);
        } finally {
            unlink($path);
        }
    }
}

/**
 * Хранилище в памяти: проверяет, что реестр не зависит от RedisEventStorage.
 */
final class MemoryEventStorage implements EventStorageInterface
{
    /** @var array<int, StoredEvent> */
    public array $events = [];

    private int $sequence = 0;

    public function nextId(): int
    {
        return ++$this->sequence;
    }

    public function add(StoredEvent $event): void
    {
        $this->events[$event->id] = $event;
    }

    public function addMany(array $events): void
    {
        foreach ($events as $event) {
            $this->add($event);
        }
    }

    public function clear(): void
    {
        $this->events = [];
    }

    public function findBestMatch(array $params): ?StoredEvent
    {
        return null;
    }
}

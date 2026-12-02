<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\StoredEvent;
use App\Storage\RedisEventStorage;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryRedisClient;

final class RedisEventStorageTest extends TestCase
{
    public function testWiderQueryReturnsEventWithFewerConditionsAndHigherPriority(): void
    {
        $storage = $this->storage();
        $storage->add(new StoredEvent(1, 4000, ['param1' => 1], ['name' => 'wide']));
        $storage->add(new StoredEvent(2, 3000, ['param1' => 1, 'param2' => 2], ['name' => 'narrow']));

        $match = $storage->findBestMatch(['param1' => 1, 'param2' => 2]);

        self::assertNotNull($match);
        self::assertSame(1, $match->id);
        self::assertSame(4000, $match->priority);
    }

    public function testExtraQueryParamDoesNotDropMatch(): void
    {
        $storage = $this->storage();
        $storage->add(new StoredEvent(1, 4000, ['param1' => 1], ['name' => 'wide']));
        $storage->add(new StoredEvent(2, 3000, ['param1' => 1, 'param2' => 2], ['name' => 'narrow']));

        $match = $storage->findBestMatch(['param1' => 1, 'param2' => 2, 'extra' => 9]);

        self::assertNotNull($match);
        self::assertSame(1, $match->id);
    }

    public function testSampleQueryStillPrefersPriority3000(): void
    {
        $storage = $this->storage();
        $storage->add(new StoredEvent(1, 1000, ['param1' => 1], ['name' => 'event_low']));
        $storage->add(new StoredEvent(2, 2000, ['param1' => 2, 'param2' => 2], ['name' => 'event_mid']));
        $storage->add(new StoredEvent(3, 3000, ['param1' => 1, 'param2' => 2], ['name' => 'event_best']));

        $match = $storage->findBestMatch(['param1' => 1, 'param2' => 2]);

        self::assertNotNull($match);
        self::assertSame(3, $match->id);
        self::assertSame(3000, $match->priority);
    }

    public function testEmptyConditionsMatchAnyQueryAndEmptyQuery(): void
    {
        $storage = $this->storage();
        $storage->add(new StoredEvent(1, 1000, ['param1' => 1], ['name' => 'narrow']));
        $storage->add(new StoredEvent(2, 50, [], ['name' => 'any']));

        $withParams = $storage->findBestMatch(['param1' => 2, 'extra' => 9]);
        self::assertNotNull($withParams);
        self::assertSame(2, $withParams->id);

        $emptyQuery = $storage->findBestMatch([]);
        self::assertNotNull($emptyQuery);
        self::assertSame(2, $emptyQuery->id);
    }

    public function testEqualPriorityPrefersSmallerId(): void
    {
        $storage = $this->storage();
        $storage->add(new StoredEvent(5, 1000, ['param1' => 1], ['name' => 'later']));
        $storage->add(new StoredEvent(4, 1000, ['param1' => 1], ['name' => 'earlier']));

        $match = $storage->findBestMatch(['param1' => 1]);

        self::assertNotNull($match);
        self::assertSame(4, $match->id);
    }

    private function storage(): RedisEventStorage
    {
        return new RedisEventStorage(new InMemoryRedisClient());
    }
}

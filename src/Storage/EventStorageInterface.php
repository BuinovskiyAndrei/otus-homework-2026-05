<?php

declare(strict_types=1);

namespace App\Storage;

use App\Domain\StoredEvent;

interface EventStorageInterface
{
    public function add(StoredEvent $event): void;

  /**
   * @param list<StoredEvent> $events
   */
    public function addMany(array $events): void;

    public function clear(): void;

    /**
     * @param array<string, mixed> $params
     */
    public function findBestMatch(array $params): ?StoredEvent;
}
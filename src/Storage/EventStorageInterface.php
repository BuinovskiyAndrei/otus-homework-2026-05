<?php

declare(strict_types=1);

namespace App\Storage;

use App\Domain\StoredEvent;

interface EventStorageInterface
{
    //Следующий идентификатор события. Способ генерации определяет хранилище.
    public function nextId(): int;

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
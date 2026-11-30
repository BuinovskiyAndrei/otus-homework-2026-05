<?php

declare(strict_types=1);

namespace App\Persistence;

use App\Domain\Book;

/**
 * Identity Map: один объект Book на первичный ключ в рамках сессии работы с Gateway.
 */
final class IdentityMap
{
    /** @var array<int, Book> */
    private array $byId = [];

    public function has(int $id): bool
    {
        return isset($this->byId[$id]);
    }

    public function get(int $id): ?Book
    {
        return $this->byId[$id] ?? null;
    }

    public function add(Book $book): void
    {
        $this->byId[$book->id] = $book;
    }

    public function clear(): void
    {
        $this->byId = [];
    }
}
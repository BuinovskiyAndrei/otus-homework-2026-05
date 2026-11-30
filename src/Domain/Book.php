<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/**
 * Доменная сущность строки таблицы books (без доступа к БД — не Active Record).
 */
final readonly class Book
{
    public function __construct(
        public int $id,
        public string $title,
        public ?string $isbn,
        public ?DateTimeImmutable $publishedAt,
        public DateTimeImmutable $createdAt,
    ) {
    }
}
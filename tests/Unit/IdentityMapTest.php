<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Book;
use App\Persistence\IdentityMap;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class IdentityMapTest extends TestCase
{
    public function testReturnsSameInstanceById(): void
    {
        $map = new IdentityMap();
        $book = new Book(
            id: 1,
            title: 'Test',
            isbn: null,
            publishedAt: null,
            createdAt: new DateTimeImmutable('2020-01-01'),
        );

        $map->add($book);

        self::assertTrue($map->has(1));
        self::assertSame($book, $map->get(1));
    }
}
<?php

declare(strict_types=1);

namespace App\Domain;

use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Коллекция сущностей Book — результат массовой выборки из Gateway.
 *
 * @implements IteratorAggregate<int, Book>
 */
final class BookCollection implements Countable, IteratorAggregate
{
    /** @var list<Book> */
    private array $items;

    /**
     * @param list<Book> $books
     */
    public function __construct(array $books = [])
    {
        $this->items = array_values($books);
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function getIterator(): Traversable
    {
        yield from $this->items;
    }

    public function first(): ?Book
    {
        return $this->items[0] ?? null;
    }
}
<?php

declare(strict_types=1);

namespace App\Persistence;

use App\Domain\Book;
use App\Domain\BookCollection;
use DateTimeImmutable;
use PDO;

/**
 * Table Data Gateway для таблицы books: весь SQL и маппинг строк сосредоточены здесь.
 */
final class BookGateway
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly IdentityMap $identityMap,
    ) {
    }

    /**
     * Загрузка одной записи с учётом Identity Map.
     */
    public function findById(int $id): ?Book
    {
        if ($this->identityMap->has($id)) {
            return $this->identityMap->get($id);
        }

        $statement = $this->pdo->prepare('SELECT id, title, isbn, published_at, created_at FROM books WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        $book = $this->mapRowToBook($row);
        $this->identityMap->add($book);

        return $book;
    }

    /**
     * Массовая выборка: один запрос, коллекция доменных объектов (с регистрацией в Identity Map).
     */
    public function findAll(): BookCollection
    {
        $statement = $this->pdo->query(
            'SELECT id, title, isbn, published_at, created_at FROM books ORDER BY id'
        );

        $books = [];
        while ($row = $statement->fetch()) {
            $id = (int) $row['id'];
            if ($this->identityMap->has($id)) {
                $books[] = $this->identityMap->get($id);
                continue;
            }

            $book = $this->mapRowToBook($row);
            $this->identityMap->add($book);
            $books[] = $book;
        }

        return new BookCollection($books);
    }

    /**
     * @param array{id: mixed, title: mixed, isbn: mixed, published_at: mixed, created_at: mixed} $row
     */
    private function mapRowToBook(array $row): Book
    {
        $publishedAt = $row['published_at'] !== null
            ? new DateTimeImmutable((string) $row['published_at'])
            : null;

        return new Book(
            id: (int) $row['id'],
            title: (string) $row['title'],
            isbn: $row['isbn'] !== null ? (string) $row['isbn'] : null,
            publishedAt: $publishedAt,
            createdAt: new DateTimeImmutable((string) $row['created_at']),
        );
    }
}
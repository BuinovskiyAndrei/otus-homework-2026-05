<?php

declare(strict_types=1);

namespace App\Infrastructure;

use PDO;

/**
 * Фабрика подключения PDO к PostgreSQL для демо и bin-скриптов.
 */
final class Database
{
    public static function createFromEnv(): PDO
    {
        $dsn = getenv('BOOKS_DSN') ?: 'pgsql:host=127.0.0.1;port=5433;dbname=books_db';
        $user = getenv('BOOKS_DB_USER') ?: 'user';
        $password = getenv('BOOKS_DB_PASSWORD') ?: 'password';

        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        return $pdo;
    }
}
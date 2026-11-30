# HW-12: паттерны работы с данными

Реализованы:

- **Table Data Gateway** — `App\Persistence\BookGateway` (таблица `books`, PostgreSQL).
- **Массовая выборка** — `findAll()` возвращает `BookCollection`.
- **Identity Map** — `App\Persistence\IdentityMap`, общий для сессии работы с gateway.

## Запуск

```bash
docker compose up -d postgres
docker compose run --rm app php composer.phar install --no-dev --ignore-platform-reqs
docker compose run --rm app php bin/demo.php
docker compose run --rm app vendor/bin/phpunit   # после composer install с dev-зависимостями в контейнере
```

Сервис **app** — PHP 8.2 с `pdo_pgsql`; к БД ходит по имени хоста `postgres` (не нужен порт 5433 с хоста).

При первом запуске — volume `hw12_postgres_data` и init-скрипты из `docker/postgres/init/`.
Если `books_db` пустая/нет: `docker compose down -v` и снова `docker compose up -d postgres`.

Локально без Docker: `composer demo` и расширение **pdo_pgsql**, DSN по умолчанию `127.0.0.1:5433`.

Порт PostgreSQL: **5433** (чтобы не пересечься с другими ДЗ на 5432).

Переменные окружения (опционально): `BOOKS_DSN`, `BOOKS_DB_USER`, `BOOKS_DB_PASSWORD`.

## Тесты

```bash
composer test
```

## Структура

| Класс | Роль |
|-------|------|
| `Book` | Доменная сущность без SQL |
| `BookCollection` | Коллекция результата bulk-запроса |
| `BookGateway` | Table Data Gateway |
| `IdentityMap` | Дедупликация объектов по `id` |
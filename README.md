# HW-11 Redis

Система хранения и подбора событий по условиям и приоритету.

## Запуск Redis

```bash
docker compose up -d
composer install
```

Переменные окружения (опционально): `REDIS_HOST` (default `127.0.0.1`), `REDIS_PORT` (default `6379`).

## Структура (реализовать)

```
src/
  Domain/StoredEvent.php          # priority, conditions, payload
  Storage/EventStorageInterface.php
  Storage/RedisEventStorage.php   # add, clear, findBestMatch
  Application/EventRegistry.php   # оркестрация (опционально)
  Support/EventMatcher.php        # чистая функция: все conditions ⊆ params
bin/app.php                       # add | clear | match
tests/Unit/EventMatcherTest.php
examples/sample-events.json
```

## CLI (целевой контракт)

```bash
php bin/app.php add --file=examples/sample-events.json
php bin/app.php clear
php bin/app.php match --json='{"params":{"param1":1,"param2":2}}'
```

## Redis (рекомендуемая схема)

- `events:ids` — SET всех id
- `event:{id}` — HASH: `priority`, `conditions` (JSON), `payload` (JSON)
- при `add`: для каждой пары условия `SADD events:cond:{key}={value} {id}` (индекс; поиск всё равно проверяет **все** conditions события)
- при `clear`: удалить ключи по префиксу или перечислить id + индексы

## Пример из ТЗ

После загрузки трёх событий запрос `param1=1, param2=2` → событие с `priority=3000`.

Слой хранилища: `EventStorageInterface`, реализация `RedisEventStorage`.

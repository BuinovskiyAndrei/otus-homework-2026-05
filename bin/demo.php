<?php

declare(strict_types=1);

use App\Infrastructure\Database;
use App\Persistence\BookGateway;
use App\Persistence\IdentityMap;

require dirname(__DIR__) . '/vendor/autoload.php';

$pdo = Database::createFromEnv();
$identityMap = new IdentityMap();
$gateway = new BookGateway($pdo, $identityMap);

echo "=== Массовая выборка (Table Data Gateway::findAll) ===\n";
$collection = $gateway->findAll();
echo sprintf("Загружено записей в BookCollection: %d\n", $collection->count());

foreach ($collection as $book) {
    echo sprintf("  #%d %s\n", $book->id, $book->title);
}

echo "\n=== Identity Map ===\n";
$first = $collection->first();
if ($first === null) {
    echo "Нет данных. Поднимите PostgreSQL и выполните seed.\n";
    exit(1);
}

$byIdFirst = $gateway->findById($first->id);
$byIdSecond = $gateway->findById($first->id);

$sameReference = $byIdFirst === $byIdSecond;
echo sprintf(
    "Два вызова findById(%d): один и тот же объект в памяти? %s\n",
    $first->id,
    $sameReference ? 'да' : 'нет'
);

echo sprintf(
    "Объект из коллекции и из findById — один и тот же? %s\n",
    $first === $byIdFirst ? 'да' : 'нет'
);
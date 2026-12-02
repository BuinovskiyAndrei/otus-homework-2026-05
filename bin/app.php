#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Application\EventRegistry;
use App\Storage\RedisEventStorage;
use Predis\Client;

require dirname(__DIR__) . '/vendor/autoload.php';

/**
 * @return array<string, string>
 */
function parseOptions(array $argv): array
{
    $options = [];
    foreach (array_slice($argv, 2) as $arg) {
        if (!str_starts_with($arg, '--')) {
            continue;
        }
        $arg = substr($arg, 2);
        if (str_contains($arg, '=')) {
            [$key, $value] = explode('=', $arg, 2);
            $options[$key] = $value;
        } else {
            $options[$arg] = '1';
        }
    }

    return $options;
}

function printUsage(): void
{
    $usage = <<<'TXT'
Использование:
  php bin/app.php add --file=examples/sample-events.json
  php bin/app.php clear
  php bin/app.php match --json='{"params":{"param1":1,"param2":2}}'
TXT;
    fwrite(STDERR, $usage . PHP_EOL);
}

$command = $argv[1] ?? null;
if ($command === null || in_array($command, ['-h', '--help', 'help'], true)) {
    printUsage();
    exit($command === null ? 1 : 0);
}

$host = getenv('REDIS_HOST') ?: '127.0.0.1';
$port = (int) (getenv('REDIS_PORT') ?: '6379');

$redis = new Client([
    'host' => $host,
    'port' => $port,
]);

$registry = new EventRegistry(new RedisEventStorage($redis));
$options = parseOptions($argv);

try {
    switch ($command) {
        case 'add':
            $file = $options['file'] ?? null;
            if ($file === null) {
                throw new InvalidArgumentException('Укажите --file=путь');
            }
            $count = $registry->addFromFile($file);
            echo json_encode(['added' => $count], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) . PHP_EOL;
            break;

        case 'clear':
            $registry->clear();
            echo json_encode(['cleared' => true], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'match':
            $json = $options['json'] ?? null;
            if ($json === null) {
                throw new InvalidArgumentException('Укажите --json=...');
            }
            $body = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($body)) {
                throw new InvalidArgumentException('json должен быть объектом');
            }
            $params = $body['params'] ?? [];
            if (!is_array($params)) {
                throw new InvalidArgumentException('params должен быть объектом');
            }
            $result = $registry->match($params);
            echo json_encode(['match' => $result], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) . PHP_EOL;
            break;

        default:
            throw new InvalidArgumentException('Неизвестная команда: ' . $command);
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
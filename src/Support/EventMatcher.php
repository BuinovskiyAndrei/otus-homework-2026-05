<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Проверка: все conditions события содержатся в переданных params.
 */
final class EventMatcher
{
    /**
     * @param array<string, mixed> $conditions
     * @param array<string, mixed> $params
     */
    public static function matches(array $conditions, array $params): bool
    {
        foreach ($conditions as $key => $expected) {
            if (!is_string($key) && !is_int($key)) {
                continue;
            }

            $paramKey = (string) $key;
            if (!array_key_exists($paramKey, $params)) {
                return false;
            }

            if (!self::valuesEqual($expected, $params[$paramKey])) {
                return false;
            }
        }

        return true;
    }

    private static function valuesEqual(mixed $expected, mixed $actual): bool
    {
        if (is_int($expected) || is_float($expected)) {
            return is_numeric($actual) && (float) $expected === (float) $actual;
        }

        return $expected === $actual;
    }
}
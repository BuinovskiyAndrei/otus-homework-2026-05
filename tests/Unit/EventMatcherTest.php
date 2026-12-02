<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\EventMatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EventMatcherTest extends TestCase
{
    #[DataProvider('matchCases')]
    public function testMatches(array $conditions, array $params, bool $expected): void
    {
        self::assertSame($expected, EventMatcher::matches($conditions, $params));
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>, 1: array<string, mixed>, 2: bool}>
     */
    public static function matchCases(): iterable
    {
        yield 'все условия в params' => [
            ['param1' => 1, 'param2' => 2],
            ['param1' => 1, 'param2' => 2, 'extra' => 9],
            true,
        ];

        yield 'не хватает ключа' => [
            ['param1' => 1, 'param2' => 2],
            ['param1' => 1],
            false,
        ];

        yield 'неверное значение' => [
            ['param1' => 1],
            ['param1' => 2],
            false,
        ];

        yield 'пустые conditions' => [
            [],
            ['param1' => 1],
            true,
        ];

        yield 'числовое сравнение' => [
            ['param1' => 1],
            ['param1' => '1'],
            true,
        ];
    }
}
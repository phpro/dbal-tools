<?php

declare(strict_types=1);

namespace PhproTest\DbalTools\Unit\Expression;

use Phpro\DbalTools\Expression\LikePattern;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LikePatternTest extends TestCase
{
    #[Test]
    #[DataProvider('provideEscapeCases')]
    public function it_can_escape_a_value_to_match_literally(string $value, string $expected): void
    {
        self::assertSame($expected, LikePattern::escape($value));
    }

    public static function provideEscapeCases(): iterable
    {
        yield 'plain' => ['hello', 'hello'];
        yield 'percent-sign' => ['%', '\\%'];
        yield 'underscore' => ['_', '\\_'];
        yield 'backslash' => ['\\', '\\\\'];
        yield 'backslash-escaped-before-wildcards' => ['100%_a\\b', '100\\%\\_a\\\\b'];
        yield 'empty' => ['', ''];
    }
}

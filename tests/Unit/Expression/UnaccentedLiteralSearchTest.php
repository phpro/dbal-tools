<?php

declare(strict_types=1);

namespace PhproTest\DbalTools\Unit\Expression;

use Phpro\DbalTools\Expression\Expressions;
use Phpro\DbalTools\Expression\SqlExpression;
use Phpro\DbalTools\Expression\UnaccentedLiteralSearch;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UnaccentedLiteralSearchTest extends TestCase
{
    #[Test]
    public function it_builds_the_pattern_once_in_a_subquery(): void
    {
        $search = new UnaccentedLiteralSearch(
            new Expressions(new SqlExpression('first_name'), new SqlExpression('last_name')),
            'francois',
            static fn (string $value): SqlExpression => SqlExpression::parameter(':term'),
        );

        $pattern = "(SELECT '%' || replace(replace(replace(unaccent(:term), '\\', '\\\\'), '%', '\\%'), '_', '\\_') || '%')";

        self::assertSame(
            '(unaccent(first_name) ILIKE '.$pattern.' OR unaccent(last_name) ILIKE '.$pattern.')',
            $search->toSQL(),
        );
    }
}

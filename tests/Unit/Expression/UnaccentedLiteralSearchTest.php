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
    public function it_finds_the_unaccented_query_as_a_substring_computed_once(): void
    {
        $search = new UnaccentedLiteralSearch(
            new Expressions(new SqlExpression('first_name'), new SqlExpression('last_name')),
            'francois',
            static fn (string $value): SqlExpression => SqlExpression::parameter(':term'),
        );

        $needle = '(SELECT LOWER(unaccent(:term)))';

        self::assertSame(
            '(strpos(LOWER(unaccent(first_name)), '.$needle.') > 0'
            .' OR strpos(LOWER(unaccent(last_name)), '.$needle.') > 0)',
            $search->toSQL(),
        );
    }
}

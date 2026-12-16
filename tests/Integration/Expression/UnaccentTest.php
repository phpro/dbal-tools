<?php

declare(strict_types=1);

namespace PhproTest\DbalTools\Integration\Expression;

use Phpro\DbalTools\Expression\LiteralString;
use Phpro\DbalTools\Expression\SqlExpression;
use Phpro\DbalTools\Expression\Unaccent;
use Phpro\DbalTools\Test\DbalReaderTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class UnaccentTest extends DbalReaderTestCase
{
    protected static function schemaExtensions(): array
    {
        return ['unaccent'];
    }

    protected function createFixtures(): void
    {
    }

    #[Test]
    #[DataProvider('unaccentDataProvider')]
    public function it_can_evaluate_unaccent($expression, $expectedResult): void
    {
        $qb = $this->connection()->createQueryBuilder();
        $qb->select(
            new Unaccent($expression)->toSQL()
        );

        $actualResults = $qb->fetchNumeric();
        if (!$actualResults) {
            $this->fail('No results found');
        }

        self::assertSame($expectedResult, $actualResults[0]);
    }

    public static function unaccentDataProvider(): \Generator
    {
        yield 'accented' => [new LiteralString('François'), 'Francois'];
        yield 'mixed_accents' => [new LiteralString('Crème brûlée'), 'Creme brulee'];
        yield 'without_accents' => [new LiteralString('hello'), 'hello'];
        yield 'null_value' => [SqlExpression::null(), null];
    }
}

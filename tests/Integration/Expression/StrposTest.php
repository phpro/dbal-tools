<?php

declare(strict_types=1);

namespace PhproTest\DbalTools\Integration\Expression;

use Phpro\DbalTools\Expression\Expression;
use Phpro\DbalTools\Expression\LiteralString;
use Phpro\DbalTools\Expression\SqlExpression;
use Phpro\DbalTools\Expression\Strpos;
use Phpro\DbalTools\Test\DbalReaderTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class StrposTest extends DbalReaderTestCase
{
    protected static function schemaTables(): array
    {
        return [];
    }

    protected function createFixtures(): void
    {
    }

    #[Test]
    #[DataProvider('strposDataProvider')]
    public function it_can_evaluate_strpos(Expression $string, Expression $substring, ?int $expectedResult): void
    {
        $qb = $this->connection()->createQueryBuilder();
        $qb->select(
            new Strpos($string, $substring)->toSQL()
        );

        $actualResults = $qb->fetchNumeric();
        if (!$actualResults) {
            $this->fail('No results found');
        }

        self::assertSame($expectedResult, $actualResults[0]);
    }

    public static function strposDataProvider(): \Generator
    {
        yield 'found' => [new LiteralString('hello world'), new LiteralString('world'), 7];
        yield 'not_found' => [new LiteralString('hello world'), new LiteralString('moon'), 0];
        yield 'wildcards_are_plain_characters' => [new LiteralString('100% sure'), new LiteralString('%'), 4];
        yield 'empty_substring' => [new LiteralString('hello'), new LiteralString(''), 1];
        yield 'null_string' => [SqlExpression::null(), new LiteralString('hello'), null];
    }
}

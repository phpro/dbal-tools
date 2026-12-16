<?php

declare(strict_types=1);

namespace PhproTest\DbalTools\Integration\Expression;

use Doctrine\DBAL\Schema\Column as DoctrineColumn;
use Doctrine\DBAL\Schema\Table as DoctrineTable;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\Types;
use Phpro\DbalTools\Column\Columns;
use Phpro\DbalTools\Column\TableColumnsInterface;
use Phpro\DbalTools\Column\TableColumnsTrait;
use Phpro\DbalTools\Expression\Expressions;
use Phpro\DbalTools\Expression\Search;
use Phpro\DbalTools\Expression\UnaccentedLiteralSearch;
use Phpro\DbalTools\Schema\Table;
use Phpro\DbalTools\Test\DbalReaderTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class SearchTest extends DbalReaderTestCase
{
    protected static function schemaExtensions(): array
    {
        return ['unaccent'];
    }

    protected static function schemaTables(): array
    {
        return [
            SearchTable::class,
        ];
    }

    protected function createFixtures(): void
    {
        $this->insert(
            SearchTable::name(),
            SearchTable::columnTypes(),
            [
                'id' => '2183c064-ad4c-44e1-94c1-48f5f86d0720',
                'first_name' => 'Fred',
                'last_name' => 'Flintstone',
            ],
            [
                'id' => '720c1ae9-61bd-44fd-babf-4519912b9ba8',
                'first_name' => 'Barnie',
                'last_name' => 'Flintstone',
            ],
            [
                'id' => 'a91b4b25-5567-43bd-9e9b-461fadcd6ddc',
                'first_name' => 'Flint',
                'last_name' => 'Flintstone',
            ],
            [
                'id' => '672a61cc-2bad-4b3c-8cf5-5a5c54891274',
                'first_name' => 'Alfred',
                'last_name' => 'Firestone',
            ],
            [
                'id' => '12addfcb-b642-4d4c-8652-6a9c00481248',
                'first_name' => 'Jean Paul',
                'last_name' => 'Firestone',
            ],
            [
                'id' => '3f0b6a2e-5c1d-4e8f-9a7b-1c2d3e4f5a60',
                'first_name' => '100%',
                'last_name' => 'Discount',
            ],
            [
                'id' => '8d4c2b1a-7e6f-4a5b-8c9d-0e1f2a3b4c5d',
                'first_name' => 'a_b',
                'last_name' => 'Underscore',
            ],
            [
                'id' => 'b7e1c9d3-2f4a-4b6c-9d8e-7a6b5c4d3e2f',
                'first_name' => 'a\\b',
                'last_name' => 'Backslash',
            ],
            [
                'id' => 'e5f6a7b8-c9d0-4e1f-8a2b-3c4d5e6f7a8b',
                'first_name' => 'François',
                'last_name' => 'Dupont',
            ]
        );
    }

    #[Test]
    #[DataProvider('provideSearchCases')]
    public function it_can_search_records(string $query, array $expectedResults): void
    {
        $qb = $this->connection()->createQueryBuilder();
        $qb->select('id')
            ->from(SearchTable::name())
            ->where(
                (new Search(
                    new Expressions(
                        SearchTableColumns::FirstName->column(),
                        SearchTableColumns::LastName->column()
                    ),
                    $query,
                    Search::queryBuilderPlaceholderValueProvider($qb)
                ))->toSQL()
            );

        $actualResults = $qb->fetchAllAssociative();

        self::assertSame($expectedResults, $actualResults);
    }

    #[Test]
    #[DataProvider('provideLiteralSearchCases')]
    public function it_can_search_records_literally(string $query, array $expectedResults): void
    {
        $qb = $this->connection()->createQueryBuilder();
        $qb->select('id')
            ->from(SearchTable::name())
            ->where(
                Search::literal(
                    new Expressions(
                        SearchTableColumns::FirstName->column(),
                        SearchTableColumns::LastName->column()
                    ),
                    $query,
                    Search::queryBuilderPlaceholderValueProvider($qb)
                )->toSQL()
            );

        $actualResults = $qb->fetchAllAssociative();

        self::assertSame($expectedResults, $actualResults);
    }

    #[Test]
    #[DataProvider('provideUnaccentedLiteralSearchCases')]
    public function it_can_search_records_literally_ignoring_accents(string $query, array $expectedResults): void
    {
        $qb = $this->connection()->createQueryBuilder();
        $qb->select('id')
            ->from(SearchTable::name())
            ->where(
                (new UnaccentedLiteralSearch(
                    new Expressions(
                        SearchTableColumns::FirstName->column(),
                        SearchTableColumns::LastName->column()
                    ),
                    $query,
                    Search::queryBuilderPlaceholderValueProvider($qb)
                ))->toSQL()
            );

        $actualResults = $qb->fetchAllAssociative();

        self::assertSame($expectedResults, $actualResults);
    }

    public static function provideUnaccentedLiteralSearchCases(): iterable
    {
        yield 'accented-row-without-accents-in-term' => [
            'francois',
            [
                ['id' => 'e5f6a7b8-c9d0-4e1f-8a2b-3c4d5e6f7a8b'],
            ],
        ];
        yield 'accented-term' => [
            'FRANÇOIS',
            [
                ['id' => 'e5f6a7b8-c9d0-4e1f-8a2b-3c4d5e6f7a8b'],
            ],
        ];
        yield 'percent-sign' => [
            '%',
            [
                ['id' => '3f0b6a2e-5c1d-4e8f-9a7b-1c2d3e4f5a60'],
            ],
        ];
        yield 'empty-term-matches-every-row' => [
            '',
            [
                ['id' => '2183c064-ad4c-44e1-94c1-48f5f86d0720'],
                ['id' => '720c1ae9-61bd-44fd-babf-4519912b9ba8'],
                ['id' => 'a91b4b25-5567-43bd-9e9b-461fadcd6ddc'],
                ['id' => '672a61cc-2bad-4b3c-8cf5-5a5c54891274'],
                ['id' => '12addfcb-b642-4d4c-8652-6a9c00481248'],
                ['id' => '3f0b6a2e-5c1d-4e8f-9a7b-1c2d3e4f5a60'],
                ['id' => '8d4c2b1a-7e6f-4a5b-8c9d-0e1f2a3b4c5d'],
                ['id' => 'b7e1c9d3-2f4a-4b6c-9d8e-7a6b5c4d3e2f'],
                ['id' => 'e5f6a7b8-c9d0-4e1f-8a2b-3c4d5e6f7a8b'],
            ],
        ];
        yield 'fullwidth-percent-sign-that-unaccent-maps-to-a-percent-sign' => [
            '％',
            [
                ['id' => '3f0b6a2e-5c1d-4e8f-9a7b-1c2d3e4f5a60'],
            ],
        ];
        yield 'fullwidth-underscore-that-unaccent-maps-to-an-underscore' => [
            'a＿b',
            [
                ['id' => '8d4c2b1a-7e6f-4a5b-8c9d-0e1f2a3b4c5d'],
            ],
        ];
        yield 'fullwidth-backslash-that-unaccent-maps-to-a-backslash' => [
            'a＼b',
            [
                ['id' => 'b7e1c9d3-2f4a-4b6c-9d8e-7a6b5c4d3e2f'],
            ],
        ];
    }

    public static function provideLiteralSearchCases(): iterable
    {
        yield 'plain-term' => [
            'Fire',
            [
                ['id' => '672a61cc-2bad-4b3c-8cf5-5a5c54891274'],
                ['id' => '12addfcb-b642-4d4c-8652-6a9c00481248'],
            ],
        ];
        yield 'percent-sign' => [
            '%',
            [
                ['id' => '3f0b6a2e-5c1d-4e8f-9a7b-1c2d3e4f5a60'],
            ],
        ];
        yield 'underscore' => [
            '_',
            [
                ['id' => '8d4c2b1a-7e6f-4a5b-8c9d-0e1f2a3b4c5d'],
            ],
        ];
        yield 'backslash' => [
            '\\',
            [
                ['id' => 'b7e1c9d3-2f4a-4b6c-9d8e-7a6b5c4d3e2f'],
            ],
        ];
        yield 'term-with-backslash' => [
            'a\\b',
            [
                ['id' => 'b7e1c9d3-2f4a-4b6c-9d8e-7a6b5c4d3e2f'],
            ],
        ];
        yield 'term-with-underscore' => [
            'a_b',
            [
                ['id' => '8d4c2b1a-7e6f-4a5b-8c9d-0e1f2a3b4c5d'],
            ],
        ];
    }

    public static function provideSearchCases(): iterable
    {
        yield 'search-by-first-name' => [
            'Fred',
            [
                ['id' => '2183c064-ad4c-44e1-94c1-48f5f86d0720'],
                ['id' => '672a61cc-2bad-4b3c-8cf5-5a5c54891274'],
            ],
        ];
        yield 'search-by-last-name' => [
            'Fire',
            [
                ['id' => '672a61cc-2bad-4b3c-8cf5-5a5c54891274'],
                ['id' => '12addfcb-b642-4d4c-8652-6a9c00481248'],
            ],
        ];
        yield 'search-by-first-and-name' => [
            'Flint',
            [
                ['id' => '2183c064-ad4c-44e1-94c1-48f5f86d0720'],
                ['id' => '720c1ae9-61bd-44fd-babf-4519912b9ba8'],
                ['id' => 'a91b4b25-5567-43bd-9e9b-461fadcd6ddc'],
            ],
        ];
        yield 'space-separated' => [
            'Jean Paul',
            [
                ['id' => '12addfcb-b642-4d4c-8652-6a9c00481248'],
            ],
        ];
        yield 'underscore-is-a-wildcard' => [
            'a_b',
            [
                ['id' => '8d4c2b1a-7e6f-4a5b-8c9d-0e1f2a3b4c5d'],
                ['id' => 'b7e1c9d3-2f4a-4b6c-9d8e-7a6b5c4d3e2f'],
            ],
        ];
        yield 'SCREAM' => [
            'JEAN',
            [
                ['id' => '12addfcb-b642-4d4c-8652-6a9c00481248'],
            ],
        ];
    }
}

class SearchTable extends Table
{
    public static function name(): string
    {
        return 'search_expression';
    }

    public static function columns(): Columns
    {
        return Columns::for(SearchTableColumns::class);
    }

    public static function createTable(): DoctrineTable
    {
        return new DoctrineTable(self::name(), [
            new DoctrineColumn(SearchTableColumns::Id->value, Type::getType(Types::GUID)),
            new DoctrineColumn(SearchTableColumns::FirstName->value, Type::getType(Types::STRING)),
            new DoctrineColumn(SearchTableColumns::LastName->value, Type::getType(Types::STRING)),
        ]);
    }
}

enum SearchTableColumns: string implements TableColumnsInterface
{
    use TableColumnsTrait;

    case Id = 'id';
    case FirstName = 'first_name';
    case LastName = 'last_name';

    public function linkedTableClass(): string
    {
        return SearchTable::class;
    }
}

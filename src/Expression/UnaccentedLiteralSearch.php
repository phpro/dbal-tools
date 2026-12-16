<?php

declare(strict_types=1);

namespace Phpro\DbalTools\Expression;

/**
 * Matches the search query case- and accent-insensitively against every expression, with a % or _ in the query
 * matching that character instead of acting as a wildcard.
 *
 * The query is unaccented before its LIKE characters are escaped, and both happen in SQL. Escaping first would let
 * characters through that unaccent maps onto LIKE characters afterwards, such as the fullwidth ％ and ＿, and which
 * characters those are depends on the unaccent rules file of the database.
 *
 * The pattern is a scalar subquery, so PostgreSQL builds it once per query instead of once per row:
 * unaccent() is STABLE, and PostgreSQL does not reuse the result of a STABLE expression across rows in a filter.
 *
 * Requires the PostgreSQL unaccent extension: CREATE EXTENSION IF NOT EXISTS unaccent.
 *
 * @psalm-import-type ValueExpressionProvider from Search
 */
final readonly class UnaccentedLiteralSearch implements Expression
{
    /**
     * @param ValueExpressionProvider $valueExpressionProvider receives the search query as typed, without wildcards
     */
    public function __construct(
        private Expressions $expressions,
        private string $searchQuery,
        private \Closure $valueExpressionProvider,
    ) {
    }

    /**
     * @return non-empty-string
     */
    public function toSQL(): string
    {
        $pattern = SqlExpression::parenthesized(
            "SELECT '%' || ".self::escapeLikeCharacters(
                new Unaccent(($this->valueExpressionProvider)($this->searchQuery))
            )->toSQL()." || '%'"
        );

        return Composite::or(
            ...$this->expressions->traverse(
                static fn (Expression $expression): Expression => new ILike(new Unaccent($expression), $pattern)
            )
        )->toSQL();
    }

    private static function escapeLikeCharacters(Expression $value): Expression
    {
        return self::replace(
            self::replace(
                self::replace($value, '\\', '\\\\'),
                '%',
                '\\%',
            ),
            '_',
            '\\_',
        );
    }

    private static function replace(Expression $value, string $search, string $replacement): Expression
    {
        return new SqlExpression(sprintf(
            'replace(%s, %s, %s)',
            $value->toSQL(),
            (new LiteralString($search))->toSQL(),
            (new LiteralString($replacement))->toSQL(),
        ));
    }
}

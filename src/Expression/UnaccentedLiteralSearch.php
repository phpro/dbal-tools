<?php

declare(strict_types=1);

namespace Phpro\DbalTools\Expression;

/**
 * Matches the search query case- and accent-insensitively against every expression, as a plain substring: a % or _
 * in the query is just a character.
 *
 * It searches with strpos() instead of ILIKE, so there is no pattern and nothing to escape. Escaping a LIKE pattern
 * would have to happen after unaccent(), because unaccent() maps characters such as the fullwidth ％ and ＿ onto LIKE
 * characters, and which characters those are depends on the unaccent rules file of the database.
 *
 * The unaccented query is a scalar subquery, so PostgreSQL builds it once per query instead of once per row:
 * unaccent() is STABLE, and PostgreSQL does not reuse the result of a STABLE expression across rows in a filter.
 *
 * The query is lowercased under the database's default collation and every expression under its own, so an
 * expression with another collation, such as a Turkish one, can miss a match that ILIKE would find.
 *
 * A pg_trgm index can serve LIKE and ILIKE but not strpos(), and an index on unaccent() itself is not possible,
 * so this search does not use an index.
 *
 * Requires the PostgreSQL unaccent extension: CREATE EXTENSION IF NOT EXISTS unaccent.
 *
 * @psalm-import-type ValueExpressionProvider from Search
 */
final readonly class UnaccentedLiteralSearch implements Expression
{
    /**
     * @param ValueExpressionProvider $valueExpressionProvider receives the search query as typed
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
        $needle = SqlExpression::parenthesized(
            'SELECT '.(new Lower(new Unaccent(($this->valueExpressionProvider)($this->searchQuery))))->toSQL()
        );

        return Composite::or(
            ...$this->expressions->traverse(
                static fn (Expression $expression): Expression => Comparison::greaterThan(
                    new SqlExpression(sprintf(
                        'strpos(%s, %s)',
                        (new Lower(new Unaccent($expression)))->toSQL(),
                        $needle->toSQL(),
                    )),
                    SqlExpression::int(0),
                )
            )
        )->toSQL();
    }
}

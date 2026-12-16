<?php

declare(strict_types=1);

namespace Phpro\DbalTools\Expression;

/**
 * Requires the PostgreSQL unaccent extension: CREATE EXTENSION IF NOT EXISTS unaccent.
 */
final readonly class Unaccent implements Expression
{
    public function __construct(
        private Expression $expression,
    ) {
    }

    /**
     * @return non-empty-string
     */
    public function toSQL(): string
    {
        return sprintf(
            'unaccent(%s)',
            $this->expression->toSQL(),
        );
    }
}

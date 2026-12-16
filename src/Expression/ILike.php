<?php

declare(strict_types=1);

namespace Phpro\DbalTools\Expression;

use function Psl\Str\replace_every;

final readonly class ILike implements Expression
{
    public function __construct(
        private Expression $column,
        private Expression $value,
    ) {
    }

    /**
     * Escapes a value so it matches literally inside a LIKE or ILIKE pattern: a % or _ in it matches that character
     * instead of acting as a wildcard. PostgreSQL takes the backslash as its default escape character, so no ESCAPE
     * clause is needed. The backslash is replaced first, so the backslashes added for % and _ are not escaped again.
     */
    public static function escape(string $value): string
    {
        return replace_every($value, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
    }

    /**
     * @return non-empty-string
     */
    public function toSQL(): string
    {
        return $this->column->toSQL().' ILIKE '.$this->value->toSQL();
    }
}

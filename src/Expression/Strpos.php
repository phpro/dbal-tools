<?php

declare(strict_types=1);

namespace Phpro\DbalTools\Expression;

/**
 * The 1-based position of the substring in the string, or 0 when it does not occur.
 * The substring is matched as is: % and _ are plain characters, not wildcards.
 */
final readonly class Strpos implements Expression
{
    public function __construct(
        private Expression $string,
        private Expression $substring,
    ) {
    }

    /**
     * @return non-empty-string
     */
    public function toSQL(): string
    {
        return sprintf(
            'strpos(%s, %s)',
            $this->string->toSQL(),
            $this->substring->toSQL(),
        );
    }
}

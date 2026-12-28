<?php

declare(strict_types=1);

namespace Clogd\Spans;

/**
 * The spans around one record, innermost first.
 *
 * Depth 0 is the innermost span. Fields are looked up on demand, like Record::field(), so only
 * tested fields are read.
 */
interface Spans
{
    /** @return list<string> span names, innermost first; names may repeat */
    public function names(): array;

    /**
     * Returns a field of the span at $depth; null = missing.
     *
     * Dotted paths dig into nested values.
     */
    public function field(int $depth, string $path): mixed;
}

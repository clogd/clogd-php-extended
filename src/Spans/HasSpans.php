<?php

declare(strict_types=1);

namespace Clogd\Spans;

/**
 * A record that sits inside spans.
 *
 * Optional, for adapters whose records have spans: OpenTelemetry, tracing, or
 * RecordWithSpansField. Without it, span filters never match.
 */
interface HasSpans
{
    /**
     * Returns the spans around this record.
     *
     * The core calls it lazily, at most once per record.
     */
    public function spans(): Spans;
}

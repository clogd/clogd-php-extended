<?php

declare(strict_types=1);

namespace Clogd\Tests\Extended\Conformance;

use Clogd\Spans\ArraySpans;
use Clogd\Spans\HasSpans;
use Clogd\Spans\Spans;
use Clogd\Tests\Core\Conformance\VectorRecord;

/** A vector record with the case's spans, innermost first, as {name, fields} maps. */
final class SpanVectorRecord extends VectorRecord implements HasSpans
{
    /**
     * @param array<string, mixed> $fields
     * @param list<array{name: string, fields?: array<string, mixed>}> $spans
     */
    public function __construct(
        string $channel,
        int $level,
        array $fields = [],
        private readonly array $spans = [],
        string $message = '',
        ?string $template = null,
    ) {
        parent::__construct($channel, $level, $fields, $message, $template);
    }

    public function spans(): Spans
    {
        return ArraySpans::fromValue($this->spans);
    }
}

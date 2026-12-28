<?php

declare(strict_types=1);

namespace Clogd\Spans;

use Clogd\Record;

/**
 * Adds spans to any Record from one of its fields.
 *
 * The spans field holds a name, a list of names, or a list of {name, fields}, innermost first. For
 * adapters whose logger has no spans of its own. The field only feeds span filters, so field()
 * reports it as missing. This is an option of this implementation: the spec leaves open where an
 * adapter finds spans.
 */
final class RecordWithSpansField implements Record, HasSpans
{
    public function __construct(
        private readonly Record $record,
        private readonly string $field, // e.g. 'extra.spans'
    ) {}

    public function channel(): string
    {
        return $this->record->channel();
    }

    public function level(): int
    {
        return $this->record->level();
    }

    public function message(): string
    {
        return $this->record->message();
    }

    public function template(): ?string
    {
        return $this->record->template();
    }

    public function field(string $path): mixed
    {
        return $path === $this->field ? null : $this->record->field($path);
    }

    public function spans(): Spans
    {
        return ArraySpans::fromValue($this->record->field($this->field));
    }
}

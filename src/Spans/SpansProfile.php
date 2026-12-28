<?php

declare(strict_types=1);

namespace Clogd\Spans;

use Clogd\Extension\Condition;
use Clogd\Extension\SpansExtension;
use Clogd\Fields\FieldFilter;
use Clogd\Record;

/**
 * The Spans profile: span blocks, and the spans around a record in the lookup.
 *
 * Spans come from records that implement HasSpans; RecordWithSpansField adds them from one record
 * field.
 */
final class SpansProfile implements SpansExtension
{
    public function span(string $name, array $inner): Condition
    {
        return FieldFilter::span($name, $inner);
    }

    /**
     * Adds the record's spans to its lookup.
     *
     * FieldFilter::SPANS gives the record's spans, read once; every other field is the record's own.
     */
    public function lookup(Record $record, \Closure $own): \Closure
    {
        $spans = null;
        return static function (string $field) use ($record, $own, &$spans): mixed {
            if ($field !== FieldFilter::SPANS) {
                return $own($field);
            }
            return $spans ??= $record instanceof HasSpans ? $record->spans() : ArraySpans::none();
        };
    }
}

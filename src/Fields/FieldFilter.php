<?php

declare(strict_types=1);

namespace Clogd\Fields;

use Clogd\DiagnosticCode;
use Clogd\Extension\Condition;
use Clogd\Extension\Diagnostics;
use Clogd\Extension\Glob;
use Clogd\Extension\Scanner;
use Clogd\Regex\Dialect;
use Clogd\Regex\Pattern;
use Clogd\Spans\Spans;

/**
 * One filter inside a field block.
 *
 * f, !f, f=a|b*, f=500..599, f!=a, f=~"re" and f!~"re", each comparison optionally prefixed with
 * "?" (a missing field then counts as a match). A span filter (span(), from a span block
 * [name{…}]) tests the spans around the record instead.
 */
final class FieldFilter implements Condition
{
    /** Lookup key for the record's Spans; never a field name. */
    public const SPANS = "\0spans";

    /**
     * @param list<string|array{float, float}> $values Equals: exact or glob values and [min, max] ranges
     * @param string $text Regex: the compiled regex; Compare: the operator; Span: the span name
     * @param float $limit Compare: the number compared with
     * @param list<Condition> $inner
     */
    private function __construct(
        public readonly string $field,
        private readonly FilterOp $op,
        private readonly bool $negate,
        private readonly bool $optional,
        private readonly array $values = [],
        private readonly string $text = '',
        private readonly float $limit = 0.0,
        private readonly array $inner = [],
    ) {}

    /**
     * Builds a span filter: inside a span named $name whose fields match all of $inner.
     *
     * The name may be a glob; "*" is any span.
     *
     * @param list<Condition> $inner
     */
    public static function span(string $name, array $inner): self
    {
        return new self(self::SPANS, FilterOp::Span, false, false, text: $name, inner: $inner);
    }

    /** Returns the weight in rule selection: one, plus one per filter inside a span block. */
    public function weight(): int
    {
        return match ($this->op) {
            FilterOp::Span => 1 + count($this->inner),
            default => 1,
        };
    }

    public static function parse(string $text, string $variable, Diagnostics $d, Dialect $dialect = Dialect::Portable): ?self
    {
        if (!preg_match('/^\s*([!?]?)\s*([^=!~?<>\s][^=!~<>]*?)\s*(?:(=~|!~|!=|<=|>=|=|<|>)(.*))?$/s', $text, $m)) {
            $d->add(DiagnosticCode::InvalidFieldFilter, $variable, $text, 'Malformed field filter.');
            return null;
        }
        $prefix = $m[1];
        $field = $m[2];
        $op = $m[3] ?? '';
        $value = trim($m[4] ?? '');

        if ($op === '') {
            if ($prefix === '?') {
                $d->add(DiagnosticCode::InvalidFieldFilter, $variable, $text, '"?" needs a comparison.');
                return null;
            }
            return new self($field, FilterOp::Present, $prefix === '!', false);
        }
        if ($prefix === '!') {
            $d->add(DiagnosticCode::InvalidFieldFilter, $variable, $text, 'Use != or !~ instead of a leading "!".');
            return null;
        }
        if ($op === '=~' || $op === '!~') {
            return self::pattern($field, Scanner::unquote($value), $op === '!~', $prefix === '?', $variable, $d, $dialect);
        }
        if (in_array($op, ['<', '<=', '>', '>='], true)) {
            if (preg_match('/^-?\d+(\.\d+)?$/', $value) !== 1) {
                $d->add(DiagnosticCode::InvalidFieldFilter, $variable, $text, 'Compare with a number, such as 500 or 0.25.');
                return null;
            }
            return new self($field, FilterOp::Compare, false, $prefix === '?', text: $op, limit: (float) $value);
        }

        $values = [];
        foreach (Scanner::split($value, '|') as $part) {
            // A bare "min..max" of two numbers is a numeric range, both ends included; quoted, it is text.
            if (preg_match('/^(-?\d+(?:\.\d+)?)\.\.(-?\d+(?:\.\d+)?)$/', trim($part), $r) === 1) {
                if ((float) $r[1] > (float) $r[2]) {
                    $d->add(DiagnosticCode::InvalidFieldFilter, $variable, $text, 'A range is min..max with min at most max.');
                    return null;
                }
                $values[] = [(float) $r[1], (float) $r[2]];
                continue;
            }
            $values[] = Scanner::unquote($part);
        }

        return new self($field, FilterOp::Equals, $op === '!=', $prefix === '?', $values);
    }

    public static function pattern(string $field, string $pattern, bool $negate, bool $optional, string $variable, Diagnostics $d, Dialect $dialect = Dialect::Portable): ?self
    {
        $regex = Pattern::load($pattern, $dialect, $variable, $d);
        if ($regex === null) {
            return null;
        }
        return new self($field, FilterOp::Regex, $negate, $optional, text: $regex);
    }

    /**
     * @param \Closure(string): mixed $lookup field name => value, null when missing
     */
    public function matches(\Closure $lookup): bool
    {
        if ($this->op === FilterOp::Span) {
            return $this->matchesSpan($lookup(self::SPANS));
        }
        $value = $lookup($this->field);
        $missing = $value === null || $value === '';

        if ($this->op === FilterOp::Present) {
            return !$missing !== $this->negate;
        }
        if ($missing) {
            return $this->optional;
        }

        if ($this->op === FilterOp::Compare) {
            if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
                return false; // not a number: never matches
            }
            $number = (float) $value;
            return match ($this->text) {
                '<' => $number < $this->limit,
                '<=' => $number <= $this->limit,
                '>' => $number > $this->limit,
                default => $number >= $this->limit,
            };
        }

        $string = match (true) {
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value), $value instanceof \Stringable => (string) $value,
            default => null,
        };
        if ($string === null) {
            return false;
        }

        $hit = $this->op === FilterOp::Regex
            ? preg_match($this->text, $string) === 1
            : self::matchesAny($string, $value, $this->values);

        return $hit !== $this->negate;
    }

    /**
     * Tests each span whose name matches on its own.
     *
     * All inner filters are tested against that one span.
     */
    private function matchesSpan(mixed $spans): bool
    {
        if (!$spans instanceof Spans) {
            return false;
        }
        $name = $this->text;
        foreach ($spans->names() as $depth => $spanName) {
            if ($spanName !== $name && !(Glob::isGlob($name) && Glob::matches($name, $spanName))) {
                continue;
            }
            $lookup = static fn(string $path): mixed => $spans->field($depth, $path);
            foreach ($this->inner as $filter) {
                if (!$filter->matches($lookup)) {
                    continue 2;
                }
            }
            return true; // one matching span is enough
        }
        return false;
    }

    /** @param list<string|array{float, float}> $patterns exact or glob values, and numeric ranges */
    private static function matchesAny(string $value, mixed $raw, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (is_array($pattern)) {
                $number = is_int($raw) || is_float($raw) || (is_string($raw) && is_numeric($raw)) ? (float) $raw : null;
                if ($number !== null && $number >= $pattern[0] && $number <= $pattern[1]) {
                    return true;
                }
                continue;
            }
            if ($pattern === $value || (Glob::isGlob($pattern) && Glob::matches($pattern, $value))) {
                return true;
            }
        }
        return false;
    }
}

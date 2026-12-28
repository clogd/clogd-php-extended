<?php

declare(strict_types=1);

namespace Clogd\Spans;

/**
 * Spans held as arrays: what a spans field or a conformance vector provides.
 */
final class ArraySpans implements Spans
{
    /** @param list<array{name: string, fields: array<array-key, mixed>}> $spans innermost first */
    private function __construct(private readonly array $spans) {}

    public static function none(): self
    {
        return new self([]);
    }

    /**
     * Reads the spans from a spans field's value.
     *
     * The value is "request", ["db", "request"] or [{name, fields}, …], innermost first. Anything
     * else gives no spans.
     */
    public static function fromValue(mixed $value): self
    {
        if (is_string($value)) {
            return new self($value === '' ? [] : [['name' => $value, 'fields' => []]]);
        }
        if (!is_array($value)) {
            return self::none();
        }
        $spans = [];
        foreach ($value as $span) {
            if (is_string($span) && $span !== '') {
                $spans[] = ['name' => $span, 'fields' => []];
            } elseif (is_array($span) && isset($span['name']) && is_scalar($span['name'])) {
                $fields = $span['fields'] ?? [];
                $spans[] = ['name' => (string) $span['name'], 'fields' => is_array($fields) ? $fields : []];
            }
        }
        return new self($spans);
    }

    public function names(): array
    {
        return array_column($this->spans, 'name');
    }

    public function field(int $depth, string $path): mixed
    {
        return self::dig($this->spans[$depth]['fields'] ?? [], $path);
    }

    /**
     * Looks up a field: the whole key first, then a dotted path into nested arrays.
     *
     * Public for adapters that hold fields as arrays too.
     *
     * @param array<array-key, mixed> $fields
     */
    public static function dig(array $fields, string $path): mixed
    {
        if (array_key_exists($path, $fields)) {
            return $fields[$path];
        }
        $value = $fields;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return null;
            }
            $value = $value[$segment];
        }
        return $value;
    }
}

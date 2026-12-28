<?php

declare(strict_types=1);

namespace Clogd\Tests\Extended\Unit;

use Clogd\Diagnostic;
use Clogd\Extension\Diagnostics;
use Clogd\Fields\FieldFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FieldFilterTest extends TestCase
{
    /** @return array<string, array{string, array<string, mixed>, bool}> */
    public static function cases(): array
    {
        return [
            'present' => ['f', ['f' => 'x'], true],
            'present: empty string is missing' => ['f', ['f' => ''], false],
            'absent' => ['!f', [], true],
            'absent: present field' => ['!f', ['f' => 'x'], false],
            'equals one alternative' => ['f=a|b', ['f' => 'b'], true],
            'equals with a glob' => ['f=web*', ['f' => 'webform'], true],
            'equals: missing field fails' => ['f=a', [], false],
            'not equals' => ['f!=a|b', ['f' => 'c'], true],
            'not equals: missing field fails' => ['f!=a', [], false],
            'optional not equals: missing field passes' => ['?f!=a', [], true],
            'optional is local to its filter' => ['?f=a', ['f' => 'b'], false],
            'regex, unanchored' => ['f=~"dead"', ['f' => 'a deadlock'], true],
            'negated regex' => ['f!~"^10\."', ['f' => '8.8.8.8'], true],
            'quoted value with an escaped quote' => ['f="a\"b"', ['f' => 'a"b'], true],
            'boolean as true' => ['f=true', ['f' => true], true],
            'number as its decimal string' => ['f=500', ['f' => 500], true],
            'non-scalar always fails' => ['f=a', ['f' => ['a']], false],
            'greater or equal' => ['f>=500', ['f' => 503], true],
            'greater or equal: numeric string' => ['f>=500', ['f' => '502'], true],
            'less than: negative decimal' => ['f<-0.5', ['f' => -1], true],
            'comparison: text never matches' => ['f>1', ['f' => 'slow'], false],
            'comparison: booleans are not numbers' => ['f>0', ['f' => true], false],
            'optional comparison: missing passes' => ['?f>1', [], true],
            'dotted path' => ['user.id=5', ['user' => ['id' => 5]], true],
            'range: inside' => ['f=500..599', ['f' => 503], true],
            'range: both ends included' => ['f=500..599', ['f' => 599], true],
            'range: outside' => ['f=500..599', ['f' => 600], false],
            'range: numeric string' => ['f=500..599', ['f' => '502'], true],
            'range: decimals' => ['f=0.5..2.5', ['f' => 2.5], true],
            'range among alternatives' => ['f=200..299|304', ['f' => 304], true],
            'not in range' => ['f!=200..299', ['f' => 404], true],
            'not in range: inside fails' => ['f!=200..299', ['f' => 204], false],
            'range: text never matches' => ['f=1..5', ['f' => 'slow'], false],
            'range: booleans are not numbers' => ['f=0..1', ['f' => true], false],
            'quoted range is text' => ['f="500..599"', ['f' => '500..599'], true],
            'quoted range does not compare numbers' => ['f="500..599"', ['f' => 503], false],
            'non-numeric ends are text' => ['f=1.2..3a', ['f' => '1.2..3a'], true],
        ];
    }

    /** @param array<string, mixed> $fields */
    #[DataProvider('cases')]
    public function testMatches(string $text, array $fields, bool $expected): void
    {
        $d = new Diagnostics();
        $filter = FieldFilter::parse($text, 'LOG_TEST', $d);
        self::assertNotNull($filter, implode("\n", array_map('strval', $d->all())));
        $lookup = static fn(string $path): mixed => self::dig($fields, $path);
        self::assertSame($expected, $filter->matches($lookup));
    }

    /** @return array<string, array{string, string}> */
    public static function invalid(): array
    {
        return [
            'optional without a comparison' => ['?f', 'E_INVALID_FIELD_FILTER'],
            'negated optional' => ['!?f', 'E_INVALID_FIELD_FILTER'],
            'leading ! with a comparison' => ['!f=x', 'E_INVALID_FIELD_FILTER'],
            'comparison with text' => ['status>=high', 'E_INVALID_FIELD_FILTER'],
            'empty' => ['', 'E_INVALID_FIELD_FILTER'],
            'regex outside the subset' => ['f=~"(?=x)"', 'E_INVALID_REGEX'],
            'inverted range' => ['f=599..500', 'E_INVALID_FIELD_FILTER'],
        ];
    }

    #[DataProvider('invalid')]
    public function testInvalidFilterIsReported(string $text, string $code): void
    {
        $d = new Diagnostics();
        self::assertNull(FieldFilter::parse($text, 'LOG_TEST', $d));
        self::assertSame([$code], array_map(static fn(Diagnostic $x): string => $x->code->value, $d->all()));
    }

    /** @param array<string, mixed> $fields */
    private static function dig(array $fields, string $path): mixed
    {
        $value = $fields;
        foreach (explode('.', $path) as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return null;
            }
            $value = $value[$key];
        }
        return $value;
    }
}

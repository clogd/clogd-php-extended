<?php

declare(strict_types=1);

namespace Clogd\Tests\Extended\Unit;

use Clogd\Regex\Portable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PortableTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function outside(): array
    {
        return [
            'backreference' => ['(a)\1'],
            'named backreference' => ['(?P<x>a)\k<x>'],
            'lookahead' => ['a(?=b)'],
            'negative lookahead' => ['a(?!b)'],
            'lookbehind' => ['(?<=a)b'],
            'negative lookbehind' => ['(?<!a)b'],
            'atomic group' => ['(?>a+)b'],
            'recursion' => ['(a(?R)?b)'],
            'conditional' => ['(a)?(?(1)b|c)'],
            'possessive quantifier' => ['a++b'],
            'class intersection' => ['[a&&b]'],
            'class difference' => ['[a--b]'],
            'class symmetric difference' => ['[a~~b]'],
            'start of word' => ['\<word'],
            'end of word' => ['word\>'],
            'possessive after a property' => ['\p{L}++'],
        ];
    }

    #[DataProvider('outside')]
    public function testOutsideTheSubset(string $pattern): void
    {
        self::assertNotNull(Portable::violation($pattern));
    }

    /** @return array<string, array{string}> */
    public static function inside(): array
    {
        return [
            'plain' => ['^health [0-9]+$'],
            'inline flags' => ['(?i)deprecated'],
            'named group' => ['(?P<x>a)'],
            'non-capturing group' => ['(?:a|b)'],
            'word boundary' => ['\bping\b'],
            'backreference syntax inside a class' => ['[\1]'],
            'single operator characters in a class' => ['[a&b-c~d]'],
            'a range' => ['[a-z]'],
            'escaped operators in a class' => ['[a\-\-b]'],
            'angle brackets in a class' => ['[<>]'],
            'a closing bracket first in a class' => ['[]&]'],
            'a property, repeated' => ['\p{L}+'],
            'a code point, repeated' => ['\x{263A}+'],
        ];
    }

    #[DataProvider('inside')]
    public function testInsideTheSubset(string $pattern): void
    {
        self::assertNull(Portable::violation($pattern));
    }

    public function testDoesNotCheckThatThePatternCompiles(): void
    {
        self::assertNull(Portable::violation('(a'));
    }
}

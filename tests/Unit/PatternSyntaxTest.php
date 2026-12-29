<?php

declare(strict_types=1);

namespace Clogd\Tests\Extended\Unit;

use Clogd\Diagnostic;
use Clogd\Extension\Diagnostics;
use Clogd\Patterns\PatternSyntax;
use PHPUnit\Framework\TestCase;

final class PatternSyntaxTest extends TestCase
{
    public function testReadsQuotedAndBarePatterns(): void
    {
        self::assertSame(
            [[false, 'a, b'], [true, 'c'], [false, 'd']],
            PatternSyntax::read('~"a, b" !~c~d', 'LOG_TEST', new Diagnostics()),
        );
    }

    public function testBarePatternBeforeANegationStopsAtTheBang(): void
    {
        self::assertSame([[false, 'a'], [true, 'b']], PatternSyntax::read('~a!~b', 'LOG_TEST', new Diagnostics()));
    }

    public function testQuotedPatternWithEscapes(): void
    {
        self::assertSame([[false, 'name="x"']], PatternSyntax::read('~"name=\"x\""', 'LOG_TEST', new Diagnostics()));
    }

    public function testPatternItemWithALevelIsReported(): void
    {
        $d = new Diagnostics();
        self::assertNull(PatternSyntax::read('~x=debug', 'LOG_TEST', $d));
        self::assertSame(['E_INVALID_ITEM'], self::codes($d));
    }

    public function testEmptyPatternIsReported(): void
    {
        $d = new Diagnostics();
        self::assertNull(PatternSyntax::read('~""', 'LOG_TEST', $d));
        self::assertSame(['E_INVALID_ITEM'], self::codes($d));
    }

    /** @return list<string> */
    private static function codes(Diagnostics $d): array
    {
        return array_map(static fn(Diagnostic $x): string => $x->code->value, $d->all());
    }
}

<?php

declare(strict_types=1);

namespace Clogd\Tests\Extended\Unit;

use Clogd\Diagnostic;
use Clogd\Extension\Diagnostics;
use Clogd\Internal\PatternParser;
use Clogd\Patterns\PatternsProfile;
use Clogd\Patterns\TemplatePattern;
use PHPUnit\Framework\TestCase;

final class PatternParserTest extends TestCase
{
    public function testIsItem(): void
    {
        self::assertTrue(PatternParser::isItem('~"x"'));
        self::assertTrue(PatternParser::isItem('!~x'));
        self::assertFalse(PatternParser::isItem('user~x'));
        self::assertFalse(PatternParser::isItem('!{f}'));
    }

    public function testSplitSuffixTakesEverythingAfterTheFirstTopLevelSlash(): void
    {
        self::assertSame(['info,hyper=warn', '^GET /api'], PatternParser::splitSuffix('info,hyper=warn/^GET /api'));
        self::assertSame(['a{p=~"/x"}', null], PatternParser::splitSuffix('a{p=~"/x"}'));
    }

    public function testSplitTargetKeepsTheNegation(): void
    {
        self::assertSame(['a[s]{f=v}', '!~P'], PatternParser::splitTarget('a[s]{f=v}!~P'));
        self::assertSame(['user', '~"^Login"'], PatternParser::splitTarget('user~"^Login"'));
        self::assertSame(['user', null], PatternParser::splitTarget('user'));
    }

    public function testParseReadsQuotedAndBarePatterns(): void
    {
        $parser = new PatternParser(new Diagnostics(), new PatternsProfile());
        self::assertSame(
            [[false, 'a, b'], [true, 'c'], [false, 'd']],
            $parser->parse('~"a, b" !~c~d', 'LOG_TEST'),
        );
    }

    public function testBarePatternBeforeANegationStopsAtTheBang(): void
    {
        $parser = new PatternParser(new Diagnostics(), new PatternsProfile());
        self::assertSame([[false, 'a'], [true, 'b']], $parser->parse('~a!~b', 'LOG_TEST'));
    }

    public function testQuotedPatternWithEscapes(): void
    {
        $parser = new PatternParser(new Diagnostics(), new PatternsProfile());
        self::assertSame([[false, 'name="x"']], $parser->parse('~"name=\"x\""', 'LOG_TEST'));
    }

    public function testItemsBecomeVetoesAndIncludes(): void
    {
        $parser = new PatternParser(new Diagnostics(), new PatternsProfile());
        $vetoes = [];
        $includes = [];
        $parser->item('!~"^Health"', 'LOG_TEST', $vetoes, $includes);
        $parser->item('~"^Saved"', 'LOG_TEST', $vetoes, $includes);
        self::assertCount(1, $vetoes);
        self::assertCount(1, $includes);
        self::assertInstanceOf(TemplatePattern::class, $includes[0]);
    }

    public function testPatternItemWithALevelIsReported(): void
    {
        $d = new Diagnostics();
        self::assertNull((new PatternParser($d, new PatternsProfile()))->parse('~x=debug', 'LOG_TEST'));
        self::assertSame(['E_INVALID_ITEM'], self::codes($d));
    }

    public function testEmptySuffixIsReported(): void
    {
        $d = new Diagnostics();
        $vetoes = [];
        $includes = [];
        (new PatternParser($d, new PatternsProfile()))->suffix('', 'LOG_TEST', $vetoes, $includes);
        self::assertSame(['E_INVALID_ITEM'], self::codes($d));
        self::assertSame([], $includes);
    }

    public function testDirectivePatternThatDoesNotCompileGivesNull(): void
    {
        $d = new Diagnostics();
        self::assertNull((new PatternParser($d, new PatternsProfile()))->conditions([[false, '(?=x)']], 'LOG_TEST'));
        self::assertSame(['E_INVALID_REGEX'], self::codes($d));
    }

    /** @return list<string> */
    private static function codes(Diagnostics $d): array
    {
        return array_map(static fn(Diagnostic $x): string => $x->code->value, $d->all());
    }
}

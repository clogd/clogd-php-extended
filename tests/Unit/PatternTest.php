<?php

declare(strict_types=1);

namespace Clogd\Tests\Extended\Unit;

use Clogd\Config;
use Clogd\Diagnostic;
use Clogd\Extended\Profiles;
use Clogd\OnError;
use Clogd\Regex\Dialect;
use Clogd\Regex\Pattern;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PatternTest extends TestCase
{
    /** @return array<string, array{string, string, bool}> */
    public static function matching(): array
    {
        return [
            'unanchored' => ['deprecated', 'User deprecated: x', true],
            'anchored by the pattern' => ['^Deprecated', 'User deprecated', false],
            'inline case flag' => ['(?i)^deprecated', 'Deprecated: x', true],
            'alternation' => ['timeout|deadlock', 'Lock wait: deadlock found', true],
            'tilde is not the delimiter' => ['a~b', 'xa~by', true],
            'escaped tilde' => ['a\~b', 'a~b', true],
            'unicode' => ['^caf.$', 'café', true],
            'class with a closing bracket first' => ['[]x]', ']', true],
        ];
    }

    #[DataProvider('matching')]
    public function testCompiledPatternMatches(string $pattern, string $subject, bool $expected): void
    {
        $regex = Pattern::compile($pattern, error: $error);
        self::assertNotNull($regex, (string) $error);
        self::assertSame($expected, preg_match($regex, $subject) === 1);
    }

    public function testPortableRefusesPatternsOutsideTheSubset(): void
    {
        self::assertNull(Pattern::compile('a(?=b)', Dialect::Portable, $error));
        self::assertStringContainsString('lookaround', (string) $error);
    }

    public function testNativeCompilesWhatPcreCompiles(): void
    {
        $regex = Pattern::compile('a(?=b)', Dialect::Native, $error);
        self::assertNotNull($regex, (string) $error);
        self::assertSame(1, preg_match($regex, 'ab'));
        self::assertSame(0, preg_match($regex, 'ac'));
    }

    public function testBothRefuseWhatDoesNotCompile(): void
    {
        foreach (Dialect::cases() as $dialect) {
            self::assertNull(Pattern::compile('(a', $dialect, $error));
            self::assertSame('does not compile', $error);
        }
    }

    public function testNativeLintsNonportablePatterns(): void
    {
        $config = Config::builder()
            ->extensions(Profiles::all(regex: Dialect::Native))
            ->onError(OnError::Throw)
            ->build(['LOG_STDERR' => 'info, !~"a(?=b)", app{path=~"^/admin(?!/login)"}=debug, !~"plain"', 'LOG_STDER' => 'x']);
        self::assertSame([], $config->diagnostics());
        $lint = $config->lint();
        self::assertSame(
            [['W_NONPORTABLE_REGEX', 'a(?=b)'], ['W_NONPORTABLE_REGEX', '^/admin(?!/login)'], ['W_UNKNOWN_VARIABLE', '']],
            array_map(static fn(Diagnostic $d): array => [$d->code->value, $d->text], $lint),
        );
    }

    public function testPortableNeverLintsRegexes(): void
    {
        $config = Config::builder()->extensions(Profiles::all())->build(['LOG_STDERR' => 'info, !~"plain"']);
        self::assertSame([], $config->lint());
    }
}

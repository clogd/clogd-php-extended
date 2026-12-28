<?php

declare(strict_types=1);

namespace Clogd\Tests\Extended\Unit;

use Clogd\Config;
use Clogd\ConfigBuilder;
use Clogd\Diagnostic;
use Clogd\Extended\Profiles;
use Clogd\Level;
use Clogd\OnError;
use Clogd\Profile;
use Clogd\Tests\Extended\Conformance\SpanVectorRecord;
use PHPUnit\Framework\TestCase;

/** Some profiles but not all: what each one adds, and what stays unsupported. */
final class ProfilesTest extends TestCase
{
    /**
     * Builds with OnError::Block: these tests check diagnostics and which sinks are built.
     *
     * @param array<string, string> $env
     */
    private static function config(array $env = [], ?ConfigBuilder $builder = null): Config
    {
        return ($builder ?? Config::builder())->onError(OnError::Block)->build($env);
    }

    public function testAllIsEveryProfile(): void
    {
        self::assertSame(Profile::cases(), Profiles::all()->profiles());
    }

    public function testSpansNeedsFields(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Profiles::of([Profile::Spans]);
    }

    public function testPatternsWithoutFields(): void
    {
        $extensions = Profiles::of([Profile::Patterns]);
        self::assertSame([Profile::Core, Profile::Patterns], $extensions->profiles());
        $config = self::config(
            ['LOG_STDERR' => 'info, !~"^Health", app{uid=1}=debug'],
            Config::builder()->extensions($extensions),
        );
        self::assertSame(['E_UNSUPPORTED'], self::codes($config));
        self::assertFalse(self::allows($config, 'x', Level::Info, [], [], 'Health check'));
        self::assertTrue(self::allows($config, 'x', Level::Info, [], [], 'Saved'));
    }

    public function testFieldsWithoutPatterns(): void
    {
        $extensions = Profiles::of([Profile::Fields]);
        $rule = self::config(
            ['LOG_STDERR' => 'info, php~"^Deprecated"=off, app{uid=1}=debug'],
            Config::builder()->extensions($extensions),
        );
        self::assertSame(['E_UNSUPPORTED'], self::codes($rule));
        self::assertTrue(self::allows($rule, 'app', Level::Debug, ['uid' => 1]));
        self::assertTrue(self::allows($rule, 'php', Level::Info, [], [], 'Deprecated: x'));

        $veto = self::config(['LOG_STDERR' => 'info, !{uid=1}'], Config::builder()->extensions($extensions));
        self::assertSame(['stderr'], $veto->sinks());
        self::assertFalse(self::allows($veto, 'php', Level::Error, ['uid' => 1]));

        $item = self::config(['LOG_STDERR' => 'info, !~"^Deprecated"'], Config::builder()->extensions($extensions));
        self::assertSame([], $item->sinks());
    }

    public function testWithoutSpansSpanBlocksAreUnsupportedAndSpanFieldsAreNotRead(): void
    {
        $config = self::config(
            ['LOG_STDERR' => 'warning, [request]=debug, {user=5}=info'],
            Config::builder()->extensions(Profiles::of([Profile::Fields, Profile::Patterns])),
        );
        self::assertSame(['E_UNSUPPORTED'], self::codes($config));
        $spans = [['name' => 'request', 'fields' => ['user' => 5]]];
        self::assertFalse(self::allows($config, 'x', Level::Info, [], $spans));
        self::assertTrue(self::allows($config, 'x', Level::Info, ['user' => 5]));
    }

    public function testSpanBlockInAVetoStopsTheSinkWithoutSpans(): void
    {
        $config = self::config(
            ['LOG_STDERR' => 'info, ![health_check]'],
            Config::builder()->extensions(Profiles::of([Profile::Fields])),
        );
        self::assertSame([], $config->sinks());
    }

    public function testFieldBlockTestsTheRecordAndSpanBlockTheSpans(): void
    {
        $config = self::config(
            ['LOG_STDERR' => 'warning, [{user=5}]=debug, {user=7}=info'],
            Config::builder()->extensions(Profiles::all()),
        );
        $spans = [['name' => 'request', 'fields' => ['user' => 5]]];
        self::assertTrue(self::allows($config, 'x', Level::Debug, [], $spans));
        self::assertFalse(self::allows($config, 'x', Level::Debug, ['user' => 5]));
        self::assertTrue(self::allows($config, 'x', Level::Info, ['user' => 7]));
        self::assertFalse(self::allows($config, 'x', Level::Info, [], [['name' => 'request', 'fields' => ['user' => 7]]]));
    }

    public function testSpanAndFieldBlocksAreAnded(): void
    {
        $config = self::config(
            ['LOG_STDERR' => 'warning, app[request{user=5}]{action=save}=debug'],
            Config::builder()->extensions(Profiles::all()),
        );
        $spans = [['name' => 'request', 'fields' => ['user' => 5]]];
        self::assertTrue(self::allows($config, 'app', Level::Debug, ['action' => 'save'], $spans));
        self::assertFalse(self::allows($config, 'app', Level::Debug, ['action' => 'save']));
        self::assertFalse(self::allows($config, 'app', Level::Debug, ['action' => 'load'], $spans));
    }

    public function testMisplacedOrAlternativeBlocksAreRejected(): void
    {
        foreach (['{a=1}|{b=2}=debug', '[a|b]=debug', '[.{user=5}]=debug', '{a=1}app=debug', 'app{a=1}[req]=debug', '[foo=bar]=debug'] as $item) {
            $config = self::config(
                ['LOG_STDERR' => 'warning, ' . $item],
                Config::builder()->extensions(Profiles::all()),
            );
            self::assertSame(['E_INVALID_FIELD_BLOCK'], self::codes($config), $item);
        }
    }

    public function testExportTurnsTheSuffixIntoAQuotedPatternItem(): void
    {
        $export = self::config(
            ['LOG_STDERR' => 'info/^GET'],
            Config::builder()->extensions(Profiles::all()),
        )->exportEnv();
        self::assertSame('info, ~"^GET"', $export->expanded()['LOG_STDERR']);
    }

    /**
     * @param array<string, mixed> $fields
     * @param list<array{name: string, fields?: array<string, mixed>}> $spans
     */
    private static function allows(Config $config, string $channel, Level $level, array $fields, array $spans = [], ?string $template = null): bool
    {
        $filter = $config->filter('stderr');
        return $filter !== null && !$filter->isOff()
            && $filter->allows(new SpanVectorRecord($channel, $level->value, $fields, $spans, $template ?? '', $template));
    }

    /** @return list<string> */
    private static function codes(Config $config): array
    {
        return array_map(static fn(Diagnostic $d): string => $d->code->value, $config->diagnostics());
    }
}

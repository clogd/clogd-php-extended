<?php

declare(strict_types=1);

namespace Clogd\Tests\Extended\Unit;

use Clogd\Record;
use Clogd\Spans\ArraySpans;
use Clogd\Spans\RecordWithSpansField;
use PHPUnit\Framework\TestCase;

final class SpansTest extends TestCase
{
    public function testNoneHasNoSpans(): void
    {
        self::assertSame([], ArraySpans::none()->names());
    }

    public function testFromAName(): void
    {
        $spans = ArraySpans::fromValue('request');
        self::assertSame(['request'], $spans->names());
        self::assertNull($spans->field(0, 'user'));
    }

    public function testFromAListOfNames(): void
    {
        self::assertSame(['db', 'request'], ArraySpans::fromValue(['db', 'request'])->names());
    }

    public function testFromMapsWithFieldsByDepth(): void
    {
        $spans = ArraySpans::fromValue([
            ['name' => 'db', 'fields' => ['table' => 'orders']],
            ['name' => 'request', 'fields' => ['user' => ['id' => 5]]],
        ]);
        self::assertSame(['db', 'request'], $spans->names());
        self::assertSame('orders', $spans->field(0, 'table'));
        self::assertSame(5, $spans->field(1, 'user.id'));
        self::assertNull($spans->field(2, 'user'));
    }

    public function testRepeatedNamesKeepTheirOwnFields(): void
    {
        $spans = ArraySpans::fromValue([['name' => 'step', 'fields' => ['n' => 2]], ['name' => 'step', 'fields' => ['n' => 1]]]);
        self::assertSame(['step', 'step'], $spans->names());
        self::assertSame(1, $spans->field(1, 'n'));
    }

    public function testUnusableValuesGiveNoSpans(): void
    {
        self::assertSame([], ArraySpans::fromValue(null)->names());
        self::assertSame([], ArraySpans::fromValue(42)->names());
    }

    public function testRecordWithSpansFieldHidesTheField(): void
    {
        $inner = new class implements Record {
            public function channel(): string
            {
                return 'app';
            }

            public function level(): int
            {
                return 9;
            }

            public function message(): string
            {
                return '';
            }

            public function template(): ?string
            {
                return null;
            }

            public function field(string $path): mixed
            {
                return ['span' => ['db', 'request'], 'user' => 5][$path] ?? null;
            }
        };
        $record = new RecordWithSpansField($inner, 'span');

        self::assertSame(['db', 'request'], $record->spans()->names());
        self::assertNull($record->field('span'));
        self::assertSame(5, $record->field('user'));
        self::assertSame('app', $record->channel());
        self::assertSame(9, $record->level());
    }
}

<?php

declare(strict_types=1);

namespace Clogd\Tests\Extended\Conformance;

use Clogd\Extended\Profiles;
use Clogd\Extensions;
use Clogd\Profile;
use Clogd\Record;
use Clogd\Regex\Dialect;
use Clogd\Tests\Core\Conformance\VectorTestCase;

/** Every vector, with clogd/core and clogd/extended: all four profiles, or exactly "implements". */
final class ExtendedVectorTest extends VectorTestCase
{
    protected static function implemented(): array
    {
        return Profile::cases();
    }

    protected static function extensions(array $profiles, array $vector): Extensions
    {
        return Profiles::of($profiles, Dialect::from($vector['regex'] ?? 'portable'));
    }

    protected static function record(array $vector, array $case, int $severity, array $fields): Record
    {
        return new SpanVectorRecord((string) $case['channel'], $severity, $fields, $case['spans'] ?? [], (string) ($case['message'] ?? ''), $case['template'] ?? null);
    }
}

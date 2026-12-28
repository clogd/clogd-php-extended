<?php

declare(strict_types=1);

namespace Clogd\Extended;

use Clogd\Extensions;
use Clogd\Fields\FieldsProfile;
use Clogd\Patterns\PatternsProfile;
use Clogd\Profile;
use Clogd\Regex\Dialect;
use Clogd\Spans\SpansProfile;

/**
 * The extended profiles in this package (Fields, Patterns, Spans) as Extensions for ConfigBuilder::extensions():
 *
 *     Config::builder()->extensions(Profiles::all())->build();
 *     Config::builder()->extensions(Profiles::of([Profile::Fields]))->build();
 *     Config::builder()->extensions(Profiles::all(regex: Dialect::Native))->build();
 *
 * $regex sets the dialect of field regexes and patterns: the portable subset by default.
 */
final class Profiles
{
    /**
     * Returns all extended profiles in this package.
     *
     * A profile shipped in a package of its own is not included: combine it through that package.
     */
    public static function all(Dialect $regex = Dialect::Portable): Extensions
    {
        return self::of([Profile::Fields, Profile::Patterns, Profile::Spans], $regex);
    }

    /**
     * Returns the given profiles; Core is always there and needs no entry.
     *
     * @param list<Profile> $profiles
     *
     * @throws \InvalidArgumentException when Spans is given without Fields
     */
    public static function of(array $profiles, Dialect $regex = Dialect::Portable): Extensions
    {
        $has = static fn(Profile $p): bool => in_array($p, $profiles, true);
        return new Extensions(
            fields: $has(Profile::Fields) ? new FieldsProfile($regex) : null,
            patterns: $has(Profile::Patterns) ? new PatternsProfile($regex) : null,
            spans: $has(Profile::Spans) ? new SpansProfile() : null,
        );
    }
}

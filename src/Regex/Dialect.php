<?php

declare(strict_types=1);

namespace Clogd\Regex;

/**
 * Which regular expressions field filters and patterns accept. Set in code, never by a variable.
 */
enum Dialect: string
{
    /** The RE2-compatible subset: a pattern outside it is E_INVALID_REGEX. The default. */
    case Portable = 'portable';

    /**
     * PCRE as is, with no subset check.
     *
     * Only a pattern PCRE cannot compile is E_INVALID_REGEX. Config::lint() reports a pattern outside
     * the subset as W_NONPORTABLE_REGEX.
     */
    case Native = 'native';
}

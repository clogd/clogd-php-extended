<?php

declare(strict_types=1);

namespace Clogd\Regex;

use Clogd\DiagnosticCode;
use Clogd\Extension\Diagnostics;

/**
 * Bare patterns, as field filters and patterns write them, compiled to PCRE.
 *
 * Unanchored; flags only inline, such as (?i).
 */
final class Pattern
{
    /**
     * Compiles a bare pattern to a PCRE regex.
     *
     * Returns null, with the reason in $error, when the pattern is outside the subset (Portable only)
     * or does not compile.
     */
    public static function compile(string $pattern, Dialect $dialect = Dialect::Portable, ?string &$error = null): ?string
    {
        $error = $dialect === Dialect::Portable ? Portable::violation($pattern) : null;
        if ($error !== null) {
            return null;
        }
        $regex = '~' . preg_replace('/(?<!\\\\)~/', '\\~', $pattern) . '~u';
        if (@preg_match($regex, '') === false) {
            $error = 'does not compile';
            return null;
        }
        return $regex;
    }

    /**
     * Compiles a pattern of a configuration, and reports what goes wrong.
     *
     * Adds E_INVALID_REGEX when it fails; in the Native dialect, a lint-only W_NONPORTABLE_REGEX when
     * the pattern is outside the portable subset.
     */
    public static function load(string $pattern, Dialect $dialect, string $variable, Diagnostics $d): ?string
    {
        $regex = self::compile($pattern, $dialect, $error);
        if ($regex === null) {
            $d->add(DiagnosticCode::InvalidRegex, $variable, $pattern, 'The pattern ' . $error . '.');
            return null;
        }
        if ($dialect === Dialect::Native && ($why = Portable::violation($pattern)) !== null) {
            $d->lint(DiagnosticCode::NonportableRegex, $variable, $pattern, 'The pattern ' . $why . '; other implementations may refuse it or read it differently.');
        }
        return $regex;
    }
}

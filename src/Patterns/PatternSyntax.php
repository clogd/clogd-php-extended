<?php

declare(strict_types=1);

namespace Clogd\Patterns;

use Clogd\DiagnosticCode;
use Clogd\Extension\Diagnostics;
use Clogd\Extension\Scanner;

/**
 * The patterns in a pattern item, a directive pattern or the text after "/".
 *
 * One or more "~P" and "!~P"; P is quoted or bare. A bare P ends at a character that has a meaning
 * of its own in a directive.
 */
final class PatternSyntax
{
    /** Characters that end a bare pattern. */
    private const PATTERN_END = "~/: \t\r\n=;,|[]{}\"";

    /**
     * Reads one or more "~P" / "!~P" from $s.
     *
     * @return list<array{bool, string}>|null negate, regex; null after a reported error
     */
    public static function read(string $s, string $variable, Diagnostics $d): ?array
    {
        $item = $s;
        $out = [];
        $s = trim($s);
        while ($s !== '') {
            $negate = str_starts_with($s, '!~');
            if (!$negate && !str_starts_with($s, '~')) {
                $d->add(DiagnosticCode::InvalidItem, $variable, $item, str_starts_with($s, '=')
                    ? 'Pattern items have no level; quote a pattern that contains "=".'
                    : 'Expected ~pattern or !~pattern.');
                return null;
            }
            $s = ltrim(substr($s, $negate ? 2 : 1));

            if (str_starts_with($s, '"')) {
                $end = Scanner::closingQuote($s, 0);
                if ($end === null) {
                    return null; // reported as E_UNBALANCED
                }
                $regex = Scanner::unquote(substr($s, 0, $end + 1));
                $s = ltrim(substr($s, $end + 1));
            } else {
                $length = strcspn($s, self::PATTERN_END);
                // In "a!~b" the "!" starts the next pattern.
                if ($length > 0 && $s[$length - 1] === '!' && ($s[$length] ?? '') === '~') {
                    $length--;
                }
                $regex = substr($s, 0, $length);
                $s = ltrim(substr($s, $length));
            }

            if ($regex === '') {
                $d->add(DiagnosticCode::InvalidItem, $variable, $item, 'Empty pattern.');
                return null;
            }
            $out[] = [$negate, $regex];
        }
        return $out;
    }
}

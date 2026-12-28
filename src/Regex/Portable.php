<?php

declare(strict_types=1);

namespace Clogd\Regex;

/**
 * The RE2-compatible regex subset: what RE2 and PCRE read the same way.
 *
 * Besides what RE2 lacks (lookaround, backreferences, atomic groups, possessive quantifiers,
 * recursion, conditionals), it leaves out syntax that engines accept with different meanings: the
 * class operators &&, -- and ~~, and the \< and \> escapes.
 *
 * A scan of the pattern's text, not a parse: it does not check that the pattern compiles.
 */
final class Portable
{
    /** Returns why the pattern is outside the subset, or null when it is inside. */
    public static function violation(string $p): ?string
    {
        $n = strlen($p);
        $inClass = false;

        for ($i = 0; $i < $n; $i++) {
            $c = $p[$i];
            $next = $p[$i + 1] ?? '';

            if ($c === '\\') {
                if (!$inClass && (($next >= '1' && $next <= '9') || $next === 'k' || $next === 'g')) {
                    return 'uses a backreference, which the RE2 subset does not allow';
                }
                if (!$inClass && ($next === '<' || $next === '>')) {
                    return 'uses \\< or \\>, which engines read differently (word boundary or a literal)';
                }
                if (($next === 'p' || $next === 'P' || $next === 'x') && ($p[$i + 2] ?? '') === '{') {
                    // \p{L}, \x{263A}: their closing brace does not end a quantifier.
                    $close = strpos($p, '}', $i + 3);
                    $i = $close === false ? $n : $close;
                    continue;
                }
                $i++;
                continue;
            }
            if ($inClass) {
                if ($c === ']') {
                    $inClass = false;
                } elseif (($c === '&' || $c === '-' || $c === '~') && $next === $c) {
                    return 'uses ' . $c . $c . ' in a class, which engines read differently (a set operator or literal characters)';
                }
                continue;
            }
            if ($c === '[') {
                $inClass = true;
                if ($next === '^') {
                    $i++;
                }
                if (($p[$i + 1] ?? '') === ']') {
                    $i++;
                }
                continue;
            }
            if ($c === '(' && $next === '?') {
                $rest = substr($p, $i + 2, 2);
                if ($rest !== '' && (strpbrk($rest[0], '=!>(|R&#+0123456789') !== false || in_array($rest, ['<=', '<!', 'P>'], true))) {
                    return 'uses lookaround, an atomic group, recursion, a conditional or a comment, which the RE2 subset does not allow';
                }
                $i++;
                continue;
            }
            if (strpbrk($c, '*+?}') !== false && $next === '+') {
                return 'uses a possessive quantifier, which the RE2 subset does not allow';
            }
        }

        return null;
    }
}

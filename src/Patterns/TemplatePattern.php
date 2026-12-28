<?php

declare(strict_types=1);

namespace Clogd\Patterns;

use Clogd\Extension\Condition;
use Clogd\Extension\Diagnostics;
use Clogd\Regex\Dialect;
use Clogd\Regex\Pattern;

/**
 * A pattern: a regular expression tested against the record's template.
 *
 * The template is Record::template(), or Record::message() when the logging library keeps no
 * format string. A pattern is not a field filter: no field of the record can stand in for the
 * template.
 */
final class TemplatePattern implements Condition
{
    private function __construct(
        private readonly string $regex,
        private readonly bool $negate,
    ) {}

    /** @return self|null null after E_INVALID_REGEX */
    public static function compile(string $pattern, bool $negate, string $variable, Diagnostics $d, Dialect $dialect = Dialect::Portable): ?self
    {
        $regex = Pattern::load($pattern, $dialect, $variable, $d);
        if ($regex === null) {
            return null;
        }
        return new self($regex, $negate);
    }

    /** Returns the weight in rule selection: as much as one field filter. */
    public function weight(): int
    {
        return 1;
    }

    public function matches(\Closure $lookup): bool
    {
        $template = $lookup(self::TEMPLATE);
        $hit = is_string($template) && preg_match($this->regex, $template) === 1;
        return $hit !== $this->negate;
    }
}

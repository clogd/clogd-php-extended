<?php

declare(strict_types=1);

namespace Clogd\Patterns;

use Clogd\Extension\Condition;
use Clogd\Extension\Diagnostics;
use Clogd\Extension\PatternsExtension;
use Clogd\Regex\Dialect;

/**
 * The Patterns profile: every pattern is a TemplatePattern.
 *
 * Core finds pattern items, directive patterns, the /regex suffix and the include and exclude
 * variables; PatternSyntax reads the patterns in them. The profile does not need Fields.
 */
final class PatternsProfile implements PatternsExtension
{
    public function __construct(private readonly Dialect $regex = Dialect::Portable) {}

    public function patterns(string $text, string $variable, Diagnostics $d): ?array
    {
        return PatternSyntax::read($text, $variable, $d);
    }

    public function template(string $regex, bool $negate, string $variable, Diagnostics $d): ?Condition
    {
        return TemplatePattern::compile($regex, $negate, $variable, $d, $this->regex);
    }
}

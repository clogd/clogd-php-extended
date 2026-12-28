<?php

declare(strict_types=1);

namespace Clogd\Fields;

use Clogd\Extension\Condition;
use Clogd\Extension\Diagnostics;
use Clogd\Extension\FieldsExtension;
use Clogd\Regex\Dialect;

/** The Fields profile: field filters inside blocks, comparisons, "?", and through them vetoes. */
final class FieldsProfile implements FieldsExtension
{
    public function __construct(private readonly Dialect $regex = Dialect::Portable) {}

    public function filter(string $text, string $variable, Diagnostics $d): ?Condition
    {
        return FieldFilter::parse($text, $variable, $d, $this->regex);
    }
}

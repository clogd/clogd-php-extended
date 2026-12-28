<?php

declare(strict_types=1);

namespace Clogd\Fields;

/**
 * What one FieldFilter tests.
 *
 * @internal
 */
enum FilterOp
{
    case Present; // f, !f
    case Equals;  // f=a|b*, f!=a
    case Regex;   // f=~"re", f!~"re"
    case Span;    // [name], [name{…}], [{…}]: the spans around the record
    case Compare; // f<n, f<=n, f>n, f>=n: numeric order
}

<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Component;

/** The value types a component property can declare. Values are never coerced between types. */
enum PropType: string
{
    /** Plain text, escaped on output. */
    case String = 'string';
    case Bool = 'bool';
    case Int = 'int';
    /** One of a fixed list of strings. */
    case Enum = 'enum';
    /** A URL accepted by UrlPolicy. */
    case Url = 'url';
    /** An element id (letter first, then letters, digits, "-" or "_"), claimed in the render scope. */
    case Id = 'id';
    /** Plain text (escaped) or TrustedHtml (inserted as is). */
    case Content = 'content';
    /** A list of structured entries, each validated against its own property list. */
    case Items = 'items';
    /** Extra presentational attributes, validated by Attributes::fromUser(). */
    case Attributes = 'attributes';
}

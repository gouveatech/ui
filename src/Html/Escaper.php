<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Html;

/**
 * Context-specific HTML escaping. Escaping makes text inert in an HTML text or quoted-attribute
 * position; it is not HTML sanitization and never makes arbitrary markup safe to keep as markup.
 */
final class Escaper
{
    private function __construct()
    {
    }

    public static function text(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    /** Escape for a double-quoted attribute value. */
    public static function attribute(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}

<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Theme;

/**
 * Light and Dark pin the design system theme with data-gt-theme; Auto omits the attribute so the
 * design system follows the user's prefers-color-scheme setting.
 */
enum ThemeMode: string
{
    case Light = 'light';
    case Dark = 'dark';
    case Auto = 'auto';

    /** The data-gt-theme value, or null for Auto. */
    public function attributeValue(): ?string
    {
        return $this === self::Auto ? null : $this->value;
    }

    /** The content of <meta name="color-scheme">. */
    public function colorScheme(): string
    {
        return match ($this) {
            self::Light => 'light',
            self::Dark => 'dark',
            self::Auto => 'light dark',
        };
    }
}

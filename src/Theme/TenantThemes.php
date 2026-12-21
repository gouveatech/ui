<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Theme;

use GouveaTech\DesignSystem\CssRenderer;
use GouveaTech\DesignSystem\Stylesheet;
use GouveaTech\DesignSystem\TenantTheme;
use GouveaTech\DesignSystem\ThemeSet;
use GouveaTech\Ui\Exception\InvalidThemeException;
use InvalidArgumentException;

/**
 * An immutable set of tenant themes. Validation is the design system's own: TenantTheme accepts only
 * --gt-color-*, --gt-font-family-* and --gt-radius-* overrides with canonicalised, injection-free
 * values, and refuses any tenant whose light or dark theme fails the WCAG contrast audit. This class adds
 * only the configuration shape and size limits; it is not a second token validator.
 */
final class TenantThemes
{
    public const MAX_TENANTS = 10_000;
    public const MAX_OVERRIDES_PER_SECTION = 64;
    public const MAX_VALUE_BYTES = 256;

    /** @param array<string, TenantTheme> $themes */
    private function __construct(private readonly array $themes)
    {
    }

    public static function none(): self
    {
        return new self([]);
    }

    /**
     * @param array<mixed> $config tenant id => ['shared' => [...], 'light' => [...], 'dark' => [...]],
     *                             each section a map of design-system token name => value
     */
    public static function fromConfig(array $config, ?ThemeSet $base = null): self
    {
        if (count($config) > self::MAX_TENANTS) {
            throw new InvalidThemeException('Too many tenant themes.');
        }
        $themes = self::none();
        foreach ($config as $id => $sections) {
            if (!is_string($id) || preg_match(TenantTheme::ID_PATTERN, $id) !== 1) {
                throw new InvalidThemeException('A tenant theme id must be 1-32 characters of a-z, 0-9 and inner hyphens.');
            }
            if (!is_array($sections)) {
                throw new InvalidThemeException('A tenant theme must be an array of sections.');
            }
            foreach (array_keys($sections) as $section) {
                if (!in_array($section, ['shared', 'light', 'dark'], true)) {
                    throw new InvalidThemeException('Tenant theme sections are limited to shared, light and dark.');
                }
            }
            $themes = $themes->with(self::create(
                $id,
                self::section($sections, 'shared'),
                self::section($sections, 'light'),
                self::section($sections, 'dark'),
                $base,
            ));
        }

        return $themes;
    }

    /**
     * @param array<string, string> $shared
     * @param array<string, string> $light
     * @param array<string, string> $dark
     */
    public static function create(string $id, array $shared = [], array $light = [], array $dark = [], ?ThemeSet $base = null): TenantTheme
    {
        try {
            return TenantTheme::create($id, $base, $shared, $light, $dark, true);
        } catch (InvalidArgumentException $failure) {
            throw new InvalidThemeException('The tenant theme was refused: ' . $failure->getMessage(), 0, $failure);
        }
    }

    public function with(TenantTheme $theme): self
    {
        if (isset($this->themes[$theme->id])) {
            throw new InvalidThemeException('The tenant theme id is already registered.');
        }
        if (count($this->themes) >= self::MAX_TENANTS) {
            throw new InvalidThemeException('Too many tenant themes.');
        }
        $themes = $this->themes;
        $themes[$theme->id] = $theme;

        return new self($themes);
    }

    public function has(string $id): bool
    {
        return isset($this->themes[$id]);
    }

    public function get(string $id): TenantTheme
    {
        return $this->themes[$id] ?? throw new InvalidThemeException('The tenant theme is not registered.');
    }

    /** The tenant's CSS, scoped to [data-gt-tenant="<id>"]; serve it as an external stylesheet. */
    public function stylesheet(string $id): Stylesheet
    {
        return CssRenderer::tenant($this->get($id));
    }

    /** @return list<string> */
    public function ids(): array
    {
        return array_keys($this->themes);
    }

    /**
     * @param array<mixed> $sections
     * @return array<string, string>
     */
    private static function section(array $sections, string $name): array
    {
        $section = $sections[$name] ?? [];
        if (!is_array($section)) {
            throw new InvalidThemeException('A tenant theme section must be a map of token names to values.');
        }
        if (count($section) > self::MAX_OVERRIDES_PER_SECTION) {
            throw new InvalidThemeException('A tenant theme section has too many overrides.');
        }
        $checked = [];
        foreach ($section as $token => $value) {
            if (!is_string($token) || !is_string($value)) {
                throw new InvalidThemeException('Tenant theme tokens and values must be strings.');
            }
            if (strlen($value) > self::MAX_VALUE_BYTES) {
                throw new InvalidThemeException('A tenant theme value is too long.');
            }
            $checked[$token] = $value;
        }

        return $checked;
    }
}

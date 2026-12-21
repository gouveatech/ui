<?php

declare(strict_types=1);

namespace GouveaTech\Ui;

use GouveaTech\Ui\Exception\InvalidThemeException;
use GouveaTech\Ui\Render\RenderScope;
use GouveaTech\Ui\Theme\ThemeMode;

/**
 * Entry point. A Ui holds only immutable configuration and may be shared by every request, tenant and
 * worker. Rendering always happens in a RenderScope, which owns the per-page state (generated ids,
 * claimed ids, theme and tenant); open one per page, response or work unit and never share it.
 */
final class Ui
{
    public const VERSION = '0.1.0';

    private readonly UiConfiguration $configuration;

    public function __construct(?UiConfiguration $configuration = null)
    {
        $this->configuration = $configuration ?? UiConfiguration::defaults();
    }

    public static function create(?UiConfiguration $configuration = null): self
    {
        return new self($configuration ?? UiConfiguration::defaults());
    }

    public function configuration(): UiConfiguration
    {
        return $this->configuration;
    }

    /**
     * @param ?string $tenant a tenant theme id registered in the configuration, or null for the base theme
     * @param ?string $idPrefix overrides the configured prefix for generated ids (use distinct prefixes
     *                          when fragments from several scopes end up in the same document)
     */
    public function scope(?ThemeMode $theme = null, ?string $tenant = null, ?string $idPrefix = null): RenderScope
    {
        if ($tenant !== null && !$this->configuration->tenantThemes->has($tenant)) {
            throw new InvalidThemeException('The tenant theme is not registered.');
        }

        return new RenderScope(
            $this->configuration,
            $theme ?? $this->configuration->defaultTheme,
            $tenant,
            $idPrefix ?? $this->configuration->idPrefix,
        );
    }
}

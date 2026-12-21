<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Integration\Multitenant;

use GouveaTech\Multitenant\TenantId;
use GouveaTech\Ui\Exception\InvalidThemeException;
use GouveaTech\Ui\Render\RenderScope;
use GouveaTech\Ui\Theme\TenantThemes;
use GouveaTech\Ui\Theme\ThemeMode;
use GouveaTech\Ui\Ui;

/**
 * Opens render scopes for a resolved tenant. A tenant without a registered theme gets the base theme
 * (no data-gt-tenant attribute), unless strict mode is requested. Nothing here is cached between
 * calls: each scope is new and carries only its own tenant.
 */
final class TenantThemeResolver
{
    public function __construct(private readonly Ui $ui)
    {
    }

    public function themeIdFor(TenantId $tenant): ?string
    {
        $key = TenantThemeKey::for($tenant);

        return $this->themes()->has($key) ? $key : null;
    }

    public function scopeFor(TenantId $tenant, ?ThemeMode $theme = null, bool $requireTheme = false): RenderScope
    {
        $key = $this->themeIdFor($tenant);
        if ($key === null && $requireTheme) {
            throw new InvalidThemeException('The tenant has no registered theme.');
        }

        return $this->ui->scope($theme, $key);
    }

    private function themes(): TenantThemes
    {
        return $this->ui->configuration()->tenantThemes;
    }
}

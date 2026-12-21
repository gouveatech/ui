<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Integration\Core;

use Closure;
use GouveaTech\Core\Application\Application;
use GouveaTech\Core\Config\ConfigRepository;
use GouveaTech\Core\Container\Container;
use GouveaTech\Core\Container\Lifetime;
use GouveaTech\Core\Provider\ServiceProvider;
use GouveaTech\Ui\Exception\InvalidConfigurationException;
use GouveaTech\Ui\Render\RenderScope;
use GouveaTech\Ui\Theme\ThemeMode;
use GouveaTech\Ui\Ui;
use GouveaTech\Ui\UiConfiguration;

/**
 * Registers the UI in a gouveatech/core container:
 *  - Ui::class as a SINGLETON: immutable, shared by every work unit;
 *  - RenderScope::class as SCOPED: a new scope (ids, theme, tenant) per HTTP request, job or command,
 *    so nothing rendered in one work unit can leak into the next.
 * Optional configuration keys: "ui.theme" (light|dark|auto) and "ui.id_prefix".
 */
final class UiServiceProvider implements ServiceProvider
{
    public const ID = 'gouveatech.ui';

    /** @param ?Closure(Container, Ui): RenderScope $scopeFactory per-work-unit scope, e.g. for the resolved tenant */
    public function __construct(
        private readonly ?UiConfiguration $configuration = null,
        private readonly ?Closure $scopeFactory = null,
    ) {
    }

    public function id(): string
    {
        return self::ID;
    }

    public function dependencies(): array
    {
        return [];
    }

    public function register(Container $container, ConfigRepository $configuration): void
    {
        $uiConfiguration = $this->configuration ?? UiConfiguration::defaults();
        $theme = $configuration->string('ui.theme');
        if ($theme !== null) {
            $mode = ThemeMode::tryFrom($theme) ?? throw new InvalidConfigurationException('ui.theme must be light, dark or auto.');
            $uiConfiguration = $uiConfiguration->withDefaultTheme($mode);
        }
        $prefix = $configuration->string('ui.id_prefix');
        if ($prefix !== null) {
            $uiConfiguration = $uiConfiguration->withIdPrefix($prefix);
        }
        $ui = new Ui($uiConfiguration);
        $container->instance(Ui::class, $ui);
        $factory = $this->scopeFactory;
        $container->factory(
            RenderScope::class,
            static function (Container $container) use ($ui, $factory): RenderScope {
                return $factory === null ? $ui->scope() : $factory($container, $ui);
            },
            Lifetime::SCOPED,
        );
    }

    public function boot(Application $application): void
    {
    }

    public function shutdown(Application $application): void
    {
    }
}

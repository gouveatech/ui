<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Integration;

use GouveaTech\Core\Config\ConfigRepository;
use GouveaTech\Core\Container\Container;
use GouveaTech\Core\Lifecycle\WorkUnitType;
use GouveaTech\Multitenant\TenantId;
use GouveaTech\Ui\Exception\InvalidConfigurationException;
use GouveaTech\Ui\Exception\InvalidThemeException;
use GouveaTech\Ui\Integration\Core\UiServiceProvider;
use GouveaTech\Ui\Integration\Multitenant\TenantThemeKey;
use GouveaTech\Ui\Integration\Multitenant\TenantThemeResolver;
use GouveaTech\Ui\Render\RenderScope;
use GouveaTech\Ui\Theme\TenantThemes;
use GouveaTech\Ui\Theme\ThemeMode;
use GouveaTech\Ui\Ui;
use GouveaTech\Ui\UiConfiguration;
use PHPUnit\Framework\TestCase;

final class CoreAndMultitenantIntegrationTest extends TestCase
{
    public function testUiIsASingletonAndEachWorkUnitGetsItsOwnScope(): void
    {
        $container = new Container();
        (new UiServiceProvider())->register($container, new ConfigRepository(['ui' => ['theme' => 'dark', 'id_prefix' => 'app']]));

        $first = self::renderInWorkUnit($container, WorkUnitType::HTTP_REQUEST);
        $second = self::renderInWorkUnit($container, WorkUnitType::JOB);

        self::assertNotSame($first[0], $second[0]);
        self::assertSame($first[1], $second[1]);
        self::assertStringContainsString('id="app-input-1"', $first[1]);
        self::assertSame(ThemeMode::Dark, $first[0]->theme());
        self::assertSame($container->get(Ui::class), $container->get(Ui::class));
    }

    /** @return array{RenderScope, string} */
    private static function renderInWorkUnit(Container $container, WorkUnitType $type): array
    {
        $result = $container->runInScope($type, static function () use ($container): array {
            $scope = $container->get(RenderScope::class);
            self::assertInstanceOf(RenderScope::class, $scope);
            self::assertSame($scope, $container->get(RenderScope::class), 'One scope per work unit.');
            return [$scope, $scope->render('input', ['name' => 'a', 'label' => 'A'])->toString()];
        });
        self::assertIsArray($result);
        self::assertInstanceOf(RenderScope::class, $result[0] ?? null);
        self::assertIsString($result[1] ?? null);

        return [$result[0], $result[1]];
    }

    public function testScopeFactoryCanBindTheTenant(): void
    {
        $themes = TenantThemes::fromConfig(['aurora' => ['light' => ['--gt-color-action-bg' => '#0b5d1e']]]);
        $container = new Container();
        (new UiServiceProvider(
            UiConfiguration::defaults()->withTenantThemes($themes),
            static fn (Container $c, Ui $ui): RenderScope => $ui->scope(null, 'aurora'),
        ))->register($container, new ConfigRepository());

        $tenant = $container->runInScope(WorkUnitType::HTTP_REQUEST, static function () use ($container): ?string {
            $scope = $container->get(RenderScope::class);
            return $scope instanceof RenderScope ? $scope->tenant() : null;
        });

        self::assertSame('aurora', $tenant);
    }

    public function testInvalidThemeConfigurationIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        (new UiServiceProvider())->register(new Container(), new ConfigRepository(['ui' => ['theme' => 'sepia']]));
    }

    public function testTenantThemeKeysAreSafeDeterministicAndTypeAware(): void
    {
        $text = TenantThemeKey::for(TenantId::fromText('Empresa.Acao_Matriz-' . str_repeat('X', 100)));
        $integer = TenantThemeKey::for(TenantId::fromInteger(7));
        $numericText = TenantThemeKey::for(TenantId::fromText('7'));

        foreach ([$text, $integer, $numericText] as $key) {
            self::assertMatchesRegularExpression(\GouveaTech\DesignSystem\TenantTheme::ID_PATTERN, $key);
            self::assertSame(32, strlen($key));
        }
        self::assertSame($text, TenantThemeKey::for(TenantId::fromText('Empresa.Acao_Matriz-' . str_repeat('X', 100))));
        self::assertNotSame($integer, $numericText);
    }

    public function testResolverOpensTenantScopesAndFallsBackToTheBaseTheme(): void
    {
        $aurora = TenantId::fromInteger(1);
        $boreal = TenantId::fromInteger(2);
        $ui = Ui::create(UiConfiguration::defaults()->withTenantThemes(TenantThemes::fromConfig([
            TenantThemeKey::for($aurora) => ['light' => ['--gt-color-action-bg' => '#0b5d1e']],
        ])));
        $resolver = new TenantThemeResolver($ui);

        self::assertSame(TenantThemeKey::for($aurora), $resolver->scopeFor($aurora)->tenant());
        self::assertNull($resolver->scopeFor($boreal)->tenant());
        self::assertNull($resolver->themeIdFor($boreal));

        $this->expectException(InvalidThemeException::class);
        $resolver->scopeFor($boreal, requireTheme: true);
    }
}

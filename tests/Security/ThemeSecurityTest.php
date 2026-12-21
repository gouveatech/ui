<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Security;

use GouveaTech\Ui\Exception\InvalidThemeException;
use GouveaTech\Ui\Theme\TenantThemes;
use GouveaTech\Ui\Theme\ThemeMode;
use GouveaTech\Ui\Ui;
use GouveaTech\Ui\UiConfiguration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ThemeSecurityTest extends TestCase
{
    /** @return iterable<string, array{array<mixed>}> */
    public static function maliciousThemes(): iterable
    {
        yield 'css breakout' => [['acme' => ['shared' => ['--gt-color-brand' => '#123456;} body{display:none} x{']]]];
        yield 'style tag breakout' => [['acme' => ['shared' => ['--gt-color-brand' => '</style><script>alert(1)</script>']]]];
        yield 'url javascript' => [['acme' => ['shared' => ['--gt-color-brand' => 'url(javascript:alert(1))']]]];
        yield 'expression' => [['acme' => ['shared' => ['--gt-color-brand' => 'expression(alert(1))']]]];
        yield 'import' => [['acme' => ['shared' => ['--gt-font-family-ui' => '"x"; @import url(https://evil.example/x.css)']]]];
        yield 'external font url' => [['acme' => ['shared' => ['--gt-font-family-ui' => 'url(https://evil.example/f.woff2)']]]];
        yield 'not tenant scoped token' => [['acme' => ['shared' => ['--gt-space-1' => '9rem']]]];
        yield 'primitive token' => [['acme' => ['shared' => ['--gt-primitive-blue-500' => '#000000']]]];
        yield 'unknown token' => [['acme' => ['shared' => ['--gt-color-evil' => '#000000']]]];
        yield 'non custom property' => [['acme' => ['shared' => ['background' => 'red']]]];
        yield 'low contrast' => [['acme' => ['light' => ['--gt-color-action-bg' => '#ffffff', '--gt-color-action-text' => '#fefefe']]]];
        yield 'id selector injection' => [['acme"],body{display:none}[x="' => ['shared' => ['--gt-color-brand' => '#123456']]]];
        yield 'uppercase id' => [['ACME' => []]];
        yield 'too long id' => [[str_repeat('a', 33) => []]];
        yield 'unknown section' => [['acme' => ['extra' => []]]];
        yield 'non string value' => [['acme' => ['shared' => ['--gt-color-brand' => 123]]]];
        yield 'section not array' => [['acme' => ['shared' => 'x']]];
        yield 'value too long' => [['acme' => ['shared' => ['--gt-font-family-ui' => str_repeat('a', 300)]]]];
        yield 'numeric id' => [[0 => []]];
        yield 'control char' => [['acme' => ['shared' => ['--gt-color-brand' => "#123456\n}"]]]];
    }

    /** @param array<mixed> $config */
    #[DataProvider('maliciousThemes')]
    public function testMaliciousOrInaccessibleThemesAreRefused(array $config): void
    {
        $this->expectException(InvalidThemeException::class);
        TenantThemes::fromConfig($config);
    }

    public function testTenantCssIsScopedToItsOwnTenant(): void
    {
        $themes = TenantThemes::fromConfig([
            'aurora' => ['light' => ['--gt-color-action-bg' => '#0b5d1e', '--gt-color-link' => '#0b5d1e'], 'shared' => ['--gt-radius-md' => '0.75rem']],
        ]);
        $css = $themes->stylesheet('aurora')->css;

        foreach (preg_split('/\R/', $css) ?: [] as $line) {
            if (str_ends_with(trim($line), '{') && !str_starts_with(trim($line), '@media')) {
                self::assertStringStartsWith('[data-gt-tenant="aurora"]', trim($line));
            }
        }
        self::assertStringContainsString('--gt-color-action-bg: #0b5d1e;', $css);
        self::assertStringNotContainsString(':root', $css);
    }

    public function testScopesCarryOnlyTheirOwnTenant(): void
    {
        $ui = Ui::create(UiConfiguration::defaults()->withTenantThemes(TenantThemes::fromConfig([
            'aurora' => ['light' => ['--gt-color-action-bg' => '#0b5d1e']],
            'boreal' => ['light' => ['--gt-color-action-bg' => '#6b1d7a']],
        ])));

        $first = $ui->scope(ThemeMode::Dark, 'aurora');
        $second = $ui->scope(null, 'boreal');
        $base = $ui->scope();

        self::assertSame(' data-gt-theme="dark" data-gt-tenant="aurora"', $first->rootAttributes()->render());
        self::assertSame(' data-gt-tenant="boreal"', $second->rootAttributes()->render());
        self::assertSame('', $base->rootAttributes()->render());
        self::assertStringNotContainsString('boreal', $ui->configuration()->tenantThemes->stylesheet('aurora')->css);
    }

    public function testUnknownTenantIsRefused(): void
    {
        $this->expectException(InvalidThemeException::class);
        Ui::create()->scope(null, 'ghost');
    }

    public function testTenantThemesAreImmutable(): void
    {
        $empty = TenantThemes::none();
        $one = $empty->with(TenantThemes::create('aurora', light: ['--gt-color-action-bg' => '#0b5d1e']));

        self::assertSame([], $empty->ids());
        self::assertSame(['aurora'], $one->ids());

        $this->expectException(InvalidThemeException::class);
        $one->with(TenantThemes::create('aurora'));
    }
}

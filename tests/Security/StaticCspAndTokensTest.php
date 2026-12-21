<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Security;

use GouveaTech\DesignSystem\TokenRegistry;
use GouveaTech\Ui\Tests\Support\Catalog;
use GouveaTech\Ui\Ui;
use GouveaTech\Ui\UiResources;
use PHPUnit\Framework\TestCase;

/**
 * Static guarantees behind the strict-CSP claim (no inline script, style or handlers in markup; no eval
 * or inline styles in the modules) and behind "reuse the design system": the stylesheet reads only
 * registered semantic tokens plus its own --gt-ui-* helpers, never primitives.
 */
final class StaticCspAndTokensTest extends TestCase
{
    public function testRenderedMarkupNeedsNoUnsafeInline(): void
    {
        $scope = Ui::create()->scope();
        $html = '';
        foreach (Catalog::entries() as $component => $entry) {
            $html .= $scope->render($component, $entry['props'], $entry['slots'])->toString();
        }

        self::assertDoesNotMatchRegularExpression('/<script|<style|\sstyle=|\son[a-z]+=|javascript:/i', $html);
    }

    public function testModulesAvoidEvalInlineStylesAndHtmlInjection(): void
    {
        foreach (array_keys(UiResources::MODULES) as $module) {
            $source = (string) file_get_contents(UiResources::modulePath($module));
            self::assertDoesNotMatchRegularExpression(
                '/\beval\s*\(|new\s+Function|setTimeout\s*\(\s*[\'"`]|setInterval\s*\(\s*[\'"`]|innerHTML|outerHTML|insertAdjacentHTML|document\.write|\.style\b|setAttribute\(\s*[\'"](?:on|style)/',
                $source,
                $module,
            );
            self::assertStringNotContainsString('import(', $source, $module);
        }
    }

    public function testStylesheetUsesOnlyRegisteredSemanticTokens(): void
    {
        $css = UiResources::stylesheet()->css;
        preg_match_all('/var\(\s*(--[a-z0-9-]+)/', $css, $matches);
        $unknown = [];
        foreach (array_unique($matches[1]) as $token) {
            if (str_starts_with($token, '--gt-ui-')) {
                continue;
            }
            if (str_starts_with($token, '--gt-primitive-') || !TokenRegistry::has($token)) {
                $unknown[] = $token;
            }
        }

        self::assertNotEmpty($matches[1]);
        self::assertSame([], $unknown);
        self::assertDoesNotMatchRegularExpression('/@import|url\(|expression\(|behavior:|-moz-binding/i', $css);
        self::assertStringStartsWith('/*! GouveaTech UI ' . Ui::VERSION, $css);
        self::assertStringContainsString('@layer gt-base, gt-components, gt-ui;', $css);
    }

    public function testStylesheetDeclaresNoDesignSystemTokens(): void
    {
        preg_match_all('/(--gt-[a-z0-9-]+)\s*:/', UiResources::stylesheet()->css, $matches);
        foreach ($matches[1] as $declared) {
            self::assertStringStartsWith('--gt-ui-', $declared);
        }
    }

    public function testColoursComeFromTokensOnly(): void
    {
        $css = (string) preg_replace('~/\*.*?\*/~s', '', UiResources::stylesheet()->css);

        self::assertDoesNotMatchRegularExpression('/#[0-9a-f]{3,8}\b|rgba?\(|hsla?\(/i', $css);
    }
}

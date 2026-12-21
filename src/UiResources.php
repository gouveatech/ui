<?php

declare(strict_types=1);

namespace GouveaTech\Ui;

use GouveaTech\DesignSystem\CssRenderer;
use GouveaTech\DesignSystem\Stylesheet;
use RuntimeException;

/**
 * Locates the static files shipped in resources/: the component stylesheet and the progressive
 * enhancement ES modules. Serve them as external files (never inline) to keep a strict CSP.
 */
final class UiResources
{
    /** Logical module name => path relative to resources/. */
    public const MODULES = [
        'tabs' => 'js/tabs.mjs',
        'dialog' => 'js/dialog.mjs',
        'dropdown' => 'js/dropdown.mjs',
    ];

    public const STYLESHEET = 'css/gouveatech-ui.css';

    private function __construct()
    {
    }

    public static function root(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'resources';
    }

    public static function stylesheetPath(): string
    {
        return self::root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::STYLESHEET);
    }

    public static function modulePath(string $module): string
    {
        $relative = self::MODULES[$module] ?? throw new RuntimeException('Unknown UI module.');

        return self::root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    }

    /** The component stylesheet, for applications that do not use gouveatech/assets. */
    public static function stylesheet(): Stylesheet
    {
        $css = file_get_contents(self::stylesheetPath());
        if ($css === false) {
            throw new RuntimeException('The UI stylesheet is unreadable.');
        }

        return new Stylesheet($css);
    }

    /** The design system foundation (tokens, light/dark themes, base and component styles) the UI builds on. */
    public static function foundation(): Stylesheet
    {
        return CssRenderer::foundation();
    }
}

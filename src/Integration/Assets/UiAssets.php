<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Integration\Assets;

use GouveaTech\Assets\AssetCatalog;
use GouveaTech\Assets\AssetDefinition;
use GouveaTech\Assets\AssetType;
use GouveaTech\Ui\UiResources;

/**
 * gouveatech/assets catalog for the UI's own files. AssetCompiler reads from a single source root, so
 * compile this catalog with UiAssets::sourceRoot() and publish it next to (or into a sub-directory of)
 * the application's assets; HtmlAssetRenderer then emits hashed URLs with SRI and no inline code.
 */
final class UiAssets
{
    private function __construct()
    {
    }

    public static function sourceRoot(): string
    {
        return UiResources::root();
    }

    /** @return list<AssetDefinition> "<prefix>/ui.css" and "<prefix>/<module>.mjs" for each module */
    public static function definitions(string $prefix = 'gouveatech-ui'): array
    {
        AssetDefinition::assertName($prefix);
        $definitions = [new AssetDefinition($prefix . '/ui.css', UiResources::STYLESHEET, AssetType::Stylesheet)];
        foreach (UiResources::MODULES as $module => $source) {
            $definitions[] = new AssetDefinition($prefix . '/' . $module . '.mjs', $source, AssetType::JavaScript);
        }

        return $definitions;
    }

    public static function catalog(string $prefix = 'gouveatech-ui'): AssetCatalog
    {
        $catalog = new AssetCatalog();
        foreach (self::definitions($prefix) as $definition) {
            $catalog->add($definition);
        }

        return $catalog;
    }
}

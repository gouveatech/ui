<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Integration;

use GouveaTech\Assets\AssetCompiler;
use GouveaTech\Assets\AssetManifest;
use GouveaTech\Assets\AssetPublisher;
use GouveaTech\Assets\AssetUrlResolver;
use GouveaTech\Assets\HtmlAssetRenderer;
use GouveaTech\Ui\Integration\Assets\UiAssets;
use GouveaTech\Ui\UiResources;
use PHPUnit\Framework\TestCase;

final class AssetsIntegrationTest extends TestCase
{
    private string $public;

    protected function setUp(): void
    {
        $this->public = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gt-ui-assets-' . bin2hex(random_bytes(6));
        mkdir($this->public);
    }

    protected function tearDown(): void
    {
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->public, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo) {
                continue;
            }
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->public);
    }

    public function testUiFilesCompileAndPublishWithHashedNamesAndSri(): void
    {
        $build = (new AssetCompiler(UiAssets::sourceRoot()))->compile(UiAssets::catalog());
        $manifest = (new AssetPublisher($this->public))->publish($build);
        $manifest->verifyIntegrity($this->public);
        $html = new HtmlAssetRenderer(new AssetUrlResolver(AssetManifest::load($this->public . '/asset-manifest.json', false), '/assets'));

        $names = array_map(static fn ($record): string => $record->name, $manifest->all());
        sort($names);
        self::assertSame(['gouveatech-ui/dialog.mjs', 'gouveatech-ui/dropdown.mjs', 'gouveatech-ui/tabs.mjs', 'gouveatech-ui/ui.css'], $names);
        self::assertMatchesRegularExpression('~<link rel="stylesheet" href="/assets/[0-9a-f]{64}\.css" integrity="sha256-[^"]+"~', $html->stylesheet('gouveatech-ui/ui.css'));
        self::assertMatchesRegularExpression('~<script type="module" src="/assets/[0-9a-f]{64}\.mjs" integrity="sha256-[^"]+"~', $html->moduleScript('gouveatech-ui/tabs.mjs'));
        self::assertSame(hash_file('sha256', UiResources::stylesheetPath()), $manifest->get('gouveatech-ui/ui.css')->sha256);
    }

    public function testCustomPrefix(): void
    {
        self::assertSame('vendor/ui/ui.css', UiAssets::definitions('vendor/ui')[0]->name);
        $this->expectException(\InvalidArgumentException::class);
        UiAssets::definitions('../escape');
    }
}

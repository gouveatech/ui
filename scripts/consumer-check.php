<?php

declare(strict_types=1);

/**
 * Installs the package as a consumer would: archives the committed HEAD with `git archive` (what GitHub serves
 * as the dist ZIP of a tag, honouring export-ignore), installs it in a temporary project with only stable
 * Packagist dependencies, checks the distributed file set, and runs every example from the installed copy.
 * Commit first: uncommitted changes are not part of the archive. Usage: php scripts/consumer-check.php
 */

$root = dirname(__DIR__);
$work = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gt-ui-consumer-' . bin2hex(random_bytes(4));
if (!mkdir($work . DIRECTORY_SEPARATOR . 'app', 0700, true)) {
    fwrite(STDERR, "Could not create the consumer directory.\n");
    exit(2);
}

/**
 * @param list<string> $command
 * @return array{int, string}
 */
function runCommand(array $command, string $cwd): array
{
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $cwd);
    if (!is_resource($process)) {
        fwrite(STDERR, 'Could not start: ' . $command[0] . "\n");
        exit(2);
    }
    $out = (string) stream_get_contents($pipes[1]) . (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    return [proc_close($process), $out];
}

function failCheck(string $message, string $output = ''): never
{
    fwrite(STDERR, $message . "\n" . $output . "\n");
    exit(1);
}

function composerBinary(): string
{
    $names = PHP_OS_FAMILY === 'Windows' ? ['composer.bat', 'composer.cmd', 'composer.exe'] : ['composer'];
    foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $directory) {
        foreach ($names as $name) {
            $candidate = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $name;
            if ($directory !== '' && is_file($candidate)) {
                return $candidate;
            }
        }
    }
    failCheck('Composer was not found on PATH.');
}

function removeTree(string $path): void
{
    if (is_link($path) || is_file($path)) {
        @unlink($path);

        return;
    }
    foreach (scandir($path) ?: [] as $entry) {
        if ($entry !== '.' && $entry !== '..') {
            removeTree($path . DIRECTORY_SEPARATOR . $entry);
        }
    }
    @rmdir($path);
}

$composer = composerBinary();
$zip = $work . DIRECTORY_SEPARATOR . 'ui.zip';
[$code, $out] = runCommand(['git', 'archive', '--format=zip', '--prefix=ui/', '--output=' . $zip, 'HEAD'], $root);
if ($code !== 0 || !is_file($zip)) {
    failCheck('git archive failed', $out);
}

$metadata = json_decode((string) file_get_contents($root . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
if (!is_array($metadata) || !is_array($metadata['require'] ?? null) || !is_array($metadata['autoload'] ?? null)) {
    failCheck('composer.json lacks require or autoload');
}
$consumer = [
    'name' => 'consumer/ui-check',
    'repositories' => [
        ['type' => 'package', 'package' => [
            'name' => $metadata['name'],
            'version' => '0.1.0',
            'dist' => ['type' => 'zip', 'url' => $zip],
            'require' => $metadata['require'],
            'autoload' => $metadata['autoload'],
        ]],
    ],
    // Only the package itself: the optional integrations (assets, core, mvc, multitenant) stay absent,
    // proving that the core library works without them.
    'require' => [
        'gouveatech/ui' => '0.1.0',
    ],
    'minimum-stability' => 'stable',
    'prefer-stable' => true,
    'config' => ['allow-plugins' => false],
];
file_put_contents($work . '/app/composer.json', json_encode($consumer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
[$code, $out] = runCommand([$composer, 'install', '--no-interaction', '--no-progress', '--prefer-dist'], $work . '/app');
if ($code !== 0) {
    failCheck('consumer install failed', $out);
}
[$code, $out] = runCommand([$composer, 'audit', '--locked', '--no-interaction'], $work . '/app');
if ($code !== 0) {
    failCheck('consumer audit failed', $out);
}

$installed = $work . '/app/vendor/gouveatech/ui';
foreach (['src/Ui.php', 'src/Render/RenderScope.php', 'resources/css/gouveatech-ui.css', 'resources/js/tabs.mjs', 'resources/js/dialog.mjs', 'resources/js/dropdown.mjs', 'examples/catalog/CatalogApp.php', 'ARCHITECTURE.md', 'docs/COMPONENTS.md', 'README.md', 'LICENSE', 'SECURITY.md', 'THREAT-MODEL.md', 'CHANGELOG.md'] as $expected) {
    if (!is_file($installed . '/' . $expected)) {
        failCheck('missing from the distributed package: ' . $expected);
    }
}
foreach (['tests', 'scripts', '.github', 'build', '.gt-browser', 'composer.lock', 'phpunit.xml.dist', 'phpstan.neon.dist', 'docs/mission', 'docs/ai', 'vendor', '.gt-agentes'] as $unexpected) {
    if (file_exists($installed . '/' . $unexpected)) {
        failCheck('must not be distributed: ' . $unexpected);
    }
}

// The catalogue (examples/catalog) needs gouveatech/assets and a browser; scripts/browser-check.php covers it.
$examples = glob($installed . '/examples/*.php') ?: [];
if ($examples === []) {
    failCheck('no examples were distributed');
}
foreach ($examples as $example) {
    [$code, $out] = runCommand([PHP_BINARY, $example], $work . '/app');
    if ($code !== 0) {
        failCheck('example failed from the installed package: ' . basename($example), $out);
    }
    echo 'ok  ', basename($example), PHP_EOL;
}

$smoke = <<<'PHP'
<?php
declare(strict_types=1);
require __DIR__ . '/vendor/autoload.php';
use GouveaTech\Ui\Ui;
use GouveaTech\Ui\UiResources;
$scope = Ui::create()->scope();
$html = (string) $scope->render('input', ['name' => 'n', 'label' => '<b>Nome</b>', 'error' => 'x']);
$checks = [
    'escaped' => str_contains($html, '&lt;b&gt;Nome&lt;/b&gt;'),
    'stylesheet' => str_starts_with(UiResources::stylesheet()->css, '/*! GouveaTech UI 0.1.0'),
    'modules' => is_file(UiResources::modulePath('tabs')) && is_file(UiResources::modulePath('dialog')) && is_file(UiResources::modulePath('dropdown')),
    'foundation' => str_contains(UiResources::foundation()->css, '--gt-color-action-bg'),
    'optional integrations absent' => !class_exists(\GouveaTech\Mvc\View\ViewRenderer::class) && !class_exists(\GouveaTech\Assets\AssetCompiler::class),
    'unsafe url refused' => (static function () use ($scope): bool { try { $scope->render('link', ['href' => 'javascript:x', 'label' => 'x']); return false; } catch (\GouveaTech\Ui\Exception\UnsafeUrlException) { return true; } })(),
];
foreach ($checks as $name => $ok) { echo ($ok ? 'ok  ' : 'FAIL ') . $name . PHP_EOL; }
exit(in_array(false, $checks, true) ? 1 : 0);
PHP;
file_put_contents($work . '/app/smoke.php', $smoke);
[$code, $out] = runCommand([PHP_BINARY, $work . '/app/smoke.php'], $work . '/app');
echo $out;
if ($code !== 0) {
    failCheck('consumer smoke test failed against the installed package');
}

removeTree($work);
echo "consumer check passed\n";

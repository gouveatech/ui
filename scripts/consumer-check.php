<?php

declare(strict_types=1);

/**
 * Installs the package as a consumer would: archives the committed HEAD with `git archive` (what GitHub serves
 * as the dist ZIP of a tag, honouring export-ignore), installs it in a temporary project with stable
 * Packagist dependencies, checks the distributed file set and examples, then serves the full catalogue from
 * the Composer-installed package to verify its bootstrap, assets and server-validated form.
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

/**
 * @return array{status: int, headers: list<string>, body: string}
 */
function localHttpRequest(string $url, string $method = 'GET', ?string $body = null): array
{
    $options = ['method' => $method, 'timeout' => 2.0, 'ignore_errors' => true];
    if ($body !== null) {
        $options['header'] = "Content-Type: application/x-www-form-urlencoded\r\n";
        $options['content'] = $body;
    }
    $context = stream_context_create(['http' => $options]);
    $response = @file_get_contents($url, false, $context);
    $headers = $http_response_header;
    $status = 0;
    if (isset($headers[0]) && preg_match('/\s([1-5][0-9]{2})(?:\s|$)/', $headers[0], $match) === 1) {
        $status = (int) $match[1];
    }

    return ['status' => $status, 'headers' => $headers, 'body' => is_string($response) ? $response : ''];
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
$archiveOverride = getenv('GT_UI_CONSUMER_DIST');
if (is_string($archiveOverride) && $archiveOverride !== '') {
    $zip = realpath($archiveOverride);
    if (!is_string($zip) || !is_file($zip)) {
        failCheck('the requested consumer dist ZIP does not exist');
    }
    echo "using supplied dist ZIP\n";
} else {
    $zip = $work . DIRECTORY_SEPARATOR . 'ui.zip';
    [$code, $out] = runCommand(['git', 'archive', '--format=zip', '--prefix=ui/', '--output=' . $zip, 'HEAD'], $root);
    if ($code !== 0 || !is_file($zip)) {
        failCheck('git archive failed', $out);
    }
}

$metadata = json_decode((string) file_get_contents($root . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
if (!is_array($metadata) || !is_array($metadata['require'] ?? null) || !is_array($metadata['autoload'] ?? null)) {
    failCheck('composer.json lacks require or autoload');
}
$uiSource = file_get_contents($root . '/src/Ui.php');
if (!is_string($uiSource) || preg_match("/public const VERSION = '([0-9]+\\.[0-9]+\\.[0-9]+)'/", $uiSource, $versionMatch) !== 1) {
    failCheck('could not read the UI release version');
}
$packageVersion = getenv('GT_UI_CONSUMER_VERSION');
if (!is_string($packageVersion) || $packageVersion === '') {
    $packageVersion = $versionMatch[1];
}
if (preg_match('/\\A[0-9]+\\.[0-9]+\\.[0-9]+\\z/', $packageVersion) !== 1) {
    failCheck('the consumer release version is invalid');
}
$consumer = [
    'name' => 'consumer/ui-check',
    'description' => 'Temporary consumer check for the GouveaTech UI release archive.',
    'license' => 'MIT',
    'repositories' => [
        ['type' => 'package', 'package' => [
            'name' => $metadata['name'],
            'version' => $packageVersion,
            'dist' => ['type' => 'zip', 'url' => $zip],
            'require' => $metadata['require'],
            'autoload' => $metadata['autoload'],
        ]],
    ],
    // Only the package itself: the optional integrations (assets, core, mvc, multitenant) stay absent,
    // proving that the core library works without them.
    'require' => [
        'gouveatech/ui' => $packageVersion,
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
use GouveaTech\Ui\ComponentRegistry;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Ui;
use GouveaTech\Ui\UiResources;
$scope = Ui::create()->scope();
$html = (string) $scope->render('input', ['name' => 'n', 'label' => '<b>Nome</b>', 'error' => 'x']);
$first = (string) $scope->render('input', ['name' => 'a', 'label' => 'A']);
$second = (string) $scope->render('input', ['name' => 'b', 'label' => 'B']);
preg_match('/\bid="([^"]+)"/', $first, $firstId);
preg_match('/\bid="([^"]+)"/', $second, $secondId);
$trusted = (string) $scope->render('card', ['title' => 'Trusted'], ['content' => TrustedHtml::fromTrustedSource('<em>trusted constant</em>')]);
$checks = [
    'PSR-4 autoload and version' => Ui::VERSION === '__GT_UI_EXPECTED_VERSION__',
    '26 built-in components' => count(ComponentRegistry::builtIn()->names()) === 26,
    'escaped' => str_contains($html, '&lt;b&gt;Nome&lt;/b&gt;'),
    'trusted markup passes explicitly' => str_contains($trusted, '<em>trusted constant</em>'),
    'generated ids are unique' => isset($firstId[1], $secondId[1]) && $firstId[1] !== $secondId[1],
    'stylesheet' => str_starts_with(UiResources::stylesheet()->css, '/*! GouveaTech UI ' . Ui::VERSION),
    'modules' => is_file(UiResources::modulePath('tabs')) && is_file(UiResources::modulePath('dialog')) && is_file(UiResources::modulePath('dropdown')),
    'foundation' => str_contains(UiResources::foundation()->css, '--gt-color-action-bg'),
    'optional integrations absent' => !\Composer\InstalledVersions::isInstalled('gouveatech/assets') && !\Composer\InstalledVersions::isInstalled('gouveatech/core') && !\Composer\InstalledVersions::isInstalled('gouveatech/mvc') && !\Composer\InstalledVersions::isInstalled('gouveatech/multitenant'),
    'unsafe url refused' => (static function () use ($scope): bool { try { $scope->render('link', ['href' => 'javascript:x', 'label' => 'x']); return false; } catch (\GouveaTech\Ui\Exception\UnsafeUrlException) { return true; } })(),
];
foreach ($checks as $name => $ok) { echo ($ok ? 'ok  ' : 'FAIL ') . $name . PHP_EOL; }
exit(in_array(false, $checks, true) ? 1 : 0);
PHP;
$smoke = str_replace('__GT_UI_EXPECTED_VERSION__', $packageVersion, $smoke);
file_put_contents($work . '/app/smoke.php', $smoke);
[$code, $out] = runCommand([PHP_BINARY, $work . '/app/smoke.php'], $work . '/app');
echo $out;
if ($code !== 0) {
    failCheck('consumer smoke test failed against the installed package');
}

[$code, $out] = runCommand([$composer, 'validate', '--strict'], $work . '/app');
if ($code !== 0) {
    failCheck('consumer manifest validation failed', $out);
}

// Install Assets only after proving the UI package works without any optional GouveaTech integrations.
[$code, $out] = runCommand([$composer, 'require', 'gouveatech/assets:^0.1.0', '--no-interaction', '--no-progress', '--prefer-dist'], $work . '/app');
if ($code !== 0) {
    failCheck('optional Assets install failed from stable Packagist releases', $out);
}
[$code, $out] = runCommand([$composer, 'validate', '--strict'], $work . '/app');
if ($code !== 0) {
    failCheck('consumer manifest validation failed after installing optional Assets', $out);
}
[$code, $out] = runCommand([$composer, 'audit', '--locked', '--no-interaction'], $work . '/app');
if ($code !== 0) {
    failCheck('consumer audit failed after installing optional Assets', $out);
}

$listenerError = 0;
$listenerMessage = '';
$listener = @stream_socket_server('tcp://127.0.0.1:0', $listenerError, $listenerMessage);
if (!is_resource($listener)) {
    failCheck('could not reserve a loopback port for the installed catalogue check');
}
$socketName = stream_socket_get_name($listener, false);
if (!is_string($socketName) || strrpos($socketName, ':') === false) {
    fclose($listener);
    failCheck('could not determine the loopback port for the installed catalogue check');
}
$port = (int) substr($socketName, (int) strrpos($socketName, ':') + 1);
fclose($listener);

$serverLog = $work . '/catalog-server.log';
$serverEnvironment = getenv();
$serverEnvironment['GT_UI_CATALOG_BUILD'] = $work . '/catalog-build';
$server = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . $port, $installed . '/examples/catalog/router.php'],
    [0 => ['pipe', 'r'], 1 => ['file', $serverLog, 'a'], 2 => ['file', $serverLog, 'a']],
    $serverPipes,
    $work . '/app',
    $serverEnvironment,
);
if (!is_resource($server)) {
    failCheck('could not start the installed catalogue on loopback');
}
if (isset($serverPipes[0]) && is_resource($serverPipes[0])) {
    fclose($serverPipes[0]);
}

$catalogueChecks = [];
try {
    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        $probe = @stream_socket_client('tcp://127.0.0.1:' . $port, $connectError, $connectMessage, 0.1);
        if (is_resource($probe)) {
            fclose($probe);
            $ready = true;
            break;
        }
        usleep(50_000);
    }

    if (!$ready) {
        $catalogueChecks['installed router starts'] = false;
    } else {
        $baseUrl = 'http://127.0.0.1:' . $port;
        $home = localHttpRequest($baseUrl . '/');
        $lightAurora = localHttpRequest($baseUrl . '/?theme=light&tenant=aurora');
        $darkBoreal = localHttpRequest($baseUrl . '/?theme=dark&tenant=boreal');
        $tenants = localHttpRequest($baseUrl . '/tenants');
        $auroraCss = localHttpRequest($baseUrl . '/tenant/aurora.css');
        $borealCss = localHttpRequest($baseUrl . '/tenant/boreal.css');
        $invalidForm = localHttpRequest($baseUrl . '/form', 'POST', http_build_query(['nome' => '', 'email' => 'inválido', 'plano' => '', 'aceite' => '']));
        $validForm = localHttpRequest($baseUrl . '/form', 'POST', http_build_query(['nome' => 'Pessoa Ficticia', 'email' => 'demo@example.com', 'plano' => 'basico', 'aceite' => 'sim']));
        $assetPaths = [];
        preg_match_all('~(?:href|src)="(/assets/[0-9a-f]{64}\.(?:css|mjs))"~', $home['body'], $assetMatches);
        $assetPaths = array_values(array_unique($assetMatches[1]));
        $assetResponses = array_map(static fn (string $path): array => localHttpRequest($baseUrl . $path), $assetPaths);
        $csp = implode("\n", $home['headers']);

        $catalogueChecks = [
            'installed router uses the Composer consumer autoloader' => $home['status'] === 200 && str_contains($home['body'], 'Catálogo de componentes') && !str_contains($home['body'], '<b>Warning</b>') && !str_contains($home['body'], '<b>Fatal error</b>'),
            'catalogue renders without JavaScript execution' => str_contains($home['body'], 'Formulário em grade') && str_contains($home['body'], 'Acordeão') && str_contains($home['body'], 'Paginação'),
            'strict CSP is served' => str_contains($csp, "Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'"),
            'light Aurora and dark Boreal themes render in separate scopes' => str_contains($lightAurora['body'], 'data-gt-tenant="aurora"') && str_contains($lightAurora['body'], 'data-gt-theme="light"') && str_contains($darkBoreal['body'], 'data-gt-tenant="boreal"') && str_contains($darkBoreal['body'], 'data-gt-theme="dark"'),
            'both tenant themes are rendered' => str_contains($tenants['body'], 'Tenant aurora') && str_contains($tenants['body'], 'Tenant boreal'),
            'tenant CSS remains distinct' => str_contains($auroraCss['body'], '#0b5d1e') && str_contains($borealCss['body'], '#6b1d7a'),
            'hashed CSS and JS assets are delivered' => count($assetPaths) >= 4 && count(array_filter($assetResponses, static fn (array $response): bool => $response['status'] !== 200)) === 0,
            'server-side form validation reports errors' => $invalidForm['status'] === 200 && str_contains($invalidForm['body'], 'Informe o nome do responsável.') && str_contains($invalidForm['body'], 'Informe um e-mail válido'),
            'valid form stays synthetic and stores nothing' => $validForm['status'] === 200 && str_contains($validForm['body'], 'Cadastro de teste recebido') && str_contains($validForm['body'], 'Nada foi gravado'),
        ];
    }
} finally {
    proc_terminate($server);
    proc_close($server);
}
foreach ($catalogueChecks as $name => $passed) {
    if (!$passed) {
        failCheck('installed catalogue check failed: ' . $name);
    }
    echo 'ok  ', $name, PHP_EOL;
}

removeTree($work);
echo "consumer check passed\n";

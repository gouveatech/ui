<?php

declare(strict_types=1);

/*
 * Router for PHP's built-in server, loopback only:
 *   php -S 127.0.0.1:8080 examples/catalog/router.php
 * Serves the component catalogue with synthetic data and a strict Content-Security-Policy.
 */

use GouveaTech\Ui\Examples\Catalog\CatalogApp;

if (PHP_SAPI !== 'cli-server') {
    fwrite(STDERR, "Run with: php -S 127.0.0.1:8080 examples/catalog/router.php\n");
    exit(1);
}

$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit;
}

$packageRoot = dirname(__DIR__, 2);
$autoload = null;
for ($directory = $packageRoot; ; $directory = dirname($directory)) {
    $candidate = $directory . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
    if (is_file($candidate)) {
        $autoload = $candidate;
        break;
    }

    $parent = dirname($directory);
    if ($parent === $directory) {
        break;
    }
}
if ($autoload === null) {
    fwrite(STDERR, "Could not locate the Composer autoloader. Install the package dependencies first.\n");
    exit(1);
}

require $autoload;
require __DIR__ . '/CatalogApp.php';

$build = getenv('GT_UI_CATALOG_BUILD');
$app = new CatalogApp(is_string($build) && $build !== '' ? $build : dirname(__DIR__, 2) . '/build/catalog');
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url(is_string($uri) ? $uri : '/', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$response = $app->handle(is_string($method) ? $method : 'GET', is_string($path) ? $path : '/', $_GET, $_POST);
http_response_code($response['status']);
foreach ($response['headers'] as $name => $value) {
    header($name . ': ' . $value);
}
echo $response['body'];

<?php

declare(strict_types=1);

/*
 * Real-browser homologation of the component catalogue, driven from PHP over the Chrome DevTools
 * Protocol (no Node.js). It serves examples/catalog on a loopback port and checks:
 *   - 7 widths x light/dark colour schemes x auto/pinned themes x base and two tenants: no horizontal
 *     overflow, stylesheets applied, theme and tenant colours equal to the design-system values,
 *     WCAG text contrast and control-boundary contrast computed from the rendered colours;
 *   - zero CSP violations, console errors or exceptions under a strict policy (and a positive control
 *     that proves violations are detected);
 *   - real keyboard input (Tab, Enter, Space, Escape, arrows) for the tab order, focus visibility,
 *     tabs, dialog, dropdown and accordion;
 *   - every essential flow with JavaScript disabled (form submission and validation, tabs, dialog,
 *     dropdown, accordion, pagination);
 *   - reduced motion and forced colours.
 * Exit code 0 only when every check passes. Report: build/browser/report.json; screenshots alongside.
 */

use GouveaTech\DesignSystem\Mode;
use GouveaTech\DesignSystem\ThemeSet;
use GouveaTech\Ui\Examples\Catalog\CatalogApp;
use GouveaTech\Ui\Tests\Browser\BrowserRetryPolicy;
use GouveaTech\Ui\Tests\Browser\Chrome;
use GouveaTech\Ui\Tests\Browser\DevTools;
use GouveaTech\Ui\Tests\Browser\PhpServerDiagnostics;
use GouveaTech\Ui\Tests\Browser\Probes;
use GouveaTech\Ui\Theme\TenantThemes;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
require $root . '/examples/catalog/CatalogApp.php';

const WIDTHS = [1920, 1440, 1366, 1280, 1024, 768, 390, 320];

$configuredOutput = getenv('GT_UI_BROWSER_OUTPUT_DIR');
$output = is_string($configuredOutput) && $configuredOutput !== '' ? $configuredOutput : $root . '/build/browser';
if (!is_dir($output) && !mkdir($output, 0777, true) && !is_dir($output)) {
    fwrite(STDERR, "Cannot create browser output directory\n");
    exit(2);
}
/** @var list<string> $failures */
$failures = [];
$report = ['checks' => [], 'failures' => &$failures];

$fail = static function (string $check, string $detail) use (&$failures): void {
    $failures[] = $check . ': ' . $detail;
};
$record = static function (string $check, mixed $data) use (&$report): void {
    $report['checks'][$check] = $data;
};

/** @return array<string, mixed> */
$asArray = static function (mixed $value): array {
    $result = [];
    if (is_array($value)) {
        foreach ($value as $key => $item) {
            $result[(string) $key] = $item;
        }
    }
    return $result;
};
$text = static fn (mixed $value): string => is_scalar($value) ? (string) $value : '';
$number = static fn (mixed $value): float => is_int($value) || is_float($value) ? (float) $value : 0.0;
$rgb = static function (ThemeSet $themes, Mode $mode, string $token): string {
    $color = $themes->theme($mode)->color($token);
    return 'rgb(' . $color->red . ', ' . $color->green . ', ' . $color->blue . ')';
};

// Expected colours straight from the design system (base) and the validated tenant themes.
$base = ThemeSet::defaults();
$tenants = TenantThemes::fromConfig(CatalogApp::TENANTS);
$expected = static function (?string $tenant, Mode $mode, string $token) use ($base, $tenants, $rgb): string {
    return $rgb($tenant === null ? $base : $tenants->get($tenant)->themes, $mode, $token);
};

// Loopback catalogue server.
$port = (static function (): int {
    $configured = getenv('GT_BROWSER_PORT');
    if (is_string($configured) && ctype_digit($configured)) {
        return (int) $configured;
    }
    $probe = stream_socket_server('tcp://127.0.0.1:0');
    if ($probe === false) {
        throw new RuntimeException('No free port.');
    }
    $name = (string) stream_socket_get_name($probe, false);
    fclose($probe);
    return (int) substr($name, strrpos($name, ':') + 1);
})();
$configuredBuild = getenv('GT_UI_CATALOG_BUILD_DIR');
$buildDir = is_string($configuredBuild) && $configuredBuild !== '' ? $configuredBuild : $root . '/build/catalog-browser';
(new CatalogApp($buildDir))->build();
$spacingCss = "* { line-height: 1.5 !important; letter-spacing: 0.12em !important; word-spacing: 0.16em !important; }\np { margin-block-end: 2em !important; }\n";
$spacingCssHash = hash('sha256', $spacingCss);
$weakBorderCss = '.gt-ui-pagination__link:not([aria-current="page"]) { border-color: var(--gt-color-border) !important; }' . "\n";
$weakBorderCssHash = hash('sha256', $weakBorderCss);
$assetDirectory = $buildDir . DIRECTORY_SEPARATOR . 'assets';
if (!is_dir($assetDirectory) && !mkdir($assetDirectory, 0777, true) && !is_dir($assetDirectory)) {
    fwrite(STDERR, "Cannot create the isolated browser asset directory\n");
    exit(2);
}
if (file_put_contents($assetDirectory . DIRECTORY_SEPARATOR . $spacingCssHash . '.css', $spacingCss) === false
    || file_put_contents($assetDirectory . DIRECTORY_SEPARATOR . $weakBorderCssHash . '.css', $weakBorderCss) === false
) {
    fwrite(STDERR, "Cannot create the browser CSS fixtures\n");
    exit(2);
}
$configuredProfileRoot = getenv('GT_UI_BROWSER_PROFILE_ROOT');
$profileRoot = is_string($configuredProfileRoot) && $configuredProfileRoot !== '' ? $configuredProfileRoot : $root . '/.gt-browser';
$serverLog = $output . DIRECTORY_SEPARATOR . 'php-server.log';
$null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
$environment = getenv();
$environment['GT_UI_CATALOG_BUILD'] = $buildDir;
$server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, $root . '/examples/catalog/router.php'], [0 => ['file', $null, 'r'], 1 => ['file', $null, 'w'], 2 => ['file', $serverLog, 'w']], $pipes, $root, $environment);
if (!is_resource($server)) {
    fwrite(STDERR, "Cannot start the PHP server\n");
    exit(2);
}
$baseUrl = 'http://127.0.0.1:' . $port;
$deadline = microtime(true) + 15;
while (@file_get_contents($baseUrl . '/tenants') === false) {
    if (microtime(true) > $deadline) {
        proc_terminate($server);
        fwrite(STDERR, "The PHP server did not start\n");
        exit(2);
    }
    usleep(100_000);
}

$chrome = null;
$tools = null;

/** @param list<array{name: string, value: string}> $extra */
$emulate = static function (DevTools $tools, int $width, string $scheme, bool $scripts = true, array $extra = []): void {
    $tools->call('Emulation.setDeviceMetricsOverride', ['width' => $width, 'height' => 900, 'deviceScaleFactor' => 1, 'mobile' => false]);
    $tools->call('Emulation.setEmulatedMedia', ['media' => 'screen', 'features' => array_merge([['name' => 'prefers-color-scheme', 'value' => $scheme]], $extra)]);
    $tools->scripts($scripts);
};
$problemsOf = static function (DevTools $tools, string $check) use ($fail): void {
    foreach ($tools->problems() as $problem) {
        $fail($check, $problem['kind'] . ' ' . substr($problem['text'], 0, 240));
    }
};

try {
    $chrome = Chrome::launch(Chrome::find(), $profileRoot);
    $report['browser'] = $chrome->browserVersion();
    $tools = $chrome->tools;
    $tools->openPage();

    // 1. Layout, themes, tenants, contrast and CSP across the width matrix -------------------------
    $pages = [
        ['/', null, null], ['/?theme=light', 'light', null], ['/?theme=dark', 'dark', null],
        ['/?tenant=aurora', null, 'aurora'], ['/?tenant=boreal', null, 'boreal'], ['/?theme=dark&tenant=aurora', 'dark', 'aurora'],
        ['/tenants', null, null], ['/form', null, null],
    ];
    $matrix = [];
    /** @var list<string> $retries */
    $retries = [];
    foreach ($pages as [$path, $pinned, $tenant]) {
        foreach (['light', 'dark'] as $scheme) {
            foreach (WIDTHS as $width) {
                $check = 'layout ' . $path . ' ' . $scheme . ' ' . $width;
                // Only host socket exhaustion is retried. Reset/empty-response errors can be caused by
                // this server or the application and must fail on their first occurrence.
                for ($attempt = 1; ; $attempt++) {
                    $emulate($tools, $width, $scheme);
                    $tools->navigate($baseUrl . $path);
                    $m = $asArray($tools->evaluate(Probes::measure()));
                    $pageProblems = $tools->problems();
                    $transient = array_filter($pageProblems, static fn (array $problem): bool => BrowserRetryPolicy::isKnownHostSocketExhaustion($problem['text']));
                    if ($attempt === 1 && $pageProblems !== [] && count($transient) === count($pageProblems)) {
                        $retries[] = $check . ': ' . substr($pageProblems[0]['text'], 0, 160);
                        continue;
                    }
                    break;
                }
                $mode = ($pinned ?? $scheme) === 'dark' ? Mode::Dark : Mode::Light;
                $matrix[] = ['page' => $path, 'scheme' => $scheme, 'width' => $width, 'viewport' => $m['viewport'] ?? null, 'scrollWidth' => $m['scrollWidth'] ?? null, 'bodyBackground' => $m['bodyBackground'] ?? null, 'buttonBackground' => $m['buttonBackground'] ?? null, 'contrastFailures' => count(is_array($m['contrast'] ?? null) ? $m['contrast'] : [])];
                if (($m['viewport'] ?? 0) !== $width) {
                    $fail($check, 'viewport is ' . json_encode($m['viewport'] ?? null));
                }
                if (($m['scrollWidth'] ?? PHP_INT_MAX) > ($m['viewport'] ?? 0)) {
                    $fail($check, 'horizontal overflow ' . json_encode($m['scrollWidth'] ?? null) . ' ' . json_encode($m['offenders'] ?? []));
                }
                if (($m['stylesheets'] ?? 0) < ($tenant === null && $path !== '/tenants' ? 2 : 3)) {
                    $fail($check, 'stylesheets applied: ' . json_encode($m['stylesheets'] ?? null));
                }
                if (($m['bodyBackground'] ?? '') !== $expected($tenant, $mode, '--gt-color-page')) {
                    $fail($check, 'page colour ' . json_encode($m['bodyBackground'] ?? null));
                }
                if (($m['bodyColor'] ?? '') !== $expected($tenant, $mode, '--gt-color-text')) {
                    $fail($check, 'text colour ' . json_encode($m['bodyColor'] ?? null));
                }
                if ($path !== '/tenants' && ($m['buttonBackground'] ?? '') !== $expected($tenant, $mode, '--gt-color-action-bg')) {
                    $fail($check, 'action colour ' . json_encode($m['buttonBackground'] ?? null) . ' expected ' . $expected($tenant, $mode, '--gt-color-action-bg'));
                }
                if ($path === '/tenants') {
                    $samples = $asArray($m['tenantSamples'] ?? null);
                    foreach (['base' => null, 'aurora' => 'aurora', 'boreal' => 'boreal'] as $sample => $sampleTenant) {
                        if (($samples[$sample] ?? '') !== $expected($sampleTenant, $mode, '--gt-color-action-bg')) {
                            $fail($check, 'tenant sample ' . $sample . ' ' . json_encode($samples[$sample] ?? null));
                        }
                    }
                    if (count(array_unique(array_map(static fn (mixed $v): string => is_scalar($v) ? (string) $v : '', $samples))) !== 3) {
                        $fail($check, 'tenant samples are not distinct: ' . json_encode($samples));
                    }
                }
                if (($m['colorScheme'] ?? '') !== $mode->value) {
                    $fail($check, 'color-scheme ' . json_encode($m['colorScheme'] ?? null));
                }
                foreach (is_array($m['contrast'] ?? null) ? $m['contrast'] : [] as $problem) {
                    $fail($check, 'text contrast ' . (is_string($problem) ? $problem : ''));
                }
                foreach (is_array($m['boundaries'] ?? null) ? $m['boundaries'] : [] as $problem) {
                    $fail($check, 'control boundary contrast ' . (is_string($problem) ? $problem : ''));
                }
                if ($path === '/' && (($m['tablists'] ?? 0) !== 1 || ($m['dialogJs'] ?? false) !== true || ($m['hiddenPanels'] ?? 0) !== 2)) {
                    $fail($check, 'progressive enhancement missing ' . json_encode([$m['tablists'] ?? null, $m['dialogJs'] ?? null, $m['hiddenPanels'] ?? null]));
                }
                foreach ($pageProblems as $problem) {
                    $fail($check, $problem['kind'] . ' ' . substr($problem['text'], 0, 240));
                }
                if ($path === '/' && in_array($width, [1440, 390], true)) {
                    $shot = $tools->call('Page.captureScreenshot', ['format' => 'png', 'captureBeyondViewport' => true]);
                    if (is_string($shot['data'] ?? null)) {
                        file_put_contents($output . '/catalog-' . $scheme . '-' . $width . '.png', base64_decode($shot['data']));
                    }
                }
                if ($path === '/tenants' && $width === 1440) {
                    $shot = $tools->call('Page.captureScreenshot', ['format' => 'png']);
                    if (is_string($shot['data'] ?? null)) {
                        file_put_contents($output . '/tenants-' . $scheme . '-1440.png', base64_decode($shot['data']));
                    }
                }
            }
        }
    }
    $record('matrix', ['navigations' => count($matrix), 'widths' => WIDTHS, 'pages' => array_column($pages, 0), 'rows' => $matrix, 'transientRetries' => $retries]);

    // Positive control: reintroduce the old weak pagination border in the isolated fixture and prove
    // that the computed boundary probe detects it. The next navigation discards this temporary link.
    $emulate($tools, 1440, 'light');
    $tools->navigate($baseUrl . '/');
    $weakBorderLoaded = $tools->evaluate('new Promise((resolve) => { const link = document.createElement("link"); link.rel = "stylesheet"; link.href = ' . json_encode('/assets/' . $weakBorderCssHash . '.css', JSON_THROW_ON_ERROR) . '; link.onload = () => resolve(true); link.onerror = () => resolve(false); document.head.appendChild(link); })');
    $weakBorderMeasure = $asArray($tools->evaluate(Probes::measure()));
    $weakPaginationBoundaries = array_values(array_filter(
        is_array($weakBorderMeasure['boundaries'] ?? null) ? $weakBorderMeasure['boundaries'] : [],
        static fn (mixed $boundary): bool => is_string($boundary) && str_contains($boundary, '.gt-ui-pagination__link'),
    ));
    $record('boundary-contrast-positive-control', ['stylesheetLoadedUnderCsp' => $weakBorderLoaded, 'detected' => $weakPaginationBoundaries]);
    if ($weakBorderLoaded !== true || $weakPaginationBoundaries === []) {
        $fail('boundary-contrast-positive-control', 'the deliberately weak pagination border was not detected');
    }
    $problemsOf($tools, 'boundary-contrast-positive-control');

    // Exercise primary/secondary button colours in idle, hover and pressed states on base and both
    // synthetic tenant themes. Computed text contrast and component boundary contrast must still pass.
    $buttonStateRows = [];
    foreach ([['/', null], ['/?tenant=aurora', 'aurora'], ['/?tenant=boreal', 'boreal']] as [$path, $tenant]) {
        foreach (['light', 'dark'] as $scheme) {
            $emulate($tools, 1440, $scheme);
            $tools->navigate($baseUrl . $path);
            foreach ([['primary', '.gt-button:not(:disabled):not(.gt-button--secondary)'], ['secondary', '.gt-button--secondary:not(:disabled)']] as [$variant, $selector]) {
                $position = $tools->evaluate('(() => { const el = document.querySelector(' . json_encode($selector, JSON_THROW_ON_ERROR) . '); if (!el) return null; const box = el.getBoundingClientRect(); return [box.left + box.width / 2, box.top + box.height / 2]; })()');
                if (!is_array($position) || !is_numeric($position[0] ?? null) || !is_numeric($position[1] ?? null)) {
                    $fail('button-interaction-contrast', $path . ' ' . $scheme . ' ' . $variant . ' target not found');
                    continue;
                }
                $x = (float) $position[0];
                $y = (float) $position[1];
                foreach (['hover', 'active'] as $state) {
                    $tools->call('Input.dispatchMouseEvent', ['type' => 'mouseMoved', 'x' => $x, 'y' => $y]);
                    if ($state === 'active') {
                        $tools->call('Input.dispatchMouseEvent', ['type' => 'mousePressed', 'x' => $x, 'y' => $y, 'button' => 'left', 'clickCount' => 1]);
                    }
                    $tools->settle();
                    $measured = $asArray($tools->evaluate(Probes::measure()));
                    $textProblems = is_array($measured['contrast'] ?? null) ? $measured['contrast'] : [];
                    $boundaryProblems = is_array($measured['boundaries'] ?? null) ? $measured['boundaries'] : [];
                    $buttonStateRows[] = [
                        'path' => $path,
                        'scheme' => $scheme,
                        'variant' => $variant,
                        'state' => $state,
                        'textContrastFailures' => $textProblems,
                        'boundaryContrastFailures' => $boundaryProblems,
                    ];
                    if ($textProblems !== [] || $boundaryProblems !== []) {
                        $fail('button-interaction-contrast', json_encode(end($buttonStateRows)) ?: '');
                    }
                    if ($state === 'active') {
                        $tools->call('Input.dispatchMouseEvent', ['type' => 'mouseReleased', 'x' => $x, 'y' => $y, 'button' => 'left', 'clickCount' => 1]);
                    }
                }
                $tools->call('Input.dispatchMouseEvent', ['type' => 'mouseMoved', 'x' => 5, 'y' => 5]);
            }
            $problemsOf($tools, 'button-interaction-contrast ' . $path . ' ' . $scheme);
        }
    }
    $record('button-interaction-contrast', $buttonStateRows);

    // Approximate 400% reflow from a 1280 CSS-pixel desktop by a 320 CSS-pixel viewport, and apply
    // WCAG 1.4.12 text-spacing overrides from a same-origin stylesheet allowed by the strict CSP.
    $emulate($tools, 320, 'light');
    $tools->navigate($baseUrl . '/');
    $spacingLoaded = $tools->evaluate('new Promise((resolve) => { const link = document.createElement("link"); link.rel = "stylesheet"; link.href = ' . json_encode('/assets/' . $spacingCssHash . '.css', JSON_THROW_ON_ERROR) . '; link.onload = () => resolve(true); link.onerror = () => resolve(false); document.head.appendChild(link); })');
    $spacingMeasure = $asArray($tools->evaluate(Probes::measure()));
    $spacing = $asArray($spacingMeasure['textSpacing'] ?? null);
    $fontSize = $number($spacing['fontSize'] ?? null);
    $spacingPass = $spacingLoaded === true
        && $fontSize > 0
        && $number($spacing['lineHeight'] ?? null) >= $fontSize * 1.5
        && $number($spacing['letterSpacing'] ?? null) >= $fontSize * 0.12
        && $number($spacing['wordSpacing'] ?? null) >= $fontSize * 0.16
        && $number($spacing['paragraphSpacing'] ?? null) >= $fontSize * 2;
    $record('text-spacing-reflow-400-percent-proxy', [
        'viewport' => $spacingMeasure['viewport'] ?? null,
        'scrollWidth' => $spacingMeasure['scrollWidth'] ?? null,
        'stylesheetLoadedUnderCsp' => $spacingLoaded,
        'spacing' => $spacing,
        'noHorizontalOverflow' => $number($spacingMeasure['scrollWidth'] ?? null) <= $number($spacingMeasure['viewport'] ?? null),
    ]);
    if (!$spacingPass) {
        $fail('text-spacing', 'the 1.4.12 spacing override was not computed as required: ' . json_encode($spacing));
    }
    if ($number($spacingMeasure['scrollWidth'] ?? null) > $number($spacingMeasure['viewport'] ?? null)) {
        $fail('text-spacing', '320 CSS-pixel reflow has horizontal overflow: ' . json_encode([$spacingMeasure['viewport'] ?? null, $spacingMeasure['scrollWidth'] ?? null]));
    }
    $problemsOf($tools, 'text-spacing');
    $tools->evaluate('window.scrollTo(0, document.querySelector(".gt-ui-pagination").getBoundingClientRect().top + window.scrollY)');
    $tools->settle();
    $spacingShot = $tools->call('Page.captureScreenshot', ['format' => 'png']);
    if (is_string($spacingShot['data'] ?? null)) {
        file_put_contents($output . DIRECTORY_SEPARATOR . 'text-spacing-320.png', base64_decode($spacingShot['data']));
    }

    // 2. CSP positive control: violations must be detected ----------------------------------------
    $emulate($tools, 1440, 'light');
    $tools->navigate($baseUrl . '/csp-control');
    $control = array_values(array_filter($tools->problems(), static fn (array $p): bool => $p['kind'] === 'csp'));
    $record('csp-control', ['violationsDetected' => count($control)]);
    if (count($control) < 2) {
        $fail('csp-control', 'expected the deliberate inline style and script to be reported, got ' . count($control));
    }

    // 3. Keyboard with JavaScript ------------------------------------------------------------------
    foreach ([1440, 390] as $width) {
        $emulate($tools, $width, 'light');
        $tools->navigate($baseUrl . '/');
        $stops = $tools->evaluate(Probes::tabStops());
        $stops = is_array($stops) ? array_values(array_filter($stops, 'is_string')) : [];
        $visited = [];
        $badRing = [];
        for ($i = 0; $i < 400; $i++) {
            $tools->press('Tab');
            $a = $asArray($tools->evaluate(Probes::active()));
            $key = is_string($a['key'] ?? null) ? $a['key'] : 'body';
            if ($key === 'body' || in_array($key, $visited, true)) {
                break;
            }
            $visited[] = $key;
            $ring = $asArray($a['ring'] ?? null);
            if (($ring['visible'] ?? false) !== true || ($ring['contrast'] ?? 0) < 3) {
                $badRing[] = $key . ' ' . json_encode($ring);
            }
        }
        $missing = array_values(array_diff($stops, $visited));
        $record('tab-order ' . $width, ['expected' => count($stops), 'visited' => count($visited), 'missing' => $missing, 'firstStops' => array_slice($visited, 0, 5)]);
        if ($missing !== []) {
            $fail('tab-order ' . $width, 'not reachable by Tab: ' . implode(', ', array_slice($missing, 0, 8)));
        }
        if (!str_contains($visited[0] ?? '', 'gt-skip-link')) {
            $fail('tab-order ' . $width, 'the skip link is not the first stop: ' . ($visited[0] ?? 'none'));
        }
        foreach ($badRing as $item) {
            $fail('focus-visible ' . $width, $item);
        }

        // Tabs: arrows, Home and End move selection and focus.
        $tools->evaluate(Probes::focus('.gt-ui-tabs__tab[aria-selected="true"]'));
        $tabs = [];
        foreach (['ArrowRight', 'ArrowRight', 'ArrowRight', 'Home', 'End', 'ArrowLeft'] as $key) {
            $tools->press($key);
            $tabs[] = $tools->evaluate('(() => { const t = Array.from(document.querySelectorAll(".gt-ui-tabs__tab")); const i = t.indexOf(document.activeElement); const shown = Array.from(document.querySelectorAll(".gt-ui-tabs__panel")).map((p) => !p.hidden); return [i, t[i] ? t[i].getAttribute("aria-selected") : null, shown.indexOf(true), shown.filter(Boolean).length]; })()');
        }
        $record('tabs-keyboard ' . $width, $tabs);
        if ($tabs !== [[1, 'true', 1, 1], [2, 'true', 2, 1], [0, 'true', 0, 1], [0, 'true', 0, 1], [2, 'true', 2, 1], [1, 'true', 1, 1]]) {
            $fail('tabs-keyboard ' . $width, json_encode($tabs) ?: '');
        }

        // Dialog: Enter opens a modal with focus inside, Tab stays inside, Escape returns focus.
        $tools->evaluate(Probes::focus('[data-gt-dialog-open="confirmar-exclusao"]'));
        $tools->press('Enter');
        $opened = $asArray($tools->evaluate(Probes::active()));
        $inside = [];
        for ($i = 0; $i < 6; $i++) {
            $tools->press('Tab');
            // Native showModal() makes the page inert; Tab may leave for the browser UI (body), but must
            // never reach an element behind the modal.
            $inside[] = !($asArray($tools->evaluate(Probes::active()))['behindModal'] ?? true);
        }
        $tools->press('Escape');
        $closed = $asArray($tools->evaluate(Probes::active()));
        $record('dialog-keyboard ' . $width, ['opened' => $opened, 'tabInside' => $inside, 'closed' => $closed]);
        if (($opened['modalOpen'] ?? false) !== true || ($opened['insideDialog'] ?? false) !== true && !str_starts_with($text($opened['tag'] ?? null), 'dialog')) {
            $fail('dialog-keyboard ' . $width, 'Enter did not open a modal with focus inside: ' . json_encode($opened));
        }
        if (in_array(false, $inside, true)) {
            $fail('dialog-keyboard ' . $width, 'focus left the modal: ' . json_encode($inside));
        }
        if (($closed['modalOpen'] ?? true) !== false || !str_contains($text($closed['description'] ?? null), 'dialog-trigger')) {
            $fail('dialog-keyboard ' . $width, 'Escape did not close and return focus: ' . json_encode($closed));
        }
        // Close control by keyboard.
        $tools->press('Enter');
        $tools->evaluate(Probes::focus('dialog[open] [data-gt-dialog-close]'));
        $tools->press('Enter');
        $afterClose = $asArray($tools->evaluate(Probes::active()));
        if (($afterClose['modalOpen'] ?? true) !== false || !str_contains($text($afterClose['description'] ?? null), 'dialog-trigger')) {
            $fail('dialog-close-control ' . $width, json_encode($afterClose) ?: '');
        }

        // Dropdown: Enter opens, Tab enters the panel, Escape closes and returns focus, outside click closes.
        $tools->evaluate(Probes::focus('.gt-ui-dropdown > summary'));
        $tools->press('Enter');
        $open = $tools->evaluate('document.querySelector(".gt-ui-dropdown").open');
        $tools->press('Tab');
        $inPanel = $tools->evaluate('document.activeElement.classList.contains("gt-ui-dropdown__link")');
        $tools->press('Escape');
        $afterEscape = $tools->evaluate('[document.querySelector(".gt-ui-dropdown").open, document.activeElement.tagName]');
        $tools->press('Enter');
        $tools->call('Input.dispatchMouseEvent', ['type' => 'mousePressed', 'x' => 5, 'y' => 5, 'button' => 'left', 'clickCount' => 1]);
        $tools->call('Input.dispatchMouseEvent', ['type' => 'mouseReleased', 'x' => 5, 'y' => 5, 'button' => 'left', 'clickCount' => 1]);
        $tools->settle();
        $afterOutside = $tools->evaluate('document.querySelector(".gt-ui-dropdown").open');
        $record('dropdown-keyboard ' . $width, [$open, $inPanel, $afterEscape, $afterOutside]);
        if ([$open, $inPanel, $afterEscape, $afterOutside] !== [true, true, [false, 'SUMMARY'], false]) {
            $fail('dropdown-keyboard ' . $width, json_encode([$open, $inPanel, $afterEscape, $afterOutside]) ?: '');
        }

        // Accordion: Enter toggles; exclusive group keeps one open.
        $tools->evaluate(Probes::focus('.gt-ui-accordion__item:nth-of-type(2) > summary'));
        $tools->press('Enter');
        $accordion = $tools->evaluate('Array.from(document.querySelectorAll(".gt-ui-accordion__item")).map((d) => d.open)');
        $record('accordion-keyboard ' . $width, $accordion);
        if ($accordion !== [false, true, false]) {
            $fail('accordion-keyboard ' . $width, json_encode($accordion) ?: '');
        }
        $problemsOf($tools, 'keyboard ' . $width);
    }

    // 4. Essential flows without JavaScript --------------------------------------------------------
    foreach ([1440, 390] as $width) {
        $emulate($tools, $width, 'light', false);
        $tools->navigate($baseUrl . '/');
        $m = $asArray($tools->evaluate(Probes::measure()));
        $nojs = ['enhanced' => $m['enhanced'] ?? null, 'hiddenPanels' => $m['hiddenPanels'] ?? null, 'panels' => $m['panels'] ?? null, 'overflow' => ($m['scrollWidth'] ?? 0) > ($m['viewport'] ?? 0)];
        if ($nojs !== ['enhanced' => 0, 'hiddenPanels' => 0, 'panels' => 3, 'overflow' => false]) {
            $fail('no-js catalogue ' . $width, json_encode($nojs) ?: '');
        }

        // Tabs fallback: Enter on a tab link moves to its (always visible) panel.
        $tools->evaluate(Probes::focus('.gt-ui-tabs__item:nth-of-type(3) .gt-ui-tabs__tab'));
        $tools->press('Enter');
        $tabHash = $tools->evaluate('(() => { const p = document.querySelector(location.hash); return [location.hash !== "", !!p && p.classList.contains("gt-ui-tabs__panel") && p.getBoundingClientRect().height > 0]; })()');
        if ($tabHash !== [true, true]) {
            $fail('no-js tabs ' . $width, json_encode($tabHash) ?: '');
        }

        // Accordion and dropdown are native disclosures.
        $tools->evaluate(Probes::focus('.gt-ui-accordion__item:nth-of-type(2) > summary'));
        $tools->press('Enter');
        $tools->evaluate(Probes::focus('.gt-ui-dropdown > summary'));
        $tools->press('Enter');
        $disclosures = $tools->evaluate('[document.querySelector(".gt-ui-accordion__item:nth-of-type(2)").open, document.querySelector(".gt-ui-dropdown").open, document.querySelector(".gt-ui-dropdown__link").getBoundingClientRect().height > 0]');
        if ($disclosures !== [true, true, true]) {
            $fail('no-js disclosures ' . $width, json_encode($disclosures) ?: '');
        }

        // Dialog fallback: the trigger opens it through :target and the close link closes it.
        $tools->evaluate(Probes::focus('[data-gt-dialog-open="confirmar-exclusao"]'));
        $tools->press('Enter');
        $dialogOpen = $tools->evaluate('(() => { const d = document.getElementById("confirmar-exclusao"); const r = d.getBoundingClientRect(); return [location.hash, getComputedStyle(d).display !== "none", r.left >= 0 && r.right <= innerWidth && r.height > 0]; })()');
        $tools->evaluate(Probes::focus('#confirmar-exclusao [data-gt-dialog-close]'));
        $tools->press('Enter');
        $dialogClosed = $tools->evaluate('getComputedStyle(document.getElementById("confirmar-exclusao")).display');
        $record('no-js dialog ' . $width, [$dialogOpen, $dialogClosed]);
        if ($dialogOpen !== ['#confirmar-exclusao', true, true] || $dialogClosed !== 'none') {
            $fail('no-js dialog ' . $width, json_encode([$dialogOpen, $dialogClosed]) ?: '');
        }

        // Pagination is plain links.
        $tools->evaluate(Probes::focus('.gt-ui-pagination a[rel="next"]'));
        $tools->call('Input.dispatchKeyEvent', ['type' => 'keyDown', 'key' => 'Enter', 'code' => 'Enter', 'windowsVirtualKeyCode' => 13, 'text' => "\r"]);
        $tools->call('Input.dispatchKeyEvent', ['type' => 'keyUp', 'key' => 'Enter', 'code' => 'Enter', 'windowsVirtualKeyCode' => 13]);
        $tools->waitFor('Page.loadEventFired');
        $page = $tools->evaluate('new URLSearchParams(location.search).get("pagina")');
        if ($page !== '5') {
            $fail('no-js pagination ' . $width, json_encode($page) ?: '');
        }

        // Form: submit empty (server-side errors), then fill by keyboard and submit again.
        $tools->navigate($baseUrl . '/form');
        $submit = static function (DevTools $tools): void {
            $tools->evaluate(Probes::focus('form button[type="submit"]'));
            $tools->call('Input.dispatchKeyEvent', ['type' => 'keyDown', 'key' => 'Enter', 'code' => 'Enter', 'windowsVirtualKeyCode' => 13, 'text' => "\r"]);
            $tools->call('Input.dispatchKeyEvent', ['type' => 'keyUp', 'key' => 'Enter', 'code' => 'Enter', 'windowsVirtualKeyCode' => 13]);
            $tools->waitFor('Page.loadEventFired');
            $tools->settle();
        };
        $submit($tools);
        $invalid = $tools->evaluate('[document.querySelectorAll("[aria-invalid=\"true\"]").length, !!document.querySelector("#resultado.gt-alert--danger"), document.querySelectorAll(".gt-ui-field-error").length]');
        $tools->evaluate(Probes::focus('input[name="nome"]'));
        $tools->type('Fulana de Teste');
        $tools->evaluate(Probes::focus('input[name="email"]'));
        $tools->type('fulana@example.com');
        $tools->evaluate(Probes::focus('input[name="plano"][value="profissional"]'));
        $tools->press(' ');
        $tools->evaluate(Probes::focus('input[name="aceite"]'));
        $tools->press(' ');
        $submit($tools);
        $valid = $tools->evaluate('[document.querySelectorAll("[aria-invalid=\"true\"]").length, !!document.querySelector("#resultado.gt-alert--success"), document.querySelector("input[name=nome]").value]');
        $record('no-js form ' . $width, ['invalid' => $invalid, 'valid' => $valid]);
        if ($invalid !== [5, true, 4]) {
            $fail('no-js form errors ' . $width, json_encode($invalid) ?: '');
        }
        if ($valid !== [0, true, 'Fulana de Teste']) {
            $fail('no-js form success ' . $width, json_encode($valid) ?: '');
        }
        $problemsOf($tools, 'no-js ' . $width);
    }

    // 5. Reduced motion and forced colours ---------------------------------------------------------
    $emulate($tools, 1440, 'light', true, [['name' => 'prefers-reduced-motion', 'value' => 'reduce']]);
    $tools->navigate($baseUrl . '/');
    $motion = $asArray($tools->evaluate(Probes::measure()));
    $record('reduced-motion', ['spinnerAnimation' => $motion['spinnerAnimation'] ?? null]);
    if (($motion['spinnerAnimation'] ?? '') !== 'none') {
        $fail('reduced-motion', 'spinner still animates: ' . json_encode($motion['spinnerAnimation'] ?? null));
    }
    $emulate($tools, 1440, 'light', true, [['name' => 'forced-colors', 'value' => 'active']]);
    $tools->navigate($baseUrl . '/');
    $forced = $asArray($tools->evaluate(Probes::measure()));
    $forcedRings = [];
    for ($i = 0; $i < 6; $i++) {
        $tools->press('Tab');
        $active = $asArray($tools->evaluate(Probes::active()));
        $forcedRings[] = [$active['key'] ?? null, $asArray($active['ring'] ?? null)['visible'] ?? false];
    }
    $forcedRing = ['visible' => !in_array(false, array_column($forcedRings, 1), true), 'stops' => $forcedRings];
    $record('forced-colors', ['overflow' => ($forced['scrollWidth'] ?? 0) > ($forced['viewport'] ?? 0), 'focusRing' => $forcedRing]);
    if (($forced['scrollWidth'] ?? 0) > ($forced['viewport'] ?? 0) || $forcedRing['visible'] !== true) {
        $fail('forced-colors', json_encode([$forced['scrollWidth'] ?? null, $forcedRing]) ?: '');
    }
    $problemsOf($tools, 'media features');
} catch (Throwable $failure) {
    $fail('browser-check', get_class($failure) . ': ' . $failure->getMessage());
} finally {
    if ($chrome instanceof Chrome) {
        $profile = $chrome->profile;
        try {
            $chrome->close();
        } catch (Throwable $failure) {
            $fail('browser-cleanup', get_class($failure) . ': ' . $failure->getMessage());
        }
        if (is_dir($profile)) {
            $fail('browser-cleanup', 'the temporary Chrome profile remains after close');
        }
    }
    proc_terminate($server);
    proc_close($server);
    $serverOutput = is_file($serverLog) ? file_get_contents($serverLog) : '';
    $serverErrors = PhpServerDiagnostics::errorTypes(is_string($serverOutput) ? $serverOutput : '');
    $record('php-server-diagnostics', ['errorTypes' => $serverErrors]);
    if ($serverErrors !== []) {
        $fail('php-server-diagnostics', implode(', ', $serverErrors));
    }
    if (is_file($serverLog)) {
        unlink($serverLog);
    }
}

$report['summary'] = ['failures' => count($failures), 'checkedAt' => gmdate('c')];
file_put_contents($output . '/report.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
printf("Browser: %s\n", is_string($report['browser'] ?? null) ? $report['browser'] : 'unavailable');
printf("Layout navigations: %d (8 widths x 2 colour schemes x 8 pages)\n", count($asArray($asArray($report['checks']['matrix'] ?? null)['rows'] ?? null)));
if ($failures !== []) {
    if (getenv('GITHUB_ACTIONS') === 'true') {
        // Annotations are readable through the public API even when job logs are not.
        foreach (array_slice($failures, 0, 40) as $failure) {
            echo '::error title=browser-check::' . strtr($failure, ['%' => '%25', "\r" => '%0D', "\n" => '%0A']) . "\n";
        }
    }
    fwrite(STDERR, count($failures) . " browser check failure(s):\n - " . implode("\n - ", array_slice($failures, 0, 60)) . "\n");
    exit(1);
}
echo "All browser checks passed. Report: " . $output . DIRECTORY_SEPARATOR . "report.json\n";

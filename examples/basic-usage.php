<?php

declare(strict_types=1);

// Renders a small page with gouveatech/ui and prints it. Synthetic data only.
// Run: php examples/basic-usage.php

use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Theme\TenantThemes;
use GouveaTech\Ui\Theme\ThemeMode;
use GouveaTech\Ui\Ui;
use GouveaTech\Ui\UiConfiguration;

// Works from a clone (./vendor) and from an installed copy (vendor/gouveatech/ui/examples).
require is_file(dirname(__DIR__) . '/vendor/autoload.php') ? dirname(__DIR__) . '/vendor/autoload.php' : dirname(__DIR__, 3) . '/autoload.php';

$ui = Ui::create(UiConfiguration::defaults()->withTenantThemes(TenantThemes::fromConfig([
    'exemplo' => ['light' => ['--gt-color-action-bg' => '#0b5d1e', '--gt-color-action-bg-hover' => '#084a17', '--gt-color-action-bg-active' => '#063812']],
])));

// One scope per page or request: it owns the generated ids, the theme and the tenant.
$page = $ui->scope(ThemeMode::Auto, 'exemplo');

$form = $page->render('form-grid', [], ['content' => TrustedHtml::join(
    $page->render('input', ['name' => 'nome', 'label' => 'Nome', 'required' => true, 'span' => 6]),
    $page->render('input', ['name' => 'email', 'label' => 'E-mail', 'type' => 'email', 'span' => 6, 'error' => 'Informe um e-mail válido.']),
    $page->render('button', ['label' => 'Salvar', 'type' => 'submit']),
)]);

$body = $page->render('container', ['tag' => 'main'], ['content' => TrustedHtml::join(
    $page->render('alert', ['tone' => 'info', 'message' => 'Texto <b>escapado</b> por padrão.']),
    $page->render('card', ['title' => 'Cadastro'], ['content' => $form]),
)]);

echo '<!DOCTYPE html><html lang="pt-BR"' . $page->rootAttributes()->render() . '><head><meta charset="utf-8">'
    . $page->colorSchemeMeta() . '<title>Exemplo</title></head><body>' . $body . '</body></html>' . PHP_EOL;

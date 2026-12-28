# GouveaTech UI

Server-rendered, accessible UI components and themes for PHP 8.1–8.5. The components are built on the
tokens and styles of the [GouveaTech Design System](https://github.com/gouveatech/design-system).

- **PHP first.** Components render HTML on the server. All essential flows work without JavaScript;
  three small ES modules (tabs, dialog, dropdown) add enhancement on top.
- **Safe by default.** Text is escaped and properties are typed and validated. Attributes come from an
  allowlist; URLs go through a scheme policy; ids are unique per render scope. Markup is inserted
  unescaped only when it is explicitly typed as `TrustedHtml`.
- **Strict CSP.** The markup contains no inline script, style or event handler, and the modules use
  no `eval`. It works under `script-src 'self'; style-src 'self'` without `'unsafe-inline'`.
- **One design system.** The CSS reads only semantic `--gt-*` tokens and reuses the design system's
  `gt-*` classes. Light, dark and automatic themes and tenant themes are the design system's own,
  including its validation and WCAG contrast audit.
- **No runtime dependencies besides `gouveatech/design-system`.** There is no React, Vue, Tailwind or
  Bootstrap, and Node is not needed.

Status: **v0.1.1**, the latest stable patch. Composer installation from Packagist depends on the package being registered there.

## Install

```bash
composer require gouveatech/ui:^0.2
```

## Usage

```php
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Theme\ThemeMode;
use GouveaTech\Ui\Ui;

$ui = Ui::create();                       // immutable, shareable across requests and tenants
$page = $ui->scope(ThemeMode::Auto);      // one per page/request: ids, theme, tenant

echo $page->render('card', ['title' => 'Pedido PED-0001'], [
    'content' => $page->render('badge', ['label' => 'Aprovado', 'tone' => 'success']),
    'footer' => $page->render('link', ['href' => '/pedidos/1', 'label' => 'Ver pedido']),
]);
```

The page itself needs the design-system foundation, the UI stylesheet and, optionally, the modules:

```html
<html lang="pt-BR"<?= $page->rootAttributes()->render() ?>>
<head>
  <?= $page->colorSchemeMeta() ?>
  <link rel="stylesheet" href="/css/gouveatech-design-system.css">  <!-- CssRenderer::foundation() or the DS dist file -->
  <link rel="stylesheet" href="/css/gouveatech-ui.css">             <!-- UiResources::stylesheetPath() -->
  <script type="module" src="/js/tabs.mjs"></script>                <!-- UiResources::modulePath('tabs') -->
  <script type="module" src="/js/dialog.mjs"></script>
  <script type="module" src="/js/dropdown.mjs"></script>
</head>
```

With `gouveatech/assets`, `Integration\Assets\UiAssets::catalog()` gives you hashed file names and
SRI. See [docs/INTEGRATION.md](docs/INTEGRATION.md).

## Components

`container`, `grid`, `stack`, `form-grid`, `card`, `button`, `link`, `badge`, `alert`, `label`,
`field-error`, `input`, `select`, `textarea`, `checkbox`, `radio`, `radio-group`, `navigation`,
`breadcrumb`, `tabs`, `accordion`, `dialog`, `dropdown`, `pagination`, `empty-state` and
`loading-state`. Properties, slots and states are in [docs/COMPONENTS.md](docs/COMPONENTS.md).

Out of scope in 0.1.0: Form Builder, DataGrid, live UI, admin panels, CMS and visual editors.

## Themes and tenants

```php
use GouveaTech\Ui\Theme\TenantThemes;
use GouveaTech\Ui\UiConfiguration;

$ui = Ui::create(UiConfiguration::defaults()->withTenantThemes(TenantThemes::fromConfig([
    'aurora' => ['light' => ['--gt-color-action-bg' => '#0b5d1e'], 'dark' => ['--gt-color-action-bg' => '#7fd69a']],
])));
$page = $ui->scope(ThemeMode::Dark, 'aurora');
$css = $ui->configuration()->tenantThemes->stylesheet('aurora')->css; // serve as an external file
```

See [docs/THEMES.md](docs/THEMES.md).

## Documentation

- [docs/COMPONENTS.md](docs/COMPONENTS.md): components, properties, slots and states
- [docs/THEMES.md](docs/THEMES.md): light, dark and automatic themes, tenant themes
- [docs/ACCESSIBILITY.md](docs/ACCESSIBILITY.md): what is verified and what is not
- [docs/INTEGRATION.md](docs/INTEGRATION.md): MVC, Assets, Core, Multitenant and CSP
- [ARCHITECTURE.md](ARCHITECTURE.md), [SECURITY.md](SECURITY.md), [THREAT-MODEL.md](THREAT-MODEL.md), [CHANGELOG.md](CHANGELOG.md)

## Demo catalogue

```bash
composer install
php -S 127.0.0.1:8080 examples/catalog/router.php
```

The catalogue uses synthetic data only and is served with a strict CSP header.
`composer browser` checks it in headless Chrome.

## Quality gates

`composer check` runs metadata validation, lint, PHPUnit, PHPStan at the maximum level without a
baseline, and `composer audit`. `composer browser` runs the real-browser homologation and
`composer consumer` installs the archived package in a clean Composer project. CI runs PHP 8.1–8.5
on Ubuntu and Windows.

## License

Starting with `v0.2.0`, this package is source-available under the MIT License, Commons Clause 1.0 and
GouveaTech Commercial Integration and Attribution Addendum 1.0. It permits free use, modification and
integration into commercial software and SaaS, and restricts selling or hosting the package itself or a
substantially equivalent derivative. The published `v0.1.0` and `v0.1.1` releases remain under their original MIT terms. This is not an
OSI-approved open source license. See [LICENSE](LICENSE).

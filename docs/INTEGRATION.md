# Integration

The core library depends only on `gouveatech/design-system`. The integrations below are optional:
each one needs the named package, which is listed under `suggest`.

## Strict Content-Security-Policy

The components and modules work under this policy (the one the catalogue sends):

```
default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'
```

- Serve the design-system foundation, `gouveatech-ui.css`, the tenant stylesheets and the modules as
  external files. Do not inline them.
- Load the modules with `<script type="module" src>`. They import nothing and use no `eval`, no
  `new Function` and no inline styles or handlers.
- An import map, if you use one, is inline and therefore needs a nonce (gouveatech/assets'
  `importMap($nonce)`). The UI modules do not need one.

## gouveatech/mvc

```php
use GouveaTech\Ui\Integration\Mvc\MvcComponents;

$components = MvcComponents::map($ui, fn (): RenderScope => $container->get(RenderScope::class)); // 'ui.button', ...
$configuration = new MvcConfiguration($viewDirectories, components: $components);
```

In a template: `<?= $context->component('ui.card', ['title' => $title], ['content' => $markup]) ?>`.

The MVC contract is unchanged. MVC declares slots to be trusted template markup, so the adapter passes
them on as `TrustedHtml`; escape data in the template (`$context->text()`) before you put it in a slot.
Properties are still validated by the UI schemas.

The scope closure must return the current request's scope. With gouveatech/core that is the `SCOPED`
service below. Never return one scope shared by every request of a long-running worker: its ids would
accumulate until the scope's id budget is exhausted.

## gouveatech/assets

```php
use GouveaTech\Ui\Integration\Assets\UiAssets;

$build = (new AssetCompiler(UiAssets::sourceRoot()))->compile(UiAssets::catalog());
(new AssetPublisher($publicDir . '/ui'))->publish($build);
$html = new HtmlAssetRenderer(new AssetUrlResolver(AssetManifest::load($publicDir . '/ui/asset-manifest.json', false), '/ui'));
echo $html->stylesheet('gouveatech-ui/ui.css');
echo $html->moduleScript('gouveatech-ui/tabs.mjs');
```

`AssetCompiler` reads a single source root, so compile the UI catalogue on its own. Publish it to its
own directory, or under a different manifest name, next to the application's own assets.

## gouveatech/core

```php
$providers[] = new UiServiceProvider($configuration);  // optional config: ui.theme, ui.id_prefix
```

The provider registers `Ui::class` once (it is immutable) and `RenderScope::class` as `SCOPED`: one
scope per HTTP request, job or command. To bind the tenant or theme resolved for the work unit, pass a
factory: `new UiServiceProvider($cfg, fn (Container $c, Ui $ui) => $ui->scope(null, $tenantKey))`.

## gouveatech/multitenant

```php
$key = TenantThemeKey::for($tenantId);              // configure TenantThemes with this key
$page = (new TenantThemeResolver($ui))->scopeFor($tenantId);
```

`TenantThemeResolver` performs no tenant resolution itself. Pass it the `TenantId` that gouveatech/
multitenant already resolved and authorised.

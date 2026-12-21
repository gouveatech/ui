# Themes

gouveatech/ui does not define themes of its own. It applies the GouveaTech Design System's themes and
tenant themes.

## Light, dark and automatic

| `ThemeMode` | Root attribute | Effect |
|---|---|---|
| `Auto` (default) | none | The design system follows `prefers-color-scheme`. |
| `Light` | `data-gt-theme="light"` | Pins the light theme. |
| `Dark` | `data-gt-theme="dark"` | Pins the dark theme. |

```php
$page = $ui->scope(ThemeMode::Dark);
echo '<html lang="pt-BR"' . $page->rootAttributes()->render() . '>';
echo $page->colorSchemeMeta(); // <meta name="color-scheme" content="dark">
```

Persisting a user's choice (a cookie or a profile setting) is up to the application: pass the chosen
mode to `scope()`.

## Tenant themes

```php
$themes = TenantThemes::fromConfig([
    'aurora' => [
        'shared' => ['--gt-radius-md' => '0.25rem'],
        'light'  => ['--gt-color-action-bg' => '#0b5d1e'],
        'dark'   => ['--gt-color-action-bg' => '#7fd69a'],
    ],
]);
$ui = Ui::create(UiConfiguration::defaults()->withTenantThemes($themes));
$page = $ui->scope(null, 'aurora');                 // data-gt-tenant="aurora"
$stylesheet = $themes->stylesheet('aurora');        // DesignSystem\Stylesheet
echo $stylesheet->linkTag('/tenant/aurora.css');    // with SRI; serve $stylesheet->css at that URL
```

Validation is the design system's `TenantTheme::create()`. The UI does not add a second validator.
It only checks the shape (the `shared`, `light` and `dark` sections, string values, at most 64
overrides per section and 256 bytes per value).

- Tenant ids are 1–32 characters of `a-z`, `0-9` and inner hyphens.
- Only `--gt-color-*`, `--gt-font-family-*` and `--gt-radius-*` may be overridden. Spacing, z-index,
  primitives and unknown names are refused.
- Values are canonicalised. CSS break-outs (`;`, `}`, `</style>`), `url()`, `expression()`,
  `@import` and control characters are refused.
- Both the light and the dark theme must pass the WCAG contrast audit, or the tenant is refused.
- Tenant CSS is scoped to `[data-gt-tenant="<id>"]`, so one tenant cannot style another tenant or the
  base theme.

Any refusal throws `InvalidThemeException`, chained to the design system's exception. The
`ThemeSecurityTest` suite covers 20 malicious or inaccessible configurations.

Put `data-gt-theme` and `data-gt-tenant` on the **same element**. `rootAttributes()` and `themed()`
do this. The design system's tenant rules for a pinned mode match only that combination.

## Isolation

`Ui`, `UiConfiguration`, `TenantThemes` and every component are immutable or stateless, and can be
shared by every tenant and request. Per-page state lives only in `RenderScope`. Open one per page or
work unit; nothing carries over from one scope to the next (`ScopeIsolationTest`).

When fragments from several scopes share a document, as on the catalogue's `/tenants` page, give each
scope a distinct `idPrefix`.

## Multitenant

`Integration\Multitenant\TenantThemeKey::for(TenantId)` derives the theme id as `t` followed by 31 hex
digits of the SHA-256 of the canonical tenant value. Integer 7 and text "7" therefore get different
keys, and tenant text is never copied into CSS.

`TenantThemeResolver::scopeFor($tenantId)` opens a scope with the tenant's theme. A tenant without a
registered theme falls back to the base theme, unless `requireTheme: true` is passed.

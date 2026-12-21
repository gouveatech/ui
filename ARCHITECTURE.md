# Architecture

```
Ui (immutable)  ──scope()──▶  RenderScope (one per page / work unit)
  └ UiConfiguration (immutable)        ├ generated and claimed ids (bounded budget)
      ├ ComponentRegistry              ├ ThemeMode + tenant id → root attributes
      ├ TenantThemes ─▶ DesignSystem\TenantTheme / CssRenderer::tenant
      └ limits (depth, ids)            └ render(name, props, slots) ─▶ TrustedHtml
```

## Rendering pipeline

`RenderScope::render()`:

1. looks the component up by explicit name (never from request data);
2. validates the properties against the component's `ComponentSchema` (`Props::validate`: typed, no
   coercion, unknown keys refused, items validated recursively, URLs checked by `UrlPolicy`, user
   attributes checked by `Attributes::fromUser`);
3. validates the slots (declared names only; a string is escaped, `TrustedHtml` is kept);
4. claims every explicit id in the scope;
5. calls the stateless component inside a bounded depth counter.

Components build markup only through `Element::render()` and `Attributes`. These escape every value
and refuse event handlers, `style`, `srcdoc`, raw-text tags (`script`, `style`, `iframe` and so on) and
unsafe URLs, even when the component itself asks for them. A component that composes another one calls
`$scope->render()`, so the same rules apply at every level.

## Layers

| Layer | Files | Depends on |
|---|---|---|
| HTML primitives | `src/Html` | nothing |
| Component contract | `src/Component` | HTML primitives |
| Components | `src/Components` | contract |
| Render scope and entry point | `src/Render`, `src/Ui.php`, `src/UiConfiguration.php`, `src/ComponentRegistry.php` | components |
| Themes and resources | `src/Theme`, `src/UiResources.php` | gouveatech/design-system |
| Integrations | `src/Integration/*` | the optional package each one names |

## Styling

`resources/css/gouveatech-ui.css` declares `@layer gt-base, gt-components, gt-ui;` and puts all of
its rules in `gt-ui`, after the design system's layers.

- It reuses the design system classes (`gt-button`, `gt-card`, `gt-field`, `gt-input`, `gt-alert`,
  `gt-container`, `gt-grid`, `gt-stack`, `gt-cluster`, `gt-nav`).
- It adds `gt-ui-*` classes only for what the design system lacks.
- It reads only registered semantic tokens: no primitives and no hard-coded colours, as
  `StaticCspAndTokensTest` enforces.
- It declares no `--gt-*` token of its own; the local helpers are `--gt-ui-*`.

## JavaScript

Three independent ES modules progressively enhance markup that already works:

- `tabs.mjs`: ARIA tabs;
- `dialog.mjs`: a native modal;
- `dropdown.mjs`: Escape, outside click, and one open at a time.

They find their targets through `data-gt-*` attributes, which application code cannot set. They mark
what they enhanced with `data-gt-enhanced`. They only toggle attributes and properties.

## Deliberately absent

The 0.1.0 scope excludes a form builder, data grid, live UI, admin panels, CMS and visual editor. It
also excludes client-side rendering, an HTML sanitizer (see SECURITY.md) and any global or static
mutable state.

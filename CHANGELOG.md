# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

## [0.2.0] - 2026-12-28

- The license is now source-available under MIT + Commons Clause 1.0 + GouveaTech Commercial Integration and
  Attribution Addendum 1.0. The published `v0.1.0` and `v0.1.1` releases remain under their original MIT terms.
- Composer requirements now accept the source-available releases of: `gouveatech/design-system` ^0.1.0 || ^0.2.0.
- PHP code, APIs and behavior are unchanged.

## [0.1.1] - 2026-12-21

### Fixed

- The distributed catalogue router now locates the consumer's Composer autoloader when run from `vendor/gouveatech/ui`.

## [0.1.0] - 2026-12-21

### Added

- Component engine:
  - typed and validated properties, with no coercion;
  - named slots;
  - escaping by default, with an explicit `TrustedHtml` type for trusted markup;
  - an attribute allowlist that refuses `on*`, `style`, reserved `data-gt-*` and component-controlled attributes;
  - a URL scheme policy accepting relative URLs, `http`, `https`, `mailto` and `tel`;
  - ids unique per render scope;
  - bounded composition depth;
  - an immutable configuration and registry.
- 26 components:
  - layout: container, grid, stack, form-grid;
  - content and actions: card, button, link, badge, alert, empty-state, loading-state;
  - forms: label, field-error, input, select, textarea, checkbox, radio, radio-group;
  - navigation and disclosure: navigation, breadcrumb, tabs, accordion, dialog, dropdown, pagination.
- Themes:
  - light, dark and automatic modes through the design system's `data-gt-theme`;
  - tenant themes validated by the design system's `TenantTheme`, including its contrast audit, and scoped to `[data-gt-tenant]`.
- `resources/css/gouveatech-ui.css`, in the `gt-ui` cascade layer:
  - reads only semantic design-system tokens;
  - a 12-column form grid;
  - container queries;
  - forced-colours and reduced-motion support.
- Progressive enhancement modules `tabs.mjs`, `dialog.mjs` and `dropdown.mjs`: CSP-safe, with no `eval` and no inline styles.
- Pagination renders work proportional to the visible page window, even when the total page count is large.
- Unselected pagination links use the stronger design-system border token for visible boundaries.
- Optional integrations:
  - gouveatech/mvc: a component adapter;
  - gouveatech/assets: a catalog;
  - gouveatech/core: a service provider with a scoped render scope;
  - gouveatech/multitenant: tenant theme keys and a resolver.
- A demo catalogue with synthetic data, and a real-browser homologation driven over the Chrome DevTools Protocol from PHP.

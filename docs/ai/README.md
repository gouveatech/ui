# Notes for AI agents working on gouveatech/ui

- Never add a component that writes HTML by string concatenation. Use `Element::render()` and
  `Attributes`. Keep components stateless; per-render state belongs in `RenderScope`.
- New properties must be declared in the schema with `Prop::*`. Never read `$properties` directly.
  Run `php scripts/component-docs.php` afterwards: CI checks `docs/COMPONENTS.md` with `--check`.
- CSS: use semantic `--gt-*` tokens and design-system classes. Never use primitives or hard-coded
  colours (a test enforces this). Local variables are `--gt-ui-*`.
- JavaScript: progressive enhancement only. The markup must keep working with scripts disabled. Do
  not use `eval`, `innerHTML`, inline styles or imports between modules.
- Do not create a second token validator: tenant themes go through `DesignSystem\TenantTheme`.
- Do not change the published contracts of gouveatech/mvc, design-system, assets, core or multitenant.
- Gates: `composer check`, `composer browser` (needs Chrome; set `GT_CHROME` if it is not found) and
  `composer consumer` (after a commit).
- Do not claim WCAG conformance beyond what docs/ACCESSIBILITY.md lists as verified.

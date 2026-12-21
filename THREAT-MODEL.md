# Threat model

**Assets:** the integrity of rendered pages (no script execution or style injection), tenant visual
isolation, and the confidentiality of one request's state from another.

**Trust boundaries:**

- Component properties are untrusted data, which may contain user input.
- Slot strings are untrusted.
- `TrustedHtml` is trusted by explicit declaration of the application.
- Tenant theme configuration is semi-trusted: it comes from tenant administrators.
- Request data never selects component classes.

| # | Threat | Mitigation | Evidence |
|---|---|---|---|
| T1 | XSS through text in content or attributes | Escaping of all string properties and slots; typed props refuse arrays and objects; quoted attributes only | `XssTest`: 8 payloads × every text prop/slot of 26 components, DOM-checked |
| T2 | `javascript:`, `data:` or obfuscated URLs | `UrlPolicy` scheme allowlist checked before decoding; whitespace, control, invisible and percent tricks refused | `UrlPolicyTest` (37 hostile URLs) |
| T3 | Event-handler or `style` injection through attributes | `Attributes` refuses `on*`, `style` and `srcdoc` for every caller; user attributes go through an allowlist; component-controlled attributes cannot be overridden | `AttributesTest` |
| T4 | CSS injection through tenant themes | Design system validation (allowed token families, canonical values, no `;`, `}`, `url()`, `expression()` or `@import`), tenant id pattern, scoping under `[data-gt-tenant]`, contrast audit | `ThemeSecurityTest` (20 malicious configurations) |
| T5 | One tenant styling another | Tenant CSS contains only `[data-gt-tenant="id"]` selectors; scopes carry only their own tenant | `ThemeSecurityTest`; browser `/tenants` page checks three distinct computed colours |
| T6 | Residual state between requests, tenants or workers | Immutable `Ui` and configuration, stateless components, per-scope ids; Core integration registers the scope as `SCOPED` | `ScopeIsolationTest`, `CoreAndMultitenantIntegrationTest`, `MvcIntegrationTest` |
| T7 | Duplicate ids breaking label, aria or fragment targets | Per-scope id registry; explicit duplicates throw | `TrustedHtmlAndIdsTest` |
| T8 | Misuse of trusted HTML | Explicit `fromTrustedSource()` name; documentation stating it is not a sanitizer | `TrustedHtmlAndIdsTest`, SECURITY.md |
| T9 | Resource exhaustion through composition | Maximum depth (default 32), id budget per scope (default 100 000), length limits on properties and themes | `ScopeIsolationTest` |
| T10 | Hijacking the JavaScript enhancement | `data-gt-*` is reserved; modules never inject HTML or use `eval` | `AttributesTest`, `StaticCspAndTokensTest` |
| T11 | CSP bypass needing `'unsafe-inline'` | No inline code in markup; external modules; the browser check runs under a strict policy with a positive control | `scripts/browser-check.php` |

**Residual risks:**

- The application may pass unsanitized HTML to `fromTrustedSource()`, or put unescaped data into an
  MVC slot.
- The no-JavaScript dialog fallback is not modal.
- Tenant colours are audited for the design system's token pairs only.

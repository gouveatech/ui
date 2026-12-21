# Security policy

## Reporting

Report vulnerabilities privately through GitHub's "Report a vulnerability"
(https://github.com/gouveatech/ui/security/advisories/new). Do not open a public issue.

## Supported versions

| Version | Supported |
|---|---|
| 0.1.x | yes (once released) |

## Guarantees

- **Escaping by default.** Every string property and string slot is HTML-escaped (`ENT_QUOTES |
  ENT_SUBSTITUTE | ENT_HTML5`, UTF-8). Invalid UTF-8 and control characters in properties are refused.
- **Attributes.** Event handlers (`on*`), `style`, `srcdoc`, `srcset`, `nonce`, `autofocus`,
  `popovertarget` and similar attributes are never rendered. Application-supplied attributes are
  limited to an allowlist. `data-gt-*` is reserved, so application code cannot hijack the JavaScript
  enhancement or tenant scoping.
- **URLs.** `href` and `action` values must be relative or use `http`, `https`, `mailto` or `tel`.
  `javascript:`, `data:`, `vbscript:`, `file:` and `blob:` are refused, along with protocol-relative
  `//host`, credentials, control characters, whitespace, backslashes, invisible Unicode, malformed or
  control percent-escapes, and a colon or `&` in the first path segment.
- **Ids.** Ids are validated and unique per render scope; a duplicate explicit id is an error.
- **Themes.** Tenant themes are validated and contrast-audited by the design system and scoped to
  their own `[data-gt-tenant]`.
- **Isolation.** There is no static or global mutable state: configuration is immutable and
  per-render state lives in a `RenderScope`.
- **CSP.** No inline script, style or handler is emitted, and the modules use no `eval`, `Function`,
  `innerHTML` or inline styles.

## Escaping is not sanitization

`TrustedHtml::fromTrustedSource()` declares markup trusted **without inspecting it**. Use it only for
markup your application produced: templates, constants, or the output of other components. Never use
it for user input, rich text from a database, or third-party HTML. If you must display user-authored
HTML, sanitize it first with a dedicated, maintained HTML sanitizer. gouveatech/ui does not ship one.

MVC slots are trusted by MVC's published contract, so the MVC adapter passes them through as
`TrustedHtml`. Escape data inside templates before you place it in a slot.

## Out of scope

The library does not protect against:

- CSRF on the application's forms;
- authentication and authorisation;
- the application's own page markup outside components;
- the CSP header itself (see docs/INTEGRATION.md for a policy);
- resolving the right tenant for a request (gouveatech/multitenant).

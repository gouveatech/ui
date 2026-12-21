# Accessibility

The target is WCAG 2.2 level AA. **This package does not claim full WCAG conformance.** Conformance
is a property of a whole page or application, and the evidence below does not cover everything a
conformance claim needs. Everything listed here as verified is automated and runs in CI; there has
been no manual audit and no testing with assistive technology.

## What the components do

- Native semantics first: `<button>`, `<a href>`, `<label for>`, `<fieldset>/<legend>`,
  `<details>/<summary>`, `<dialog>` and `<nav>`. No `div` or `span` acts as a button. ARIA is used only
  where HTML has no equivalent: `aria-current`, `aria-describedby`, `aria-invalid`, the tabs pattern
  added by the module, and `role=status` or `role=alert` on request.
- Every form control has a visible associated label. `hideLabel` keeps it for assistive technology.
- Hints and errors are referenced by `aria-describedby`. An error sets `aria-invalid="true"`, carries
  a text prefix (default "Error:") and an icon, so colour is never the only cue. The required mark is
  `aria-hidden`; the native `required` attribute is what gets announced.
- Focus is visible through the design system's `:focus-visible` ring, with a 3px width and an offset.
  Under forced colours it uses `Highlight`.
- Touch targets are at least `--gt-touch-target` (2.75rem) for buttons, links in navigation and
  pagination, summaries, checkboxes and radios.
- No component sets a positive `tabindex` or `autofocus`.
- The spinner is decorative and stops under `prefers-reduced-motion`.

## Verified automatically

| Check | Where |
|---|---|
| Labels and `for`/`aria-*` references resolve; fieldsets have legends; landmarks are labelled; no positive tabindex; native controls only | `tests/Components/AccessibilityStructureTest.php` |
| Rendered text contrast (4.5:1, or 3:1 for large text) and visible component boundary contrast (3:1) for text inputs, buttons, checkboxes, radios, pagination links and the selected tab, computed from rendered colours with alpha compositing, on 8 pages × 8 widths × light and dark | `scripts/browser-check.php` |
| Every tab stop reachable with the real Tab key, the skip link first, and every focused element with a visible ring of at least 2px and 3:1 contrast, at 1440px and 390px | `scripts/browser-check.php` |
| Tabs (arrow keys, Home and End), dialog (Enter opens a modal with focus inside, focus never reaches the page behind, Escape and the close control return focus), dropdown (Escape, outside click), accordion (Enter, exclusive): all with real key events | `scripts/browser-check.php` |
| Every flow works without JavaScript: tabs, accordion, dropdown, dialog through `:target`, pagination, form submission with server-side errors and success | `scripts/browser-check.php` |
| No horizontal overflow at 1920, 1440, 1366, 1280, 1024, 768, 390 and 320 CSS pixels | `scripts/browser-check.php` |
| WCAG 1.4.12 line, paragraph, letter and word spacing overrides under the strict same-origin stylesheet policy; 320 CSS pixels is a reflow proxy for a 1280 CSS-pixel viewport at 400% zoom | `scripts/browser-check.php` |
| Reduced motion and forced colours | `scripts/browser-check.php` |

## Not verified, and known limitations

- No testing with screen readers (NVDA, JAWS, VoiceOver, TalkBack), and no manual expert audit.
- Chrome (headless) runs the automated matrix. Firefox produced one headless visual smoke capture at its default 1366×768 viewport during this audit; keyboard, CSP, console and responsive checks were not automated there. Safari is not tested.
- A real browser zoom control at 400% is not automated; the 320 CSS-pixel viewport check is a reflow proxy and does not prove every browser zoom behaviour.
- Without JavaScript the dialog is a non-modal `:target` fallback: the page behind is not inert.
- With JavaScript, the native modal `<dialog>` lets Tab leave for the browser's own controls instead
  of wrapping inside the dialog. This is the platform's behaviour, and the page behind stays inert.
- Exclusive accordions rely on the `name` attribute of `<details>`. Browsers without it allow several
  items open.
- The application is responsible for page-level criteria: page titles, heading order across
  components, language, error summaries, timing, and the content it passes in (including text
  alternatives and the contrast of tenant colours beyond the audited token pairs).

# Components

Every component is rendered on the server through a render scope:

```php
$page = Ui::create()->scope();
echo $page->render('button', ['label' => 'Salvar', 'type' => 'submit']);
```

General rules, valid for every component:

- **Properties are typed and never coerced.** An unknown property, a missing required one, a wrong
  type, an out-of-range integer, invalid UTF-8 or a control character throws
  `InvalidPropertyException`. URL properties go through `UrlPolicy`, which accepts relative URLs and
  `http`, `https`, `mailto` and `tel`; anything else throws `UnsafeUrlException`.
- **Text is escaped.** String properties and string slot values are escaped. A slot or `content`
  value becomes markup only when it is a `TrustedHtml` instance. That instance is usually the output of
  another component, or markup the application wrote and explicitly declared with
  `TrustedHtml::fromTrustedSource()`.
- **`attributes`.** Every component except `field-error` accepts an `attributes` property for extra
  presentational attributes. The allowed attributes are `class`, `title`, `lang`, `dir`, `translate`,
  `hidden`, `data-*` (but not `data-gt-*`) and a list of `aria-*` properties. Event handlers,
  `style`, ids, roles, `tabindex`, URLs and any attribute the component controls are refused.
  Duplicated `class`, `aria-describedby` and `aria-labelledby` values are merged.
- **Ids.** Ids are generated per scope as `<prefix>-<hint>-<n>`. An explicit `id` is claimed in the
  scope, and a second use of the same id throws `DuplicateIdException`.
- **No inline code.** No component emits inline `<script>`, `<style>`, `style=` or `on*=`.

## Layout

| Component | Markup | Notes |
|---|---|---|
| `container` | `.gt-container` (design system) | `size` limits the width to a design-system container token. |
| `grid` | `.gt-grid` (auto) or `.gt-ui-grid--cols-N` | Fixed column counts collapse without media queries and never overflow. |
| `stack` | `.gt-stack` (vertical) or `.gt-cluster` (horizontal, wraps) | `tag="ul"` resets list styles. |
| `form-grid` | `.gt-ui-form-grid` | 12 columns. Fields choose a `span` from 1 to 12. In containers narrower than 48rem, spans of 5 or less become 6; below 30rem every field takes the full row. It is a layout only, not a form builder. |

## Content and actions

| Component | States | Accessibility |
|---|---|---|
| `card` | `elevated` | An `article` or `section` is labelled by its title heading (`headingLevel`). |
| `button` | primary or secondary, `disabled`, `loading`, `fullWidth`; hover, focus and active come from the design system | Native `<button type>`. `loading` disables the button natively (it cannot submit without JavaScript), adds a decorative spinner and visually hidden text. |
| `link` | text, button or button-secondary, `current`, `external` | `aria-current="page"`. `external` adds `target=_blank`, `rel="noopener noreferrer"` and a "(opens in a new tab)" text you can translate. |
| `badge` | neutral, info, success, warning, danger | Uses the design system's audited status colour pairs and a border. Do not rely on the colour alone: the label is the information. |
| `alert` | four tones; `live` off, polite or assertive | The tone is also stated as text (`toneLabel`, visually hidden). `live` maps to `role=status` or `role=alert`; keep it `off` for messages rendered with the page. |
| `empty-state` | — | A `section` labelled by its heading. |
| `loading-state` | inline or block | `role=status`. The spinner stops under `prefers-reduced-motion`. |

## Forms

`input`, `select`, `textarea`, `checkbox` and `radio-group` share these properties: `name`*, `label`*,
`hint`, `error`, `required`, `disabled`, `hideLabel`, `span` and `id`.

- The label is a `<label for>` bound to the control.
- The hint and the error are referenced by `aria-describedby`. An error sets `aria-invalid="true"`.
- The required mark is `aria-hidden`; the native `required` attribute is what assistive technology
  announces.
- `radio-group` is a `<fieldset>` named by its `<legend>`.
- `label` and `field-error` are also available on their own, for custom controls.

Validation is the application's job: the components render the state they are given. The catalogue
form (`/form`) shows server-side validation that works without JavaScript.

## Navigation and disclosure

| Component | Without JavaScript | With the module |
|---|---|---|
| `navigation` | Labelled `<nav>` with a list of links and `aria-current`. | — |
| `breadcrumb` | `<nav>` with an `<ol>`. The last entry has `aria-current="page"`; the separators are CSS-generated and hidden from assistive technology. | — |
| `pagination` | Links built from `hrefPattern` (it must contain `{page}`), with `rel=prev/next`, `aria-current` and an ellipsis around the current window. | — |
| `tabs` | A list of in-page links followed by every panel, each labelled by its link. All content stays reachable. | `tabs.mjs` applies the WAI-ARIA tabs pattern: tablist, tab and tabpanel roles, a roving tabindex, ←/→/Home/End and automatic activation. |
| `accordion` | Native `<details>/<summary>`. `exclusive` shares a `name` so that one item is open at a time. | — |
| `dropdown` | Native `<details>` disclosure of links. ARIA menu roles are deliberately not used. | `dropdown.mjs`: Escape closes and returns focus, an outside click or leaving focus closes, one is open at a time. |
| `dialog` | The trigger links to `#id` and the dialog opens through `:target`, in a non-modal fallback. The close link returns to the trigger. The server can render it open with `open`. | `dialog.mjs` calls `showModal()`: the page behind is inert, focus moves inside, Escape, the close link or a backdrop click closes, and focus returns to the trigger. |

## Reference

<!-- generated by scripts/component-docs.php: do not edit by hand -->

### `container`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `size` | `sm` \| `md` \| `lg` \| `xl` \| `2xl` | `'xl'` |
| `tag` | `div` \| `main` \| `section` \| `header` \| `footer` \| `article` \| `aside` | `'div'` |
| `attributes` | attributes |  |

Slots: `content`.

### `grid`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `columns` | `auto` \| `2` \| `3` \| `4` | `'auto'` |
| `gap` | `sm` \| `md` \| `lg` | `'md'` |
| `tag` | `div` \| `section` | `'div'` |
| `attributes` | attributes |  |

Slots: `content`.

### `stack`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `direction` | `vertical` \| `horizontal` | `'vertical'` |
| `gap` | `sm` \| `md` \| `lg` | `'md'` |
| `justify` | `start` \| `center` \| `end` \| `between` | `'start'` |
| `tag` | `div` \| `section` \| `ul` \| `ol` | `'div'` |
| `attributes` | attributes |  |

Slots: `content`.

### `card`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `title` | string (≤ 500 bytes) |  |
| `headingLevel` | int 2–6 | `3` |
| `elevated` | bool | `false` |
| `tag` | `article` \| `section` \| `div` | `'article'` |
| `attributes` | attributes |  |

Slots: `media`, `content`, `footer`.

### `button`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `label` * | string (≤ 500 bytes) |  |
| `type` | `button` \| `submit` \| `reset` | `'button'` |
| `variant` | `primary` \| `secondary` | `'primary'` |
| `name` | string (≤ 256 bytes) |  |
| `value` | string (≤ 1000 bytes) |  |
| `disabled` | bool | `false` |
| `loading` | bool | `false` |
| `loadingLabel` | string (≤ 200 bytes) | `'Loading'` |
| `fullWidth` | bool | `false` |
| `attributes` | attributes |  |

Slots: `before`, `after`.

### `link`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `href` * | url |  |
| `label` * | string (≤ 500 bytes) |  |
| `variant` | `text` \| `button` \| `button-secondary` | `'text'` |
| `current` | bool | `false` |
| `external` | bool | `false` |
| `newTabLabel` | string (≤ 200 bytes) | `'opens in a new tab'` |
| `attributes` | attributes |  |

Slots: `before`, `after`.

### `badge`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `label` * | string (≤ 200 bytes) |  |
| `tone` | `neutral` \| `info` \| `success` \| `warning` \| `danger` | `'neutral'` |
| `attributes` | attributes |  |

Slots: none.

### `alert`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `tone` | `info` \| `success` \| `warning` \| `danger` | `'info'` |
| `title` | string (≤ 500 bytes) |  |
| `message` | string (≤ 5000 bytes) |  |
| `toneLabel` | string (≤ 100 bytes) |  |
| `live` | `off` \| `polite` \| `assertive` | `'off'` |
| `attributes` | attributes |  |

Slots: `content`, `actions`.

### `label`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `for` * | string (≤ 128 bytes) |  |
| `text` * | string (≤ 500 bytes) |  |
| `required` | bool | `false` |
| `requiredMark` | string (≤ 10 bytes) | `'*'` |
| `optional` | bool | `false` |
| `optionalLabel` | string (≤ 100 bytes) | `'(optional)'` |
| `visuallyHidden` | bool | `false` |
| `attributes` | attributes |  |

Slots: none.

### `field-error`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `message` * | string (≤ 1000 bytes) |  |
| `prefix` | string (≤ 100 bytes) | `'Error:'` |

Slots: none.

### `input`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `name` * | string (≤ 256 bytes) |  |
| `label` * | string (≤ 500 bytes) |  |
| `hideLabel` | bool | `false` |
| `hint` | string (≤ 1000 bytes) |  |
| `error` | string (≤ 1000 bytes) |  |
| `errorPrefix` | string (≤ 100 bytes) | `'Error:'` |
| `required` | bool | `false` |
| `disabled` | bool | `false` |
| `requiredMark` | string (≤ 10 bytes) | `'*'` |
| `span` | int 1–12 | `12` |
| `type` | `text` \| `email` \| `password` \| `search` \| `tel` \| `url` \| `number` \| `date` \| `time` \| `datetime-local` \| `month` \| `week` | `'text'` |
| `value` | string (≤ 10000 bytes) |  |
| `placeholder` | string (≤ 500 bytes) |  |
| `readonly` | bool | `false` |
| `autocomplete` | string (≤ 250 bytes) |  |
| `inputmode` | `none` \| `text` \| `decimal` \| `numeric` \| `tel` \| `search` \| `email` \| `url` |  |
| `min` | string (≤ 64 bytes) |  |
| `max` | string (≤ 64 bytes) |  |
| `step` | string (≤ 64 bytes) |  |
| `minlength` | int 0–1000000 |  |
| `maxlength` | int 0–1000000 |  |
| `pattern` | string (≤ 1000 bytes) |  |
| `attributes` | attributes |  |

Slots: none.

### `select`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `name` * | string (≤ 256 bytes) |  |
| `label` * | string (≤ 500 bytes) |  |
| `hideLabel` | bool | `false` |
| `hint` | string (≤ 1000 bytes) |  |
| `error` | string (≤ 1000 bytes) |  |
| `errorPrefix` | string (≤ 100 bytes) | `'Error:'` |
| `required` | bool | `false` |
| `disabled` | bool | `false` |
| `requiredMark` | string (≤ 10 bytes) | `'*'` |
| `span` | int 1–12 | `12` |
| `options` * | list of { value*, label*, disabled } |  |
| `value` | string (≤ 1000 bytes) |  |
| `placeholder` | string (≤ 500 bytes) |  |
| `autocomplete` | string (≤ 250 bytes) |  |
| `attributes` | attributes |  |

Slots: none.

### `textarea`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `name` * | string (≤ 256 bytes) |  |
| `label` * | string (≤ 500 bytes) |  |
| `hideLabel` | bool | `false` |
| `hint` | string (≤ 1000 bytes) |  |
| `error` | string (≤ 1000 bytes) |  |
| `errorPrefix` | string (≤ 100 bytes) | `'Error:'` |
| `required` | bool | `false` |
| `disabled` | bool | `false` |
| `requiredMark` | string (≤ 10 bytes) | `'*'` |
| `span` | int 1–12 | `12` |
| `value` | string (≤ 100000 bytes) |  |
| `placeholder` | string (≤ 500 bytes) |  |
| `rows` | int 2–50 | `4` |
| `readonly` | bool | `false` |
| `autocomplete` | string (≤ 250 bytes) |  |
| `minlength` | int 0–1000000 |  |
| `maxlength` | int 0–1000000 |  |
| `attributes` | attributes |  |

Slots: none.

### `checkbox`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `name` * | string (≤ 256 bytes) |  |
| `label` * | string (≤ 500 bytes) |  |
| `hideLabel` | bool | `false` |
| `hint` | string (≤ 1000 bytes) |  |
| `error` | string (≤ 1000 bytes) |  |
| `errorPrefix` | string (≤ 100 bytes) | `'Error:'` |
| `required` | bool | `false` |
| `disabled` | bool | `false` |
| `requiredMark` | string (≤ 10 bytes) | `'*'` |
| `span` | int 1–12 | `12` |
| `value` | string (≤ 1000 bytes) | `'on'` |
| `checked` | bool | `false` |
| `attributes` | attributes |  |

Slots: none.

### `radio`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `name` * | string (≤ 256 bytes) |  |
| `value` * | string (≤ 1000 bytes) |  |
| `label` * | string (≤ 500 bytes) |  |
| `hint` | string (≤ 1000 bytes) |  |
| `checked` | bool | `false` |
| `disabled` | bool | `false` |
| `required` | bool | `false` |
| `invalid` | bool | `false` |
| `describedBy` | string (≤ 1000 bytes) |  |
| `attributes` | attributes |  |

Slots: none.

### `radio-group`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `name` * | string (≤ 256 bytes) |  |
| `legend` * | string (≤ 500 bytes) |  |
| `options` * | list of { id, value*, label*, hint, disabled } |  |
| `value` | string (≤ 1000 bytes) |  |
| `hint` | string (≤ 1000 bytes) |  |
| `error` | string (≤ 1000 bytes) |  |
| `errorPrefix` | string (≤ 100 bytes) | `'Error:'` |
| `required` | bool | `false` |
| `disabled` | bool | `false` |
| `inline` | bool | `false` |
| `requiredMark` | string (≤ 10 bytes) | `'*'` |
| `span` | int 1–12 | `12` |
| `attributes` | attributes |  |

Slots: none.

### `form-grid`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `gap` | `sm` \| `md` \| `lg` | `'md'` |
| `attributes` | attributes |  |

Slots: `content`.

### `navigation`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `label` * | string (≤ 200 bytes) |  |
| `orientation` | `horizontal` \| `vertical` | `'horizontal'` |
| `items` * | list of { label*, href*, current } |  |
| `attributes` | attributes |  |

Slots: none.

### `breadcrumb`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `label` | string (≤ 200 bytes) | `'Breadcrumb'` |
| `items` * | list of { label*, href } |  |
| `attributes` | attributes |  |

Slots: none.

### `tabs`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `label` * | string (≤ 200 bytes) |  |
| `selected` | int 0–49 | `0` |
| `items` * | list of { id, label*, content* } |  |
| `attributes` | attributes |  |

Slots: none.

### `accordion`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `exclusive` | bool | `false` |
| `items` * | list of { id, title*, content*, open } |  |
| `attributes` | attributes |  |

Slots: none.

### `dialog`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `title` * | string (≤ 500 bytes) |  |
| `headingLevel` | int 2–6 | `2` |
| `triggerLabel` * | string (≤ 200 bytes) |  |
| `triggerVariant` | `primary` \| `secondary` | `'primary'` |
| `closeLabel` | string (≤ 100 bytes) | `'Close'` |
| `size` | `sm` \| `md` \| `lg` | `'md'` |
| `open` | bool | `false` |
| `attributes` | attributes |  |

Slots: `content`, `footer`.

### `dropdown`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `label` * | string (≤ 200 bytes) |  |
| `variant` | `primary` \| `secondary` | `'secondary'` |
| `align` | `start` \| `end` | `'start'` |
| `items` | list of { label*, href*, current } |  |
| `attributes` | attributes |  |

Slots: `content`.

### `pagination`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `current` * | int 1–1000000 |  |
| `total` * | int 1–1000000 |  |
| `hrefPattern` * | string (≤ 2000 bytes) |  |
| `window` | int 0–5 | `1` |
| `label` | string (≤ 200 bytes) | `'Pagination'` |
| `previousLabel` | string (≤ 100 bytes) | `'Previous'` |
| `nextLabel` | string (≤ 100 bytes) | `'Next'` |
| `pageLabel` | string (≤ 100 bytes) | `'Page'` |
| `attributes` | attributes |  |

Slots: none.

### `empty-state`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `title` * | string (≤ 500 bytes) |  |
| `description` | string (≤ 2000 bytes) |  |
| `headingLevel` | int 2–6 | `2` |
| `attributes` | attributes |  |

Slots: `icon`, `content`, `actions`.

### `loading-state`

| Property | Type | Default |
|---|---|---|
| `id` | id |  |
| `label` | string (≤ 200 bytes) | `'Loading'` |
| `hideLabel` | bool | `false` |
| `layout` | `inline` \| `block` | `'block'` |
| `attributes` | attributes |  |

Slots: none.
<!-- end generated -->

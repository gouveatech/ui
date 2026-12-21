/*! GouveaTech UI 0.1.0 | MIT | dropdown.mjs
 * Adds to native <details> dropdowns (.gt-ui-dropdown): Escape closes and returns focus to the toggle,
 * a click outside or moving focus out closes, and opening one closes the others.
 */
const enhanced = new Set();
let documentListener = false;

function closeOthers(current) {
  for (const dropdown of enhanced) {
    if (dropdown !== current && dropdown.open) dropdown.open = false;
  }
}

function setup(dropdown) {
  const toggle = dropdown.querySelector(':scope > summary');
  if (!toggle) return;
  dropdown.addEventListener('toggle', () => {
    if (dropdown.open) closeOthers(dropdown);
  });
  dropdown.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && dropdown.open) {
      event.preventDefault();
      dropdown.open = false;
      toggle.focus();
    }
  });
  dropdown.addEventListener('focusout', (event) => {
    if (dropdown.open && event.relatedTarget instanceof Node && !dropdown.contains(event.relatedTarget)) dropdown.open = false;
  });
  enhanced.add(dropdown);
  dropdown.setAttribute('data-gt-enhanced', 'true');
}

export function enhanceDropdowns(root = document) {
  for (const dropdown of root.querySelectorAll('details[data-gt-dropdown]:not([data-gt-enhanced])')) setup(dropdown);
  if (!documentListener) {
    documentListener = true;
    document.addEventListener('click', (event) => {
      for (const dropdown of enhanced) {
        if (dropdown.open && event.target instanceof Node && !dropdown.contains(event.target)) dropdown.open = false;
      }
    });
  }
}

enhanceDropdowns();

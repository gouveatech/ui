/*! GouveaTech UI 0.1.0 | MIT | tabs.mjs
 * Upgrades server-rendered .gt-ui-tabs (links + stacked panels) to the WAI-ARIA tabs pattern:
 * role=tablist/tab/tabpanel, one tab in the tab sequence (roving tabindex), arrow keys, Home and End,
 * automatic activation. No eval, no inline styles or handlers: it only toggles attributes.
 */
const NAVIGATION_KEYS = ['ArrowLeft', 'ArrowRight', 'Home', 'End'];

function setup(container) {
  const list = container.querySelector(':scope > .gt-ui-tabs__list');
  if (!list) return;
  const tabs = Array.from(list.querySelectorAll('.gt-ui-tabs__tab'));
  const panels = tabs.map((tab) => {
    const href = tab.getAttribute('href') || '';
    return href.startsWith('#') ? document.getElementById(href.slice(1)) : null;
  });
  if (tabs.length === 0 || panels.some((panel) => panel === null)) return;

  list.setAttribute('role', 'tablist');
  for (const item of list.children) item.setAttribute('role', 'presentation');
  tabs.forEach((tab, index) => {
    tab.setAttribute('role', 'tab');
    tab.setAttribute('aria-controls', panels[index].id);
    panels[index].setAttribute('role', 'tabpanel');
    panels[index].setAttribute('tabindex', '0');
  });

  const select = (index, moveFocus) => {
    tabs.forEach((tab, position) => {
      const selected = position === index;
      tab.setAttribute('aria-selected', selected ? 'true' : 'false');
      tab.setAttribute('tabindex', selected ? '0' : '-1');
      panels[position].hidden = !selected;
    });
    if (moveFocus) tabs[index].focus();
  };

  let initial = tabs.findIndex((tab) => tab.dataset.gtSelected === 'true');
  const fromHash = panels.findIndex((panel) => location.hash === '#' + panel.id);
  if (fromHash >= 0) initial = fromHash;
  select(initial >= 0 ? initial : 0, false);

  list.addEventListener('click', (event) => {
    const tab = event.target instanceof Element ? event.target.closest('[role="tab"]') : null;
    if (!tab || !tabs.includes(tab)) return;
    event.preventDefault();
    select(tabs.indexOf(tab), true);
  });

  list.addEventListener('keydown', (event) => {
    if (!NAVIGATION_KEYS.includes(event.key)) return;
    const current = tabs.indexOf(document.activeElement);
    if (current < 0) return;
    event.preventDefault();
    const rtl = getComputedStyle(list).direction === 'rtl';
    const forward = rtl ? 'ArrowLeft' : 'ArrowRight';
    let next = current;
    if (event.key === 'Home') next = 0;
    else if (event.key === 'End') next = tabs.length - 1;
    else if (event.key === forward) next = (current + 1) % tabs.length;
    else next = (current - 1 + tabs.length) % tabs.length;
    select(next, true);
  });

  container.setAttribute('data-gt-enhanced', 'true');
}

export function enhanceTabs(root = document) {
  for (const container of root.querySelectorAll('[data-gt-tabs]:not([data-gt-enhanced])')) setup(container);
}

enhanceTabs();

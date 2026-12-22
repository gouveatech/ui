/*! GouveaTech UI 0.1.1 | MIT | dialog.mjs
 * Upgrades server-rendered .gt-ui-dialog (a <dialog> opened by its URL fragment without JavaScript) to a
 * native modal: showModal() makes the page behind inert and moves focus inside, Escape and the close
 * control close it, a click on the backdrop closes it, and focus returns to the control that opened it.
 */
function setup(dialog) {
  const id = dialog.id;
  if (!id) return;
  const triggers = Array.from(document.querySelectorAll('[data-gt-dialog-open]'))
    .filter((trigger) => trigger.getAttribute('data-gt-dialog-open') === id);
  let opener = triggers[0] || null;

  const open = (source) => {
    if (source) opener = source;
    if (dialog.open) dialog.close();
    dialog.showModal();
  };

  for (const trigger of triggers) {
    trigger.addEventListener('click', (event) => {
      event.preventDefault();
      open(trigger);
    });
  }

  for (const control of dialog.querySelectorAll('[data-gt-dialog-close]')) {
    control.addEventListener('click', (event) => {
      event.preventDefault();
      dialog.close();
    });
  }

  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });

  dialog.addEventListener('close', () => {
    if (location.hash === '#' + id) history.replaceState(null, '', location.pathname + location.search);
    if (opener && opener.isConnected) opener.focus();
  });

  dialog.setAttribute('data-gt-enhanced', 'true');
  if (dialog.hasAttribute('open') || location.hash === '#' + id) open(null);
}

export function enhanceDialogs(root = document) {
  if (typeof HTMLDialogElement !== 'function' || typeof HTMLDialogElement.prototype.showModal !== 'function') return;
  document.documentElement.setAttribute('data-gt-dialog-js', 'true');
  for (const dialog of root.querySelectorAll('dialog[data-gt-dialog]:not([data-gt-enhanced])')) setup(dialog);
}

enhanceDialogs();

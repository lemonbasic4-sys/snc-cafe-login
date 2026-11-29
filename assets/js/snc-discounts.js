/* Discount dialogs keep adding and editing separate from the saved list. */
(() => {
  'use strict';
  const dialog = document.getElementById('snc-discount-dialog');
  const form = document.getElementById('snc-discount-form');
  if (!dialog || !form || typeof dialog.showModal !== 'function') return;
  const title = document.getElementById('snc-discount-dialog-title');
  const description = document.getElementById('snc-discount-dialog-description');
  const save = document.getElementById('snc-discount-save');
  const editNote = document.getElementById('snc-discount-edit-note');
  const defaults = {id: 0, revision: 0, name: '', discount_type: 'percent', discount_value: '', is_active: 1};
  let submitting = false;
  function openDiscount(values) {
    form.reset();
    for (const key of Object.keys(defaults)) form.elements.namedItem(key).value = String(values[key] ?? defaults[key]);
    const editing = Number(values.id) > 0;
    title.textContent = editing ? 'Edit Discount' : 'Add Discount';
    description.textContent = editing ? 'Update the discount name, value, or availability.' : 'Create a discount for the cashier to apply at checkout.';
    save.textContent = editing ? 'Save Changes' : 'Add Discount';
    editNote.hidden = !editing;
    document.getElementById('snc-discount-error')?.remove();
    dialog.showModal();
    form.elements.namedItem('name').focus();
  }
  document.querySelector('[data-add-discount]')?.addEventListener('click', event => {
    event.preventDefault();openDiscount(defaults);
  });
  document.querySelectorAll('[data-edit-discount]').forEach(link => link.addEventListener('click', event => {
    event.preventDefault();openDiscount(JSON.parse(link.dataset.editDiscount));
  }));
  dialog.querySelectorAll('[data-close-discount]').forEach(link => link.addEventListener('click', event => {
    event.preventDefault();if (!submitting) dialog.close();
  }));
  dialog.addEventListener('cancel', event => {if (submitting) event.preventDefault();});
  dialog.addEventListener('close', () => {
    const url = new URL(location.href);
    if (url.searchParams.has('edit') || url.searchParams.has('new')) {
      url.searchParams.delete('edit');url.searchParams.delete('new');
      history.replaceState(null, '', url.pathname + url.search + url.hash);
    }
  });
  form.addEventListener('submit', event => {
    if (submitting) {event.preventDefault();return;}
    submitting = true;save.disabled = true;save.textContent = 'Saving…';form.setAttribute('aria-busy', 'true');
  });
  // Native POST errors and existing edit links reopen the same form with its values.
  if (dialog.open) {
    dialog.removeAttribute('open');dialog.showModal();
    (document.getElementById('snc-discount-error') || form.elements.namedItem('name')).focus();
  }
})();

/** Owner menu management: external scripts only; prices and permissions are validated server-side. */
(() => {
  'use strict';
  const csrf = document.getElementById('snc-menu-csrf');
  if (!csrf) return;
  const itemDialog = document.getElementById('snc-item-dialog');
  const categoryDialog = document.getElementById('snc-category-dialog');
  const itemForm = document.getElementById('snc-item-form');
  const title = document.getElementById('snc-item-title');
  const filters = document.querySelector('.snc-stock-search');
  if (filters) {
    const search = filters.elements.search;
    const category = filters.elements.category;
    const results = document.getElementById('snc-menu-results-region');
    const status = document.getElementById('snc-menu-search-status');
    let searchTimer;
    let composing = false;
    let controller;
    let revision = 0;
    filters.querySelector('[type="submit"]').remove();
    const cancelSearch = () => {
      clearTimeout(searchTimer);
      controller?.abort();
      revision++;
      results.removeAttribute('aria-busy');
    };
    const applyFilters = async (pageUrl = null) => {
      cancelSearch();
      const current = revision;
      const url = pageUrl ? new URL(pageUrl, window.location.href) : new URL(filters.action);
      if (!pageUrl) url.search = new URLSearchParams(new FormData(filters)).toString();
      controller = new AbortController();
      results.setAttribute('aria-busy', 'true');
      status.textContent = '';
      try {
        const response = await fetch(url, { signal: controller.signal, cache: 'no-store' });
        if (!response.ok) throw new Error('Unable to update the menu. Try searching again.');
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        if (current !== revision) return;
        const updated = page.getElementById('snc-menu-results-region');
        if (!updated) throw new Error('Your session may have expired. Refresh to sign in again.');
        results.replaceChildren(...updated.childNodes);
        window.history.replaceState(null, '', url);
      } catch (error) {
        if (current === revision && error.name !== 'AbortError') status.textContent = error.message || 'Unable to update the menu. Try again.';
      } finally {
        if (current === revision) results.removeAttribute('aria-busy');
      }
    };
    const scheduleSearch = () => {
      cancelSearch();
      if (!composing) searchTimer = setTimeout(() => applyFilters(), 300);
    };
    category.addEventListener('change', () => applyFilters());
    search.addEventListener('input', scheduleSearch);
    search.addEventListener('compositionstart', () => { composing = true; cancelSearch(); });
    search.addEventListener('compositionend', () => { composing = false; scheduleSearch(); });
    filters.addEventListener('submit', event => { event.preventDefault(); applyFilters(); });
    filters.querySelector('a').addEventListener('click', event => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button) return;
      event.preventDefault(); search.value = ''; category.value = ''; applyFilters();
    });
    results.addEventListener('click', event => {
      const link = event.target.closest('.snc-stock-footer a[href]');
      if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button) return;
      event.preventDefault(); applyFilters(link.href);
    });
  }
  let categorySaving = false;
  function node(tag, text, className) {
    const element = document.createElement(tag);
    if (text !== undefined) element.textContent = String(text);
    if (className) element.className = className;
    return element;
  }
  function categoryRow(category) {
    const form = node('form', undefined, 'snc-category-row snc-category-row--existing');
    form.dataset.menuSave = '';
    [['action', 'rename_category'], ['id', category.id]].forEach(([name, value]) => {
      const input = node('input');
      input.type = 'hidden'; input.name = name; input.value = value;
      form.appendChild(input);
    });
    const name = node('input');
    name.name = 'name'; name.maxLength = 60; name.required = true;
    const count = node('span', undefined, 'snc-menu-count');
    const display = node('span',category.name);display.dataset.categoryName='';
    const nameCell = node('div',undefined,'snc-category-name');name.hidden=true;nameCell.append(display,name);
    const actions = node('div',undefined,'snc-category-actions');
    const edit = node('button','Edit','snc-menu-button');edit.type='button';edit.dataset.categoryEdit='';
    const button = node('button', 'Save', 'snc-menu-button snc-menu-button--primary');button.type='submit';button.hidden=true;
    const cancel = node('button','Cancel','snc-menu-button');cancel.type='button';cancel.dataset.categoryCancel='';cancel.hidden=true;
    actions.append(edit,button,cancel);
    const error = node('span', undefined, 'snc-menu-error');
    error.dataset.formMessage = ''; error.setAttribute('role', 'status');
    form.append(nameCell, count, actions, error);
    updateCategoryActions(form, category);
    return form;
  }
  function updateCategoryActions(row, category) {
    row.dataset.archivedAt = category.archived_at || '';
    row.dataset.totalCount = String(category.total_count ?? category.item_count ?? 0);
    const archived = Boolean(row.dataset.archivedAt);
    let badge = row.querySelector('.snc-category-archived');
    if (!badge) {
      badge = node('small', 'Archived', 'snc-category-archived');
      row.querySelector('.snc-category-name').appendChild(badge);
    }
    badge.hidden = !archived;
    row.querySelector('[data-category-edit]').hidden = archived || row.dataset.editing === 'true';
    row.querySelector('.snc-category-more')?.remove();
    const menu = node('div', undefined, 'snc-category-more');
    menu.hidden = row.dataset.editing === 'true';
    const summary = node('button', '⋯', 'snc-menu-button snc-category-menu-trigger');
    summary.type = 'button';
    summary.setAttribute('aria-label', `More actions for ${category.name}`);
    const options = node('div', undefined, 'snc-category-more-options');
    options.id = 'category-actions-' + row.elements.id.value;
    options.setAttribute('popover', 'auto');
    summary.setAttribute('popovertarget', options.id);
    const positionMenu = event => {
      if (event.newState !== 'open') return;
      const rect = summary.getBoundingClientRect();
      const height=options.getBoundingClientRect().height || 220;
      options.style.left = Math.max(8, Math.min(rect.right - 220, window.innerWidth - 228)) + 'px';
      options.style.top = Math.max(8, rect.bottom + height + 6 < window.innerHeight ? rect.bottom + 6 : rect.top - height - 6) + 'px';
    };
    options.addEventListener('beforetoggle', positionMenu);
    options.addEventListener('toggle', positionMenu);
    options.appendChild(node('strong', category.name, 'snc-category-menu-title'));
    [[archived ? 'restore_category' : 'archive_category', archived ? 'Restore' : 'Archive'], ['delete_category', 'Delete']].forEach(([action, label]) => {
      const button = node('button', label, 'snc-menu-button' + (action === 'delete_category' ? ' snc-delete' : ''));
      button.type = 'button'; button.dataset.categoryAction = action;
      button.disabled = action !== 'restore_category' && Number(row.dataset.totalCount) > 0;
      if (button.disabled) button.title = 'Move all items, including archived items, to another category first.';
      options.appendChild(button);
    });
    if (Number(row.dataset.totalCount) > 0) options.appendChild(node('small', `${row.dataset.totalCount} items assigned. Move them to another category before archiving or deleting.`));
    menu.append(summary, options);
    row.querySelector('.snc-category-actions').appendChild(menu);
  }
  categoryDialog.querySelectorAll('.snc-category-row--existing').forEach(row => updateCategoryActions(row, {
    name: row.elements.name.value, archived_at: row.dataset.archivedAt, total_count: row.dataset.totalCount,
  }));
  const closeCategoryMenus = () => categoryDialog.querySelectorAll('.snc-category-more-options:popover-open').forEach(menu => menu.hidePopover());
  categoryDialog.querySelector('.snc-category-list').addEventListener('scroll', closeCategoryMenus);
  categoryDialog.addEventListener('close', closeCategoryMenus);
  window.addEventListener('resize', closeCategoryMenus);
  function refreshCategoryControls() {
    categoryDialog.querySelectorAll('.snc-category-row--existing').forEach(row=>{
      row.elements.name.disabled=categorySaving;
      row.querySelector('[data-category-edit]').disabled=categorySaving;
      row.querySelector('[data-category-cancel]').disabled=categorySaving;
      row.querySelector('.snc-category-menu-trigger').disabled=categorySaving;
      const save=row.querySelector('[type="submit"]');
      const unchanged=row.elements.name.value.trim()===row.elements.name.defaultValue.trim();
      save.disabled=categorySaving || row.dataset.editing!=='true' || unchanged;
      save.textContent=row.dataset.saving==='true'?'Saving…':'Save';
      save.title=unchanged && !categorySaving?'Change the category name to enable Save.':'';
      row.querySelectorAll('[data-category-action]').forEach(button => {
        button.disabled = categorySaving || (button.dataset.categoryAction !== 'restore_category' && Number(row.dataset.totalCount) > 0);
        button.dataset.saving=String(categorySaving);
      });
    });
    const add=categoryDialog.querySelector('.snc-category-row--new [type="submit"]');
    add.disabled=categorySaving;
    add.textContent=add.closest('form').dataset.saving==='true'?'Adding…':'Add Category';
  }
  function setCategoryEditing(row,editing,focus=true) {
    row.dataset.editing=String(editing);
    row.elements.name.hidden=!editing;
    row.querySelector('[data-category-name]').hidden=editing;
    row.querySelector('[data-category-edit]').hidden=editing || Boolean(row.dataset.archivedAt);
    row.querySelector('.snc-category-more').hidden=editing;
    row.querySelector('[type="submit"]').hidden=!editing;
    row.querySelector('[data-category-cancel]').hidden=!editing;
    if(!editing){row.elements.name.value=row.elements.name.defaultValue;row.querySelector('[data-form-message]').textContent='';}
    refreshCategoryControls();
    if(focus){const target=editing?row.elements.name:row.querySelector('[data-category-edit]');target.focus();if(editing)target.select();}
  }
  function closeUnchangedCategories(except=null) {
    categoryDialog.querySelectorAll('.snc-category-row--existing').forEach(row=>{
      if(row!==except && row.dataset.editing==='true' && row.elements.name.value.trim()===row.elements.name.defaultValue.trim())setCategoryEditing(row,false,false);
    });
  }
  categoryDialog.addEventListener('click',event=>{
    if(categorySaving)return;
    const edit=event.target.closest('[data-category-edit]'),cancel=event.target.closest('[data-category-cancel]');
    if(edit||cancel){
      const row=(edit||cancel).closest('form');closeUnchangedCategories(row);
      document.getElementById('snc-category-feedback').textContent='';setCategoryEditing(row,Boolean(edit));
    }
  });
  categoryDialog.addEventListener('click', async event => {
    const button = event.target.closest('[data-category-action]');
    if (!button || button.disabled || categorySaving) return;
    const row = button.closest('form');
    const action = button.dataset.categoryAction;
    const name = row.elements.name.defaultValue;
    if (action === 'delete_category' && !window.confirm(`Permanently delete the empty category “${name}”? This cannot be undone.`)) return;
    const error = row.querySelector('[data-form-message]');
    error.textContent = '';
    categorySaving = true; refreshCategoryControls();
    try {
      const response = await fetch('../api/menu.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf.value, Accept: 'application/json' },
        body: JSON.stringify({ action, id: row.elements.id.value, name, archived_at: row.dataset.archivedAt }) });
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.message || 'Unable to update this category.');
      syncCategories(result);
      document.getElementById('snc-category-feedback').textContent = result.message;
      categoryDialog.querySelector('.snc-category-row--new input[name="name"]').focus();
    } catch (issue) { error.textContent = issue.message || 'Unable to update this category. Try again.'; }
    finally { categorySaving = false; refreshCategoryControls(); }
  });
  categoryDialog.addEventListener('close',()=>{if(!categorySaving)closeUnchangedCategories();});
  categoryDialog.addEventListener('input',event=>{if(event.target.name==='name')refreshCategoryControls();});
  categoryDialog.addEventListener('keydown',event=>{
    if(event.key!=='Escape'||categorySaving)return;
    const row=event.target.closest('.snc-category-row--existing');
    if(row?.dataset.editing==='true'){event.preventDefault();event.stopPropagation();setCategoryEditing(row,false);}
  });
  refreshCategoryControls();
  function syncCategories(result) {
    const categories = result.categories;
    const allCategories = result.all_categories || categories;
    const changed = categories.find((entry) => String(entry.id) === String(result.category_id));
    const list = categoryDialog.querySelector('.snc-category-list');
    const rows = new Map(Array.from(list.querySelectorAll('form')).map((form) => [form.elements.id.value, form]));
    const ids = new Set(allCategories.map(category => String(category.id)));
    rows.forEach((row, id) => { if (!ids.has(id)) row.remove(); });
    const addForm = categoryDialog.querySelector('.snc-category-row--new');
    list.querySelector('.snc-menu-hint')?.remove();
    allCategories.forEach((category, index) => {
      let row = rows.get(String(category.id));
      const isNew = !row;
      if (isNew) row = categoryRow(category);
      if (isNew || String(category.id) === String(result.category_id)) {
        row.elements.name.value = category.name;
        row.elements.name.defaultValue = category.name;
        row.querySelector('[data-category-name]').textContent=category.name;
        setCategoryEditing(row,false,false);
      }
      updateCategoryActions(row, category);
      row.elements.name.setAttribute('aria-label', `New name for ${category.name}`);
      row.querySelector('[data-category-edit]').setAttribute('aria-label',`Edit ${category.name}`);
      row.querySelector('[data-category-cancel]').setAttribute('aria-label',`Cancel editing ${category.name}`);
      const count = row.querySelector('.snc-menu-count');
      count.textContent = category.total_count ?? category.item_count;
      count.setAttribute('aria-label', `${category.total_count ?? category.item_count} items including archived items in ${category.name}`);
      row.querySelector('[type="submit"]').setAttribute('aria-label', `Save new name for ${category.name}`);
      // The first child is the shared column header.
      if (list.children[index + 1] !== row) list.insertBefore(row, list.children[index + 1] || null);
    });
    document.getElementById('snc-category-total').textContent = `${allCategories.length} total`;
    if (!allCategories.length) list.appendChild(node('p', 'No categories yet. Add your first category above.', 'snc-menu-hint'));
    const filter = document.querySelector('.snc-stock-search select[name="category"]');
    const selectedFilter = changed && filter.value === result.old_name ? changed.name : filter.value;
    const selectedItem = itemForm.elements.category_id.value;
    filter.replaceChildren(new Option('All Categories', ''));
    itemForm.elements.category_id.replaceChildren(new Option('Choose a category', ''));
    categories.forEach((category) => {
      filter.appendChild(new Option(category.name, category.name));
      const option = new Option(category.name, String(category.id));
      option.dataset.categoryName = category.name;
      itemForm.elements.category_id.appendChild(option);
    });
    filter.value = selectedFilter;
    itemForm.elements.category_id.value = selectedItem;
    if (changed && result.old_name !== null) {
      document.querySelectorAll('[data-edit-item]').forEach((button) => {
        const item = JSON.parse(button.dataset.editItem);
        if (item.category !== result.old_name) return;
        item.category = changed.name;
        button.dataset.editItem = JSON.stringify(item);
      });
      document.querySelectorAll('[data-product-category]').forEach(label => {
        if (label.textContent === result.old_name) label.textContent = changed.name;
      });
      const url = new URL(window.location.href);
      if (url.searchParams.get('category') === result.old_name) {
        url.searchParams.set('category', changed.name);
        window.history.replaceState(null, '', url);
      }
    }
    if (categories.length) itemForm.querySelector('.snc-menu-hint')?.remove();
    if (result.category_action === 'add_category') {
      addForm.elements.name.value = '';
      if (categoryDialog.open) addForm.elements.name.focus();
    }
    if (result.old_name !== null && changed) {
      const toast = window.SncToast.success(`Renamed “${result.old_name}” to “${changed.name}”.`);
      // Native modal dialogs sit above the page's toast region.
      const region = toast.parentElement;
      if (categoryDialog.open && region.parentElement !== categoryDialog) {
        categoryDialog.appendChild(region);
        categoryDialog.addEventListener('close', () => document.body.appendChild(region), { once: true });
      }
    } else {
      document.getElementById('snc-category-feedback').textContent = result.message;
    }
  }
  const editor = itemForm.querySelector('.snc-photo-editor');
  const canvas = editor.querySelector('canvas');
  const zoom = editor.querySelector('input[type=range]');
  const upload = itemForm.elements.product_image;
  const uploadLabel = itemForm.querySelector('[data-photo-upload-label]');
  const uploadName = itemForm.querySelector('[data-photo-filename]');
  const saveItem = itemForm.querySelector('[type=submit]');
  const feedback = itemForm.querySelector('[data-form-message]');
  const inventoryLink = document.getElementById('snc-item-inventory-link');
  const sharedSwitchLink = itemForm.querySelector('[data-switch-shared]');
  const itemSnapshot = () => JSON.stringify(['name','category_id','stock_mode','pricing','price','medium_price','large_price'].map(name => itemForm.elements[name].disabled ? null : itemForm.elements[name].value));
  let itemBaseline = '';
  let photo, originalBlob, savedCrop, existingPhoto, cropNeedsSave = false, revision = 0;

  let panX = 0, panY = 0, drag = null;

  const card = itemForm.querySelector('.snc-menu-item');
  const preview = card.querySelector('canvas');
  const placeholder = card.querySelector('img');
  const badge = card.querySelector('.snc-menu-item__availability');
  const currency = new Intl.NumberFormat('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  function updateCard() {
    const fields = itemForm.elements;
    card.querySelector('.snc-menu-item__name').textContent = fields.name.value.trim() || 'Item name';
    card.querySelector('.snc-menu-item__cat').textContent = fields.category_id.selectedOptions[0]?.dataset.categoryName || 'Category';
    const sized = fields.pricing.value === 'sizes';
    document.getElementById('snc-price-label').textContent = (sized ? 'Small' : 'Selling price') + ' (' + String.fromCharCode(8369) + ')';
    itemForm.querySelector('[data-item-prices]').dataset.sized = String(sized);
    const prices = [Number(fields.price.value)];
    itemForm.querySelectorAll('[data-size-price]').forEach(row => {
      row.hidden = !sized;
      const input = row.querySelector('input');
      input.disabled = !sized;
      input.required = sized;
      if (sized && input.value) prices.push(Number(input.value));
    });
    card.querySelector('.snc-menu-item__price').textContent = (sized ? 'From ' : '') + String.fromCharCode(8369) + currency.format(Math.min(...prices));
    badge.hidden = true;
  }
  itemForm.addEventListener('input', updateCard);
  itemForm.querySelectorAll('[name="pricing"]').forEach(input=>input.addEventListener('change',updateCard));
  function syncItemType() {
    const creating = itemForm.elements.id.value === '0';
    const coffee = creating && itemForm.elements.stock_mode.value === 'coffee';
    const weight = creating && itemForm.elements.stock_mode.value === 'weight';
    itemForm.querySelector('[data-item-type-field]').hidden = false;
    itemForm.querySelectorAll('[name="stock_mode"]').forEach(input=>input.disabled=!creating);
    itemForm.querySelector('[data-coffee-next]').hidden = creating && !coffee && !weight;
    itemForm.querySelector('[data-coffee-next]').textContent = !creating ? 'Stock tracking is managed in Inventory.' : weight ? 'Next: starting stock in grams and portion per size.' : 'Next: recipe and starting ingredient stock.';
    sharedSwitchLink.hidden = creating || itemForm.elements.stock_mode.value !== 'piece';
    sharedSwitchLink.href = 'shared-stock.php?item_id=' + encodeURIComponent(itemForm.elements.id.value);
    title.textContent = creating ? (coffee ? 'New Coffee · Details' : 'Add Item') : 'Edit Item';
    saveItem.textContent = coffee ? 'Continue to Recipe' : weight ? 'Continue to Stock Setup' : 'Save Item';
  }
  itemForm.querySelectorAll('[name="stock_mode"]').forEach(input=>input.addEventListener('change',syncItemType));

  function photoAdjusted() {
    return photo && (cropNeedsSave || JSON.stringify(cropState()) !== savedCrop);
  }
  function cropState() { return { zoom: Number(zoom.value), panX, panY, frame: '16:9' }; }

  function limitPan(offset, overflow) {
    const limit = Math.abs(overflow) / 2;
    return Math.max(-limit, Math.min(limit, offset));
  }

  function drawPhoto() {
    const context = canvas.getContext('2d');
    const scale = Math.max(canvas.width / photo.width, canvas.height / photo.height) * zoom.value / 100;
    const width = photo.width * scale;
    const height = photo.height * scale;
    editor.querySelector('output').value = zoom.value + '%';
    context.clearRect(0, 0, canvas.width, canvas.height);
    panX = limitPan(panX, width - canvas.width);
    panY = limitPan(panY, height - canvas.height);
    context.drawImage(photo, (canvas.width - width) / 2 + panX, (canvas.height - height) / 2 + panY, width, height);

    // Preview the same framed pixels that are exported, without a second crop.
    const source = canvas;
    if (preview.width !== source.width) preview.width = source.width;
    if (preview.height !== source.height) preview.height = source.height;
    const output = preview.getContext('2d');
    output.clearRect(0, 0, preview.width, preview.height);
    output.drawImage(source, 0, 0);
    placeholder.hidden = true;
    preview.hidden = false;
  }

  canvas.addEventListener('pointerdown', event => {
    if (!photo || drag || event.button !== 0) return;
    canvas.setPointerCapture(event.pointerId);
    drag = { id: event.pointerId, x: event.clientX, y: event.clientY, panX, panY };
  });
  canvas.addEventListener('pointermove', event => {
    if (!photo || drag?.id !== event.pointerId) return;
    const rect = canvas.getBoundingClientRect();
    panX = drag.panX + (event.clientX - drag.x) * canvas.width / rect.width;
    panY = drag.panY + (event.clientY - drag.y) * canvas.height / rect.height;
    drawPhoto();
  });
  canvas.addEventListener('lostpointercapture', () => { drag = null; });
  canvas.addEventListener('keydown', event => {
    const step = { ArrowLeft: [-10, 0], ArrowRight: [10, 0], ArrowUp: [0, -10], ArrowDown: [0, 10] }[event.key];
    if (!photo || !step) return;
    event.preventDefault();
    panX += step[0];
    panY += step[1];
    drawPhoto();
  });

  function resetPhoto() {
    drag = null;
    panX = panY = 0;
    zoom.value = 100;
    drawPhoto();
  }

  function syncPhotoUpload() {
    uploadLabel.textContent = upload.files.length || existingPhoto ? 'Replace photo' : 'Upload photo';
    uploadName.textContent = upload.files[0]?.name || '';
  }
  async function loadPhoto() {
    syncPhotoUpload();
    const current = ++revision;
    photo?.close();
    photo = null;
    originalBlob = null;
    savedCrop = null;
    cropNeedsSave = false;
    updateCard();
    preview.hidden = true;
    placeholder.hidden = false;
    editor.hidden = true;
    feedback.textContent = '';
    const file = upload.files[0];
    saveItem.disabled = false;
    if (!file && !existingPhoto) return;
    saveItem.disabled = true;
    try {
      let crop = { zoom: 100, panX: 0, panY: 0 };
      let blob = file;
      if (!blob) {
        const response = await fetch(existingPhoto);
        if (!response.ok) throw new Error();
        crop = JSON.parse(response.headers.get('X-SNC-Image-Crop') || JSON.stringify(crop));
        cropNeedsSave = crop.frame !== '16:9';
        blob = await response.blob();
      }
      if (!['image/jpeg', 'image/png', 'image/webp'].includes(blob.type) || blob.size > 2097152) throw new Error();
      const bitmap = await createImageBitmap(blob);
      if (current !== revision) return bitmap.close();
      if (bitmap.width > 4096 || bitmap.height > 4096) {
        bitmap.close();
        throw new Error();
      }
      photo = bitmap;
      originalBlob = blob;
      drag = null;
      zoom.value = crop.zoom;
      panX = crop.panX;
      panY = crop.panY;
      drawPhoto();
      savedCrop = JSON.stringify(cropState());
      editor.hidden = false;
    } catch {
      if (current !== revision) return;
      feedback.textContent = file ? 'Choose a valid JPEG, PNG or WebP up to 2 MB and 4096 x 4096 pixels.' : 'Could not preview the saved photo.';
      if (file) upload.value = '';
      syncPhotoUpload();
    } finally {
      if (current === revision) saveItem.disabled = false;
    }
  }
  upload.addEventListener('change', loadPhoto);
  zoom.addEventListener('input', drawPhoto);
  editor.querySelector('[data-reset-photo]').addEventListener('click', resetPhoto);
  [inventoryLink, sharedSwitchLink].forEach(link=>link.addEventListener('click', event => {
    if (itemForm.dataset.saving==='true') { event.preventDefault(); return; }
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const photoChanged=photo && JSON.stringify(cropState())!==savedCrop;
    if ((itemSnapshot()!==itemBaseline || upload.files.length>0 || photoChanged) && !window.confirm('Leave without saving your item changes and open Inventory?')) event.preventDefault();
  }));
  itemDialog.addEventListener('close', () => {
    revision++;
    photo?.close();
    photo = null;
  });
  document.getElementById('snc-add-item')?.addEventListener('click', () => {
    itemForm.reset();
    itemForm.elements.id.value = '0';
    itemForm.elements.stock_mode.value = itemForm.hasAttribute('data-new-coffee') ? 'coffee' : itemForm.hasAttribute('data-new-shared') ? 'weight' : 'piece';
    inventoryLink.hidden = true;
    syncItemType();
    itemForm.querySelector('[data-form-message]').textContent = '';

    existingPhoto = null;
    loadPhoto();
    itemDialog.showModal();
  });
  document.getElementById('snc-manage-categories')?.addEventListener('click', () => categoryDialog.showModal());
  if (itemForm.hasAttribute('data-new-coffee')||itemForm.hasAttribute('data-new-shared')) document.getElementById('snc-add-item')?.click();
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-edit-item]');
    if (!button) return;
    const item = JSON.parse(button.dataset.editItem);
    itemForm.reset();
    itemForm.elements.stock_mode.value = Number(item.has_coffee_inventory) ? 'coffee' : Number(item.has_shared_stock) ? 'weight' : 'piece';
    ['id', 'name', 'price'].forEach((name) => { itemForm.elements[name].value = item[name]; });
    itemForm.elements.pricing.value = item.medium_price != null && item.large_price != null ? 'sizes' : 'single';
    itemForm.elements.medium_price.value = item.medium_price ?? '';
    itemForm.elements.large_price.value = item.large_price ?? '';
    const option = Array.from(itemForm.elements.category_id.options).find((entry) => entry.dataset.categoryName === item.category);
    itemForm.elements.category_id.value = option ? option.value : '';
    title.textContent = 'Edit Item';
    itemForm.querySelector('[type="submit"]').textContent = 'Save Item';
    syncItemType();
    itemForm.querySelector('[data-form-message]').textContent = '';

    existingPhoto = Number(item.has_image) ? '../api/menu-image.php?id=' + item.id + '&source=1' : null;
    loadPhoto();
    itemBaseline = itemSnapshot();
    inventoryLink.href = 'inventory.php?item_id=' + encodeURIComponent(item.id);
    inventoryLink.hidden = false;
    itemDialog.showModal();
  });
  const restoreDialog = document.getElementById('snc-restore-dialog');
  document.addEventListener('click', event => {
      const button = event.target.closest('[data-restore-item]');
      if (!button) return;
      const form = restoreDialog.querySelector('form');
      if (form.dataset.saving === 'true') return;
      form.elements.id.value = button.dataset.restoreItem;
      form.elements.revision.value = button.dataset.revision;
      form.querySelector('[data-form-message]').textContent = '';
      document.getElementById('snc-restore-title').textContent = 'Restore ' + button.dataset.name + '?';
      restoreDialog.showModal();
  });
  const moreActions = () => document.querySelectorAll('.snc-menu-product__more');
  document.addEventListener('click', event => {
    moreActions().forEach(menu => { if (!menu.contains(event.target)) menu.open = false; });
  });
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    moreActions().forEach(menu => {
      if (!menu.open) return;
      menu.open = false;
      menu.querySelector('summary').focus();
    });
  });
  const deleteDialog = document.getElementById('snc-delete-dialog');
  document.addEventListener('click', event => {
      const button = event.target.closest('[data-archive-item], [data-delete-item]');
      if (!button) return;
      const form = deleteDialog.querySelector('form');
      if (form.dataset.saving === 'true') return;
      const {deleteItem, archiveItem, name} = button.dataset;
      const archive = Boolean(archiveItem);
      form.elements.id.value = archiveItem || deleteItem;
      form.elements.name.value = name;
      form.elements.action.value = archive ? 'archive_item' : 'delete_item';
      form.querySelector('[data-form-message]').textContent = '';
      document.getElementById('snc-delete-title').textContent = (archive ? 'Archive ' : 'Delete ') + name + '?';
      document.getElementById('snc-delete-detail').textContent = archive
        ? 'Archiving stops new sales and removes this item from the active menu. Stock, recipes, photos, and past orders are kept. You can restore it later.'
        : 'Only unused items with zero stock and no order or inventory history can be deleted. This permanently removes the item, its photo, and its recipe and cannot be undone.';
      form.querySelector('[type="submit"]').textContent = archive ? 'Archive Item' : 'Delete Permanently';
      form.querySelector('[type="submit"]').className = archive ? 'snc-menu-button snc-menu-button--primary' : 'snc-menu-button snc-delete';
      button.closest('details')?.removeAttribute('open');
      deleteDialog.showModal();
  });
  document.querySelectorAll('[data-close-dialog]').forEach((button) => button.addEventListener('click', () => button.closest('dialog').close()));
  document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!form.matches('[data-menu-save]')) return;
    event.preventDefault();
    if (form.dataset.saving === 'true') return;
    const isCategory = categoryDialog.contains(form);
    if (isCategory && categorySaving) return;
    if(form.matches('.snc-category-row--existing')){
      if(form.dataset.editing!=='true')return;
      if(form.elements.name.value.trim()===form.elements.name.defaultValue.trim()){setCategoryEditing(form,false);return;}
    }
    const message = form.querySelector('[data-form-message]');
    message.textContent = '';
    const submit = form.querySelector('[type="submit"]');
    const formData = new FormData(form);
    const adjusted = form === itemForm && photoAdjusted();
    const hasUpload = form === itemForm && (adjusted || upload.files.length > 0);
    const headers = { 'X-CSRF-Token': csrf.value, Accept: 'application/json' };
    if (!hasUpload) headers['Content-Type'] = 'application/json';
    const body = hasUpload ? formData : JSON.stringify(Object.fromEntries(formData));
    form.dataset.saving = 'true';
    submit.disabled = true;
    if (isCategory) {
      categorySaving = true;
      refreshCategoryControls();
      document.getElementById('snc-category-feedback').textContent = '';
    }
    try {
      if (hasUpload) {
        if (!originalBlob || !photo) throw new Error('Wait for the photo to finish loading.');
        const image = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
        if (!image) throw new Error('Unable to resize this image.');
        formData.set('product_image', image, 'menu.png');
        formData.set('original_image', originalBlob, 'original');
        formData.set('image_crop', JSON.stringify(cropState()));
      }
      const response = await fetch('../api/menu.php', { method: 'POST', headers, body });
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.message || 'Unable to save changes.');
      if (isCategory) {
        syncCategories(result);
        return;
      }
      if (Number.isSafeInteger(result.shared_stock_id) && result.shared_stock_id > 0) {
        window.location.assign('shared-stock.php?item_id=' + result.shared_stock_id);
      } else if ((formData.get('stock_mode') === 'coffee' || formData.get('coffee_setup') === '1') && Number.isSafeInteger(result.coffee_id) && result.coffee_id > 0) {
        window.location.assign('recipe.php?item_id=' + result.coffee_id);
      } else window.location.reload();
    } catch (error) {
      message.textContent = error.message || 'Unable to save changes. Please try again.';
    } finally {
      form.dataset.saving = 'false';
      submit.disabled = false;
      if (isCategory) {
        categorySaving = false;
        refreshCategoryControls();
        if(form.matches('.snc-category-row--existing') && form.dataset.editing==='false')form.querySelector('[data-category-edit]').focus();
      }
    }
  });
})();

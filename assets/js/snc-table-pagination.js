(() => {
  'use strict';

  const rowsPerPage = 10;

  document.querySelectorAll('table[data-table-pagination]').forEach((table) => {
    const body = table.tBodies[0];
    if (!body) return;

    let page = 1;
    const controls = document.createElement('nav');
    controls.className = 'snc-table-pagination';
    const region = table.closest('[role="region"]');
    const label = region?.getAttribute('aria-label') || table.closest('article, section, details')?.querySelector('h2, summary')?.textContent.trim();
    controls.setAttribute('aria-label', label ? `${label} pages` : 'Table pages');

    const previous = document.createElement('button');
    const next = document.createElement('button');
    const status = document.createElement('span');
    status.setAttribute('aria-live', 'polite');
    for (const button of [previous, next]) {
      button.type = 'button';
      button.className = 'snc-menu-button snc-cat-btn';
    }
    previous.textContent = 'Previous';
    next.textContent = 'Next';
    controls.append(previous, status, next);
    (table.closest('.snc-table-wrap, .snc-orders-scroll') || table).after(controls);

    function render() {
      const rows = Array.from(body.rows);
      const pages = Math.max(1, Math.ceil(rows.length / rowsPerPage));
      page = Math.min(page, pages);
      const start = (page - 1) * rowsPerPage;
      rows.forEach((row, index) => {
        row.toggleAttribute('data-table-page-hidden', index < start || index >= start + rowsPerPage);
      });
      controls.hidden = pages === 1;
      previous.disabled = page === 1;
      next.disabled = page === pages;
      const label = `Page ${page} of ${pages}`;
      if (status.textContent !== label) status.textContent = label;
    }

    previous.addEventListener('click', () => {
      page -= 1;
      render();
    });
    next.addEventListener('click', () => {
      page += 1;
      render();
    });
    new MutationObserver(render).observe(body, { childList: true });
    render();
  });
})();

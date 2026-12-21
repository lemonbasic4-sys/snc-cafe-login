/** Switch the cashier's left panel without disturbing the current cart. */
(() => {
  'use strict';
  const tabs = Array.from(document.querySelectorAll('[data-pos-view]'));
  const panels = Array.from(document.querySelectorAll('[data-pos-panel]'));
  if (!tabs.length) return;
  const main = document.querySelector('.snc-pos-main');
  const positions = new Map();
  let current = 'menu';
  function select(view, focus = false) {
    const selected = tabs.find(tab => tab.dataset.posView === view);
    if (!selected) return;
    positions.set(current, main.scrollTop);
    current = view;
    tabs.forEach(tab => {
      const active = tab === selected;
      tab.classList.toggle('is-active', active);
      tab.setAttribute('aria-selected', String(active));
      tab.tabIndex = active ? 0 : -1;
    });
    panels.forEach(panel => { panel.hidden = panel.dataset.posPanel !== view; });
    main.scrollTop = positions.get(view) || 0;
    if (focus) selected.focus();
  }
  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => select(tab.dataset.posView));
    tab.addEventListener('keydown', event => {
      let target;
      if (event.key === 'ArrowRight') target = tabs[(index + 1) % tabs.length];
      if (event.key === 'ArrowLeft') target = tabs[(index + tabs.length - 1) % tabs.length];
      if (event.key === 'Home') target = tabs[0];
      if (event.key === 'End') target = tabs[tabs.length - 1];
      if (!target) return;
      event.preventDefault();
      select(target.dataset.posView, true);
      target.click();
    });
  });
  window.SncPosWorkspace = { select };
})();

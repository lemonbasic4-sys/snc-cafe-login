const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const views = ['menu', 'active', 'held'];
const tabs = views.map(view => ({
  dataset: { posView: view }, events: {}, attrs: {},
  classList: { toggle() {} },
  addEventListener(name, handler) { this.events[name] = handler; },
  setAttribute(name, value) { this.attrs[name] = value; },
  focus() { focused = view; },
  click() { this.events.click(); }
}));
const panels = views.map(view => ({ dataset: { posPanel: view }, hidden: view !== 'menu' }));
const main = { scrollTop: 0 };
let focused;
const context = { window: {}, document: {
  querySelectorAll: selector => selector === '[data-pos-view]' ? tabs : panels,
  querySelector: () => main
} };
vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../assets/js/snc-pos-workspace.js'), 'utf8'), context);
main.scrollTop = 700;
tabs[1].click();
assert.deepEqual(panels.map(panel => panel.hidden), [true, false, true]);
assert.equal(main.scrollTop, 0);
assert.equal(tabs[1].attrs['aria-selected'], 'true');
assert.equal(tabs[0].tabIndex, -1);
main.scrollTop = 120;
tabs[2].click();
tabs[0].click();
assert.equal(main.scrollTop, 700, 'returning to Menu preserves its scroll position');
tabs[1].click();
assert.equal(main.scrollTop, 120, 'each panel preserves its own scroll position');
let prevented = false;
tabs[1].events.keydown({ key: 'ArrowRight', preventDefault() { prevented = true; } });
assert(prevented);
assert.equal(focused, 'held');
assert.deepEqual(panels.map(panel => panel.hidden), [true, true, false]);
context.window.SncPosWorkspace.select('menu');
assert.deepEqual(panels.map(panel => panel.hidden), [false, true, true]);
const template = fs.readFileSync(path.join(__dirname, '../cashier/index.php'), 'utf8');
for (const id of ['snc-held-open', 'snc-held-count', 'snc-held-list', 'snc-held-refresh']) {
  assert.equal(template.split(`id="${id}"`).length - 1, 1, `${id} remains unique`);
}
assert(!template.includes('<dialog class="snc-held-dialog"'));
const pos = fs.readFileSync(path.join(__dirname, '../assets/js/snc-pos.js'), 'utf8');
assert(!pos.includes('heldEls.dialog'), 'held resume no longer depends on the removed modal');
console.log('PASS: panel selection, keyboard navigation, independent scroll restoration, and held-order integration.');

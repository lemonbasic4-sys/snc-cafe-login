const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

(async () => {
  const element = () => ({ events: {}, value: '', addEventListener(type, fn) { this.events[type] = fn; } });
  const search = element(), category = element(), reset = element();
  const status = { textContent: '' };
  const results = { ...element(), setAttribute() {}, removeAttribute() {}, replaceChildren(...nodes) { this.nodes = nodes; } };
  let removed = false, timer, historyUrl;
  const filters = { ...element(), action: 'http://localhost/admin/menu.php', elements: { search, category },
    querySelector: selector => selector === 'a' ? reset : { remove() { removed = true; } },
  };
  const requests = [];
  const context = {
    document: { querySelector: () => filters, getElementById: id => id === 'snc-menu-search-status' ? status : results },
    window: { location: { href: 'http://localhost/admin/menu.php?view=archive' }, history: { replaceState(a, b, url) { historyUrl = url; } } },
    URL, URLSearchParams, AbortController,
    FormData: class { *[Symbol.iterator]() { yield ['search', search.value]; yield ['category', category.value]; yield ['view', 'archive']; } },
    DOMParser: class { parseFromString(text) { return { getElementById: () => ({ childNodes: [text] }) }; } },
    setTimeout(fn) { timer = fn; return 1; }, clearTimeout() { timer = null; },
    fetch(url, options) { return new Promise(resolve => requests.push({ url, options, resolve })); },
  };
  const code = fs.readFileSync(require('node:path').join(__dirname, '../assets/js/snc-menu.js'), 'utf8');
  vm.runInNewContext(code.slice(code.indexOf('  const filters ='), code.indexOf('  let categorySaving')), context);
  assert(removed, 'manual search button removed');
  search.value = 'a'; search.events.input(); const first = timer();
  search.value = 'ab'; search.events.input();
  assert(requests[0].options.signal.aborted, 'typing cancels the previous request');
  const second = timer();
  requests[1].resolve({ ok: true, text: async () => 'newest results' }); await second;
  requests[0].resolve({ ok: true, text: async () => 'stale results' }); await first;
  assert.deepEqual(results.nodes, ['newest results'], 'stale responses cannot overwrite the latest search');
  assert.equal(search.value, 'ab', 'search input remains untouched');
  assert.equal(historyUrl.searchParams.get('view'), 'archive', 'archive view is preserved');
  assert.equal(historyUrl.searchParams.get('search'), 'ab');
  category.value = 'Coffee'; const changed = category.events.change();
  assert.equal(requests[2].url.searchParams.get('category'), 'Coffee');
  requests[2].resolve({ ok: false }); await changed;
  assert.match(status.textContent, /Unable to update/);
  assert.deepEqual(results.nodes, ['newest results'], 'request failure preserves the visible results');
  console.log('PASS: live search, request cancellation, stale-response protection, archive filters, and failure recovery without page navigation.');
})().catch(error => { console.error(error); process.exitCode = 1; });

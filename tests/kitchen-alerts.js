// Code-only interaction checks; no browser or external dependencies.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
class Element {
  constructor(tag = 'div') {
    this.tag = tag; this.children = []; this.dataset = {}; this.events = {}; this.attributes = {}; this.className = ''; this.textContent = '';
    this.classList = {
      add: name => this.classList.toggle(name, true),
      toggle: (name, enabled) => { const names = new Set(this.className.split(' ').filter(Boolean)); enabled ? names.add(name) : names.delete(name); this.className = [...names].join(' '); },
      contains: name => this.className.split(' ').includes(name)
    };
  }
  appendChild(el) { el.parent = this; this.children.push(el); return el; }
  append(...els) { els.forEach(el => this.appendChild(el)); }
  replaceChildren(...els) { this.children = []; els.forEach(el => this.appendChild(el)); }
  set innerHTML(value) { this.children = []; }
  addEventListener(type, fn) { this.events[type] = fn; }
  setAttribute(name, value) { this.attributes[name] = value; }
  matches(selector) { return this.classList.contains(selector.slice(1)); }
  querySelectorAll(selector) { return this.children.flatMap(el => [...(el.matches(selector) ? [el] : []), ...el.querySelectorAll(selector)]); }
  querySelector(selector) { return this.querySelectorAll(selector)[0]; }
  closest(selector) { return this.matches(selector) ? this : this.parent?.closest(selector); }
}
(async () => {
  const ids = new Map(); const get = id => { if (!ids.has(id)) ids.set(id, new Element()); return ids.get(id); };
  const tabs = ['all', 'pending', 'preparing', 'ready'].map(status => {
    const tab = new Element('button'); tab.dataset.status = status;
    const count = new Element('span'); count.className = 'snc-kitchen-count'; tab.appendChild(count); return tab;
  });
  let now = 0, plays = 0, failFetch = false, failAudio = false;
  const preferences = new Map(); const notices = []; const successes = [];
  const order = (id, kitchen_status, age_seconds) => ({ id, kitchen_status, age_seconds, order_number: 'SNC-' + id, created_at: '2026-11-29 12:00:00', items: [{ name: 'Latte', quantity: 1 }] });
  let orders = [order(10, 'pending', 899), order(11, 'ready', 3600)];
  let lastAudio;
  class Audio {
    constructor() { lastAudio = this; }
    async play() { if (failAudio) throw new Error('Playback blocked'); plays++; }
    pause() {}
  }
  const context = {
    document: { getElementById: get, querySelectorAll: () => tabs, createElement: tag => new Element(tag), currentScript: null, addEventListener(type,fn) { this.events[type]=fn; }, events: {} },
    localStorage: { getItem: key => preferences.get(key) ?? null, setItem: (key, value) => preferences.set(key, value) },
    Audio, AbortSignal, Date: class extends Date { static now() { return now; } },
    window: { setInterval() {}, SncToast: { info: text => notices.push(text), error() {}, success: text => successes.push(text) } },
    fetch: async () => { if (failFetch) throw new Error('Offline'); return { ok: true, json: async () => ({ ok: true, orders }) }; }
  };
  let failFullscreen = false;
  context.document.documentElement = { async requestFullscreen() {
    if(failFullscreen)throw new Error('Denied');
    context.document.fullscreenElement = this;context.document.events.fullscreenchange();
  } };
  context.document.exitFullscreen = async()=>{context.document.fullscreenElement=null;context.document.events.fullscreenchange();};
  const source = fs.readFileSync(require('node:path').join(__dirname, '../assets/js/snc-kitchen.js'), 'utf8');
  vm.createContext(context);
  vm.runInContext(source.replace(/\}\)\(\);\s*$/, 'globalThis.qa={fetchOrders,updateTicketAges,formatAge};})();'), context);
  const settle = () => new Promise(resolve => setImmediate(resolve));
  await settle();
  const grid = get('snc-ticket-grid'); const card = index => grid.children[index];
  assert.equal(plays, 0); assert.equal(notices.length, 0);
  for(const [seconds,label] of [[0,'00:00'],[755,'12:35'],[3599,'59:59'],[3600,'01:00:00'],[90061,'25:01:01'],[-10,'00:00']])assert.equal(context.qa.formatAge(seconds),label);
  assert.equal(get('snc-kitchen-volume-value').textContent,'70%');
  await get('snc-kitchen-fullscreen').events.click();assert.equal(get('snc-kitchen-fullscreen').textContent,'Exit full screen');
  await get('snc-kitchen-fullscreen').events.click();assert.equal(get('snc-kitchen-fullscreen').textContent,'Full screen');
  failFullscreen=true;await get('snc-kitchen-fullscreen').events.click();assert.match(get('snc-kitchen-alert-status').textContent,/Full screen unavailable/);assert(!get('snc-kitchen-fullscreen').disabled);failFullscreen=false;
  await get('snc-kitchen-fullscreen').events.click();context.document.fullscreenElement=null;context.document.events.fullscreenchange();assert.equal(get('snc-kitchen-fullscreen').attributes['aria-pressed'],'false');
  assert(!card(0).classList.contains('snc-ticket--overdue'));
  assert.equal(card(0).querySelector('.snc-ticket__prep-time').textContent,'Not started');
  assert(card(0).querySelector('.snc-ticket__status-icon--pending'));
  assert(card(1).querySelector('.snc-ticket__status-icon--ready'));
  assert.equal(card(1).querySelector('.snc-ticket__completion-note').children[1].textContent,'Ready for serving');
  now = 1000; context.qa.updateTicketAges();
  assert(card(0).classList.contains('snc-ticket--overdue'));
  assert.equal(card(0).querySelector('.snc-ticket__age').textContent, '15:00');
  assert.equal(card(0).querySelector('.snc-ticket__overdue').hidden, false);
  assert.equal(card(0).querySelector('.snc-ticket__overdue').parent.className,'snc-ticket__timer-alerts');
  assert(card(1).querySelector('.snc-ticket__timer-alerts')); 
  assert(!card(1).classList.contains('snc-ticket--overdue'));
  await get('snc-kitchen-sound').events.click(); assert.equal(plays, 1);
  assert.equal(lastAudio.volume,.7);
  get('snc-kitchen-volume').value='25';get('snc-kitchen-volume').events.input();assert.equal(lastAudio.volume,.25);assert.equal(preferences.get('snc-kitchen-volume'),'25');
  get('snc-kitchen-volume').value='0';get('snc-kitchen-volume').events.input();assert.equal(lastAudio.volume,0);assert.match(get('snc-kitchen-alert-status').textContent,/volume is 0%/);
  get('snc-kitchen-volume').value='70';get('snc-kitchen-volume').events.input();
  orders = [...orders, order(12, 'pending', 0)]; await context.qa.fetchOrders(); await settle(); assert.equal(plays, 2);
  await context.qa.fetchOrders(); await settle(); assert.equal(plays, 2);
  orders = [order(10, 'preparing', 900), order(11, 'ready', 3600), order(12, 'preparing', 5)];
  await context.qa.fetchOrders(); await settle(); assert.equal(plays, 2);
  failFetch = true; await context.qa.fetchOrders(); assert.equal(grid.children.length, 3);
  failFetch = false; await context.qa.fetchOrders(); await settle(); assert.equal(plays, 2);
  tabs[3].events.click();
  orders = [...orders, order(13, 'pending', 0)]; await context.qa.fetchOrders(); await settle();
  assert.equal(plays, 3); assert.equal(grid.children.length, 1);
  await get('snc-kitchen-sound').events.click();
  orders = [...orders, order(14, 'pending', 0)]; await context.qa.fetchOrders(); await settle(); assert.equal(plays, 3);
  failAudio = true; await get('snc-kitchen-sound').events.click();
  assert.equal(get('snc-kitchen-sound').textContent, 'Enable sound'); assert.match(get('snc-kitchen-alert-status').textContent, /Sound unavailable/);
  failAudio = false; await get('snc-kitchen-sound').events.click(); assert.equal(get('snc-kitchen-sound').textContent, 'Mute sound');
  tabs[0].events.click();
  const overdueSelect = get('snc-kitchen-overdue');
  overdueSelect.value = '10'; overdueSelect.events.change();
  assert(card(0).classList.contains('snc-ticket--overdue'));
  assert(!card(1).classList.contains('snc-ticket--overdue'));
  assert(!card(grid.children.length - 1).classList.contains('snc-ticket--overdue'));
  assert.equal(preferences.get('snc-kitchen-overdue-minutes'), '10');
  overdueSelect.value='45';overdueSelect.events.change();assert.equal(preferences.get('snc-kitchen-overdue-minutes'),'45');
  overdueSelect.value='60';overdueSelect.events.change();assert.equal(preferences.get('snc-kitchen-overdue-minutes'),'60');
  overdueSelect.value='0';overdueSelect.events.change();assert.equal(preferences.get('snc-kitchen-overdue-minutes'),'60');
  get('snc-kitchen-overdue').value = '20'; get('snc-kitchen-overdue').events.change(); assert(!card(0).classList.contains('snc-ticket--overdue'));
  get('snc-kitchen-overdue').value = '10'; get('snc-kitchen-overdue').events.change(); assert(card(0).classList.contains('snc-ticket--overdue'));
  assert.equal(preferences.get('snc-kitchen-overdue-minutes'), '10');
  assert.equal(preferences.get('snc-kitchen-sound'), 'true');
  orders = [{...order(15,'preparing',1200),table_or_note:'Table 04',preparation_seconds:120,items:[{id:51,name:'Latte',quantity:2,prepared_quantity:1},{id:52,name:'Katsu',quantity:1,prepared_quantity:0}]}];
  await context.qa.fetchOrders();
  assert.equal(card(0).querySelector('.snc-ticket__meta').textContent,'Table 04 · Dine-In');
  assert.equal(card(0).querySelector('.snc-ticket__prep-time').textContent,'02:00');
  assert(card(0).querySelector('.snc-ticket__btn').disabled);
  assert.equal(card(0).querySelector('.snc-ticket__progress-head').children[0].textContent,'Prepared: 1 / 3');
  now+=1000;context.qa.updateTicketAges();assert.equal(card(0).querySelector('.snc-ticket__prep-time').textContent,'02:01');
  const originalFetch=context.fetch;const mutations=[];
  context.fetch=async(url,options={})=>{
    if(options.method==='POST'){
      const payload=JSON.parse(options.body);mutations.push(payload);
      if(payload.action==='all_items')orders[0].items.forEach(item=>{item.prepared_quantity=item.quantity;});
      else if(payload.action==='item')orders[0].items.find(item=>item.id===payload.item_id).prepared_quantity=payload.prepared_quantity;
      else orders[0].kitchen_status=payload.next_status;
      return {ok:true,json:async()=>({ok:true,message:'Saved'})};
    }
    return originalFetch(url,options);
  };
  let check=card(0).querySelector('.snc-ticket__check');check.checked=true;await check.events.change();
  assert.equal(mutations[0].prepared_quantity,2);assert.equal(mutations[0].expected_quantity,1);
  assert.equal(card(0).querySelector('.snc-ticket__prepared-count').textContent,'All 2 prepared');
  assert(card(0).querySelectorAll('.snc-ticket__prepared-step')[1].disabled);
  assert.equal(card(0).querySelector('.snc-ticket__progress-hint'),undefined);
  await card(0).querySelectorAll('.snc-ticket__prepared-step')[0].events.click();
  assert.equal(card(0).querySelector('.snc-ticket__prepared-count').textContent,'1 / 2 prepared');
  await card(0).querySelectorAll('.snc-ticket__prepared-step')[0].events.click();
  assert(card(0).querySelectorAll('.snc-ticket__prepared-step')[0].disabled);
  await card(0).querySelectorAll('.snc-ticket__prepared-step')[1].events.click();
  await card(0).querySelectorAll('.snc-ticket__prepared-step')[1].events.click();
  assert.equal(card(0).querySelector('.snc-ticket__prepared-count').textContent,'All 2 prepared');
  assert(card(0).querySelector('.snc-ticket__btn').disabled);
  check=card(0).querySelectorAll('.snc-ticket__check')[1];check.checked=true;await check.events.change();
  assert(!card(0).querySelector('.snc-ticket__btn').disabled);
  assert.equal(card(0).querySelector('.snc-ticket__completion-note').children[1].textContent,'All items prepared');
  assert(card(0).querySelector('.snc-ticket__badge').querySelector('.snc-ticket__status-icon--preparing'));
  assert.equal(successes.length,0);
  await card(0).querySelector('.snc-ticket__btn').events.click();
  assert.equal(successes.length,1);
  assert.equal(orders[0].kitchen_status,'ready');
  assert.equal(card(0).querySelector('.snc-ticket__completion-note').children[1].textContent,'Ready for serving');
  now+=10000;context.qa.updateTicketAges();assert.equal(card(0).querySelector('.snc-ticket__prep-time').textContent,'02:00');
  assert.equal(card(0).querySelector('.snc-ticket__check'),undefined);
  assert.equal(card(0).querySelectorAll('.snc-ticket__prepared-step').length,0,'Ready cards have no quantity buttons');
  assert.equal(card(0).querySelector('.snc-ticket__prepared-count'),undefined,'Ready cards omit redundant per-item preparation counts');
  assert.equal(card(0).querySelectorAll('.snc-ticket__prepared-icon').length,2);
  assert.match(card(0).querySelector('.snc-ticket__prepared-icon').attributes['aria-label'],/prepared/);
  assert.equal(card(0).querySelector('.snc-ticket__prepare-all'),undefined);
  orders=[{...order(16,'preparing',100),items:[{id:61,name:'Latte',quantity:3,prepared_quantity:1},{id:62,name:'Tea',quantity:2,prepared_quantity:2}]}];
  await context.qa.fetchOrders();
  assert(card(0).querySelector('.snc-ticket__btn').disabled);
  await card(0).querySelector('.snc-ticket__prepare-all').events.click();
  const bulk=mutations.at(-1);
  assert.equal(bulk.action,'all_items');assert.equal(bulk.order_id,16);
  assert.deepEqual(JSON.parse(JSON.stringify(bulk.expected_items)),[{id:61,prepared_quantity:1},{id:62,prepared_quantity:2}]);
  assert.equal(orders[0].kitchen_status,'preparing');
  assert.equal(card(0).querySelector('.snc-ticket__prepare-all'),undefined);
  assert(!card(0).querySelector('.snc-ticket__btn').disabled);
  assert.equal(card(0).querySelector('.snc-ticket__progress-head').children[0].textContent,'Prepared: 5 / 5');
  orders=[{...order(17,'pending',10),items:[{id:71,name:'Latte',quantity:2,prepared_quantity:0}]}];await context.qa.fetchOrders();
  assert.equal(card(0).querySelector('.snc-ticket__prepare-all'),undefined);
  assert.equal(card(0).querySelector('.snc-ticket__prepared-control'),undefined,'Pending cards show only ordered quantities');
  console.log('PASS: per-order Mark all prepared handles multiple units and completed items, enables Mark Ready separately, and is absent on Pending/Ready orders.');
  console.log('PASS: checklist progress, multi-unit preparation, Ready gating, prominent table labels, ticking preparation and frozen Ready timers.');
  console.log('PASS: quiet initial load, new arrivals, refresh/status deduplication, filter-independent sounds, mute, playback recovery, failed refresh retention, overdue boundary, Ready exclusion, saved preferences, timer formatting, volume levels, fullscreen entry/exit, Escape synchronization, and fullscreen failure recovery.');
})().catch(error => { console.error(error); process.exitCode = 1; });

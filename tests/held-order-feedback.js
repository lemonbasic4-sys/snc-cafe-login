const fs = require('node:fs'), vm = require('node:vm'), assert = require('node:assert/strict');
const source = fs.readFileSync(require('node:path').join(__dirname, '../assets/js/snc-pos.js'), 'utf8');
function extract(name) {
  const start = source.indexOf('  async function ' + name + '(');
  return source.slice(start, source.indexOf('\n  }', start) + 4);
}
(async () => {
  const toasts = [], posts = [];
  let confirm = false, fail = false, issues = [], closed = 0, focused = 0, loads = 0, question = '';
  const cart = new Map();
  const context = {
    cart, discountBusy: false, heldCartRef: null,
    discountLocked: () => context.discountBusy,
    window: { confirm: text => {question=text;return confirm;}, SncToast: Object.fromEntries(['success', 'warning', 'error'].map(type => [type, (message, title) => toasts.push({ type, message, title })])) },
    document: { getElementById: () => ({ focus: () => focused++ }) },
    discountFetch: async () => {
      if (fail) throw Error('Connection failed');
      return { cart: { id: 2, revision: 3, items: [{ id: 8, name: 'Latte', price: 9900, qty: 2 }], order_type: 'dine_in', table_or_note: 'Table 4', payment_method: 'cash', discount: { kind: 'none' }, issues } };
    },
    heldCartPost: async payload => { if (fail) throw Error('Remove failed'); posts.push(payload); },
    updatePaymentDisplay() {}, resetCurrentCart: () => {cart.clear();context.heldCartRef=null;}, renderCart() {},
    lineKey: id => id, orderTypeEl: {}, noteEl: {}, payMethodEl: { options: [{ value: 'cash' }] },
    checkoutStatus: {}, heldEls: { status: {} },
    closeHeldOrders: () => closed++, loadHeldOrders: async () => loads++
  };
  vm.createContext(context);
  vm.runInContext(extract('resumeGeneralOrder') + '\n' + extract('dismissGeneralOrder'), context);
  await context.resumeGeneralOrder(2);
  assert.equal(cart.get(8).qty, 2);
  assert.equal(toasts.at(-1).title, 'Order Resumed');
  assert.equal(closed, 1); assert.equal(focused, 1);
  cart.clear(); issues = ['Price changed.'];
  await context.resumeGeneralOrder(2);
  assert.equal(toasts.at(-1).type, 'warning');
  assert.match(toasts.at(-1).message, /Price changed/);
  cart.clear(); fail = true;
  await context.resumeGeneralOrder(2);
  assert.equal(toasts.at(-1).title, 'Unable to Resume');
  assert.equal(context.discountBusy, false);
  fail = false;
  await context.dismissGeneralOrder({ id: 2, revision: 3 });
  assert.equal(posts.length, 0, 'cancelled confirmation sends no removal');
  assert.equal(loads, 0);
  confirm = true;
  await context.dismissGeneralOrder({ id: 2, revision: 3 });
  assert.equal(posts.length, 1); assert.equal(posts[0].held_cart.revision, 3);
  assert.equal(loads, 1); assert.equal(toasts.at(-1).title, 'Hold Removed');
  fail = true;
  await context.dismissGeneralOrder({ id: 3, revision: 1 });
  assert.equal(toasts.at(-1).title, 'Hold Not Removed');
  assert.equal(context.discountBusy, false);
  fail=false;confirm=false;cart.set(8,{qty:2});context.heldCartRef={id:4,revision:1};
  await context.dismissGeneralOrder({id:4,revision:1});
  assert.match(question,/clear its resumed Current Order/);
  assert.equal(cart.size,1,'cancelling keeps the resumed cart');
  assert.equal(context.heldCartRef.id,4);
  confirm=true;fail=true;
  await context.dismissGeneralOrder({id:4,revision:1});
  assert.equal(cart.size,1,'failed removal keeps the resumed cart');
  assert.equal(context.heldCartRef.id,4);
  fail=false;
  await context.dismissGeneralOrder({id:5,revision:1});
  assert.equal(cart.size,1,'removing another hold preserves Current Order');
  assert.equal(context.heldCartRef.id,4);
  await context.dismissGeneralOrder({id:4,revision:1});
  assert.equal(cart.size,0,'removing the resumed hold clears Current Order');
  assert.equal(context.heldCartRef,null);
  assert.match(context.checkoutStatus.textContent,/Current Order cleared/);
  console.log('PASS: current hold removal clears its cart only after success; cancellation, failures, and unrelated holds preserve the current cart.');
  console.log('PASS: resume notifications, review warnings, removal cancellation, confirmed removal, and error feedback.');
})().catch(error => { console.error(error); process.exitCode = 1; });

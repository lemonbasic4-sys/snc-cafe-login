const fs = require('node:fs'), vm = require('node:vm'), assert = require('node:assert/strict');
const handlers = {};
vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname, '../assets/js/snc-approvals.js'), 'utf8'), {
  document: {
    addEventListener: (name, handler) => handlers[name] = handler,
    getElementById: () => null
  }
});
const button = { tagName: 'BUTTON', disabled: false, textContent: 'Confirm Approval & Void' };
const close = { tagName: 'A', setAttribute(name, value) { this[name] = value; } };
const review = { querySelectorAll: () => [button, close] };
const form = {
  dataset: {}, matches: () => true, closest: () => review,
  setAttribute(name, value) { this[name] = value; }
};
let prevented = false;
handlers.submit({ target: form, submitter: button, preventDefault() { prevented = true; } });
assert.equal(prevented, false, 'first decision uses normal server form submission');
assert.equal(form.dataset.saving, 'true', 'saving state activates the dialog close guard');
assert.equal(form['aria-busy'], 'true');
assert.equal(button.disabled, true);
assert.equal(close['aria-disabled'], 'true');
assert.equal(button.textContent, 'Saving decision…');
handlers.submit({ target: form, submitter: button, preventDefault() { prevented = true; } });
assert.equal(prevented, true, 'duplicate decision submissions are blocked');
console.log('PASS: void review saving feedback, close guard state, and duplicate-submit prevention.');

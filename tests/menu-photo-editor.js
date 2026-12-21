const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

(async () => {
  const script = fs.readFileSync(require('node:path').join(__dirname, '../assets/js/snc-menu.js'), 'utf8');
  const drawing = [];
  const context2d = { clearRect() {}, drawImage(image) { drawing.push(image); } };
  const canvas = { width: 800, height: 450, getContext: () => context2d, addEventListener() {} };
  const original = { type: 'image/jpeg', size: 1200 };
  const zoom = { current: '100', get value() { return this.current; }, set value(value) { this.current = String(value); } };
  const context = {
    photo: null, originalBlob: null, savedCrop: null, existingPhoto: 'image?source=1', cropNeedsSave: false, revision: 0,
    panX: 0, panY: 0, drag: null, canvas, zoom,
    preview: { width: 800, height: 450, getContext: () => context2d },
    placeholder: {}, feedback: {}, saveItem: {}, uploadLabel: {}, uploadName: {}, upload: { files: [] }, updateCard() {},
    editor: { querySelector: () => ({}), hidden: true },
    fetch: async () => ({ ok: true, headers: { get: () => '{"zoom":150,"panX":25,"panY":-10,"frame":"16:9"}' }, blob: async () => original }),
    createImageBitmap: async () => ({ width: 1600, height: 1200, close() {} }),
  };
  vm.createContext(context);
  // Exercise the actual crop/load functions without opening a browser or saving menu records.
  vm.runInContext(script.slice(script.indexOf('  function photoAdjusted()'), script.indexOf("  upload.addEventListener('change'")), context);
  await context.loadPhoto();
  assert.equal(context.originalBlob, original);
  assert.equal(context.uploadLabel.textContent, 'Replace photo');
  assert.equal(context.photo.width, 1600, 'editor loads original resolution');
  assert.equal(zoom.value, '150');
  assert.equal(context.panX, 25);
  assert.equal(context.photoAdjusted(), false, 'opening a saved crop does not mark it changed');
  assert.equal(drawing.at(-1), canvas, 'saved crop is reflected in the preview');
  assert.equal(context.preview.width/context.preview.height,16/9,'preview uses the export frame');
  zoom.value = '175';
  context.drawPhoto();
  assert.equal(context.photoAdjusted(), true, 'existing crop can be changed again');
  context.resetPhoto();
  assert.equal(context.cropState().zoom,100);
  assert.equal(context.panX,0);assert.equal(context.panY,0);
  assert.equal(context.photoAdjusted(), true, 'resetting saved crop must persist the original');
  assert.equal(drawing.at(-1), canvas, 'reset still previews the exact exported frame');
  context.fetch=async()=>({ok:true,headers:{get:()=>'{"zoom":150,"panX":25,"panY":-10}'},blob:async()=>original});
  await context.loadPhoto();
  assert.equal(context.photoAdjusted(),true,'legacy crop is converted to the matching frame on the next save');
  original.name = 'replacement.jpg';
  context.upload.files = [original];
  await context.loadPhoto();
  assert.equal(context.panX, 0, 'replacement upload clears old crop');
  assert.equal(context.photoAdjusted(), false);
  assert.equal(context.editor.hidden, false);
  assert.equal(context.uploadName.textContent, 'replacement.jpg');
  context.upload.files = []; context.existingPhoto = null;
  await context.loadPhoto();
  assert.equal(context.uploadLabel.textContent, 'Upload photo');
  assert.equal(context.uploadName.textContent, '');
  console.log('PASS: matching 16:9 preview/export, saved crop reload, legacy conversion, original reset, and replacement upload.');
})().catch(error => { console.error(error); process.exitCode = 1; });

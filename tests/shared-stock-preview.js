const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const total={value:''},previews=[{},{}];
const inputs=['Small','Medium'].map((size,i)=>({value:'',dataset:{size},closest:()=>({querySelector:()=>previews[i]})}));
const form={dataset:{sharedStock:'1000.000'},querySelector:()=>total,querySelectorAll:()=>inputs,addEventListener(type,fn){this.update=fn;}};
vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname,'../assets/js/snc-shared-stock.js'),'utf8'),{document:{querySelectorAll:()=>[form]}});
assert(previews.every(p=>p.hidden));
total.value='1000';inputs[0].value='100';inputs[1].value='150';form.update();
assert.equal(previews[0].textContent,'Enough for 10 small servings');assert.equal(previews[1].textContent,'Enough for 6 medium servings');
total.value='0';form.update();assert.equal(previews[0].textContent,'Enough for 0 small servings');
total.value='0.3';inputs[0].value='0.1';form.update();assert.equal(previews[0].textContent,'Enough for 3 small servings','Decimal grams use integer milli-units');
inputs[0].value='0';form.update();assert(previews[0].hidden);
form.querySelector=()=>null; // Existing management uses its recorded balance instead of a starting-stock input.
const savedForm={...form,addEventListener(type,fn){this.update=fn;}};inputs[0].value='1000';inputs[0].dataset.size='';
vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname,'../assets/js/snc-shared-stock.js'),'utf8'),{document:{querySelectorAll:()=>[savedForm]}});
assert.equal(previews[0].textContent,'Enough for 1 serving');
console.log('PASS: live size estimates, blank and zero stock, exact decimal grams, and existing single-size balances.');

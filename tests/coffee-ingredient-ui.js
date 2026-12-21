const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const el=()=>({events:{},dataset:{},value:'',addEventListener(name,fn){this.events[name]=fn;},setAttribute(){},focus(){}});
const ids=new Map(),get=id=>{if(!ids.has(id))ids.set(id,el());return ids.get(id);};
const rows=[],form=get('snc-recipe-form'),lines=get('snc-recipe-lines'),dialog=get('snc-new-coffee-ingredient'),create=get('snc-new-coffee-ingredient-form');
form.dataset.coffeeRecipe='true';form.elements={stock_tracking:Object.assign(el(),{value:'recipe'}),csrf_token:{value:'qa-csrf'}};
const options=[],templateSelect={options,append(option){options.push(option);}};
function newRow(){
  const select=Object.assign(el(),{options:[{value:'',textContent:'Choose',dataset:{}},...options],setCustomValidity(){}});
  Object.defineProperty(select,'selectedOptions',{get(){return this.options.filter(option=>option.value===this.value);}});
  const input=el(),unit=el(),remove=el(),warning=el();
  return {select,input,unit,querySelector(selector){return {select,input,'[data-recipe-unit]':unit,'[data-remove-ingredient]':remove,'[data-ingredient-warning]':warning}[selector]||null;}};
}
const content={querySelector(selector){if(selector==='option[data-unit]')return options[0]||null;return templateSelect;},cloneNode:()=>newRow()};
get('snc-recipe-row-template').content=content;
lines.querySelectorAll=selector=>selector==='select'?rows.map(row=>row.select):rows;
lines.append=row=>{rows.push(row);lines.lastElementChild=row;};
dialog.showModal=()=>dialog.open=true;dialog.close=()=>dialog.open=false;
const cancel=el(),submit=el();dialog.querySelector=()=>cancel;create.querySelector=()=>submit;
create.elements={name:el(),base_unit:Object.assign(el(),{value:'g'}),quantity:Object.assign(el(),{value:'18'}),request_key:el()};create.reset=()=>{create.elements.name.value='';create.elements.quantity.value='';};
class FormDataMock{constructor(){this.values=[['action','ingredient'],['item_id','1'],['name',create.elements.name.value],['base_unit','g'],['request_key',create.elements.request_key.value]];}[Symbol.iterator](){return this.values[Symbol.iterator]();}}
let posts=0;
const context={document:{getElementById:get,createElement:()=>el()},window:{addEventListener(){}},crypto:{getRandomValues:bytes=>bytes.fill(1)},Uint8Array,FormData:FormDataMock,AbortSignal:{timeout(){}},fetch:async(url,options)=>{
  posts++;assert.equal(url,'../api/coffee-ingredient.php');assert.equal(options.headers['X-CSRF-Token'],'qa-csrf');assert.equal(JSON.parse(options.body).name,'Beans');return {ok:true,json:async()=>({ok:true,ingredient:{id:9,name:'Beans',base_unit:'g',is_active:1}})};
}};
vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname,'../assets/js/snc-recipe.js'),'utf8'),context);
async function run(){
  const add=get('snc-add-recipe-ingredient');assert.equal(add.disabled,false,'First ingredient can be added without existing options');
  add.events.click();assert(dialog.open);create.elements.name.value='Beans';create.elements.quantity.value='18';
  await create.events.submit({preventDefault(){}});
  assert.equal(posts,1);assert.equal(rows.length,1);assert.equal(rows[0].select.value,'9');assert.equal(rows[0].unit.textContent,'g');assert.equal(dialog.open,false);assert.equal(get('snc-save-recipe').disabled,false);
  assert.equal(options[0].textContent,'Beans');assert.equal(submit.disabled,false);
  assert.equal(rows[0].input.value,'18');assert.equal(get('snc-save-recipe').textContent,'Continue to Stock');
  add.events.click();create.elements.name.value='Beans';create.elements.quantity.value='10';await create.events.submit({preventDefault(){}});
  assert.equal(posts,1);assert.equal(rows.length,1);assert(dialog.open,'Duplicate stays open with a helpful message');assert.match(get('snc-new-coffee-message').textContent,/already in the recipe/);
  rows.splice(0);await create.events.submit({preventDefault(){}});
  assert.equal(posts,1,'Reusing a coffee ingredient makes no create request');assert.equal(rows.length,1);assert.equal(rows[0].input.value,'10');assert.equal(dialog.open,false);
  add.events.click();create.elements.name.value='Cup';create.elements.base_unit.value='pcs';create.elements.base_unit.events.change();create.elements.quantity.value='0.5';
  assert.equal(create.elements.quantity.step,'1');await create.events.submit({preventDefault(){}});assert.equal(posts,1);assert.match(get('snc-new-coffee-message').textContent,/whole numbers/);
  console.log('PASS: one Add Ingredient action collects per-cup quantity, creates coffee-owned stock, reuses existing ingredients, blocks duplicates and rejects fractional pieces.');
}
run().catch(error=>{console.error(error);process.exitCode=1;});

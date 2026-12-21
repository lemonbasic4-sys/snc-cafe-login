const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync(require('node:path').join(__dirname,'../assets/js/snc-pos.js'),'utf8');
function extract(name){const start=source.indexOf('  function '+name+'(');return source.slice(start,source.indexOf('\n  }',start)+4);}
class Element{
  constructor(){this.children=[];this.attributes={};this.events={};this.value='';this.dataset={};}
  set innerHTML(value){this.children=[];}
  appendChild(child){this.children.push(child);return child;}
  setAttribute(name,value){this.attributes[name]=value;}
  getAttribute(name){return this.attributes[name];}
  addEventListener(name,handler){this.events[name]=handler;}
  matches(){return false;}
}
const ids=new Map(),get=id=>{if(!ids.has(id))ids.set(id,new Element());return ids.get(id);};
const cart=new Map(),cartList=new Element();
const elements=()=>{const all=[];function visit(el){all.push(el);el.children.forEach(visit);}visit(cartList);return all;};
const discountEls=Object.fromEntries(['choice','type','value','reason','remove','load','heading','panel','apply','refresh'].map(key=>[key,new Element()]));
const context={
  cart,cartList,cartCount:get('count'),paymentShortfall:get('shortfall'),discountEls,
  requestedCart:null,discountState:null,discountRetry:null,holdRetry:null,pendingCheckout:null,isSubmitting:false,discountBusy:false,
  menuButtons:[],cashShortcuts:[],holdOrderBtn:new Element(),orderTypeEl:new Element(),noteEl:new Element(),clearBtn:new Element(),
  payMethodEl:Object.assign(new Element(),{value:'cash'}),tenderedEl:new Element(),changeEl:new Element(),totalEl:new Element(),submitBtn:new Element(),
  getTotal:()=>Array.from(cart.values()).reduce((sum,item)=>sum+item.price*item.qty,0),
  getSubtotal:()=>context.getTotal(),discountAmount:()=>0,activeHeldId:()=>0,discountLocked:()=>context.discountBusy,
  formatPeso:value=>'₱'+Number(value).toFixed(2),renderDiscountDisplay(){},updateProductIndicator(){},playClickSound(){},
  document:{getElementById:get,createElement:()=>new Element(),querySelectorAll:()=>elements().filter(el=>el.className==='snc-cart-remove')}
};
vm.createContext(context);vm.runInContext(extract('updatePaymentDisplay')+'\n'+extract('renderCart'),context);
context.renderCart();
assert.equal(context.cartCount.textContent,'0 items');assert.equal(discountEls.panel.open,false);
assert.equal(discountEls.heading.attributes['aria-disabled'],'true');assert(discountEls.choice.disabled);
cart.set(1,{name:'Americano',qty:2,price:99});cart.set(2,{name:'Latte',qty:1,price:169});
context.renderCart();assert.equal(context.cartCount.textContent,'3 items');assert(!discountEls.choice.disabled);
context.tenderedEl.value='300';context.updatePaymentDisplay();assert.equal(context.paymentShortfall.textContent,'₱67.00 more needed');assert(!context.paymentShortfall.hidden);
context.tenderedEl.value='367';context.updatePaymentDisplay();assert(context.paymentShortfall.hidden);
context.tenderedEl.value='500';context.updatePaymentDisplay();assert.equal(context.changeEl.textContent,'₱133.00');assert(context.paymentShortfall.hidden);
context.payMethodEl.value='gcash';context.updatePaymentDisplay();assert(context.paymentShortfall.hidden);
context.discountBusy=true;context.renderCart();let remove=elements().find(el=>el.className==='snc-cart-remove');assert(remove.disabled);remove.events.click();assert.equal(cart.size,2);
context.discountBusy=false;context.renderCart();remove=elements().find(el=>el.className==='snc-cart-remove');remove.events.click();assert.equal(cart.size,1);assert.equal(context.cartCount.textContent,'1 item');
elements().find(el=>el.className==='snc-cart-remove').events.click();assert.equal(context.cartCount.textContent,'0 items');assert(context.paymentShortfall.hidden);assert.equal(discountEls.panel.open,false);
console.log('PASS: quantity-aware count, removal and checkout locks, empty-cart discount state, and cash shortfall/change feedback.');

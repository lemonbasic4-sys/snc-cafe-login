const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync(require('node:path').join(__dirname,'../assets/js/snc-pos.js'),'utf8');
class Element {
  constructor(){this.events={};this.children=[];this.value='';this.textContent='';}
  addEventListener(type,fn){(this.events[type]??=new Set()).add(fn);}
  removeEventListener(type,fn){this.events[type]?.delete(fn);}
  fire(type){for(const fn of [...(this.events[type]||[])])fn();}
  append(...children){this.children.push(...children);}
  replaceChildren(){this.children=[];}
  showModal(){this.open=true;}
  close(){this.open=false;this.fire('close');}
  focus(){}
}
const elements=new Map(),get=id=>{if(!elements.has(id))elements.set(id,new Element());return elements.get(id);};
const context={document:{getElementById:get,createElement:()=>new Element()},window:{},Promise,
  cart:new Map([[1,{id:1,name:'Latte <safe>',qty:2,price:100,notes:'Less ice'}]]),
  orderTypeEl:{value:'dine_in'},noteEl:{value:'Table 4'},payMethodEl:{value:'cash',selectedOptions:[{textContent:'Cash'}]},
  formatPeso:n=>'₱'+Number(n).toFixed(2),getSubtotal:()=>200,discountAmount:()=>20,
  discountState:{name:'Promo',status:'direct',config:{kind:'preset',preset_id:1,preset_revision:1}},
};
vm.createContext(context);
const start=source.indexOf('  function confirmCheckout('),end=source.indexOf("  submitBtn.addEventListener('click', async () => {",start);
vm.runInContext(source.slice(start,end),context);
async function run(){
  let result=context.confirmCheckout(180,'cash',200);
  assert(get('snc-checkout-confirm').open);
  assert.equal(get('snc-confirm-total').textContent,'₱180.00');
  assert.equal(get('snc-confirm-change').textContent,'₱20.00');
  assert.equal(get('snc-confirm-context').textContent,'Dine-in · Table 4');
  assert.equal(get('snc-confirm-count').textContent,'2 items');
  assert.equal(get('snc-confirm-items').children[0].children[1].textContent,'2');
  assert.equal(get('snc-confirm-items').children[0].children[0].children[0].textContent,'Latte <safe>');
  get('snc-confirm-back').fire('click');assert.equal(await result,false);
  result=context.confirmCheckout(180,'cash',200);get('snc-checkout-confirm').close();assert.equal(await result,false);
  result=context.confirmCheckout(180,'card',180);assert(get('snc-confirm-change-row').hidden);
  get('snc-confirm-send').fire('click');assert.equal(await result,true);
  assert.equal(get('snc-confirm-send').events.click.size,0);
  console.log('PASS: accurate summary, safe item text, Back/Escape cancellation, non-cash display and listener cleanup.');

  let listener,posts=0,reviews=0,resolveReview;
  Object.assign(context,{submitBtn:{addEventListener:(type,fn)=>listener=fn,focus(){}},
    tenderedEl:{value:'200'},isSubmitting:false,pendingCheckout:null,discountBusy:false,discountRetry:null,holdRetry:null,
    heldCartRef:null,csrfInput:{value:'qa'},checkoutStatus:{},getTotal:()=>180,playClickSound(){},updatePaymentDisplay(){},
    checkoutKey:()=> 'test-key',AbortSignal:{timeout(){}},
    confirmCheckout:()=>{reviews++;return new Promise(resolve=>resolveReview=resolve);},
    fetch:async()=>{posts++;throw Error('simulated interrupted response');}});
  const finish=source.indexOf('\n  renderCart();',end);
  vm.runInContext(source.slice(end,finish),context);
  let sending=listener();assert.equal(posts,0);assert.equal(context.pendingCheckout,null);
  await listener();assert.equal(reviews,1,'second click cannot open another review');
  resolveReview(false);await sending;assert.equal(posts,0);assert.equal(context.isSubmitting,false);
  sending=listener();resolveReview(true);await sending;assert.equal(posts,1);
  const request=context.pendingCheckout;assert(request);
  await listener();assert.equal(posts,2);assert.equal(reviews,2,'retry bypasses repeated confirmation');
  assert.equal(context.pendingCheckout,request,'retry preserves original request identity');
  console.log('PASS: no checkout before confirmation, cancellation sends nothing, double clicks blocked, network retries preserve request.');
}
run().catch(error=>{console.error(error);process.exitCode=1;});

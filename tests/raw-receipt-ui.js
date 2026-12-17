const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
(async()=>{
  const elements=new Map();
  const get=id=>{if(!elements.has(id))elements.set(id,{value:'58',textContent:'',events:{},addEventListener(type,fn){this.events[type]=fn;}});return elements.get(id);};
  const requests=[];let fail=false,browserPrints=0;
  const context={location:{href:'http://localhost/snc-cafe-login/cashier/receipt.php?order_id=1'},AbortSignal,TypeError,
    document:{getElementById:get,body:{classList:{toggle(){}}}},window:{print(){browserPrints++;},confirm:()=>true},
    fetch:async(url,options)=>{
      requests.push({url,options});
      if(url.startsWith('http://127.0.0.1:8765')){
        if(fail)throw new TypeError('Helper unavailable');
        return {ok:true,json:async()=>({ok:true,message:'Receipt sent to queue.'})};
      }
      return {ok:true,json:async()=>({ok:true,payload:'signed-receipt',signature:'signature'})};
    }
  };
  vm.createContext(context);vm.runInContext(fs.readFileSync(require('node:path').join(__dirname,'../assets/js/snc-receipt.js'),'utf8'),context);
  const print=get('snc-print-receipt');fail=true;
  await print.events.click();assert.equal(requests.length,2);assert.match(get('snc-raw-print-status').textContent,/Unable to confirm/);assert.equal(browserPrints,0);
  const originalBody=requests[1].options.body;fail=false;
  await print.events.click();assert.equal(requests.length,3);assert.equal(requests[2].options.body,originalBody);assert(print.disabled);
  const settle=()=>new Promise(resolve=>setImmediate(resolve));
  get('snc-reprint-receipt').events.click();await settle();assert.equal(requests.length,5);assert.equal(requests[3].url,context.location.href);
  get('snc-browser-print').events.click();assert.equal(browserPrints,1);
  console.log('PASS: authenticated receipt request, same-job retry, explicit reprint, and separate browser fallback; no automatic fallback printing.');
})().catch(error=>{console.error(error);process.exitCode=1;});

const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
(async()=>{
  const badge={};const link={attributes:{},setAttribute(k,v){this.attributes[k]=v;},removeAttribute(k){delete this.attributes[k];},querySelector(){return badge;}};
  const toasts=[];const requests=[];let poll;let fail=false;
  let notices=[{id:1,event_type:'void_rejected',title:'Existing notice',message:'Earlier notification'}];
  const context={URL,AbortSignal,document:{querySelectorAll:()=>[link],currentScript:{src:'http://localhost/assets/js/snc-inbox.js'},hidden:false,addEventListener(){}},window:{setInterval(fn){poll=fn;},addEventListener(){},SncToast:{info:(message,options)=>toasts.push({message,options})}},fetch:async url=>{
    const after=new URL(url).searchParams.get('after');requests.push(after);
    if(fail)throw new Error('Offline');
    return {ok:true,status:200,json:async()=>({ok:true,viewer:'1:cashier',unread:notices.length,latest:notices.at(-1).id,through:notices.at(-1).id,notices:after===null?[]:notices.filter(n=>n.id>Number(after))})};
  }};
  vm.createContext(context);vm.runInContext(fs.readFileSync(require('node:path').join(__dirname,'../assets/js/snc-inbox.js'),'utf8'),context);
  await new Promise(resolve=>setImmediate(resolve));assert.equal(toasts.length,0);assert.equal(badge.textContent,'1');
  notices.push({id:2,event_type:'order_ready',title:'Order #0281 is ready',message:'Table 4 · Dine-In · Ready for pickup from the kitchen.'});
  await poll();assert.equal(toasts.length,1);assert.equal(toasts[0].options.title,'Order #0281 is ready');assert.match(toasts[0].message,/Table 4/);assert.equal(badge.textContent,'2');
  await poll();assert.equal(toasts.length,1);
  fail=true;await poll();assert.match(link.title,/unavailable/);
  notices.push({id:3,event_type:'order_ready',title:'Order #0282 is ready',message:'Takeout · Ready for pickup.'});fail=false;await poll();assert.equal(toasts.length,2);assert.equal(requests.at(-1),'2');
  notices.push({id:4,event_type:'order_ready',title:'Order #0283 is ready',message:'Table 7'}, {id:5,event_type:'order_ready',title:'Order #0284 is ready',message:'Table 8'});
  await poll();assert.equal(toasts.length,3);assert.equal(toasts[2].options.title,'2 orders are ready');
  context.document.hidden=true;const count=requests.length;await poll();assert.equal(requests.length,count);
  console.log('PASS: ready popup details, unread badge, quiet initial load, no duplicate polling alerts, failed-request recovery, batched ready notifications, and hidden-page suspension.');
})().catch(error=>{console.error(error);process.exitCode=1;});

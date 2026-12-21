const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict'),path=require('node:path');
const root=path.join(__dirname,'..');
const page=fs.readFileSync(path.join(root,'admin/approvals.php'),'utf8');
const scripts=Array.from(page.matchAll(/assets\/js\/(snc-(?:void-request|approvals)\.js)/g),match=>match[1]);
assert.equal(scripts.length,2,'load both scripts in the same order as the owner page');
(async()=>{
  for(const order of [scripts,[...scripts].reverse()]){
    const handlers={};
    const context={window:{},document:{
      addEventListener:(name,handler)=>(handlers[name]??=[]).push(handler),getElementById:()=>null
    }};
    vm.createContext(context);
    for(const file of order)vm.runInContext(fs.readFileSync(path.join(root,'assets/js',file),'utf8'),context);
    for(const decision of ['approved','rejected']){
      const button={tagName:'BUTTON',disabled:false,textContent:decision==='approved'?'Confirm Approval & Void':'Confirm Rejection'};
      const close={tagName:'A',setAttribute(name,value){this[name]=value;}};
      const review={querySelectorAll:()=>[button,close]};
      const form={
        dataset:{},matches:selector=>selector==='[data-approval-decision]',getAttribute:()=> 'post',
        closest:()=>review,setAttribute(name,value){this[name]=value;}
      };
      let prevented=false;
      const event={target:form,submitter:button,preventDefault(){prevented=true;}};
      for(const handler of handlers.submit)await handler(event);
      assert.equal(prevented,false,decision+': first decision must reach the server');
      assert.equal(form.dataset.saving,'true');assert.equal(form['aria-busy'],'true');
      assert(button.disabled);assert.equal(close['aria-disabled'],'true');
      assert.equal(button.textContent,'Saving decision…');
      for(const handler of handlers.submit)await handler(event);
      assert.equal(prevented,true,decision+': repeated submission must be blocked');
    }
  }
  console.log('PASS: combined owner-page scripts allow first approval/rejection, block repeats, and retain saving feedback in either script order.');
})().catch(error=>{console.error(error);process.exitCode=1;});

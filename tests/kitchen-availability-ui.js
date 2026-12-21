const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
class Element{
  constructor(){this.children=[];this.events={};this.attributes={};this.value='';this.open=false;}
  append(...children){this.children.push(...children);}
  replaceChildren(...children){this.children=children;}
  setAttribute(key,value){this.attributes[key]=value;}
  addEventListener(key,handler){this.events[key]=handler;}
  focus(){this.focused=true;}
  showModal(){this.open=true;}
  close(){this.open=false;}
}
(async()=>{
  const ids=new Map(),get=id=>{if(!ids.has(id))ids.set(id,new Element());return ids.get(id);};
  get('snc-availability-filter').value='all';
  let data=[{id:1,name:'Latte',category:'Coffee',has_image:1,availability_status:'available',availability_revision:1,sizes:{Small:'available',Medium:'temporarily_unavailable',Large:'sold_out'}}];
  const posts=[],successes=[],errors=[];let fail=false,release;
  const context={AbortSignal,document:{getElementById:get,createElement:()=>new Element()},window:{setInterval(){},SncToast:{success:text=>successes.push(text),error:text=>errors.push(text)}},
    fetch:async(url,options)=>{
      if(options.method==='POST'){
        const body=JSON.parse(options.body);posts.push(body);
        if(fail)return {ok:false,json:async()=>({ok:false,message:'Availability changed on another screen.'})};
        await new Promise(resolve=>{release=resolve;});
        const item=data[0];if(body.size)item.sizes[body.size]=body.status;else item.availability_status=body.status;
        item.availability_revision++;
        return {ok:true,json:async()=>({ok:true,item:JSON.parse(JSON.stringify(item))})};
      }
      return {ok:true,json:async()=>({ok:true,items:JSON.parse(JSON.stringify(data))})};
    }
  };
  vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname,'../assets/js/snc-kitchen-availability.js'),'utf8'),context);
  const settle=()=>new Promise(resolve=>setImmediate(resolve));
  const all=()=>{const out=[];const visit=node=>{out.push(node);node.children.forEach(visit);};visit(get('snc-availability-list'));return out;};
  const switches=()=>all().filter(node=>node.attributes.role==='switch');
  get('snc-availability-open').events.click();await settle();
  assert.equal(switches().length,4,'product plus individual size settings remain available');
  const photos=()=>all().filter(node=>node.className==='snc-availability-photo');
  assert.equal(photos().length,4);assert.equal(photos()[0].src,'../api/menu-image.php?id=1');
  photos()[0].events.error();assert.match(all().find(node=>node.className==='snc-availability-photo is-placeholder').src,/snc-dreamcatcher-emblem.svg/);
  assert.equal(switches()[0].attributes['aria-checked'],'true');
  const old=switches()[0],pending=old.events.click();
  assert(switches().every(node=>node.disabled),'all switches lock while saving');
  await old.events.click();assert.equal(posts.length,1,'repeated clicks cannot duplicate writes');
  assert.equal(posts[0].status,'temporarily_unavailable');assert.equal(posts[0].expected_revision,1);
  release();await pending;
  assert.equal(switches()[0].attributes['aria-checked'],'false');assert.equal(successes.length,1);
  assert.equal(photos().length,4,'photos remain after saving availability');
  assert(switches()[0].focused,'keyboard focus returns after saving');
  const sized=switches()[2].events.click();release();await sized;
  assert.equal(posts[1].size,'Medium');assert.equal(posts[1].expected_revision,2);assert.equal(posts[1].status,'available');
  get('snc-availability-filter').value='unavailable';get('snc-availability-filter').events.change();
  assert.equal(switches().length,2,'Unavailable filter includes paused and historical sold-out settings');
  get('snc-availability-filter').value='all';get('snc-availability-filter').events.change();
  fail=true;await switches()[0].events.click();
  assert.equal(errors.length,1);assert.equal(switches()[0].attributes['aria-checked'],'false','failed save does not show an optimistic success');
  assert(switches().every(node=>!node.disabled),'controls unlock after failure');
  get('snc-availability-search').value='Missing';get('snc-availability-search').events.input();assert.equal(switches().length,0);
  console.log('PASS: immediate availability switches, size settings, revision checks, duplicate blocking, notifications, error recovery, filtering, and focus restoration.');
})().catch(error=>{console.error(error);process.exitCode=1;});

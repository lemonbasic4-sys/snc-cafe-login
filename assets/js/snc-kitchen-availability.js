(() => {
  'use strict';
  const dialog=document.getElementById('snc-availability-dialog');if(!dialog)return;
  const list=document.getElementById('snc-availability-list');
  const search=document.getElementById('snc-availability-search');
  const filter=document.getElementById('snc-availability-filter');
  const status=document.getElementById('snc-availability-message');
  const refresh=document.getElementById('snc-availability-refresh');
  const previous=document.getElementById('snc-availability-previous');
  const next=document.getElementById('snc-availability-next');
  const pageLabel=document.getElementById('snc-availability-page');
  const labels={available:'Available',sold_out:'Unavailable',temporarily_unavailable:'Unavailable'};
  let items=[],page=1,busy=false,savingKey=null;
  const node=(tag,text,className)=>{const el=document.createElement(tag);if(text!==undefined)el.textContent=text;if(className)el.className=className;return el;};
  async function request(options={}){
    const response=await fetch('../api/kitchen_availability.php',{cache:'no-store',signal:AbortSignal.timeout(10000),headers:{Accept:'application/json',...(options.method?{'Content-Type':'application/json','X-CSRF-Token':document.getElementById('snc-kitchen-csrf').value}:{})},...options});
    const data=await response.json().catch(()=>null);if(!response.ok||!data?.ok)throw new Error(data?.message||'Availability unavailable. Refresh to check the current status before retrying.');return data;
  }
  function render(focusKey=null){
    let focusTarget=null;
    const query=search.value.trim().toLocaleLowerCase();
    const rows=items.flatMap(item=>[item,...Object.entries(item.sizes || {}).map(([size,availability_status])=>({
      ...item,size,availability_status,name:item.name+' ('+size+')'
    }))]);
    const matches=rows.filter(item=>(item.name+' '+item.category).toLocaleLowerCase().includes(query)&&(filter.value==='all'||(filter.value==='available'?item.availability_status==='available':item.availability_status!=='available')));
    const pages=Math.max(1,Math.ceil(matches.length/20));page=Math.max(1,Math.min(page,pages));list.replaceChildren();
    const table=node('table',undefined,'snc-availability-table');
    const head=node('thead');const headings=node('tr');
    for(const label of ['Product / Category','Selling status']){const th=node('th',label);th.scope='col';headings.append(th);}
    head.append(headings);table.append(head);const body=node('tbody');table.append(body);list.append(table);
    for(const item of matches.slice((page-1)*20,page*20)){
      const key=item.id+':'+(item.size||'');
      const row=node('tr',undefined,'snc-availability-item');
      const info=node('td');
      const product=node('div',undefined,'snc-availability-product');
      const photo=node('img',undefined,'snc-availability-photo');photo.alt='';photo.loading='lazy';photo.decoding='async';photo.width=56;photo.height=42;
      const placeholder=()=>{photo.className='snc-availability-photo is-placeholder';photo.src='../assets/images/snc-dreamcatcher-emblem.svg';};
      if(Number(item.has_image)===1){photo.addEventListener('error',placeholder,{once:true});photo.src='../api/menu-image.php?id='+encodeURIComponent(item.id);}else placeholder();
      const details=node('div',undefined,'snc-availability-product__details');
      details.append(node('strong',item.name),node('p',item.category+(item.size?' · Size setting':Object.keys(item.sizes||{}).length?' · All sizes':''),'snc-availability-category'));
      product.append(photo,details);info.append(product);
      const available=item.availability_status==='available';
      const controls=node('td',undefined,'snc-availability-controls');
      const toggle=node('button',undefined,'snc-availability-switch');toggle.type='button';
      toggle.setAttribute('role','switch');toggle.setAttribute('aria-checked',String(available));
      toggle.setAttribute('aria-label','Selling availability for '+item.name);toggle.disabled=busy;
      toggle.setAttribute('aria-busy',String(savingKey===key));
      const track=node('span',undefined,'snc-availability-switch__track');track.setAttribute('aria-hidden','true');
      toggle.append(track,node('span',savingKey===key?'Saving…':labels[item.availability_status]));
      toggle.addEventListener('click',()=>saveItem(item,available?'temporarily_unavailable':'available'));
      controls.append(toggle);row.append(info,controls);body.append(row);
      if(key===focusKey)focusTarget=toggle;

    }
    if(!matches.length){const row=node('tr');const cell=node('td',items.length?'No matching products.':'No menu products found.');cell.colSpan=2;row.append(cell);body.append(row);}
    previous.hidden=page<=1;next.hidden=page>=pages;previous.disabled=next.disabled=busy;pageLabel.textContent=`Page ${page} of ${pages} · ${matches.length} entries`;
    refresh.disabled=busy;
    focusTarget?.focus({preventScroll:true});
  }
  async function load(){
    if(busy)return;
    busy=true;render();status.textContent='Loading availability…';
    try{const data=await request();items=data.items;status.textContent='Cashier menus update within 15 seconds.';}
    catch(error){status.textContent=error.message;}
    finally{busy=false;render();}
  }
  async function saveItem(item,value){
    if(busy||value===item.availability_status)return;
    const key=item.id+':'+(item.size||'');savingKey=key;busy=true;render();status.textContent='Saving '+item.name+'…';
    try{
      const data=await request({method:'POST',body:JSON.stringify({id:item.id,size:item.size,status:value,expected_revision:item.availability_revision})});
      items=items.map(row=>row.id===item.id?{...row,...data.item}:row);status.textContent=item.name+': '+labels[value]+'. Cashier menus update within 15 seconds.';
      window.SncToast?.success(item.name+' is now '+labels[value].toLowerCase()+'.','Availability Updated');
    }catch(error){
      status.textContent=error.message;window.SncToast?.error(error.message,'Availability Not Confirmed');
      try{items=(await request()).items;}catch{}
    }
    finally{busy=false;savingKey=null;render(key);}
  }
  document.getElementById('snc-availability-open').addEventListener('click',()=>{dialog.showModal();load();});
  document.getElementById('snc-availability-close').addEventListener('click',()=>dialog.close());
  refresh.addEventListener('click',()=>load());
  search.addEventListener('input',()=>{page=1;render();});filter.addEventListener('change',()=>{page=1;render();});
  previous.addEventListener('click',()=>{page--;render();});next.addEventListener('click',()=>{page++;render();});
  window.setInterval(()=>{if(dialog.open&&!document.hidden)load();},15000);
})();

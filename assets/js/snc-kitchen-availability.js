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
  const labels={available:'Available',sold_out:'Sold out',temporarily_unavailable:'Temporarily unavailable'};
  const drafts=new Map();let items=[],page=1,busy=false;
  const node=(tag,text,className)=>{const el=document.createElement(tag);if(text!==undefined)el.textContent=text;if(className)el.className=className;return el;};
  async function request(options={}){
    const response=await fetch('../api/kitchen_availability.php',{cache:'no-store',signal:AbortSignal.timeout(10000),headers:{Accept:'application/json',...(options.method?{'Content-Type':'application/json','X-CSRF-Token':document.getElementById('snc-kitchen-csrf').value}:{})},...options});
    const data=await response.json().catch(()=>null);if(!response.ok||!data?.ok)throw new Error(data?.message||'Availability unavailable. Refresh to check the current status before retrying.');return data;
  }
  function render(){
    const query=search.value.trim().toLocaleLowerCase();
    const rows=items.flatMap(item=>[item,...Object.entries(item.sizes || {}).map(([size,availability_status])=>({
      ...item,size,availability_status,name:item.name+' ('+size+')'
    }))]);
    const matches=rows.filter(item=>(item.name+' '+item.category).toLocaleLowerCase().includes(query)&&(filter.value==='all'||item.availability_status===filter.value));
    const pages=Math.max(1,Math.ceil(matches.length/20));page=Math.max(1,Math.min(page,pages));list.replaceChildren();
    const table=node('table',undefined,'snc-availability-table');
    const head=node('thead');const headings=node('tr');
    for(const label of ['Product / Category','Manual status','Change to','Action']){const th=node('th',label);th.scope='col';headings.append(th);}
    head.append(headings);table.append(head);const body=node('tbody');table.append(body);list.append(table);
    for(const item of matches.slice((page-1)*20,page*20)){
      const key=item.id+':'+(item.size||'');
      const row=node('tr',undefined,'snc-availability-item');
      const info=node('td');info.append(node('strong',item.name),node('p',item.category,'snc-availability-category'));
      const badge=node('span',labels[item.availability_status],'snc-availability-badge');badge.dataset.status=item.availability_status;const current=node('td');current.append(badge);
      const controls=node('td',undefined,'snc-availability-controls');
      const pending=node('span','Unsaved change','snc-availability-pending');pending.hidden=true;
      const choice=node('select');choice.setAttribute('aria-label','Availability for '+item.name);
      for(const [value,label] of Object.entries(labels)){const option=node('option',label);option.value=value;choice.append(option);}
      choice.value=drafts.get(key)??item.availability_status;choice.disabled=busy;
      row.classList.toggle('has-unsaved-change',choice.value!==item.availability_status);pending.hidden=choice.value===item.availability_status;
      const save=node('button','Save','snc-kitchen-refresh');save.type='button';save.setAttribute('aria-label','Save availability for '+item.name);save.disabled=busy||choice.value===item.availability_status;
      choice.addEventListener('change',()=>{
        if(choice.value===item.availability_status)drafts.delete(item.id+':'+(item.size||''));else drafts.set(key,choice.value);
        save.disabled=busy||choice.value===item.availability_status;
        row.classList.toggle('has-unsaved-change',choice.value!==item.availability_status);pending.hidden=choice.value===item.availability_status;
      });
      save.addEventListener('click',()=>saveItem(item,choice.value));
      controls.append(choice,pending);const action=node('td');action.append(save);row.append(info,current,controls,action);body.append(row);
    }
    if(!matches.length){const row=node('tr');const cell=node('td',items.length?'No matching products.':'No menu products found.');cell.colSpan=4;row.append(cell);body.append(row);}
    previous.hidden=page<=1;next.hidden=page>=pages;previous.disabled=next.disabled=busy;pageLabel.textContent=`Page ${page} of ${pages} · ${matches.length} entries`;
    refresh.disabled=busy;
  }
  async function load(discardDrafts=false){
    if(busy||(!discardDrafts&&drafts.size))return;
    if(discardDrafts)drafts.clear();busy=true;render();status.textContent='Loading availability…';
    try{const data=await request();items=data.items;status.textContent='Cashier menus update within 15 seconds. Temporary unavailability remains until restored.';}
    catch(error){status.textContent=error.message;}
    finally{busy=false;render();}
  }
  async function saveItem(item,value){
    if(busy||value===item.availability_status)return;busy=true;render();status.textContent='Saving '+item.name+'…';
    try{
      const data=await request({method:'POST',body:JSON.stringify({id:item.id,size:item.size,status:value,expected_revision:item.availability_revision})});
      items=items.map(row=>row.id===item.id?data.item:row);drafts.delete(item.id+':'+(item.size||''));status.textContent=item.name+': '+labels[value]+'. Cashier menus update within 15 seconds.';
    }catch(error){status.textContent=error.message;}
    finally{busy=false;render();}
  }
  document.getElementById('snc-availability-open').addEventListener('click',()=>{dialog.showModal();load();});
  document.getElementById('snc-availability-close').addEventListener('click',()=>dialog.close());
  refresh.addEventListener('click',()=>load(true));
  search.addEventListener('input',()=>{page=1;render();});filter.addEventListener('change',()=>{page=1;render();});
  previous.addEventListener('click',()=>{page--;render();});next.addEventListener('click',()=>{page++;render();});
  window.setInterval(()=>{if(dialog.open&&!document.hidden)load();},15000);
})();

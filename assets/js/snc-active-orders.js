(() => {
  'use strict';
  const body=document.getElementById('snc-active-body');
  if(!body)return;
  const status=document.getElementById('snc-active-status');
  const previous=document.getElementById('snc-active-previous');
  const next=document.getElementById('snc-active-next');
  const pageLabel=document.getElementById('snc-active-page');
  const tabs=document.querySelectorAll('[data-active-status]');
  const rows=new Map();
  let filter='all',page=1,loading=false,reload=false;
  const node=(tag,text,className)=>{const el=document.createElement(tag);if(text!==undefined)el.textContent=text;if(className)el.className=className;return el;};
  async function load(){
    if(loading){reload=true;return;}
    loading=true;
    const requested=filter+':'+page;
    try{
      const response=await fetch('../api/orders.php?active=1&status='+filter+'&page='+page,{cache:'no-store',headers:{Accept:'application/json'},signal:AbortSignal.timeout(10000)});
      const data=await response.json();
      if(!response.ok||!data.ok)throw new Error(data.message||'Active orders unavailable.');
      if(requested!==filter+':'+page){reload=true;return;}
      page=data.page;
      document.querySelectorAll('[data-active-count]').forEach(el=>{
        const key=el.dataset.activeCount;
        const count=key==='all'?Object.values(data.counts).reduce((sum,value)=>sum+value,0):data.counts[key];
        el.textContent=el.dataset.countBadge!==undefined?String(count):'('+count+')';
      });
      if(!rows.size)body.replaceChildren();
      const ids=new Set();
      data.orders.forEach((order,index)=>{
        const id=String(order.id);ids.add(id);
        if(!rows.has(id)){
          const row=node('tr');
          const first=node('td');const link=node('a',undefined,'snc-order-link');link.href='order.php?order_id='+encodeURIComponent(id);link.dataset.orderDetails=id;
          const reference=node('span',undefined,'snc-order-secondary snc-active-reference');
          const time=node('time',undefined,'snc-order-secondary');first.append(link,reference,time);
          const customer=node('td');const type=node('span');const label=node('span',undefined,'snc-order-secondary');customer.append(type,label);
          const kitchen=node('td');const pill=node('span',undefined,'snc-status-pill');kitchen.append(pill);
          const actions=node('td');const details=node('a','View Details','snc-cat-btn snc-receipt-link');details.href=link.href;details.dataset.orderDetails=id;actions.append(details);
          row.append(first,customer,kitchen,actions);rows.set(id,{row,link,reference,time,type,label,pill});
        }
        const r=rows.get(id);
        const number=String(order.order_number||'');
        const shortNumber=number.match(/-(\d+)$/);
        r.link.textContent=shortNumber?'#'+shortNumber[1]:number;
        r.link.setAttribute('aria-label','View details for '+number);
        r.reference.textContent=shortNumber?number:'';
        const timestamp=String(order.created_at||'');r.time.textContent=timestamp.slice(0,16).replace(' ',' · ');r.time.dateTime=timestamp.replace(' ','T');
        r.type.textContent=order.order_type==='takeout'?'Takeout':'Dine-In';r.label.textContent=order.table_or_note||'—';
        r.pill.textContent={pending:'Pending',preparing:'Preparing',ready:'Ready'}[order.kitchen_status];r.pill.dataset.status=order.kitchen_status;
        if(body.children[index]!==r.row)body.insertBefore(r.row,body.children[index]||null);
      });
      rows.forEach((r,id)=>{if(!ids.has(id)){r.row.remove();rows.delete(id);}});
      if(!data.orders.length){const row=node('tr');const cell=node('td','No '+(filter==='all'?'active':filter)+' orders.');cell.colSpan=4;row.append(cell);body.replaceChildren(row);}
      previous.hidden=page<=1;next.hidden=page>=data.pages;pageLabel.textContent=data.pages>1?'Page '+page+' of '+data.pages:'';
      status.textContent='Auto-refresh every 15s';
    }catch(error){status.textContent='Updates unavailable · Retrying';}
    finally{loading=false;if(reload){reload=false;load();}}
  }
  tabs.forEach(button=>button.addEventListener('click',()=>{
    filter=button.dataset.activeStatus;page=1;
    tabs.forEach(tab=>{tab.classList.toggle('is-active',tab===button);tab.setAttribute('aria-pressed',String(tab===button));});
    status.textContent='Loading '+(filter==='all'?'active':filter)+' orders…';load();
  }));
  previous.addEventListener('click',()=>{page--;load();});next.addEventListener('click',()=>{page++;load();});
  document.addEventListener('snc:order-saved',load);
  document.addEventListener('visibilitychange',()=>{if(!document.hidden)load();});
  window.setInterval(()=>{if(!document.hidden)load();},15000);
  load();
})();

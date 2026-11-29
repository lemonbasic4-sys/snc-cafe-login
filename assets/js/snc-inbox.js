/* Lightweight per-user unread counts; notification history stays server-side. */
(() => {
  'use strict';
  const links=document.querySelectorAll('[data-notification-link]');if(!links.length)return;
  const endpoint=new URL('../../api/notifications.php',document.currentScript.src);let running=false;let stopped=false;let cursor=null;let viewer=null;
  async function refresh(){
    if(running||stopped||document.hidden)return;running=true;
    try{
      const url=new URL(endpoint);if(cursor!==null)url.searchParams.set('after',String(cursor));
      const response=await fetch(url,{cache:'no-store',headers:{Accept:'application/json'},signal:AbortSignal.timeout(10000)});
      if(response.status===401||response.status===403){stopped=true;return;}
      const data=await response.json();if(!response.ok||!data.ok)throw new Error('Unavailable');
      links.forEach(link=>{link.setAttribute('aria-label','Notifications, '+data.unread+' unread');link.removeAttribute('title');const badge=link.querySelector('[data-notification-count]');badge.hidden=data.unread===0;badge.textContent=data.unread>99?'99+':String(data.unread);});
      if(viewer===data.viewer && cursor!==null){
        const notices=Array.isArray(data.notices)?data.notices:[];
        const ready=notices.filter(notice=>notice.event_type==='order_ready');
        if(ready.length===1)window.SncToast?.info(ready[0].message,{title:ready[0].title,duration:8000});
        else if(ready.length>1){
          const summary=ready.slice(0,3).map(notice=>notice.title+' — '+notice.message).join('\n');
          window.SncToast?.info(summary+(ready.length>3?`\nAnd ${ready.length-3} more. Open Notifications for details.`:''),{title:`${ready.length} orders are ready`,duration:10000});
        }
        if(notices.some(notice=>notice.event_type!=='order_ready'))window.SncToast?.info('You have new notifications. Open Notifications to view them.','New Notification');
      }
      cursor=viewer!==null&&viewer!==data.viewer?Number(data.latest):Number(data.through ?? data.latest);viewer=data.viewer;
    }catch{
      links.forEach(link=>{link.title='Notification count temporarily unavailable';link.setAttribute('aria-label','Notifications, count unavailable');});
    }finally{running=false;}
  }
  refresh();window.setInterval(refresh,10000);document.addEventListener('visibilitychange',refresh);window.addEventListener('focus',refresh);document.addEventListener('snc-order-updated',refresh);
})();

(() => {
  const dialog=document.getElementById('snc-coffee-recipe-modal');if(!dialog)return;
  const frame=dialog.querySelector('iframe');
  const busy=()=>Boolean(frame.contentDocument?.getElementById('snc-recipe-form')?.dataset.saving);
  const close=()=>{if(!busy())dialog.close();};
  document.querySelectorAll('[data-coffee-recipe-edit]').forEach(link=>link.addEventListener('click',event=>{
    if(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
    event.preventDefault();const url=new URL(link.href);url.searchParams.set('modal','1');frame.src=url.href;dialog.showModal();
  }));
  dialog.querySelector('[data-recipe-modal-close]').addEventListener('click',close);
  dialog.addEventListener('cancel',event=>{if(busy())event.preventDefault();});
  dialog.addEventListener('close',()=>{frame.src='about:blank';});
  window.addEventListener('message',event=>{
    if(event.origin!==window.location.origin||event.source!==frame.contentWindow)return;
    if(event.data==='snc-recipe-saved')window.location.reload();
    if(event.data==='snc-recipe-cancel')close();
  });
})();

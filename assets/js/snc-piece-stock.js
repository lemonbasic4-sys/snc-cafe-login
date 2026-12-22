(() => {
  const dialog=document.getElementById('snc-piece-stock-dialog');if(!dialog)return;
  const form=dialog.querySelector('form'),quantity=form.elements.quantity;
  const preview=form.querySelector('[data-piece-preview]'),zero=form.querySelector('[data-piece-zero]');
  let counting=false,current=0,itemName='This item';
  const update=()=>{
    const value=quantity.value;
    const amount=/^\d{1,7}$/.test(value)?Number(value):null;
    preview.hidden=amount===null||(!counting&&amount===0)||(!counting&&current+amount>9999999);
    if(preview.hidden)return;
    const format=value=>value.toLocaleString();
    const after=counting?amount:current+amount;
    form.querySelector('[data-piece-result]').textContent=`${format(current)} pcs → ${format(after)} pcs`;
    preview.dataset.state=after===0?'out':'normal';
    const status=form.querySelector('[data-piece-preview-status]');
    status.hidden=after!==0;status.textContent=after===0?`${itemName} will be out of stock.`:'';
  };
  document.querySelectorAll('[data-piece-stock]').forEach(button=>button.addEventListener('click',()=>{
    const item=JSON.parse(button.dataset.pieceStock);counting=button.dataset.pieceAction==='count';current=Number(item.current_stock);itemName=item.name;
    form.reset();form.dataset.saving='false';form.querySelector('[data-form-message]').textContent='';
    form.elements.action.value=counting?'piece_count':'movement';form.elements.id.value=item.id;
    form.elements.request_key.value=Array.from(crypto.getRandomValues(new Uint8Array(16)),byte=>byte.toString(16).padStart(2,'0')).join('');
    form.elements.expected_stock.value=item.current_stock;quantity.min=counting?'0':'1';zero.hidden=!counting;
    document.getElementById('snc-piece-stock-title').textContent=counting?'Update Stock':'Add Stock';
    form.querySelector('[data-piece-submit]').textContent=counting?'Save Stock':'Add Stock';
    form.querySelector('[data-piece-question]').textContent=counting?'How many pieces are actually left?':'How many pieces are you adding?';
    form.elements.reason.placeholder=counting?'e.g. Stock count or damaged items':'e.g. Delivery received';
    form.querySelector('[data-piece-subtitle]').textContent=`${item.name} · Current stock: ${current.toLocaleString()} pcs`;
    update();dialog.showModal();quantity.focus();
  }));
  quantity.addEventListener('input',update);
  zero.addEventListener('click',()=>{if(form.dataset.saving==='true')return;quantity.value='0';update();quantity.focus();});
  dialog.addEventListener('cancel',event=>{if(form.dataset.saving==='true')event.preventDefault();});
})();

/* Estimates are alternatives calculated from one shared balance, never combined. */
document.querySelectorAll('[data-shared-adjust]').forEach(form=>{
  const input=form.elements.quantity,zero=form.querySelector('[data-shared-zero]');
  if(zero)zero.addEventListener('click',()=>{
    if(form.dataset.saving)return;
    input.value='0';update();input.focus();
  });
  const preview=form.querySelector('[data-shared-add-preview]');
  if(!preview)return;
  const milli=value=>/^\d{1,7}(?:\.\d{1,3})?$/.test(value)?Math.round(Number(value)*1000):null;
  const update=()=>{
    const current=milli(form.dataset.currentStock),added=milli(input.value);
    const correcting=form.dataset.sharedAdjust==='count';
    preview.hidden=current===null||added===null||(!correcting&&(added<=0||current+added>9999999999));
    if(preview.hidden)return;
    const format=value=>(value/1000).toLocaleString(undefined,{maximumFractionDigits:3});
    const after=correcting?added:current+added;
    form.querySelector('[data-shared-add-result]').textContent=`${format(current)} g → ${format(after)} g`;
    preview.dataset.state=after===0?'out':'normal';
    const status=form.querySelector('[data-shared-preview-status]');
    if(status){status.hidden=after!==0;status.textContent=after===0?`${form.dataset.productName||'This item'} will be out of stock.`:'';}
  };
  input.addEventListener('input',update);update();
});
document.querySelectorAll('[data-shared-estimates]').forEach(form=>{
  const total=form.querySelector('[data-shared-total]');
  const portions=[...form.querySelectorAll('[data-shared-portion]')];
  const orderHint=form.querySelector('[data-shared-order-hint]');
  const milli=value=>/^\d{1,7}(?:\.\d{1,3})?$/.test(value)?Math.round(Number(value)*1000):null;
  const update=()=>{
    const stock=milli(total?total.value:form.dataset.sharedStock);
    if(orderHint){
      const smaller=portions.find((input,index)=>{
        const value=milli(input.value);
        return value>0&&portions.slice(0,index).some(previous=>milli(previous.value)>value);
      });
      orderHint.hidden=!smaller;
      orderHint.textContent=smaller?`${smaller.dataset.size} uses fewer grams than a smaller size. Check the serving amounts.`:'';
    }
    portions.forEach(input=>{
      const preview=input.closest('label').querySelector('[data-shared-preview]');
      const portion=milli(input.value);
      preview.hidden=stock===null||portion===null||portion<=0;
      if(preview.hidden){preview.textContent='';return;}
      const count=Math.floor(stock/portion),size=input.dataset.size?input.dataset.size.toLowerCase()+' ':'';
      const format=value=>(value/1000).toLocaleString(undefined,{maximumFractionDigits:3});
      preview.textContent=portions.length===1 ? `${format(stock)} g ÷ ${format(portion)} g → ${count.toLocaleString()} full ${count===1?'serving':'servings'}` : `Enough for ${count.toLocaleString()} ${size}${count===1?'serving':'servings'}`;
    });
  };
  form.addEventListener('input',update);update();
});

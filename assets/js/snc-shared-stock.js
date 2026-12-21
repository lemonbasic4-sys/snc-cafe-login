/* Estimates are alternatives calculated from one shared balance, never combined. */
document.querySelectorAll('[data-shared-estimates]').forEach(form=>{
  const total=form.querySelector('[data-shared-total]');
  const portions=[...form.querySelectorAll('[data-shared-portion]')];
  const milli=value=>/^\d{1,7}(?:\.\d{1,3})?$/.test(value)?Math.round(Number(value)*1000):null;
  const update=()=>{
    const stock=milli(total?total.value:form.dataset.sharedStock);
    portions.forEach(input=>{
      const preview=input.closest('label').querySelector('[data-shared-preview]');
      const portion=milli(input.value);
      preview.hidden=stock===null||portion===null||portion<=0;
      if(preview.hidden){preview.textContent='';return;}
      const count=Math.floor(stock/portion),size=input.dataset.size?input.dataset.size.toLowerCase()+' ':'';
      preview.textContent=`Enough for ${count.toLocaleString()} ${size}${count===1?'serving':'servings'}`;
    });
  };
  form.addEventListener('input',update);update();
});

/* Native POST forms preserve transfer identities across retries. */
document.querySelectorAll('[data-waste-ingredient]').forEach(select=>{
  const form=select.closest('form'),quantity=form.elements.quantity;
  const update=()=>{const unit=select.selectedOptions[0]?.dataset.unit||'g';form.querySelector('[data-waste-unit]').textContent=`(${unit})`;quantity.step=unit==='pcs'?'1':'0.001';quantity.min=quantity.step;};
  select.addEventListener('change',update);update();
});
document.querySelectorAll('[data-stock-empty]').forEach(button=>button.addEventListener('click',()=>{
  const form=button.closest('form');if(form.dataset.saving)return;
  const actual=form.querySelector('[data-stock-actual]');actual.value='0';
  if(form.elements.reason_choice){if(!form.elements.reason_choice.value)form.elements.reason_choice.value='Used up';}
  else if(!form.elements.reason.value.trim())form.elements.reason.value='Physical stock depleted';
  actual.dispatchEvent?.(new Event('input',{bubbles:true}));
  actual.focus();
}));

document.querySelectorAll('[data-stock-update]').forEach(form=>{
  const actual=form.querySelector('[data-stock-actual]'),reason=form.querySelector('[data-stock-reason]');
  const details=form.querySelector('[data-stock-reason-detail]'),preview=form.querySelector('[data-stock-preview]');
  const recipe=JSON.parse(form.dataset.stockRecipe),milli=value=>/^\d{1,7}(?:\.\d{1,3})?$/.test(String(value))?Math.round(Number(value)*1000):null;
  const format=value=>(value/1000).toLocaleString(undefined,{maximumFractionDigits:3});
  const update=()=>{
    details.hidden=reason.value!=='Other';form.elements.reason.required=!details.hidden;
    const next=milli(actual.value),current=milli(form.dataset.stockCurrent);
    preview.hidden=next===null||(form.dataset.stockUnit==='pcs'&&next%1000!==0);
    if(preview.hidden)return;
    form.querySelector('[data-stock-preview-balance]').textContent=`${format(current)} ${form.dataset.stockUnit} → ${format(next)} ${form.dataset.stockUnit}`;
    const cups=recipe.length?Math.min(...recipe.map(part=>{
      const stock=String(part.id)===form.dataset.stockIngredient?next:milli(part.stock),per=milli(part.per);
      return part.active&&per>0&&stock!==null?Math.floor(stock/per):0;
    })):0;
    const paused=form.dataset.sellingEnabled!=='1';preview.dataset.state=paused?'paused':(cups>0?'ready':'out');
    form.querySelector('[data-stock-preview-status]').textContent=paused?`${form.dataset.coffeeName} will remain unavailable (selling is paused).`:cups>0?`${form.dataset.coffeeName} will have ${cups.toLocaleString()} ${cups===1?'cup':'cups'} remaining.`:`${form.dataset.coffeeName} will be out of stock.`;
  };
  actual.addEventListener('input',update);reason.addEventListener('change',update);update();
});
document.querySelectorAll('[data-refill-current]').forEach(input=>{
  const update=()=>{
    const preview=input.closest('.snc-coffee-refill__row').querySelector('[data-refill-preview]');
    const added=Number(input.value),current=Number(input.dataset.refillCurrent),unit=input.dataset.refillUnit;
    preview.hidden=input.value.trim()===''||!Number.isFinite(added)||added<=0;
    const format=value=>Number(value.toFixed(3)).toLocaleString(undefined,{maximumFractionDigits:3});
    preview.textContent=preview.hidden?'':`${format(current)} ${unit} + ${format(added)} ${unit} → ${format(current+added)} ${unit}`;
  };
  input.addEventListener('input',update);update();
});
document.querySelectorAll('[data-coffee-refill-open]').forEach(button=>button.addEventListener('click',()=>{
  const dialog=document.getElementById(button.dataset.coffeeRefillOpen);if(dialog&&!dialog.open)dialog.showModal();
}));
document.querySelectorAll('[data-coffee-refill-close]').forEach(button=>button.addEventListener('click',()=>{
  const dialog=button.closest('dialog');if(!dialog.querySelector('form').dataset.saving)dialog.close();
}));
document.querySelectorAll('.snc-coffee-refill').forEach(dialog=>{
  dialog.addEventListener('cancel',event=>{if(dialog.querySelector('form').dataset.saving)event.preventDefault();});
  if(dialog.hasAttribute('data-auto-open'))dialog.showModal();
});
document.querySelectorAll('[data-coffee-save]').forEach(form=>{
  form.addEventListener('submit',event=>{
    if(form.dataset.saving){event.preventDefault();return;}
    form.dataset.saving='true';form.setAttribute('aria-busy','true');
    form.querySelectorAll('button[type="submit"]').forEach(button=>{button.disabled=true;button.textContent='Saving…';});
  });
});
window.addEventListener('pageshow',event=>{
  if(event.persisted)window.location.reload();
});

/* Native POST forms preserve transfer identities across retries. */
document.querySelectorAll('[data-shared-status]').forEach(button=>button.addEventListener('click',async()=>{
  if(button.disabled)return;
  const error=button.closest('.snc-stock-availability').querySelector('[role="alert"]');
  button.disabled=true;error.textContent='';
  try{
    const response=await fetch('../api/menu.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':button.dataset.csrf},body:JSON.stringify({action:'availability',id:button.dataset.sharedStatus,is_available:button.dataset.next})});
    const result=await response.json();
    if(!response.ok||!result.ok)throw new Error(result.message||'Unable to change availability.');
    window.location.reload();
  }catch(e){error.textContent=e.message;button.disabled=false;}
}));
document.querySelectorAll('[data-coffee-add]').forEach(dialog=>{
  const choices=dialog.querySelector('[data-coffee-add-choices]'),fields=dialog.querySelector('[data-coffee-add-fields]');
  const footer=dialog.querySelector('[data-coffee-add-footer]'),title=dialog.querySelector('[data-coffee-add-title]'),select=fields.querySelector('select');
  const showExisting=existing=>{
    if(dialog.querySelector('form').dataset.saving)return;
    choices.hidden=existing;fields.hidden=!existing;footer.hidden=!existing;select.disabled=!existing;
    title.textContent=existing?'Use an existing menu item':'Add Coffee';
    (existing?select:dialog.querySelector('[data-coffee-add-existing]')).focus();
  };
  dialog.querySelector('[data-coffee-add-existing]').addEventListener('click',()=>showExisting(true));
  dialog.querySelector('[data-coffee-add-back]').addEventListener('click',()=>showExisting(false));
});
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
    details.hidden=reason.value!=='Other';form.elements.reason.required=false;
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
document.querySelectorAll('[data-count-preview]').forEach(form=>{
  const inputs=[...form.querySelectorAll('[data-count-ingredient]')],preview=form.querySelector('[data-count-preview-panel]');
  const recipe=JSON.parse(form.dataset.countRecipe);
  const milli=value=>/^\d{1,7}(?:\.\d{1,3})?$/.test(String(value))?Math.round(Number(value)*1000):null;
  const format=value=>(value/1000).toLocaleString(undefined,{maximumFractionDigits:3});
  const update=()=>{
    let invalid=false;const changed=new Map(),lines=[];
    inputs.forEach(input=>{
      if(input.value.trim()==='')return;
      const after=milli(input.value),before=milli(input.dataset.countCurrent);
      if(after===null||before===null||(input.dataset.countUnit==='pcs'&&after%1000!==0)){invalid=true;return;}
      changed.set(input.dataset.countIngredient,after);
      lines.push(`${input.dataset.countName}: ${format(before)} ${input.dataset.countUnit} → ${format(after)} ${input.dataset.countUnit}`);
    });
    preview.hidden=invalid||!lines.length;if(preview.hidden)return;
    form.querySelector('[data-count-preview-balances]').textContent=lines.join('\n');
    const cups=recipe.length?Math.min(...recipe.map(part=>{
      const stock=changed.has(String(part.id))?changed.get(String(part.id)):milli(part.stock),per=milli(part.per);
      return part.active&&stock!==null&&per>0?Math.floor(stock/per):0;
    })):0;
    const paused=form.dataset.sellingEnabled!=='1';
    preview.dataset.state=paused?'paused':recipe.length&&cups===0?'out':'normal';
    form.querySelector('[data-count-preview-status]').textContent=paused?`${form.dataset.coffeeName} will remain unavailable (selling is paused).`:!recipe.length?'Set up a recipe to calculate cups remaining.':cups===0?`${form.dataset.coffeeName} will be out of stock.`:`${form.dataset.coffeeName} will have ${cups.toLocaleString()} ${cups===1?'cup':'cups'} remaining.`;
  };
  inputs.forEach(input=>input.addEventListener('input',update));update();
});

document.querySelectorAll('[data-refill-current]').forEach(input=>{
  const update=()=>{
    const preview=input.closest('.snc-coffee-refill__row').querySelector('[data-refill-preview]');
    const added=Number(input.value),current=Number(input.dataset.refillCurrent),unit=input.dataset.refillUnit;
    preview.hidden=input.value.trim()===''||!Number.isFinite(added)||added<=0;
    const format=value=>Number(value.toFixed(3)).toLocaleString(undefined,{maximumFractionDigits:3});
    preview.textContent=preview.hidden?'':`After adding: ${format(current+added)} ${unit}`;
  };
  input.addEventListener('input',update);update();
});
document.querySelectorAll('[data-refill-capacity]').forEach(form=>{
  const inputs=[...form.querySelectorAll('[data-refill-ingredient]')],preview=form.querySelector('[data-refill-cups]');
  const recipe=JSON.parse(form.dataset.refillRecipe);
  const milli=value=>/^\d{1,7}(?:\.\d{1,3})?$/.test(String(value))?Math.round(Number(value)*1000):null;
  const update=()=>{
    let invalid=false,entered=false;
    const counts=recipe.map(part=>{
      const input=inputs.find(input=>input.dataset.refillIngredient===String(part.id));
      const blank=!input||input.value.trim()==='',added=blank?0:milli(input.value),current=milli(part.stock),per=milli(part.per);
      entered=entered||!blank;
      if(added===null||current===null||per===null||per<=0||(input?.dataset.refillUnit==='pcs'&&added%1000!==0)||current+added>9999999999){invalid=true;return 0;}
      return part.active?Math.floor((current+added)/per):0;
    });
    preview.hidden=invalid||!entered||!counts.length;
    if(preview.hidden)return;
    const cups=Math.min(...counts);
    preview.textContent=`Enough for ${cups.toLocaleString()} ${cups===1?'cup':'cups'} after saving.${form.dataset.sellingEnabled==='1'?'':' Selling remains paused.'}`;
  };
  inputs.forEach(input=>input.addEventListener('input',update));update();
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

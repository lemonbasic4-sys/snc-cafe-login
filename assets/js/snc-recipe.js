/** Recipe quantities always use the ingredient's fixed base unit. */
(() => {
  'use strict';
  const form = document.getElementById('snc-recipe-form');
  if (!form) return;
  const lines = document.getElementById('snc-recipe-lines');
  const add = document.getElementById('snc-add-recipe-ingredient');
  const save = document.getElementById('snc-save-recipe');
  const coffee = form.dataset.coffeeRecipe === 'true';
  let openCoffeeIngredient;
  function refresh() {
    const rows = [...lines.querySelectorAll('[data-recipe-row]')];
    document.getElementById('snc-recipe-count').textContent = rows.length;
    document.getElementById('snc-recipe-empty').hidden = rows.length > 0;
    const columns=document.getElementById('snc-coffee-recipe-columns');if(columns)columns.hidden=!rows.length;
    const ids = rows.map(row => row.querySelector('select').value);
    rows.forEach((row, index) => {
      const select = row.querySelector('select');
      const option = select.selectedOptions[0];
      const unit = option?.dataset.unit;
      row.querySelector('[data-recipe-unit]').textContent = unit || '—';
      row.querySelector('[data-remove-ingredient]').setAttribute('aria-label', `Remove ${select.value ? option.textContent : `ingredient row ${index + 1}`}`);
      row.querySelector('[data-ingredient-warning]').hidden = option?.dataset.active !== '0';
      const quantity = row.querySelector('input');
      quantity.step = unit === 'pcs' ? '1' : '0.001';
      quantity.min = unit === 'pcs' ? '1' : '0.001';
      const example=row.querySelector('[data-recipe-example]');
      if(example){example.hidden=!select.value||!(Number(quantity.value)>0);example.textContent=example.hidden?'':`Each cup uses ${quantity.value} ${unit} of ${option.textContent}.`;}
      select.setCustomValidity(select.value && ids.filter(id => id === select.value).length > 1 ? 'This ingredient is already in the recipe. Combine its quantities into one row.' : '');
    });
    add.disabled = rows.length >= 100 || (!coffee && !document.getElementById('snc-recipe-row-template').content.querySelector('option[data-unit]'));
    save.textContent = coffee?(form.dataset.recipeEditing==='true'?'Save Recipe':'Continue to Stock'):(rows.length || form.elements.stock_tracking.value === 'recipe' ? 'Save Recipe' : 'Save Empty Recipe');
    if(coffee)save.disabled=Boolean(form.dataset.saving)||!rows.length;
  }
  add.addEventListener('click', () => {
    if(coffee){openCoffeeIngredient?.();return;}
    lines.append(document.getElementById('snc-recipe-row-template').content.cloneNode(true));
    refresh(); lines.lastElementChild.querySelector('select').focus();
  });
  lines.addEventListener('click', event => {
    const button = event.target.closest('[data-remove-ingredient]');
    if (!button) return;
    button.closest('[data-recipe-row]').remove(); refresh(); add.focus();
  });
  lines.addEventListener('change', refresh);
  lines.addEventListener('input', refresh);
  const ingredientDialog=document.getElementById('snc-new-coffee-ingredient');
  if(ingredientDialog){
    const createForm=document.getElementById('snc-new-coffee-ingredient-form'),message=document.getElementById('snc-new-coffee-message');let creating=false;
    const template=document.getElementById('snc-recipe-row-template');
    const existingIngredient=()=>[...template.content.querySelector('select').options].find(option=>option.value&&option.textContent.replace(/ \(Inactive\)$/,'').trim().toLocaleLowerCase()===createForm.elements.name.value.trim().toLocaleLowerCase());
    const syncUnit=()=>{
      const existing=existingIngredient();if(existing)createForm.elements.base_unit.value=existing.dataset.unit;
      createForm.elements.base_unit.disabled=Boolean(existing);
      const pieces=createForm.elements.base_unit.value==='pcs';createForm.elements.quantity.step=pieces?'1':'0.001';createForm.elements.quantity.min=pieces?'1':'0.001';
    };
    openCoffeeIngredient=()=>{
      createForm.reset();createForm.elements.base_unit.disabled=false;createForm.elements.request_key.value=Array.from(crypto.getRandomValues(new Uint8Array(16)),byte=>byte.toString(16).padStart(2,'0')).join('');message.textContent='';syncUnit();ingredientDialog.showModal();createForm.elements.name.focus();
    };
    createForm.elements.name.addEventListener('input',syncUnit);createForm.elements.base_unit.addEventListener('change',syncUnit);
    ingredientDialog.querySelector('[data-close-coffee-ingredient]').addEventListener('click',()=>{if(!creating)ingredientDialog.close();});
    ingredientDialog.addEventListener('cancel',event=>{if(creating)event.preventDefault();});
    createForm.addEventListener('submit',async event=>{
      event.preventDefault();if(creating)return;creating=true;
      const payload=Object.fromEntries(new FormData(createForm));const amount=createForm.elements.quantity.value;delete payload.quantity;
      const submit=createForm.querySelector('[type="submit"]');submit.disabled=true;message.textContent='Adding ingredient…';
      try{
        const existing=existingIngredient();
        const unit=existing?.dataset.unit||createForm.elements.base_unit.value;
        if(!Number.isFinite(Number(amount))||Number(amount)<=0||Number(amount)>9999999.999||(unit==='pcs'&&!Number.isInteger(Number(amount))))throw new Error('Enter a positive amount per cup. Pieces must be whole numbers.');
        if(existing&&[...lines.querySelectorAll('select')].some(select=>select.value===existing.value))throw new Error('This ingredient is already in the recipe. Update its amount in the row.');
        let ingredient;
        if(existing){ingredient={id:existing.value,name:existing.textContent,base_unit:existing.dataset.unit,is_active:existing.dataset.active};}
        else{
          const response=await fetch('../api/coffee-ingredient.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':form.elements.csrf_token.value},body:JSON.stringify(payload),signal:AbortSignal.timeout(15000)});
          const result=await response.json();if(!response.ok||!result.ok||!result.ingredient)throw new Error(result.message||'Unable to add ingredient.');ingredient=result.ingredient;
        }
        [...lines.querySelectorAll('select'),template.content.querySelector('select')].forEach(select=>{
          if([...select.options].some(option=>option.value===String(ingredient.id)))return;
          const option=document.createElement('option');option.value=String(ingredient.id);option.textContent=ingredient.name;option.dataset.unit=ingredient.base_unit;option.dataset.active=String(ingredient.is_active);select.append(option);
        });
        let row=[...lines.querySelectorAll('[data-recipe-row]')].find(row=>!row.querySelector('select').value);
        if(!row){lines.append(template.content.cloneNode(true));row=lines.lastElementChild;}
        row.querySelector('select').value=String(ingredient.id);row.querySelector('input').value=amount;refresh();ingredientDialog.close();row.querySelector('input').focus();
      }catch(error){message.textContent=error.message||'Connection interrupted. Retry the same ingredient.';}
      finally{creating=false;submit.disabled=false;}
    });
  }
  form.elements.stock_tracking.addEventListener('change', refresh);
  form.addEventListener('submit', event => {
    if (form.dataset.saving) { event.preventDefault(); return; }
    form.dataset.saving = 'true'; save.disabled = true; add.disabled = true;
    document.getElementById('snc-recipe-feedback').textContent = 'Saving recipe…';
  });
  window.addEventListener('pageshow', () => { delete form.dataset.saving; save.disabled = false; refresh(); });
  refresh();
})();

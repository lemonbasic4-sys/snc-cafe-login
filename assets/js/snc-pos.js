/** SNC 2018 Café & Resto | Cashier POS Interactions */
(() => {
  'use strict';

  const menuButtons = document.querySelectorAll('.snc-menu-item');
  const catButtons = document.querySelectorAll('.snc-cat-btn[data-category]');
  const menuSearch = document.getElementById('snc-menu-search');
  const menuResults = document.getElementById('snc-menu-results');
  let selectedCategory = 'all';
  const cartList = document.getElementById('snc-cart-list');
  const totalEl = document.getElementById('snc-pos-total');
  const changeEl = document.getElementById('snc-pos-change');
  const cartCount = document.getElementById('snc-cart-count');
  const paymentShortfall = document.getElementById('snc-payment-shortfall');
  const orderTypeEl = document.getElementById('snc-order-type');
  const noteEl = document.getElementById('snc-order-note');
  const payMethodEl = document.getElementById('snc-pay-method');
  const tenderedEl = document.getElementById('snc-amount-tendered');
  const submitBtn = document.getElementById('snc-pos-submit');
  const clearBtn = document.getElementById('snc-pos-clear');
  const recentBody = document.getElementById('snc-recent-orders-body');
  const csrfInput = document.getElementById('snc-pos-csrf');
  const cashShortcuts = document.querySelectorAll('[data-cash-amount]');

  if (!cartList || !totalEl || !changeEl || !submitBtn || !csrfInput) return;

  const fullscreenBtn = document.getElementById('snc-pos-fullscreen');
  let fullscreenBusy = false;
  function updateFullscreenControl() {
    if (!fullscreenBtn) return;
    const active = Boolean(document.fullscreenElement);
    fullscreenBtn.textContent = active ? 'Exit full screen' : 'Full screen';
    fullscreenBtn.setAttribute('aria-pressed', String(active));
    fullscreenBtn.disabled = fullscreenBusy;
  }
  if (fullscreenBtn) {
    fullscreenBtn.hidden = !document.documentElement?.requestFullscreen;
    document.addEventListener('fullscreenchange', updateFullscreenControl);
    fullscreenBtn.addEventListener('click', async () => {
      if (fullscreenBusy) return;
      fullscreenBusy = true;
      updateFullscreenControl();
      try {
        if (document.fullscreenElement) await document.exitFullscreen();
        else await document.documentElement.requestFullscreen();
      } catch {
        window.SncToast?.error('Full screen unavailable. Try the Full screen button again.', 'Display');
      } finally {
        fullscreenBusy = false;
        updateFullscreenControl();
      }
    });
    updateFullscreenControl();
  }

  const cart = new Map();
  const lineKey = (id, size) => size ? id + ':' + size : Number(id);
  const sizePicker = document.getElementById('snc-size-picker');
  let isSubmitting = false;
  let pendingCheckout = null;
  const checkoutStatus = document.getElementById('snc-checkout-status');
  const checkoutKey = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), byte => byte.toString(16).padStart(2, '0')).join('');
  const scriptSrc = document.currentScript ? document.currentScript.src : '';
  const CLICK_SOUND_URL = scriptSrc
    ? new URL('../sounds/click.wav', scriptSrc).href
    : '../assets/sounds/click.wav';
  let clickAudio = null;

  function playClickSound() {
    try {
      if (!clickAudio) {
        clickAudio = new Audio(CLICK_SOUND_URL);
        clickAudio.preload = 'auto';
      }
      const clip = clickAudio.cloneNode();
      const playPromise = clip.play();
      if (playPromise && typeof playPromise.catch === 'function') {
        playPromise.catch(() => {});
      }
    } catch (e) {
      // Ignore audio errors if blocked or unsupported.
    }
  }

  function formatPeso(value) {
    return '₱' + Number(value).toFixed(2);
  }

  // Only paid orders enter the kitchen; regular carts and approval requests can be held.
  const holdOrderBtn = document.getElementById('snc-hold-order');
  let heldCartRef = null, holdRetry = null;
  const discountEls = Object.fromEntries(['choice','type','value','value-label','reason','apply','refresh','remove','load','status','custom','reason-hint','reason-field','panel','applied','name','amount','change','remove-applied','heading','keep','hold-applied','pending','pending-title','pending-badge','pending-reason','pending-total','pending-note','pending-check','pending-remove','pending-hold'].map(key => [key, document.getElementById('snc-discount-' + key)]));
  let discountState = null, discountBusy = false, discountRetry = null, requestedCart = null, discountEditing = false;
  const discountPresets = new Map();
  const heldEls = Object.fromEntries(['count','refresh','status','list','previous','page','next','open'].map(key=>[key,document.getElementById('snc-held-'+key)]));
  let heldPage = 1, heldLoading = false, heldReloadRequested = false;
  const heldRequests = new Map();
  const cartSignature = () => JSON.stringify([Array.from(cart.values()).sort((a,b)=>a.id-b.id).map(item=>[item.id,item.size,item.qty,Math.round(item.price*100),item.notes || '']),orderTypeEl.value,noteEl.value.trim()]);
  const discountMessage = text => {discountEls.status.textContent = text;};
  const discountItems = () => Array.from(cart.values()).map(item=>({menu_item_id:item.id,size:item.size,quantity:item.qty,notes:item.notes || ''}));
  const activeHeldId = () => Number(discountState?.config.request_id || 0);
  const discountLocked = () => isSubmitting || pendingCheckout || discountBusy || discountRetry || holdRetry;
  function openHeldOrders(refresh=true) {
    window.SncPosWorkspace.select('held');
    if(refresh)loadHeldOrders();
  }
  function closeHeldOrders() {
    window.SncPosWorkspace.select('menu');
  }
  heldEls.open.addEventListener('click',()=>openHeldOrders());
  function clearDiscount(message = 'Discount removed.') {
    discountState = null; discountRetry = null; discountEditing = false;
    discountEls.refresh.hidden = true; discountEls.remove.hidden = true; discountEls.apply.hidden=false;
    discountMessage(message);
  }
  function proposedDiscount(state=discountState, subtotal=getSubtotal()) {
    if (!state) return 0;
    const cents=Math.round(subtotal*100),units=Math.round(Number(state.value)*100);
    return Math.min(cents,state.type==='percent'?Math.floor((cents*units+5000)/10000):units)/100;
  }
  function discountAmount() {
    return discountState && ['direct','approved'].includes(discountState.status) ? proposedDiscount() : 0;
  }
  function requestTitle(r) {
    return r.discount_name+' · '+(r.discount_type==='percent'?Number(r.discount_value)+'%':formatPeso(r.discount_value));
  }
  function requestStatus(status) {
    return {pending:'Awaiting owner approval',approved:'Approved · Ready for payment',rejected:'Request rejected',changed:'New approval required',cancelled:'Request removed',used:'Already paid'}[status] || status;
  }
  function renderDiscountDisplay(locked) {
    const applied = cart.size>0 && discountState && ['direct','approved'].includes(discountState.status);
    const waiting=activeHeldId() && !applied;
    discountEls.applied.hidden = !applied || discountEditing;
    discountEls.pending.hidden = !waiting;
    discountEls.panel.hidden = (!!applied && !discountEditing) || !!waiting;
    discountEls.keep.hidden = !applied || !discountEditing;
    discountEls.heading.textContent = applied ? 'Edit Discount' : 'Apply Discount';
    discountEls['hold-applied'].hidden=!activeHeldId();
    [discountEls.change,discountEls['remove-applied'],discountEls.keep,discountEls['hold-applied'],discountEls['pending-check'],discountEls['pending-remove'],discountEls['pending-hold']].forEach(button=>button.disabled=!!locked);
    if(applied){
      const name=discountState.name || discountPresets.get(String(discountState.config.preset_id))?.name || 'Custom Discount';
      discountEls.name.textContent=name;discountEls.name.title=name;discountEls.amount.textContent=formatPeso(discountAmount())+' off';
      if(!discountEditing)discountEls.panel.open=false;
    }
    if(waiting){
      const r=discountState.record;
      discountEls['pending-title'].textContent=requestTitle(r);
      discountEls['pending-badge'].textContent=requestStatus(discountState.status);
      discountEls['pending-badge'].dataset.status=discountState.status;
      discountEls['pending-reason'].textContent='Reason: '+r.reason;
      discountEls['pending-total'].textContent=formatPeso(getSubtotal()-proposedDiscount());
      discountEls['pending-note'].textContent=discountState.issues?.join(' ') || (discountState.status==='rejected'?r.decision_reason:'Hold this order to serve the next customer. No payment or kitchen order has been recorded.');
    }
    heldEls.list.querySelectorAll('[data-held-resume]').forEach(button=>{
      const current=Number(button.dataset.heldResume)===activeHeldId();
      button.textContent=current?'Current Order':'Resume Order';
      button.disabled=!!locked || current || cart.size>0;
    });
  }
  async function discountFetch(url, options = {}) {
    const response=await fetch(url,{cache:'no-store',signal:AbortSignal.timeout(15000),...options});
    const data=await response.json().catch(()=>null);
    if(!response.ok||!data?.ok){const error=new Error(data?.message || 'Discount service unavailable.');error.definite=response.status>=400&&response.status<500&&!!data;throw error;}
    return data;
  }
  const discountPost = data => discountFetch('../api/discounts.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrfInput.value},body:JSON.stringify(data)});
  function resetCurrentCart() {
    heldCartRef=null;holdRetry=null;clearDiscount();cart.clear();noteEl.value='';orderTypeEl.value='dine_in';tenderedEl.value='';
    discountEls.choice.value='';discountEls.reason.value='';discountEls.value.value='';discountEls['reason-hint'].textContent='(optional)';discountEls['reason-field'].hidden=true;discountEls.custom.hidden=true;discountEls.panel.open=false;
    if(checkoutStatus)checkoutStatus.textContent='';
    renderCart();
  }
  function holdCurrentOrder() {
    if(discountLocked()||!activeHeldId())return;
    const id=activeHeldId();resetCurrentCart();
    heldEls.status.textContent=`Order #${id} held. You can serve the next customer.`;
    openHeldOrders();
  }
  const heldCartPost = data => discountFetch('../api/held_carts.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrfInput.value},body:JSON.stringify(data)});
  holdOrderBtn.addEventListener('click',async()=>{
    if(isSubmitting || pendingCheckout || discountBusy || discountRetry || !cart.size)return;
    if(activeHeldId()){holdCurrentOrder();return;}
    if(!holdRetry && discountEls.choice.value==='custom' && !discountState){discountEls.apply.click();return;}
    if(!holdRetry)holdRetry={request_key:checkoutKey(),items:Array.from(cart.values()).map(item=>({menu_item_id:item.id,size:item.size,quantity:item.qty,notes:(item.notesEditing?item.noteDraft:item.notes)||''})),order_type:orderTypeEl.value,table_or_note:noteEl.value.trim(),payment_method:payMethodEl.value||'cash',discount:discountState?.config||{kind:'none'},...(heldCartRef?{held_cart:heldCartRef}:{})};
    discountBusy=true;updatePaymentDisplay();checkoutStatus.textContent='Saving held order…';
    try{
      const result=await heldCartPost(holdRetry);
      resetCurrentCart();checkoutStatus.textContent='Cart #'+result.id+' held. Ready for the next customer.';
      await loadHeldOrders();window.SncToast?.success('Cart saved. Resume it from Held Orders.','Order Held');
    }catch(error){if(error.definite)holdRetry=null;checkoutStatus.textContent=error.message+(holdRetry?' Retry Hold Order will check the same cart.':'');}
    finally{discountBusy=false;updatePaymentDisplay();}
  });
  async function resumeGeneralOrder(id){
    if(discountLocked())return;
    if(cart.size){window.SncToast?.warning('Finish, clear, or hold the current order before resuming another customer.','Current Order In Progress');return;}
    discountBusy=true;updatePaymentDisplay();
    try{
      const {cart:r}=await discountFetch('../api/held_carts.php?id='+id);
      resetCurrentCart();heldCartRef={id:r.id,revision:r.revision};
      r.items.forEach(item=>cart.set(lineKey(item.id,item.size),{id:Number(item.id),size:item.size,name:item.name,price:item.price/100,qty:Number(item.qty),notes:item.notes||''}));
      orderTypeEl.value=r.order_type;noteEl.value=r.table_or_note;
      if([...payMethodEl.options].some(option=>option.value===r.payment_method))payMethodEl.value=r.payment_method;
      if(r.discount.kind==='preset'){
        const preset=discountPresets.get(String(r.discount.preset_id));
        if(preset && Number(preset.revision)===Number(r.discount.preset_revision)){
          discountEls.choice.value=String(preset.id);discountState={status:'direct',type:preset.discount_type,value:preset.discount_value,name:preset.name,config:r.discount,signature:cartSignature()};
        }else r.issues.push('Saved discount could not be restored. Apply a current discount.');
      }
      renderCart();checkoutStatus.textContent='Held cart #'+r.id+' resumed. '+r.issues.join(' ');
      closeHeldOrders();document.getElementById('snc-current-order-title').focus();
      const message='Held cart #'+r.id+' loaded into Current Order.';
      if(r.issues.length)window.SncToast?.warning(message+' '+r.issues.join(' '),'Review Resumed Order');
      else window.SncToast?.success(message,'Order Resumed');
    }catch(error){heldEls.status.textContent=error.message;window.SncToast?.error(error.message,'Unable to Resume');}
    finally{discountBusy=false;updatePaymentDisplay();}
  }
  async function dismissGeneralOrder(r){
    if(discountLocked())return;
    const isCurrent=Number(heldCartRef?.id)===Number(r.id);
    const question=isCurrent?'Remove held cart #'+r.id+' and clear its resumed Current Order? This cannot be undone.':'Remove held cart #'+r.id+'? This removes the saved cart and cannot be undone.';
    if(!window.confirm(question))return;
    discountBusy=true;updatePaymentDisplay();
    try{
      await heldCartPost({action:'dismiss',held_cart:{id:Number(r.id),revision:Number(r.revision)}});
      if(isCurrent){resetCurrentCart();checkoutStatus.textContent='Held cart #'+r.id+' removed. Current Order cleared.';}
      await loadHeldOrders();
      heldEls.status.textContent='Held cart #'+r.id+' removed.'+(isCurrent?' Current Order cleared.':'');
      window.SncToast?.success(heldEls.status.textContent,'Hold Removed');
    }
    catch(error){heldEls.status.textContent=error.message;window.SncToast?.error(error.message,'Hold Not Removed');}
    finally{discountBusy=false;updatePaymentDisplay();}
  }
  async function removeRequest(id) {
    if(discountLocked())return false;
    discountBusy=true;updatePaymentDisplay();
    try{
      await discountPost({action:'cancel',request_id:id});
      if(activeHeldId()===Number(id)){
        clearDiscount();discountEls.choice.value='';discountEls.panel.open=false;
        if(checkoutStatus)checkoutStatus.textContent='Request removed. Review the regular total before charging.';
      }
      if(Number(requestedCart?.id)===Number(id)){requestedCart=null;discountEls.load.hidden=true;}
      heldEls.status.textContent=`Request #${id} removed.`;
      await loadHeldOrders();return true;
    }catch(error){window.SncToast?.error(error.message,'Request Not Removed');heldEls.status.textContent=error.message;return false;}
    finally{discountBusy=false;updatePaymentDisplay();}
  }
  function setRequestState(r) {
    const config=r.preset_id?{kind:'preset',preset_id:Number(r.preset_id),preset_revision:Number(r.preset_revision),reason:r.reason}:{kind:'custom',discount_type:r.discount_type,discount_value:r.discount_value,reason:r.reason};
    discountState={status:r.approval_valid===false?'changed':(r.preset_id?'direct':r.status),type:r.discount_type,value:r.discount_value,name:r.discount_name,record:r,config:{...config,request_id:Number(r.id)},signature:cartSignature(),resumeBlocked:r.stock_ok===false,issues:r.issues || []};
    discountEditing=false;
    if(checkoutStatus)checkoutStatus.textContent=(r.issues || []).join(' ');
  }
  async function resumeHeldOrder(id) {
    if(discountLocked())return;
    if(cart.size){window.SncToast?.warning('Finish, clear, or hold the current order before resuming another customer.','Current Order In Progress');return;}
    discountBusy=true;updatePaymentDisplay();
    try{
      const {request:r}=await discountFetch('../api/discounts.php?resume=1&request_id='+id);
      cart.clear();r.current_items.forEach(item=>cart.set(lineKey(item.id,item.size),{id:Number(item.id),size:item.size,name:item.name,price:item.price/100,qty:Number(item.qty),notes:item.notes || ''}));
      orderTypeEl.value=r.order_type;noteEl.value=r.table_or_note;tenderedEl.value='';
      discountEls.choice.value=r.preset_id?String(r.preset_id):'custom';discountEls.type.value=r.discount_type;discountEls.value.value=r.discount_value;discountEls.reason.value=r.reason;
      setRequestState(r);discountEls.load.hidden=true;discountEls.panel.open=false;renderCart();
      heldEls.status.textContent=`Order #${r.id} resumed. Prices, availability, and recipe stock checked.`;
      closeHeldOrders();
      document.getElementById('snc-current-order-title').focus();
      const message='Order #'+r.id+' loaded into Current Order.';
      if(r.stock_ok===false || r.approval_valid===false || r.issues?.length)window.SncToast?.warning(message+' '+(r.issues || []).join(' '),'Review Resumed Order');
      else window.SncToast?.success(message,'Order Resumed');
    }catch(error){heldEls.status.textContent=error.message;window.SncToast?.error(error.message,'Unable to Resume');}
    finally{discountBusy=false;updatePaymentDisplay();}
  }
  async function refreshDiscount() {
    const state=discountState;if(!state?.config.request_id || discountBusy)return;
    try{
      const {request:r}=await discountFetch('../api/discounts.php?resume=1&request_id='+state.config.request_id);
      if(discountState!==state)return;
      setRequestState(r);updatePaymentDisplay();loadHeldOrders();
    }catch(error){
      if(discountState!==state)return;
      state.resumeBlocked=true;state.issues=[error.message];
      if(checkoutStatus)checkoutStatus.textContent=error.message+' Check Status before charging.';
      updatePaymentDisplay();
    }
  }
  function heldNode(tag,text,className) {
    const node=document.createElement(tag);if(text!==undefined)node.textContent=text;if(className)node.className=className;return node;
  }
  function heldButton(text,handler) {
    const button=heldNode('button',text,'snc-cat-btn');button.type='button';button.addEventListener('click',handler);return button;
  }
  async function loadHeldOrders() {
    if(heldLoading){heldReloadRequested=true;return;}
    heldLoading=true;
    try{
      const [data,general]=await Promise.all([
        discountFetch('../api/discounts.php?held=1&page='+heldPage),
        discountFetch('../api/held_carts.php?page='+heldPage)
      ]);
      const pages=Math.max(data.pages,general.pages);heldPage=Math.min(heldPage,pages);
      const totalHeld=data.total+general.total;
      heldRequests.clear();heldEls.list.replaceChildren();heldEls.count.textContent=String(totalHeld);heldEls.count.hidden=totalHeld===0;
      heldEls.open.setAttribute('aria-label',totalHeld?`Held Orders (${totalHeld})`:'Held Orders');
      heldEls.list.append(heldNode('h3','Saved carts','snc-held-list__heading'));
      for(const r of (heldPage<=general.pages?general.carts:[])){
        const card=heldNode('article',undefined,'snc-held-card');
        card.append(heldNode('h3','Held cart #'+r.id),heldNode('p',(r.table_or_note || (r.order_type==='takeout'?'Takeout customer':'Dine-In customer'))+' · '+r.items.reduce((sum,item)=>sum+item.qty,0)+' items','snc-held-hint'));
        card.append(heldNode('p',r.items.map(item=>item.name+' ×'+item.qty).join(', '),'snc-held-hint'));
        card.append(heldNode('p','Saved subtotal: '+formatPeso(r.subtotal)+(r.discount_name?' · '+r.discount_name:''),'snc-held-hint'));
        const actions=heldNode('div',undefined,'snc-discount-actions');
        const resume=heldButton('Resume Order',()=>resumeGeneralOrder(Number(r.id)));resume.dataset.generalResume=r.id;
        const remove=heldButton('Remove Hold',()=>dismissGeneralOrder(r));remove.dataset.generalRemove=r.id;
        actions.append(resume,remove);card.append(actions);heldEls.list.append(card);
      }
      if(!general.total)heldEls.list.append(heldNode('p','No saved carts. Use Hold Order to save the current order for later.','snc-held-hint snc-held-list__empty'));
      if(data.total)heldEls.list.append(heldNode('h3','Discount requests','snc-held-list__heading'));
      for(const r of (heldPage<=data.pages?data.requests:[])){
        heldRequests.set(Number(r.id),r);
        const card=heldNode('article',undefined,'snc-held-card');
        const head=heldNode('div',undefined,'snc-held-card__head');head.append(heldNode('h3',requestTitle(r)));
        const badge=heldNode('span',r.preset_id?'Owner discount · Ready for payment':requestStatus(r.status),'snc-discount-request-badge');badge.dataset.status=r.preset_id?'approved':r.status;head.append(badge);
        const qty=r.items.reduce((sum,item)=>sum+Number(item.qty),0);
        card.append(head,heldNode('p',`#${r.id} · ${r.table_or_note || (r.order_type==='takeout'?'Takeout customer':'Dine-In customer')} · ${qty} item${qty===1?'':'s'}`,'snc-held-hint'));if(!r.preset_id)card.append(heldNode('p','Reason: '+r.reason));
        if(r.status==='rejected')card.append(heldNode('p','Owner decision: '+r.decision_reason,'snc-held-hint'));
        const total=heldNode('div',undefined,'snc-discount-pending-total');total.append(heldNode('span','Total if approved'),heldNode('strong',formatPeso(Number(r.subtotal)-Number(r.discount_amount))));card.append(total);
        const actions=heldNode('div',undefined,'snc-discount-actions');
        const resume=heldButton('Resume Order',()=>resumeHeldOrder(Number(r.id)));resume.dataset.heldResume=r.id;
        const remove=heldButton('Remove Request',()=>{if(!discountLocked() && window.confirm('Remove discount request #'+r.id+'? This cannot be undone.'))removeRequest(Number(r.id));});remove.dataset.heldRemove=r.id;
        actions.append(resume,heldButton('Check Status',()=>{if(activeHeldId()===Number(r.id))refreshDiscount();else loadHeldOrders();}),remove);card.append(actions);heldEls.list.append(card);
      }
      heldEls.previous.hidden=heldPage<=1;heldEls.next.hidden=heldPage>=pages;heldEls.page.textContent=pages>1?`Page ${heldPage} of ${pages}`:'';
      if(heldEls.status.dataset.unavailable){heldEls.status.textContent='Held orders updated.';delete heldEls.status.dataset.unavailable;}
      else if(heldEls.status.textContent==='Loading held orders…')heldEls.status.textContent='Auto-refresh every 10s. Finish or hold the current cart before resuming another.';
      updatePaymentDisplay();
    }catch(error){heldEls.status.textContent=error.message+' Use Refresh to retry.';heldEls.status.dataset.unavailable='true';}
    finally{heldLoading=false;if(heldReloadRequested){heldReloadRequested=false;loadHeldOrders();}}
  }
  heldEls.refresh.addEventListener('click',loadHeldOrders);
  heldEls.previous.addEventListener('click',()=>{heldPage--;loadHeldOrders();});heldEls.next.addEventListener('click',()=>{heldPage++;loadHeldOrders();});
  function discountSelectionChanged() {
    if(discountLocked())return;
    clearDiscount('Select an owner discount to apply it automatically.');
    const preset=discountPresets.get(discountEls.choice.value);
    discountEls.custom.hidden=true;discountEls['reason-field'].hidden=true;
    discountEls.reason.value='';
    discountEls.apply.textContent='Apply Discount';
    if(preset){
      discountState={status:'direct',type:preset.discount_type,value:preset.discount_value,name:preset.name,config:{kind:'preset',preset_id:Number(preset.id),preset_revision:Number(preset.revision)},signature:cartSignature()};
      discountMessage('This owner discount applies automatically when items are added.');
    }
    updatePaymentDisplay();
    if(preset&&cart.size)discountEls.change.focus();
  }
  discountEls.change.addEventListener('click',async()=>{
    if(discountLocked())return;
    const id=activeHeldId();if(id && !await removeRequest(id))return;
    discountEditing=true;discountEls.panel.open=true;updatePaymentDisplay();discountEls.choice.focus();
  });
  discountEls.keep.addEventListener('click',()=>{discountEditing=false;discountEls.panel.open=false;updatePaymentDisplay();discountEls.change.focus();});
  discountEls['remove-applied'].addEventListener('click',()=>{if(discountLocked())return;if(activeHeldId()){removeRequest(activeHeldId());return;}clearDiscount();discountEls.choice.value='';discountEls['reason-field'].hidden=true;discountEls.panel.open=false;updatePaymentDisplay();});
  discountEls.panel.addEventListener('click',event=>{if(event.target.closest('summary') && discountEls.heading.getAttribute('aria-disabled')==='true')event.preventDefault();});
  discountEls.panel.addEventListener('toggle',()=>{
    if(discountEls.panel.open && !cart.size && !requestedCart){discountEls.panel.open=false;return;}
    if(!discountEls.panel.open&&discountEditing){discountEditing=false;updatePaymentDisplay();}
  });
  discountEls.choice.addEventListener('change',discountSelectionChanged);
  [discountEls.type,discountEls.value,discountEls.reason].forEach(el=>el.addEventListener('input',discountSelectionChanged));
  discountEls.remove.addEventListener('click',()=>{if(activeHeldId())removeRequest(activeHeldId());else if(!discountLocked()){clearDiscount();updatePaymentDisplay();}});
  discountEls.refresh.addEventListener('click',refreshDiscount);
  discountEls['pending-check'].addEventListener('click',refreshDiscount);
  discountEls['pending-remove'].addEventListener('click',()=>removeRequest(activeHeldId()));
  [discountEls['pending-hold'],discountEls['hold-applied']].forEach(button=>button.addEventListener('click',holdCurrentOrder));
  discountEls.load.addEventListener('click',()=>{if(requestedCart)resumeHeldOrder(Number(requestedCart.id));});
  discountEls.apply.addEventListener('click',()=>{
    if(discountLocked() || discountBusy || pendingCheckout || isSubmitting || !cart.size)return;
    const preset=discountPresets.get(discountEls.choice.value);
    if(!preset){discountMessage('Choose an owner-created discount first.');return;}
    const type=preset.discount_type,value=preset.discount_value;
    const config={kind:'preset',preset_id:Number(preset.id),preset_revision:Number(preset.revision)};
    discountEditing=false;
    discountState={status:'direct',type,value,name:preset.name,config,signature:cartSignature()};
    discountEls.remove.hidden=false;updatePaymentDisplay();discountEls.change.focus();
  });
  async function initializeDiscounts(){
    try{
      const {presets}=await discountFetch('../api/discounts.php');
      for(const preset of presets){discountPresets.set(String(preset.id),preset);const option=document.createElement('option');option.value=String(preset.id);option.textContent=preset.name+' · '+(preset.discount_type==='percent'?Number(preset.discount_value)+'%':formatPeso(preset.discount_value));discountEls.choice.append(option);}
      const id=new URL(location.href).searchParams.get('discount_request');
      if(id&&/^\d+$/.test(id)){const {request:r}=await discountFetch('../api/discounts.php?request_id='+id);requestedCart=r;discountEls.panel.open=true;discountEls.load.hidden=r.held_status!=='held'||!!r.used_order_id;discountMessage('Discount request #'+r.id+': '+r.status+'. Finish the current cart before resuming this customer.');}
    }catch(error){discountMessage(error.message+' Reload this page to load discounts.');}
  }
  [orderTypeEl,noteEl].forEach(el=>el.addEventListener('input',updatePaymentDisplay));
  initializeDiscounts();loadHeldOrders();
  window.setInterval(()=>{if(!document.hidden){loadHeldOrders();if(activeHeldId()&&!discountBusy&&!pendingCheckout)refreshDiscount();}},10000);

  function getTotal() { return Math.round((getSubtotal()-discountAmount())*100)/100; }

  function getSubtotal() {
    let sum = 0;
    cart.forEach((item) => {
      sum += item.price * item.qty;
    });
    return Math.round(sum * 100) / 100;
  }

  function updatePaymentDisplay() {
    const units=Array.from(cart.values()).reduce((sum,item)=>sum+item.qty,0);
    if(cartCount)cartCount.textContent=units+' '+(units===1?'item':'items');
    const discountDisabled=cart.size===0 && !requestedCart;
    discountEls.heading.setAttribute('aria-disabled',String(discountDisabled));
    discountEls.heading.title=discountDisabled?'Add items before applying a discount.':'';
    if(discountDisabled)discountEls.panel.open=false;
    if(discountState && discountState.signature!==cartSignature()){if(discountState.status==='direct'&&!activeHeldId())discountState.signature=cartSignature();else{clearDiscount('Cart changed. Apply the discount again; approvals require the exact cart.');discountEls.panel.open=cart.size>0;}}
    const discountBlocked=discountRetry || (discountState && (!['direct','approved'].includes(discountState.status)||discountState.resumeBlocked));
    const locked=isSubmitting||Boolean(pendingCheckout)||discountBusy||Boolean(discountRetry)||Boolean(holdRetry);
    [discountEls.choice,discountEls.type,discountEls.value,discountEls.reason,discountEls.remove,discountEls.load].forEach(el=>el.disabled=!!locked || !!activeHeldId());
    discountEls.choice.disabled=discountEls.choice.disabled || cart.size===0;
    discountEls.apply.hidden=!!discountState||discountEls.choice.value!=='custom';
    discountEls.apply.disabled=isSubmitting||Boolean(pendingCheckout)||discountBusy||!cart.size;
    discountEls.refresh.disabled=locked;
    renderDiscountDisplay(locked);
    holdOrderBtn.disabled = isSubmitting || Boolean(pendingCheckout) || discountBusy || Boolean(discountRetry) || !cart.size;
    holdOrderBtn.textContent = holdRetry ? 'Retry Hold Order' : 'Hold Order';
    document.querySelectorAll('[data-general-resume]').forEach(button => button.disabled = !!locked || cart.size > 0);
    document.querySelectorAll('[data-general-remove],[data-held-remove]').forEach(button => button.disabled = !!locked);

    document.getElementById('snc-pos-subtotal').textContent=formatPeso(getSubtotal());
    document.getElementById('snc-pos-discount').textContent=(discountAmount()>0?'−':'')+formatPeso(discountAmount());
    const total = getTotal();
    totalEl.textContent = formatPeso(total);

    const method = payMethodEl ? payMethodEl.value : 'cash';
    if (tenderedEl) {
      const isCash = method === 'cash';
      tenderedEl.disabled = !isCash || Boolean(pendingCheckout) || discountBusy || Boolean(discountRetry) || Boolean(holdRetry);
      if (!isCash) {
        tenderedEl.value = total > 0 ? total.toFixed(2) : '';
      }
      const tendered = parseFloat(tenderedEl.value || '0') || 0;
      const change = isCash ? Math.max(0, tendered - total) : 0;
      changeEl.textContent = formatPeso(change);
      if(paymentShortfall){
        const shortfall=Math.max(0,Math.round(total*100)-Math.round(tendered*100))/100;
        const show=isCash && cart.size>0 && tenderedEl.value.trim()!=='' && shortfall>0;
        paymentShortfall.hidden=!show;
        paymentShortfall.textContent=show?formatPeso(shortfall)+' more needed':'';
      }
    }

    submitBtn.disabled = isSubmitting || discountBusy || Boolean(holdRetry) || !!discountBlocked || cart.size === 0 || !method;
    cashShortcuts.forEach((button) => {
      button.disabled = isSubmitting || Boolean(pendingCheckout) || discountBusy || Boolean(holdRetry) || Boolean(discountRetry) || cart.size === 0 || method !== 'cash';
    });
    [orderTypeEl, noteEl, payMethodEl, clearBtn, ...menuButtons, ...document.querySelectorAll('.snc-qty-btn, .snc-item-note, .snc-note-action, .snc-cart-remove')].forEach(element => {
      if (element) element.disabled = !!locked || (!!activeHeldId() && element !== payMethodEl) || (element.matches('.snc-menu-item') && element.dataset.available === '0');
    });
  }

  function updateProductIndicator(button) {
    const id = Number(button.dataset.id);
    let total = 0;
    button.querySelectorAll('[data-stock-size]').forEach(badge => {
      const size = badge.dataset.stockSize;
      const qty = cart.get(lineKey(id, size === 'Standard' ? undefined : size))?.qty || 0;
      total += qty;
      badge.classList.toggle('in-cart', qty > 0);
      const stock = badge.querySelector('b').textContent;
      const label = size === 'Standard' ? 'Stock' : size;
      const detail = stock === '0' ? 'Unavailable' : stock + ' available';
      badge.dataset.hint = label + ' \u00b7 ' + detail + (qty ? ' \u00b7 ' + qty + ' in cart' : '');
      badge.setAttribute('aria-label', badge.dataset.hint);
    });
    const marker = button.querySelector('.snc-cart-marker');
    marker.hidden = total === 0;
    marker.textContent = total ? '\u2713 ' + total + ' in cart' : '';
    button.classList.toggle('has-cart-items', total > 0);
  }

  function renderCart() {
    menuButtons.forEach(updateProductIndicator);
    cartList.innerHTML = '';
    if (cart.size === 0) {
      const empty = document.createElement('li');
      empty.className = 'snc-cart-empty';
      empty.textContent = 'Select menu items on the left to build an order.';
      cartList.appendChild(empty);
      updatePaymentDisplay();
      return;
    }

    cart.forEach((item, id) => {
      const li = document.createElement('li');
      li.className = 'snc-cart-row';

      const info = document.createElement('div');
      const name = document.createElement('p');
      name.className = 'snc-cart-row__name';
      name.textContent = item.name;
      const unit = document.createElement('p');
      unit.className = 'snc-cart-row__unit';
      unit.textContent = `${formatPeso(item.price)} each`;
      info.appendChild(name);
      info.appendChild(unit);
      const removeItem=document.createElement('button');removeItem.type='button';removeItem.className='snc-cart-remove';removeItem.textContent='Remove item';
      removeItem.setAttribute('aria-label','Remove '+item.name+' from current order');
      removeItem.addEventListener('click',()=>{
        if(discountLocked() || activeHeldId())return;
        playClickSound();cart.delete(id);renderCart();
      });
      const ctrl = document.createElement('div');
      ctrl.className = 'snc-qty-ctrl';

      const decBtn = document.createElement('button');
      decBtn.type = 'button';
      decBtn.className = 'snc-qty-btn';
      decBtn.setAttribute('aria-label', `Decrease ${item.name}`);
      decBtn.textContent = '−';
      decBtn.addEventListener('click', () => {
        if (isSubmitting || pendingCheckout || discountBusy || discountRetry || holdRetry) return;
        playClickSound();
        if (item.qty <= 1) {
          cart.delete(id);
        } else {
          item.qty -= 1;
        }
        renderCart();
      });

      const qtySpan = document.createElement('span');
      qtySpan.className = 'snc-qty-val';
      qtySpan.textContent = String(item.qty);

      const incBtn = document.createElement('button');
      incBtn.type = 'button';
      incBtn.className = 'snc-qty-btn';
      incBtn.setAttribute('aria-label', `Increase ${item.name}`);
      incBtn.textContent = '+';
      incBtn.addEventListener('click', () => {
        if (isSubmitting || pendingCheckout || discountBusy || discountRetry || holdRetry) return;
        playClickSound();
        if (item.qty < 99) {
          item.qty += 1;
          renderCart();
        }
      });

      ctrl.appendChild(decBtn);
      ctrl.appendChild(qtySpan);
      ctrl.appendChild(incBtn);

      const lineTotal = document.createElement('span');
      lineTotal.className = 'snc-cart-row__total';
      lineTotal.textContent = formatPeso(item.price * item.qty);

      li.appendChild(info);
      li.appendChild(ctrl);
      li.appendChild(lineTotal);

      const notes = document.createElement('div');
      notes.className = 'snc-cart-note';
      const preview = document.createElement('div');
      preview.className = 'snc-cart-note__preview';
      const noteText = document.createElement('span');
      noteText.className = 'snc-cart-note__text';
      const editor = document.createElement('div');
      editor.className = 'snc-cart-note__editor';
      editor.id = 'snc-item-note-editor-' + id;
      const noteLabel = document.createElement('label');
      noteLabel.className = 'snc-item-note-label';
      noteLabel.textContent = 'Kitchen note';
      const itemNote = document.createElement('input');
      itemNote.type = 'text';
      itemNote.className = 'snc-input snc-item-note';
      itemNote.maxLength = 240;
      itemNote.placeholder = 'e.g. Less ice, no onions';
      itemNote.value = item.notesEditing ? (item.noteDraft ?? item.notes ?? '') : (item.notes || '');
      itemNote.setAttribute('aria-label', 'Kitchen note for ' + item.name);
      itemNote.addEventListener('input', () => {
        if (discountLocked() || activeHeldId()) return;
        item.noteDraft = itemNote.value;
      });
      itemNote.id = 'snc-item-note-input-' + id;
      noteLabel.htmlFor = itemNote.id;
      editor.appendChild(noteLabel);
      const editorControls = document.createElement('div');
      editorControls.className = 'snc-cart-note__controls';
      editorControls.appendChild(itemNote);
      editor.appendChild(editorControls);
      if (item.qty > 1) {
        const hint = document.createElement('p');
        hint.className = 'snc-cart-note__hint';
        hint.textContent = 'Applies to all ' + item.qty + ' units';
        editor.appendChild(hint);
      }
      function noteAction(text, action) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'snc-note-action';
        button.textContent = text;
        button.setAttribute('aria-label', text + ' for ' + item.name);
        button.addEventListener('click', () => {
          if (discountLocked() || activeHeldId()) return;
          action();
        });
        return button;
      }
      const editNote = noteAction('+ Add note', () => {
        item.noteDraft = item.notes || '';
        itemNote.value = item.noteDraft;
        item.notesEditing = true;
        syncNoteView();
        itemNote.focus({ preventScroll: true });
        const editorBounds = editor.getBoundingClientRect();
        const noteScrollPanel = [cartList, cartList.closest('.snc-cart-scroll')]
          .find(panel => panel && panel.scrollHeight > panel.clientHeight + 1);
        if (noteScrollPanel) {
          const panelBounds = noteScrollPanel.getBoundingClientRect();
          if (editorBounds.bottom > panelBounds.bottom - 8) {
            noteScrollPanel.scrollTop += editorBounds.bottom - panelBounds.bottom + 8;
          } else if (editorBounds.top < panelBounds.top + 8) {
            noteScrollPanel.scrollTop -= panelBounds.top - editorBounds.top + 8;
          }
        } else {
          editor.scrollIntoView({ block: 'nearest' });
        }
      });
      editNote.setAttribute('aria-controls', editor.id);
      const removeNote = noteAction('Remove note', () => {
        item.notes = '';
        delete item.noteDraft;
        itemNote.value = '';
        item.notesEditing = false;
        syncNoteView();
        updatePaymentDisplay();
        editNote.focus();
      });
      const saveNote = noteAction('Save', () => {
        item.notes = itemNote.value.trim();
        delete item.noteDraft;
        itemNote.value = item.notes;
        item.notesEditing = false;
        syncNoteView();
        updatePaymentDisplay();
        editNote.focus();
      });
      const cancelNote = noteAction('Cancel', () => {
        delete item.noteDraft;
        itemNote.value = item.notes || '';
        item.notesEditing = false;
        syncNoteView();
        editNote.focus();
      });
      itemNote.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
          event.preventDefault();
          saveNote.click();
        } else if (event.key === 'Escape') {
          event.preventDefault();
          cancelNote.click();
        }
      });
      editorControls.appendChild(saveNote);
      editorControls.appendChild(cancelNote);
      editorControls.appendChild(removeNote);
      preview.appendChild(noteText);
      preview.appendChild(editNote);
      const actionDivider=document.createElement('span');actionDivider.className='snc-cart-action-divider';actionDivider.textContent='·';actionDivider.setAttribute('aria-hidden','true');
      preview.appendChild(actionDivider);
      preview.appendChild(removeItem);
      notes.appendChild(preview);
      notes.appendChild(editor);
      function syncNoteView() {
        const hasNote = Boolean((item.notes || '').trim());
        const editing = Boolean(item.notesEditing);
        preview.hidden = editing;
        editor.hidden = !editing;
        noteText.hidden = !hasNote;
        noteText.textContent = hasNote ? 'Note: ' + item.notes.trim() : '';
        editNote.textContent = hasNote ? 'Edit note' : '+ Add note';
        editNote.setAttribute('aria-label', (hasNote ? 'Edit note' : 'Add note') + ' for ' + item.name);
        editNote.setAttribute('aria-expanded', String(editing));
        removeNote.hidden = !hasNote;
      }
      syncNoteView();
      li.appendChild(notes);
      cartList.appendChild(li);
    });

    updatePaymentDisplay();
  }

  const recentStatus = document.getElementById('snc-recent-orders-status');
  const orderRows = new Map();
  let recentLoading = false;
  let recentReloadRequested = false;

  function setText(element, value) {
    const text = String(value ?? '');
    if (element.textContent !== text) element.textContent = text;
  }

  function createOrderRow(orderId) {
    const row = document.createElement('tr');
    const cells = Array.from({ length: 6 }, () => row.appendChild(document.createElement('td')));
    const number = cells[0].appendChild(document.createElement('a'));
    number.className = 'snc-order-link';
    number.href = `order.php?order_id=${encodeURIComponent(orderId)}`;
    number.target = '_blank';
    number.rel = 'noopener';
    number.dataset.orderDetails = orderId;
    const time = cells[0].appendChild(document.createElement('time'));
    time.className = 'snc-order-secondary';
    const type = cells[1].appendChild(document.createElement('span'));
    const customer = cells[1].appendChild(document.createElement('span'));
    customer.className = 'snc-order-secondary snc-order-customer';
    const pill = cells[4].appendChild(document.createElement('span'));
    pill.className = 'snc-status-pill';
    const actions = cells[5].appendChild(document.createElement('div'));
    actions.className = 'snc-order-actions';
    const details = actions.appendChild(document.createElement('a'));
    details.href = number.href;
    details.dataset.orderDetails = orderId;
    details.className = 'snc-cat-btn snc-receipt-link snc-details-link';
    details.textContent = 'View Details';
    const link = actions.appendChild(document.createElement('a'));
    link.className = 'snc-cat-btn snc-receipt-link';
    link.href = `receipt.php?order_id=${encodeURIComponent(orderId)}`;
    link.target = '_blank';
    link.rel = 'noopener';
    link.textContent = 'Print Receipt';
    const unavailable = actions.appendChild(document.createElement('span'));
    unavailable.textContent = 'Unavailable';
    return { row, cells, number, time, type, customer, pill, details, link, unavailable };
  }

  document.addEventListener('snc:stock-voided', () => loadRecentOrders());
  async function loadRecentOrders() {
    if (recentLoading) {
      recentReloadRequested = true;
      return;
    }
    recentLoading = true;
    try {
      const res = await fetch('../api/orders.php', {
        headers: { Accept: 'application/json' },
        cache: 'no-store',
        signal: AbortSignal.timeout(10000)
      });
      const data = await res.json().catch(() => null);
      if (!res.ok || !data || !data.ok || !Array.isArray(data.orders)) throw new Error('Orders unavailable');
      if(Array.isArray(data.menu_availability)) {
        const availability = new Map(data.menu_availability.map(item=>[String(item.id),item]));
        menuButtons.forEach(button=>{
          const item = availability.get(button.dataset.id);
          if (!item) button.remove();
          button.querySelectorAll('[data-stock-size]').forEach(badge => {
            const size = badge.dataset.stockSize;
            const qty = item?.stock_qty?.[size] ?? 0;
            badge.dataset.empty = qty === 0 ? '1' : '0';
            badge.querySelector('b').textContent = qty.toLocaleString('en-PH');
          });
          updateProductIndicator(button);
          if (item?.size_status && button.dataset.sizes) {
            button.dataset.sizeStatus = JSON.stringify(item.size_status);
            button.querySelector('.snc-menu-item__price').textContent = 'From ' + formatPeso(Number(item.starting_price));
          }
          if (sizePicker.open && sizePicker.dataset.itemId === button.dataset.id) {
            if (Number(item?.is_available) !== 1 || !item.size_status) sizePicker.close();
            else updateSizeOptions(button);
          }
          const available = Number(item?.is_available) === 1;
          button.dataset.available = available ? '1' : '0';
          const badge=button.querySelector('.snc-menu-item__availability');
          badge.hidden=available;
          badge.dataset.status=item?.availability_status || 'sold_out';
          badge.textContent=item?.availability_status==='temporarily_unavailable'?'Unavailable':'Sold out';
          badge.title=item?.availability_status==='temporarily_unavailable'?'Selling temporarily paused by staff.':'Marked sold out or insufficient stock.';
        });
        updatePaymentDisplay();
      }
      if(payMethodEl&&data.payment_methods&&!isSubmitting&&!pendingCheckout){
        const methods=Object.entries(data.payment_methods).filter(([key])=>['cash','gcash','card'].includes(key));
        const previous=payMethodEl.value;const signature=methods.map(([key])=>key).join(',');
        if(signature!==[...payMethodEl.options].map(option=>option.value).join(',')){
          const options=methods.map(([value,text])=>{const option=document.createElement('option');option.value=value;option.textContent=text;return option;});
          payMethodEl.replaceChildren(...options);if(methods.some(([value])=>value===previous))payMethodEl.value=previous;
          else if(previous)window.SncToast?.info('Accepted payment methods changed. Review the selected method before charging.','Payment Settings Updated');
          updatePaymentDisplay();
        }
      }

      if (!recentBody) return;
      if (orderRows.size === 0) recentBody.replaceChildren();
      const currentIds = new Set();
      data.orders.forEach((order, index) => {
        const id = String(order.id);
        currentIds.add(id);
        if (!orderRows.has(id)) orderRows.set(id, createOrderRow(id));
        const entry = orderRows.get(id);
        setText(entry.number, order.order_number);
        entry.details.setAttribute('aria-label', `View details for ${order.order_number}`);
        // Preserve the database wall-clock time; it has no timezone offset.
        const timestamp = String(order.created_at || '');
        const match = /^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})/.exec(timestamp);
        setText(entry.time, match ? `${match[1]} · ${match[2]}` : timestamp || 'Time unavailable');
        entry.time.dateTime = match ? timestamp.replace(' ', 'T') : '';
        setText(entry.type, order.order_type === 'takeout' ? 'Takeout' : 'Dine-In');
        setText(entry.customer, String(order.table_or_note || '').trim() || '—');
        setText(entry.cells[2], formatPeso(order.total_amount));
        setText(entry.cells[3], String(order.payment_method || 'cash').toUpperCase());
        const statuses = { voided: 'Voided', pending: 'Pending', preparing: 'Preparing', ready: 'Ready', completed: 'Completed' };
        const displayStatus=order.payment_status==='voided'?'voided':order.kitchen_status;
        setText(entry.pill, statuses[displayStatus] || 'Unknown');
        entry.pill.dataset.status = displayStatus;
        entry.link.hidden = order.payment_status !== 'paid';
        entry.unavailable.hidden = order.payment_status === 'paid';
        entry.link.setAttribute('aria-label', `Print receipt for ${order.order_number}`);
        if (recentBody.children[index] !== entry.row) {
          recentBody.insertBefore(entry.row, recentBody.children[index] || null);
        }
      });
      orderRows.forEach((entry, id) => {
        if (!currentIds.has(id)) {
          entry.row.remove();
          orderRows.delete(id);
        }
      });
      if (data.orders.length === 0) {
        const td = document.createElement('td');
        td.colSpan = 6;
        td.textContent = 'No orders recorded yet.';
        recentBody.appendChild(document.createElement('tr')).appendChild(td);
      }
      setText(recentStatus, 'Auto-refresh every 15s');
    } catch (e) {
      if (!recentBody) return;
      setText(recentStatus, 'Updates unavailable · Retrying');
      if (orderRows.size === 0) {
        const td = document.createElement('td');
        td.colSpan = 6;
        td.textContent = 'Unable to load recent orders. Retrying automatically.';
        recentBody.replaceChildren(document.createElement('tr'));
        recentBody.firstChild.appendChild(td);
      }
    } finally {
      recentLoading = false;
      if (recentReloadRequested) {
        recentReloadRequested = false;
        loadRecentOrders();
      }
    }
  }

  function updateSizeOptions(button) {
    const statuses = JSON.parse(button.dataset.sizeStatus || '{}');
    sizePicker.querySelectorAll('[data-size]').forEach(option => {
      const status = statuses[option.dataset.size];
      option.disabled = status !== 'available';
      const badge = button.querySelector('[data-stock-size="' + option.dataset.size + '"]');
      const count = option.querySelector('small');
      count.hidden = option.disabled || !badge;
      const selected = cart.get(lineKey(Number(button.dataset.id), option.dataset.size))?.qty || 0;
      option.classList.toggle('in-cart', selected > 0);
      count.textContent = badge ? badge.querySelector('b').textContent + ' left' + (selected ? ' \u00b7 ' + selected + ' in cart' : '') : '';
      option.querySelector('strong').textContent = option.disabled
        ? (status === 'temporarily_unavailable' ? 'Unavailable' : 'Sold out')
        : formatPeso(Number(option.dataset.price));
    });
  }

  menuButtons.forEach((btn) => {
    btn.addEventListener('click', (event) => {
      if (isSubmitting || pendingCheckout || discountBusy || discountRetry || holdRetry) return;
      playClickSound();
      const id = Number(btn.dataset.id);
      const name = btn.dataset.name || '';
      const price = parseFloat(btn.dataset.price || '0');
      if (!id || !name || btn.dataset.available === '0' || btn.disabled) return;

      function add(size, unitPrice) {
        if (btn.disabled || btn.dataset.available === '0' || discountLocked()) return;
        const key = lineKey(id, size);
        const existing = cart.get(key);
        if (existing) existing.qty = Math.min(99, existing.qty + 1);
        else cart.set(key, { id, size, name: size ? name+' ('+size+')' : name, price: unitPrice, qty: 1, notes: '' });
        renderCart();
      }
      if (!btn.dataset.sizes) return add(undefined, price);
      document.getElementById('snc-size-name').textContent = name;
      const options = document.getElementById('snc-size-options');
      options.replaceChildren();
      for (const [size, sizePrice] of Object.entries(JSON.parse(btn.dataset.sizes))) {
        const option = document.createElement('button');
        option.type = 'button';
        option.textContent = size;
        const amount = document.createElement('strong');
        option.dataset.size = size;
        option.dataset.price = sizePrice;
        option.append(document.createElement('small'), amount);
        option.onclick = () => {
          sizePicker.close();
          add(size, Number(sizePrice));
        };
        options.append(option);
      }
      sizePicker.dataset.itemId = btn.dataset.id;
      updateSizeOptions(btn);
      sizePicker.showModal();
      const clicked = event.target.closest('[data-stock-size]');
      if (clicked) {
        const option = Array.from(options.children).find(row => row.dataset.size === clicked.dataset.stockSize);
        if (option) {
          option.classList.add('is-indicated');
          if (!option.disabled) option.focus();
        }
      }
    });
  });

  function filterMenu() {
    const query = (menuSearch?.value || '').trim().toLocaleLowerCase();
    let visible = 0;
    menuButtons.forEach(item => {
      const matches = (selectedCategory === 'all' || item.dataset.category === selectedCategory)
        && ((item.dataset.name || '') + ' ' + (item.dataset.category || '')).toLocaleLowerCase().includes(query);
      item.classList.toggle('is-hidden', !matches);
      if (matches) visible += 1;
    });
    if (menuResults) {
      menuResults.hidden = !menuButtons.length || (!query && visible > 0);
      menuResults.textContent = visible ? visible + ' menu item' + (visible === 1 ? '' : 's') + ' found.' : 'No matching menu items. Try another search or category.';
    }
  }
  menuSearch?.addEventListener('input', filterMenu);
  menuSearch?.addEventListener('search', filterMenu);
  catButtons.forEach(btn => btn.setAttribute('aria-pressed', String(btn.classList.contains('is-active'))));

  catButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      playClickSound();
      selectedCategory = btn.dataset.category || 'all';
      catButtons.forEach((b) => {
        b.classList.toggle('is-active', b === btn);
        b.setAttribute('aria-pressed', String(b === btn));
      });
      filterMenu();

    });
  });

  if (payMethodEl) payMethodEl.addEventListener('change', updatePaymentDisplay);
  cashShortcuts.forEach((button) => {
    button.addEventListener('click', () => {
      if (button.disabled || !tenderedEl) return;
      tenderedEl.value = (button.dataset.cashAmount === 'exact'
        ? getTotal() : Number(button.dataset.cashAmount)).toFixed(2);
      playClickSound();
      updatePaymentDisplay();
    });
  });
  if (tenderedEl) tenderedEl.addEventListener('input', updatePaymentDisplay);

  if (clearBtn) {
    clearBtn.addEventListener('click', () => {
      if (isSubmitting || pendingCheckout || discountBusy || discountRetry || holdRetry) return;
      playClickSound();
      resetCurrentCart();
    });
  }

  function confirmCheckout(total, method, tendered) {
    const dialog=document.getElementById('snc-checkout-confirm');
    if(!dialog || typeof dialog.showModal!=='function') {
      window.SncToast?.error('Reload this page to review and confirm checkout.', 'Checkout unavailable');
      return Promise.resolve(false);
    }
    const set=(id,text)=>{document.getElementById('snc-confirm-'+id).textContent=text;};
    const items=document.getElementById('snc-confirm-items');items.replaceChildren();
    let units=0;
    for(const item of cart.values()) {
      units+=item.qty;
      const row=document.createElement('li'),description=document.createElement('div'),name=document.createElement('strong'),detail=document.createElement('small'),quantity=document.createElement('span'),amount=document.createElement('strong');
      name.textContent=item.name;
      detail.textContent=formatPeso(item.price)+' each'+(item.notes?' · '+item.notes:'');
      quantity.className='snc-checkout-confirm__quantity';quantity.textContent=String(item.qty);
      description.append(name,detail);amount.textContent=formatPeso(item.price*item.qty);row.append(description,quantity,amount);items.append(row);
    }
    set('context',(orderTypeEl.value==='takeout'?'Takeout':'Dine-in')+' · '+(noteEl.value.trim() || (orderTypeEl.value==='takeout'?'Customer not set':'Table not set')));
    set('count',units+' '+(units===1?'item':'items'));
    set('subtotal',formatPeso(getSubtotal()));set('total',formatPeso(total));
    const discount=discountAmount();
    document.getElementById('snc-confirm-subtotal-row').hidden=discount<=0;
    document.getElementById('snc-confirm-discount-row').hidden=discount<=0;
    set('discount-label','Discount'+(discountState?.name?' · '+discountState.name:''));set('discount','−'+formatPeso(discount));
    set('method',payMethodEl.selectedOptions[0]?.textContent || method);
    set('received',formatPeso(tendered));set('change',formatPeso(Math.max(0,tendered-total)));
    document.getElementById('snc-confirm-change-row').hidden=method!=='cash';
    return new Promise(resolve=>{
      const back=document.getElementById('snc-confirm-back'),send=document.getElementById('snc-confirm-send');
      let accepted=false;
      const close=()=>{back.removeEventListener('click',cancel);send.removeEventListener('click',confirm);dialog.removeEventListener('close',close);resolve(accepted);};
      const cancel=()=>dialog.close();
      const confirm=()=>{accepted=true;dialog.close();};
      back.addEventListener('click',cancel);send.addEventListener('click',confirm);dialog.addEventListener('close',close);
      try{dialog.showModal();}catch{close();}
    });
  }

  submitBtn.addEventListener('click', async () => {
    if (isSubmitting || discountBusy || discountRetry || holdRetry || cart.size === 0 || (discountState&&(!['direct','approved'].includes(discountState.status)||discountState.resumeBlocked))) return;

    const total = getTotal();
    const method = payMethodEl ? payMethodEl.value : 'cash';
    const tendered = method === 'cash' ? (parseFloat(tenderedEl.value || '0') || 0) : total;

    if (!pendingCheckout && method === 'cash' && tendered < total) {
      if (window.SncToast) window.SncToast.warning('Cash received is less than the total.', 'Check Payment');
      return;
    }

    playClickSound();

    isSubmitting = true;
    updatePaymentDisplay();
    if (!pendingCheckout && !await confirmCheckout(total,method,tendered)) {
      isSubmitting=false;updatePaymentDisplay();submitBtn.focus();return;
    }
    submitBtn.disabled = true;
    submitBtn.textContent = 'Sending...';
    if (!pendingCheckout) {
      pendingCheckout = {
        ...(heldCartRef ? {held_cart:heldCartRef} : {}),
        discount: discountState ? discountState.config : {kind:'none'},
        request_key: checkoutKey(),
        items: Array.from(cart.values()).map(item => ({menu_item_id: item.id, size: item.size, quantity: item.qty, notes: (item.notes || '').trim()})),
        order_type: orderTypeEl ? orderTypeEl.value : 'dine_in',
        table_or_note: noteEl ? noteEl.value.trim() : '',
        payment_method: method,
        amount_tendered: method === 'cash' ? tenderedEl.value : total.toFixed(2)
      };
    }
    if (checkoutStatus) checkoutStatus.textContent = 'Saving order and checking ingredient stock…';
    updatePaymentDisplay();

    try {
      const res = await fetch('../api/orders.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-Token': csrfInput.value
        },
        body: JSON.stringify(pendingCheckout),
        signal: AbortSignal.timeout(15000)
      });

      const data = await res.json().catch(() => null);
      if (res.ok && data && data.ok) {
        pendingCheckout = null;
        if (checkoutStatus) checkoutStatus.textContent = '';
        const orderNum = data.order ? data.order.order_number : 'Order';
        const voided=data.order?.payment_status==='voided';
        if (window.SncToast) {
          if(voided)window.SncToast.warning(`${orderNum} was recorded and subsequently voided. Review its details.`, 'Order Voided');
          else window.SncToast.success(`${orderNum} sent to kitchen.`, 'Order Recorded');
        }
        resetCurrentCart();
        if (data.order && data.order.id) {
          document.querySelector('#snc-payment-saved h2').textContent=voided?'Order Voided':'Payment saved';
          document.getElementById('snc-payment-saved-detail').textContent = voided?`${orderNum} was recorded and subsequently voided. Review order details.`:`${orderNum} · Sent to kitchen · Change ${formatPeso(data.order.change_amount)}`;
          document.getElementById('snc-last-receipt').hidden=voided;
          document.getElementById('snc-last-receipt').href = `receipt.php?order_id=${encodeURIComponent(data.order.id)}`;
          document.getElementById('snc-payment-saved').hidden = false;
        }
        loadRecentOrders();loadHeldOrders();document.dispatchEvent(new Event('snc:order-saved'));
        return;
      }

      const msg = (data && data.message) ? data.message : 'Unable to submit order.';
      if (res.status >= 400 && res.status < 500 && data) {
        pendingCheckout = null;
        if (checkoutStatus) checkoutStatus.textContent = msg;
      } else if (checkoutStatus) {
        checkoutStatus.textContent = 'Order result unknown. Use Retry Checkout to check the same order before starting another. Keep this page open.';
      }
      if (window.SncToast) window.SncToast.error(msg, 'Order Error');
    } catch (e) {
      if (checkoutStatus) checkoutStatus.textContent = 'Order result unknown. Use Retry Checkout to check the same order before starting another. Keep this page open.';
      if (window.SncToast) window.SncToast.error('Connection interrupted. Retry Checkout will check the same order.', 'Connection Error');
    } finally {
      isSubmitting = false;
      submitBtn.textContent = pendingCheckout ? 'Retry Checkout' : 'Charge & Send to Kitchen';
      updatePaymentDisplay();
    }
  });

  renderCart();
  loadRecentOrders();
  window.setInterval(() => {
    if (!document.hidden) loadRecentOrders();
  }, 15000);
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) loadRecentOrders();
  });
})();

/** SNC 2018 Café & Resto | Kitchen Orders Board */
(() => {
  'use strict';

  const ticketGrid = document.getElementById('snc-ticket-grid');
  const filterTabs = document.querySelectorAll('.snc-kitchen-tab');
  const refreshBtn = document.getElementById('snc-kitchen-refresh');
  const updateStatusEl = document.getElementById('snc-kitchen-update-status');
  const csrfInput = document.getElementById('snc-kitchen-csrf');

  if (!ticketGrid || !csrfInput) return;

  let currentFilter = 'all';
  let latestOrders = [];
  let preparationBusy = false;
  let requestSeq = 0;
  let highestOrderId = 0;
  const soundBtn = document.getElementById('snc-kitchen-sound');
  const alertStatus = document.getElementById('snc-kitchen-alert-status');
  const overdueSelect = document.getElementById('snc-kitchen-overdue');
  const readPreference = key => { try { return localStorage.getItem(key); } catch { return null; } };
  const savePreference = (key,value) => { try { localStorage.setItem(key,String(value)); } catch {} };
  const volumeInput = document.getElementById('snc-kitchen-volume');
  const volumeValue = document.getElementById('snc-kitchen-volume-value');
  const savedVolume = readPreference('snc-kitchen-volume');
  let soundVolume = savedVolume === null ? 70 : Number(savedVolume);
  if (!Number.isFinite(soundVolume) || soundVolume < 0 || soundVolume > 100) soundVolume = 70;
  function updateVolumeControl() {
    if (volumeInput) { volumeInput.value = String(soundVolume); volumeInput.setAttribute('aria-valuetext',soundVolume + '%'); }
    if (volumeValue) volumeValue.textContent = soundVolume + '%';
    if (alertAudio) alertAudio.volume = soundVolume / 100;
  }
  volumeInput?.addEventListener('input',()=>{
    const value = Number(volumeInput.value);
    if (!Number.isFinite(value)) return;
    soundVolume = Math.min(100,Math.max(0,value));
    updateVolumeControl();savePreference('snc-kitchen-volume',soundVolume);
    if (alertStatus) alertStatus.textContent = soundVolume === 0 ? 'Chime volume is 0%. Increase volume to hear alerts.' : `Chime volume: ${soundVolume}%.${soundEnabled && soundReady ? '' : ' Select Enable sound to hear alerts.'}`;
  });
  const fullscreenBtn = document.getElementById('snc-kitchen-fullscreen');
  let fullscreenBusy = false;
  function updateFullscreenControl() {
    if (!fullscreenBtn) return;
    const active = Boolean(document.fullscreenElement);
    fullscreenBtn.textContent = active ? 'Exit full screen' : 'Full screen';
    fullscreenBtn.setAttribute('aria-pressed',String(active));
    fullscreenBtn.disabled = fullscreenBusy;
  }
  if (fullscreenBtn) {
    fullscreenBtn.hidden = !document.documentElement?.requestFullscreen;
    document.addEventListener('fullscreenchange',updateFullscreenControl);
    fullscreenBtn.addEventListener('click',async()=>{
      if (fullscreenBusy) return;
      fullscreenBusy = true;updateFullscreenControl();
      try {
        if (document.fullscreenElement) await document.exitFullscreen();
        else await document.documentElement.requestFullscreen();
      } catch {
        if (alertStatus) alertStatus.textContent = 'Full screen unavailable. Try the Full screen button again.';
      } finally { fullscreenBusy = false;updateFullscreenControl(); }
    });
    updateFullscreenControl();
  }
  const limits = [10,15,20,30,45,60];
  let overdueMinutes = Number(readPreference('snc-kitchen-overdue-minutes') || '15');
  if (!limits.includes(overdueMinutes)) overdueMinutes = 15;
  if (overdueSelect) overdueSelect.value = String(overdueMinutes);
  let soundEnabled = readPreference('snc-kitchen-sound') === 'true';
  let soundReady = false;
  let soundBusy = false;
  let alertAudio = null;
  updateVolumeControl();
  const scriptSrc = document.currentScript?.src;
  const alertSoundUrl = scriptSrc ? new URL('../sounds/new_notif.wav',scriptSrc).href : '../assets/sounds/new_notif.wav';
  function updateSoundControl() {
    if (!soundBtn) return;
    soundBtn.textContent = soundEnabled && soundReady ? 'Mute sound' : 'Enable sound';
    soundBtn.setAttribute('aria-pressed',String(soundEnabled && soundReady));
    soundBtn.disabled = soundBusy;
  }
  async function playOrderSound() {
    if (!soundEnabled) return false;
    try {
      if (!alertAudio) { alertAudio = new Audio(alertSoundUrl); alertAudio.preload = 'auto'; }
      alertAudio.volume = soundVolume / 100;
      alertAudio.currentTime = 0;
      await alertAudio.play();
      soundReady = true;
      updateSoundControl();
      return true;
    } catch {
      soundReady = false;
      if (alertStatus) alertStatus.textContent = 'Sound unavailable. Select Enable sound to try again; check the tab and device volume.';
      updateSoundControl();
      return false;
    }
  }
  soundBtn?.addEventListener('click',async()=>{
    if (soundBusy) return;
    if (soundEnabled && soundReady) {
      soundEnabled = false;
      if (alertAudio) { alertAudio.pause(); alertAudio.currentTime = 0; }
      savePreference('snc-kitchen-sound',false);
      if (alertStatus) alertStatus.textContent = 'New-order sound muted.';
      updateSoundControl();return;
    }
    soundBusy = true;soundEnabled = true;updateSoundControl();
    const played = await playOrderSound();
    savePreference('snc-kitchen-sound',true);
    if (played && alertStatus) alertStatus.textContent = soundVolume === 0 ? 'Sound enabled, but volume is 0%. Increase volume to hear alerts.' : `New-order sound enabled at ${soundVolume}%. A chime plays when new orders arrive.`;
    soundBusy = false;updateSoundControl();
  });
  overdueSelect?.addEventListener('change',()=>{
    const value = Number.parseInt(overdueSelect.value, 10);
    if (!limits.includes(value)) return;
    overdueMinutes = value;savePreference('snc-kitchen-overdue-minutes',value);updateTicketAges();
  });
  updateSoundControl();
  if (alertStatus && soundEnabled) alertStatus.textContent = 'Select Enable sound to activate alerts for this tab.';

  let firstLoad = true;
  let ordersReceivedAt = Date.now();
  let lastUpdatedAt = 0;
  let updatesUnavailable = false;

  function updateRefreshStatus() {
    if (!updateStatusEl) return;
    const seconds = Math.floor(Math.max(0, Date.now() - lastUpdatedAt) / 1000);
    const age = seconds < 10 ? 'just now' : seconds < 60 ? `${seconds}s ago` : `${Math.floor(seconds / 60)} min ago`;
    const text = updatesUnavailable
      ? `Updates unavailable · ${lastUpdatedAt ? `Last updated ${age} · ` : ''}Retrying every 10s`
      : lastUpdatedAt ? `Updated ${age}` : 'Loading queue…';
    if (updateStatusEl.textContent !== text) updateStatusEl.textContent = text;
    updateStatusEl.dataset.unavailable = String(updatesUnavailable);
    updateStatusEl.title = lastUpdatedAt ? `Last successful update: ${new Date(lastUpdatedAt).toLocaleString()}` : 'No successful update yet';
  }

  function formatAge(seconds) {
    const total = Number.isFinite(seconds) ? Math.floor(Math.max(0,seconds)) : 0;
    const hours = Math.floor(total / 3600);
    const minutes = Math.floor(total / 60) % 60;
    const remainder = total % 60;
    const pad = value => String(value).padStart(2,'0');
    return hours ? `${pad(hours)}:${pad(minutes)}:${pad(remainder)}` : `${pad(minutes)}:${pad(remainder)}`;
  }

  function updateTicketAges() {
    const elapsed = Math.max(0, (Date.now() - ordersReceivedAt) / 1000);
    ticketGrid.querySelectorAll('.snc-ticket__age').forEach((time) => {
      const age = Number(time.dataset.ageSeconds);
      const seconds = age + elapsed;
      const card = time.closest('.snc-ticket');
      const overdue = Number.isFinite(seconds) && seconds >= overdueMinutes * 60
        && ['pending','preparing'].includes(card.dataset.status);
      card.classList.toggle('snc-ticket--overdue',overdue);
      time.dataset.overdue = String(overdue);
      const label = formatAge(seconds);
      time.textContent = label;
      const overdueLabel = card.querySelector('.snc-ticket__overdue');
      if (overdueLabel) overdueLabel.hidden = !overdue;
      time.title = `Received ${time.dateTime.replace('T',' ')}`;
      if (overdue) {
        time.title = `Waiting at least ${overdueMinutes} minutes`;
      }
    });
    ticketGrid.querySelectorAll('.snc-ticket__prep-time').forEach(time=>{
      if(time.dataset.seconds === undefined)return;
      const seconds=Number(time.dataset.seconds);
      if(Number.isFinite(seconds))time.textContent=formatAge(seconds+(time.dataset.running==='true'?elapsed:0));
    });
  }

  function updateFilterCounts() {
    // Counts cover the loaded active queue, independent of the selected filter.
    filterTabs.forEach((tab) => {
      const status = tab.dataset.status;
      const count = status === 'all' ? latestOrders.length
        : latestOrders.filter((order) => order.kitchen_status === status).length;
      tab.querySelector('.snc-kitchen-count').textContent = `(${count})`;
    });
  }

  const NEXT_ACTION = {
    pending: { next: 'preparing', label: 'Start Preparing' },
    preparing: { next: 'ready', label: 'Mark Ready' },
    ready: { next: 'completed', label: 'Complete Order' }
  };
  function statusIcon(status) {
    const icon = document.createElement('span');
    icon.className = 'snc-ticket__status-icon snc-ticket__status-icon--' + status;
    icon.setAttribute('aria-hidden', 'true');
    return icon;
  }

  function renderTickets() {
    ticketGrid.innerHTML = '';
    const filtered = currentFilter === 'all'
      ? latestOrders
      : latestOrders.filter((o) => o.kitchen_status === currentFilter);

    if (filtered.length === 0) {
      const empty = document.createElement('div');
      empty.className = 'snc-kitchen-empty';
      empty.textContent = currentFilter === 'all'
        ? 'No active kitchen orders right now.'
        : `No ${currentFilter} orders right now.`;
      ticketGrid.appendChild(empty);
      return;
    }

    filtered.forEach((order) => {
      const card = document.createElement('article');
      card.className = `snc-ticket snc-ticket--${order.kitchen_status}`;
      card.dataset.status = order.kitchen_status;

      const head = document.createElement('div');
      head.className = 'snc-ticket__head';

      const left = document.createElement('div');
      const num = document.createElement('h2');
      num.className = 'snc-ticket__num';
      const fullReference = String(order.order_number || '');
      const numberMatch = /^SNC-\d{8}-(\d+)$/.exec(fullReference);
      num.textContent = numberMatch ? '#' + numberMatch[1].padStart(4, '0') : fullReference;
      num.title = fullReference;

      const meta = document.createElement('p');
      meta.className = 'snc-ticket__meta';
      const typeLabel = order.order_type === 'takeout' ? 'Takeout' : 'Dine-In';
      meta.textContent = order.table_or_note ? `${order.table_or_note} · ${typeLabel}` : (order.order_type === 'takeout' ? 'Takeout' : 'Dine-In · Table not set');

      left.appendChild(num);
      left.appendChild(meta);

      const received = /^(\d{4}-\d{2}-\d{2})[ T](\d{2}):(\d{2})/.exec(String(order.created_at || ''));
      const ageSeconds = Number(order.age_seconds);
      let receivedTime = null;
      let timing = null;
      let overdueLabel = null;
      if (received && Number.isFinite(ageSeconds) && order.age_seconds !== null) {
        const time = document.createElement('time');
        time.className = 'snc-ticket__age';
        time.dateTime = String(order.created_at).replace(' ', 'T');
        time.title = `Received ${order.created_at}`;
        const hour = Number(received[2]);
        time.dataset.receivedLabel = `${hour % 12 || 12}:${received[3]} ${hour >= 12 ? 'PM' : 'AM'}`;
        time.dataset.ageSeconds = String(ageSeconds);
        time.setAttribute('aria-label','Total waiting time');
        receivedTime = time;
        timing = document.createElement('div');
        timing.className = 'snc-ticket__timing';
        const timingLabel = document.createElement('p');
        timingLabel.className = 'snc-ticket__timing-label';
        timingLabel.textContent = 'Waiting time';
        overdueLabel = document.createElement('span');
        overdueLabel.className = 'snc-ticket__overdue';
        overdueLabel.textContent = 'OVERDUE';
        overdueLabel.hidden = true;
        timing.appendChild(timingLabel);
        timing.appendChild(time);
      }

      const badge = document.createElement('span');
      badge.className = 'snc-ticket__badge';
      badge.appendChild(statusIcon(order.kitchen_status));
      const statusLabel = document.createElement('span');
      statusLabel.textContent = order.kitchen_status;
      badge.appendChild(statusLabel);

      head.appendChild(left);
      const headRight = document.createElement('div');
      headRight.className = 'snc-ticket__head-right';
      headRight.appendChild(badge);
      if (receivedTime) {
        const receivedLabel = document.createElement('time');
        receivedLabel.className = 'snc-ticket__received';
        receivedLabel.dateTime = receivedTime.dateTime;
        receivedLabel.textContent = receivedTime.dataset.receivedLabel;
        receivedLabel.title = 'Order received';
        headRight.appendChild(receivedLabel);
      }
      head.appendChild(headRight);

      const itemsList = document.createElement('ul');
      itemsList.className = 'snc-ticket__items';
      (order.items || []).forEach((item) => {
        const li = document.createElement('li');
        li.className = 'snc-ticket__item';

        const nameSpan = document.createElement('span');
        nameSpan.className = 'snc-ticket__name';
        nameSpan.textContent = item.name;

        const qtySpan = document.createElement('span');
        qtySpan.className = 'snc-ticket__qty';
        if (Number(item.quantity) > 1) qtySpan.classList.add('snc-ticket__qty--multiple');
        qtySpan.textContent = `×${item.quantity}`;

        const prepared = Number(item.prepared_quantity || 0);
        const quantity = Number(item.quantity);
        const check = document.createElement('input');check.type='checkbox';check.className='snc-ticket__check';
        check.checked=prepared===quantity;
        check.disabled=preparationBusy || order.kitchen_status!=='preparing' || !item.id;
        check.setAttribute('aria-label',`Mark all ${quantity} ${item.name} prepared`);
        check.addEventListener('change',()=>savePreparation({action:'item',order_id:order.id,item_id:item.id,prepared_quantity:check.checked?quantity:0,expected_quantity:prepared}));
        li.classList.toggle('is-prepared',prepared===quantity);
        if(order.kitchen_status==='ready' && prepared===quantity){
          const completed=document.createElement('span');completed.className='snc-ticket__prepared-icon';completed.textContent='✓';
          completed.setAttribute('role','img');completed.setAttribute('aria-label',`All ${quantity} ${item.name} prepared`);
          li.appendChild(completed);
        }else li.appendChild(check);
        const photo = document.createElement('img');
        photo.className = 'snc-ticket__photo';
        photo.alt = '';
        photo.loading = 'lazy';
        const showPlaceholder = () => {
          photo.classList.add('is-placeholder');
          photo.src = '../assets/images/snc-dreamcatcher-emblem.svg';
        };
        if (item.image_id) {
          photo.addEventListener('error', showPlaceholder, { once: true });
          photo.src = '../api/menu-image.php?id=' + item.image_id;
        } else {
          showPlaceholder();
        }
        li.append(photo, nameSpan);
        li.appendChild(qtySpan);
        if (item.notes) {
          const note = document.createElement('strong');
          note.className = 'snc-ticket__note';
          note.textContent = 'Note: ' + item.notes;
          li.appendChild(note);
        }
        if(quantity>1 && order.kitchen_status==='preparing'){
          const control=document.createElement('div');control.className='snc-ticket__prepared-control';
          control.setAttribute('role','group');control.setAttribute('aria-label',`Prepared quantity for ${item.name}`);
          const editable=!preparationBusy && order.kitchen_status==='preparing' && Boolean(item.id);
          const decrement=document.createElement('button');decrement.type='button';decrement.className='snc-ticket__prepared-step';decrement.textContent='−';
          decrement.setAttribute('aria-label',`Decrease prepared ${item.name}`);decrement.disabled=!editable || prepared<=0;
          decrement.addEventListener('click',()=>{
            if(!editable || prepared<=0)return;
            return savePreparation({action:'item',order_id:order.id,item_id:item.id,prepared_quantity:prepared-1,expected_quantity:prepared});
          });
          const count=document.createElement('span');count.className='snc-ticket__prepared-count';
          count.textContent=prepared===quantity?`All ${quantity} prepared`:`${prepared} / ${quantity} prepared`;
          const increment=document.createElement('button');increment.type='button';increment.className='snc-ticket__prepared-step';increment.textContent='+';
          increment.setAttribute('aria-label',`Increase prepared ${item.name}`);increment.disabled=!editable || prepared>=quantity;
          increment.addEventListener('click',()=>{
            if(!editable || prepared>=quantity)return;
            return savePreparation({action:'item',order_id:order.id,item_id:item.id,prepared_quantity:prepared+1,expected_quantity:prepared});
          });
          if(order.kitchen_status==='preparing')control.appendChild(decrement);
          control.appendChild(count);
          if(order.kitchen_status==='preparing')control.appendChild(increment);
          li.appendChild(control);
        }
        itemsList.appendChild(li);
      });

      card.appendChild(head);
      const timers=document.createElement('div');timers.className='snc-ticket__timers';
      if(timing)timers.appendChild(timing);
      const preparation=document.createElement('div');preparation.className='snc-ticket__preparation';
      const prepLabel=document.createElement('p');prepLabel.className='snc-ticket__timing-label';prepLabel.textContent='Preparation time';
      const prepTime=document.createElement('span');prepTime.className='snc-ticket__prep-time';
      if(order.preparation_seconds !== null && order.preparation_seconds !== undefined && Number.isFinite(Number(order.preparation_seconds))){
        prepTime.dataset.seconds=String(Math.max(0,Number(order.preparation_seconds)));prepTime.dataset.running=String(order.kitchen_status==='preparing');
        prepTime.textContent=formatAge(Number(prepTime.dataset.seconds));
      }else{
        prepTime.textContent=order.kitchen_status==='pending'?'Not started':'Not recorded';prepTime.classList.add('snc-ticket__prep-time--unknown');
      }
      preparation.appendChild(prepLabel);preparation.appendChild(prepTime);
      timers.appendChild(preparation);
      const timerAlerts=document.createElement('div');timerAlerts.className='snc-ticket__timer-alerts';
      if(overdueLabel)timerAlerts.appendChild(overdueLabel);
      timers.appendChild(timerAlerts);card.appendChild(timers);
      const totalUnits=(order.items||[]).reduce((sum,item)=>sum+Number(item.quantity),0);
      const preparedUnits=(order.items||[]).reduce((sum,item)=>sum+Math.min(Number(item.quantity),Number(item.prepared_quantity||0)),0);
      const progressBox=document.createElement('div');progressBox.className='snc-ticket__progress';
      const progressLabel=document.createElement('span');progressLabel.textContent=`Prepared: ${preparedUnits} / ${totalUnits}`;
      const progressHead=document.createElement('div');progressHead.className='snc-ticket__progress-head';progressHead.appendChild(progressLabel);
      if(order.kitchen_status==='preparing' && totalUnits>0 && preparedUnits<totalUnits){
        const all=document.createElement('button');all.type='button';all.className='snc-ticket__prepare-all';all.textContent='Mark all prepared';
        all.disabled=preparationBusy || !(order.items||[]).every(item=>Boolean(item.id));
        all.setAttribute('aria-label',`Mark all items prepared for order ${order.order_number}`);
        all.addEventListener('click',()=>savePreparation({action:'all_items',order_id:order.id,expected_items:order.items.map(item=>({id:Number(item.id),prepared_quantity:Number(item.prepared_quantity||0)}))}));
        progressHead.appendChild(all);
      }
      const progress=document.createElement('progress');progress.max=Math.max(1,totalUnits);progress.value=preparedUnits;progress.setAttribute('aria-label','Prepared item quantities');
      progressBox.appendChild(progressHead);progressBox.appendChild(progress);
      if ((order.kitchen_status==='preparing' && totalUnits>0 && preparedUnits===totalUnits) || order.kitchen_status==='ready') {
        const note=document.createElement('div');
        note.className='snc-ticket__completion-note';
        note.appendChild(statusIcon(order.kitchen_status));
        const text=document.createElement('span');
        text.textContent=order.kitchen_status==='ready'?'Ready for serving':'All items prepared';
        note.appendChild(text);progressBox.appendChild(note);
      }
      card.appendChild(progressBox);
      card.appendChild(itemsList);

      const action = NEXT_ACTION[order.kitchen_status];
      if (action) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'snc-ticket__btn';
        btn.textContent = action.label;
        btn.appendChild(statusIcon(order.kitchen_status==='pending'?'start':'ready'));
        btn.disabled = preparationBusy || (order.kitchen_status==='preparing' && (!totalUnits || preparedUnits!==totalUnits));
        if(order.kitchen_status==='preparing' && preparedUnits!==totalUnits)btn.title='Prepare every item to mark this order ready';
        btn.addEventListener('click', () => updateStatus(order.id, action.next, btn));
        card.appendChild(btn);
      }

      ticketGrid.appendChild(card);
    });
    updateTicketAges();
  }

  async function updateStatus(orderId, nextStatus) {
    await savePreparation({order_id:orderId,next_status:nextStatus});
  }
  async function savePreparation(payload) {
    if(preparationBusy)return;
    preparationBusy=true;++requestSeq;renderTickets();
    try{
      const response=await fetch('../api/kitchen_status.php',{
        method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-Token':csrfInput.value},
        body:JSON.stringify(payload),signal:AbortSignal.timeout(10000)
      });
      const data=await response.json().catch(()=>null);
      if(!response.ok||!data?.ok)throw new Error(data?.message||'Unable to confirm preparation. Refresh the queue before retrying.');
      if(payload.action!=='item')window.SncToast?.success(data.message,'Kitchen Updated');
    }catch(error){window.SncToast?.error(error.message,'Preparation Not Confirmed');}
    finally{preparationBusy=false;await fetchOrders();}
  }

  async function fetchOrders() {
    if(preparationBusy)return;
    const seq = ++requestSeq;
    if (refreshBtn) refreshBtn.disabled = true;
    try {
      const res = await fetch('../api/orders.php', {
        headers: { Accept: 'application/json' },
        cache: 'no-store',
        signal: AbortSignal.timeout(8000)
      });
      const data = await res.json().catch(() => null);
      if (seq !== requestSeq) return;
      if (!res.ok || !data || !data.ok || !Array.isArray(data.orders)) throw new Error('Queue unavailable');

      latestOrders = Array.isArray(data.orders) ? data.orders : [];
      ordersReceivedAt = Date.now();
      updateFilterCounts();
      const newOrders = latestOrders.filter(order => Number(order.id) > highestOrderId);
      if (!firstLoad && newOrders.length) {
        window.SncToast?.info(`${newOrders.length} new order${newOrders.length === 1 ? '' : 's'} received.`, 'Kitchen Queue');
        if (soundEnabled) {
          void playOrderSound().then(played => {
            if (played && alertStatus) alertStatus.textContent = `${newOrders.length} new order${newOrders.length === 1 ? '' : 's'} received. ${soundVolume === 0 ? 'Sound volume is 0%.' : 'Sound played.'}`;
          });
        } else if (alertStatus) alertStatus.textContent = `${newOrders.length} new order${newOrders.length === 1 ? '' : 's'} received. Sound is muted.`;
      }
      latestOrders.forEach(order => { highestOrderId = Math.max(highestOrderId,Number(order.id) || 0); });
      firstLoad = false;
      renderTickets();
      lastUpdatedAt = Date.now();
      updatesUnavailable = false;
      updateRefreshStatus();
    } catch (e) {
      if (seq !== requestSeq) return;
      updatesUnavailable = true;
      updateRefreshStatus();
      // Keep existing tickets on screen; avoid showing a false empty queue.
      if (firstLoad) {
        const empty = document.createElement('div');
        empty.className = 'snc-kitchen-empty';
        empty.textContent = 'Unable to load kitchen tickets. Retrying automatically. You can also use Settings → Refresh now.';
        ticketGrid.replaceChildren(empty);
      }
    } finally {
      if (seq === requestSeq && refreshBtn) refreshBtn.disabled = false;
    }
  }

  filterTabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      currentFilter = tab.dataset.status || 'all';
      filterTabs.forEach((t) => {
        t.classList.toggle('is-active', t === tab);
        t.setAttribute('aria-pressed', String(t === tab));
      });
      renderTickets();
    });
  });

  if (refreshBtn) {
    refreshBtn.addEventListener('click', fetchOrders);
  }

  fetchOrders();
  window.setInterval(fetchOrders, 10000);
  window.setInterval(updateTicketAges, 1000);
  window.setInterval(updateRefreshStatus, 5000);
})();

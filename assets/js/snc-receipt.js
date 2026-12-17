/** SNC 2018 | Thermal receipt preview. Printing never updates order or payment state. */
(() => {
  'use strict';
  const widthSelect = document.getElementById('snc-paper-width');
  const printButton = document.getElementById('snc-print-receipt');
  if (!widthSelect || !printButton) return;

  function applyWidth(value) {
    widthSelect.value = value === '58' ? '58' : '80';
    document.body.classList.toggle('snc-receipt-page--58', widthSelect.value === '58');
  }

  applyWidth(widthSelect.value);
  widthSelect.addEventListener('change', () => {
    applyWidth(widthSelect.value);
    // Preview changes are local to this page; the owner controls the saved default.
  });
  const browserButton = document.getElementById('snc-browser-print');
  const reprintButton = document.getElementById('snc-reprint-receipt');
  const status = document.getElementById('snc-raw-print-status');
  const csrf = document.getElementById('snc-receipt-csrf');
  const sentBadge = document.getElementById('snc-receipt-sent');
  let pendingJob = null, busy = false, sent = false;
  browserButton?.addEventListener('click', () => window.print());
  function controls() {
    printButton.hidden = sent;
    printButton.disabled = busy || sent;
    printButton.textContent = pendingJob ? 'Retry Print' : 'Print Receipt';
    if (sentBadge) sentBadge.hidden = !sent;
    if (browserButton) browserButton.disabled = busy;
    if (reprintButton) {
      reprintButton.disabled = busy;
      reprintButton.hidden = !pendingJob;
      reprintButton.className = sent ? 'snc-pos-submit' : 'snc-cat-btn';
    }
  }
  async function printRaw() {
    if (busy) return;
    busy = true;controls();
    status.textContent = 'Preparing receipt…';
    try {
      if (!pendingJob) {
        const response = await fetch(location.href, {
          method: 'POST', cache: 'no-store', headers: {Accept:'application/json','X-CSRF-Token':csrf.value},
          signal: AbortSignal.timeout(10000)
        });
        const data = await response.json();
        if (!response.ok || !data.ok) throw new Error(data.message || 'Receipt unavailable. Reload this page.');
        pendingJob = {payload:data.payload,signature:data.signature};
      }
      status.textContent = 'Sending to receipt printer…';
      controls();
      const response = await fetch('http://127.0.0.1:8765/print', {
        method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(pendingJob),
        signal:AbortSignal.timeout(15000)
      });
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.message || 'Unable to confirm printing. Check the printer queue.');
      status.textContent = '';
      sent = true;
    } catch (error) {
      status.textContent = error instanceof TypeError || error.name === 'TimeoutError'
        ? 'Unable to confirm printing. Start the local helper, then check the printer and queue. Retry checks the same job; use Reprint only after confirming a new copy is needed.'
        : error.message;
    } finally {
      busy = false;
      controls();
    }
  }
  printButton.addEventListener('click', printRaw);
  reprintButton?.addEventListener('click', () => {
    if (busy || !window.confirm('Check the printer and its queue first. Send a NEW copy of this receipt?')) return;
    pendingJob = null;
    sent = false;
    void printRaw();
  });
  controls();
})();

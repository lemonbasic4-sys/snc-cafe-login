<dialog class="snc-order-dialog" id="snc-order-dialog" aria-labelledby="snc-order-dialog-title"<?= !empty($sncOrderDialogReadOnly) ? ' data-print-disabled="true"' : '' ?>>
  <div class="snc-pos-head snc-order-dialog__head">
    <h2><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 22V3a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v19l-3-2-3 2-3-2-3 2-3-2zM7 7h10M7 11h10M7 15h6"/></svg><span id="snc-order-dialog-title">Order Details</span></h2>
    <form method="dialog"><button class="snc-cat-btn" type="submit" data-request-control autofocus>Close <span aria-hidden="true">&times;</span></button></form>
  </div>
  <template id="snc-wallet-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6l14-4 2 5M21 17v3a1 1 0 0 1-1 1H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h15a2 2 0 0 1 2 2v3M22 11h-6a3 3 0 0 0 0 6h6zM16 14h.5"/></svg></template>
  <div class="snc-order-dialog__body">
    <p class="snc-record-muted" id="snc-order-dialog-status" role="status">Loading order details…</p>
    <div id="snc-order-dialog-content" hidden></div>
  </div>
  <div class="snc-order-dialog__actions">
    <button class="snc-cat-btn snc-request-action" type="button" id="snc-order-dialog-request" hidden>Request Void</button>
    <button class="snc-cat-btn snc-request-action" type="button" id="snc-order-dialog-back" data-request-control hidden>Back to Details</button>
    <button class="snc-cat-btn" type="button" id="snc-order-dialog-retry" hidden>Try Again</button>
    <a class="snc-cat-btn snc-receipt-link" id="snc-order-dialog-print" target="_blank" rel="noopener" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8V3h12v5M6 17H2V9a1 1 0 0 1 1-1h18a1 1 0 0 1 1 1v8h-4M6 14h12v7H6zM18 11h1"/></svg>Print Receipt</a>
    <button class="snc-cat-btn snc-request-send" type="submit" form="snc-order-request-form" id="snc-order-dialog-send-request" data-request-control hidden>Send Request</button>
  </div>
</dialog>

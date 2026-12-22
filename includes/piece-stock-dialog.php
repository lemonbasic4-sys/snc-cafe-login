<dialog class="snc-coffee-refill snc-coffee-tool" id="snc-piece-stock-dialog" aria-labelledby="snc-piece-stock-title">
<form data-inventory-save id="snc-piece-stock-form">
<header><h2 id="snc-piece-stock-title">Add Stock</h2><p data-piece-subtitle></p></header>
<div class="snc-coffee-refill__body">
<input type="hidden" name="action"><input type="hidden" name="id"><input type="hidden" name="request_key"><input type="hidden" name="expected_stock"><input type="hidden" name="movement_type" value="delivery"><input type="hidden" name="entry_unit" value="pcs">
<label><span data-piece-question>How many pieces are you adding?</span><span class="snc-shared-unit-field"><input name="quantity" type="number" min="1" max="9999999" step="1" required><span>pcs</span></span></label>
<button type="button" class="snc-menu-button" data-piece-zero hidden>Set to 0</button>
<div class="snc-coffee-stock-preview" data-piece-preview hidden aria-live="polite"><span>After saving</span><strong data-piece-result></strong><p data-piece-preview-status hidden></p></div>
<label>Reason (optional)<input name="reason" maxlength="240" placeholder="e.g. Delivery or stock count"></label>
<p class="snc-menu-error" role="alert" data-form-message></p>
</div><footer><button type="button" class="snc-menu-button" data-inventory-close>Cancel</button><button type="submit" class="snc-menu-button snc-menu-button--primary" data-piece-submit>Add Stock</button></footer>
</form></dialog>
<script src="../assets/js/snc-piece-stock.js?v=1.2" defer></script>

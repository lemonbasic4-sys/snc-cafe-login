<?php
declare(strict_types=1);
foreach(['add'=>'Add Stock','count'=>'Update Stock'] as $stockAction=>$stockTitle):
    $dialogId='shared-list-'.$stockAction.'-'.$id;
    $stockFields=['csrf_token'=>$csrfToken,'item_id'=>$id,'revision'=>$product['shared_revision'],'menu_revision'=>$product['availability_revision'],'expected_stock'=>$product['shared_quantity'],'request_key'=>bin2hex(random_bytes(16)),'action'=>$stockAction];
?>
<dialog class="snc-coffee-refill snc-coffee-tool" id="<?= $dialogId ?>" aria-labelledby="<?= $dialogId ?>-title">
<form method="post" action="shared-stock.php?from=shared&amp;item_id=<?= $id ?>" data-coffee-save data-shared-adjust="<?= $stockAction ?>" data-current-stock="<?= snc_inventory_escape($product['shared_quantity']) ?>" data-product-name="<?= snc_inventory_escape($product['name']) ?>">
<header><h2 id="<?= $dialogId ?>-title"><?= $stockTitle ?></h2><p><?= snc_inventory_escape($product['name']) ?> · Current stock: <?= snc_inventory_qty($product['shared_quantity']) ?> g</p></header>
<div class="snc-coffee-refill__body">
<?php foreach($stockFields as $fieldName=>$fieldValue): ?><input type="hidden" name="<?= snc_inventory_escape($fieldName) ?>" value="<?= snc_inventory_escape($fieldValue) ?>"><?php endforeach; ?>
<label><?= $stockAction==='add'?'How many grams are you adding?':'How many grams are actually left?' ?><span class="snc-shared-unit-field"><input name="quantity" type="number" min="<?= $stockAction==='add'?'0.001':'0' ?>" max="9999999.999" step="0.001" required><span>g</span></span></label>
<?php if($stockAction==='count'): ?><button type="button" class="snc-menu-button" data-shared-zero>Set to 0 g</button><?php endif; ?>
<div class="snc-coffee-stock-preview" data-shared-add-preview hidden aria-live="polite"><span><?= $stockAction==='add'?'After adding stock':'After saving' ?></span><strong data-shared-add-result></strong><p data-shared-preview-status hidden></p></div>
<p class="snc-coffee-hint"><?= $stockAction==='add'?'This adds to the current stock.':'Enter the weight you measured.' ?></p>
<label>Reason (optional)<input name="reason" maxlength="220" placeholder="e.g. Stock count or spillage"></label>
</div>
<footer><button type="button" class="snc-menu-button" data-coffee-refill-close>Cancel</button><button type="submit" class="snc-menu-button snc-menu-button--primary"><?= $stockAction==='add'?'Add Stock':'Save Stock' ?></button></footer>
</form></dialog>
<?php endforeach; ?>
<?php
$portionFields=['csrf_token'=>$csrfToken,'item_id'=>$id,'revision'=>$product['shared_revision'],'menu_revision'=>$product['availability_revision'],'expected_stock'=>$product['shared_quantity'],'request_key'=>bin2hex(random_bytes(16)),'action'=>'portions'];
?>
<dialog class="snc-coffee-refill snc-shared-portion-dialog" id="shared-list-portions-<?= $id ?>" aria-labelledby="shared-list-portions-<?= $id ?>-title">
<form method="post" action="shared-stock.php?from=shared&amp;item_id=<?= $id ?>" data-coffee-save data-shared-estimates data-shared-stock="<?= snc_inventory_escape($product['shared_quantity']) ?>">
<header><h2 id="shared-list-portions-<?= $id ?>-title">Edit Portions</h2><p><?= snc_inventory_escape($product['name']) ?> · Current stock: <?= snc_inventory_qty($product['shared_quantity']) ?> g</p></header>
<div class="snc-coffee-refill__body">
<?php foreach($portionFields as $fieldName=>$fieldValue): ?><input type="hidden" name="<?= snc_inventory_escape($fieldName) ?>" value="<?= snc_inventory_escape($fieldValue) ?>"><?php endforeach; ?>
<p class="snc-coffee-hint">Enter the grams used for each serving. Changes apply to future orders and keep current stock unchanged.</p>
<div class="snc-shared-portions">
<?php foreach($sizes as $portionSize):
    $portionRecipe=snc_order_recipe($p,$id,$portionSize);$portionValue='';
    foreach($portionRecipe['parts']??[] as $entry)if((int)$entry['ingredient_id']===(int)$product['ingredient_id'])$portionValue=$entry['quantity'];
?>
<label><?= snc_inventory_escape($portionSize?:'Grams per serving') ?><span class="snc-shared-unit-field"><input name="portions[<?= snc_inventory_escape($portionSize?:'Standard') ?>]" data-shared-portion data-size="<?= snc_inventory_escape($portionSize) ?>" type="number" min="0.001" max="9999999.999" step="0.001" required value="<?= snc_inventory_escape(str_contains((string)$portionValue,'.')?rtrim(rtrim((string)$portionValue,'0'),'.'):$portionValue) ?>"><span>g</span></span><small data-shared-preview hidden aria-live="polite"></small></label>
<?php endforeach; ?>
</div><p class="snc-coffee-hint" data-shared-order-hint hidden aria-live="polite"></p>
</div><footer><button type="button" class="snc-menu-button" data-coffee-refill-close>Cancel</button><button type="submit" class="snc-menu-button snc-menu-button--primary">Save Portions</button></footer>
</form></dialog>

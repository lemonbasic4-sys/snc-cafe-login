<?php $modal=$modal??false; ?>
<section class="snc-card snc-coffee-editor">
  <header class="snc-coffee-editor__head">
    <div class="snc-coffee-editor__identity"><img src="<?= $item['has_image']?'../api/menu-image.php?id='.$itemId:'../assets/images/snc-dreamcatcher-emblem.svg' ?>" alt=""><div><small><?= $modal?'Edit Recipe':'Coffee Recipe' ?></small><h1><?= snc_recipe_escape($item['name']) ?></h1></div></div>
    <?php if(!$modal): ?><a class="snc-menu-button" href="inventory.php?view=coffee">Back to Coffee</a><?php endif; ?>
  </header>
  <?php if(!$modal): ?><ol class="snc-coffee-steps" aria-label="Coffee setup"><li>1 <span>Details</span></li><li aria-current="step">2 <span>Recipe</span></li><li>3 <span>Starting stock</span></li></ol><?php endif; ?>
  <?php if($sizes): ?><nav class="snc-menu-actions" aria-label="Recipe size"><?php foreach(array_merge([''],array_keys($sizes)) as $tab): ?><a class="snc-menu-button<?= $size===$tab?' snc-menu-button--primary':'' ?>" href="recipe.php?item_id=<?= $itemId ?>&amp;size=<?= snc_recipe_escape($tab) ?><?= $modal?'&amp;modal=1':'' ?>"<?= $size===$tab?' aria-current="page"':'' ?>><?= $tab?:'Default' ?></a><?php endforeach; ?></nav><?php endif; ?>
  <form method="post" action="<?= snc_recipe_escape($recipeUrl) ?>" id="snc-recipe-form" data-coffee-recipe="true"<?= $modal?' data-recipe-editing="true"':'' ?>>
    <input type="hidden" name="csrf_token" value="<?= snc_recipe_escape($csrfToken) ?>"><input type="hidden" name="revision" value="<?= snc_recipe_escape($revision) ?>"><input type="hidden" name="stock_tracking" id="snc-stock-tracking" value="recipe">
    <div class="snc-coffee-editor__toolbar"><h2>Ingredients <span class="snc-menu-count" id="snc-recipe-count"><?= count($lines) ?></span></h2><button class="snc-menu-button snc-menu-button--primary" type="button" id="snc-add-recipe-ingredient">Add Ingredient</button></div>
    <?php if($error): ?><p class="snc-menu-error" role="alert"><?= snc_recipe_escape($error) ?></p><?php endif; ?>
    <p class="snc-coffee-field-label" id="snc-coffee-ingredient-scope">For <?= snc_recipe_escape($item['name']) ?> only.</p>
    <div class="snc-coffee-editor__columns" id="snc-coffee-recipe-columns" aria-hidden="true"<?= !$lines?' hidden':'' ?>><span>Ingredient</span><span>Amount per cup</span><span></span></div>
    <div id="snc-recipe-lines"><?php foreach($lines as $line)snc_recipe_row($line,$ingredients,$ingredientMap,true); ?></div>
    <p class="snc-coffee-editor__empty" id="snc-recipe-empty"<?= $lines?' hidden':'' ?>>Add the ingredients used in one cup.</p>
    <p class="snc-menu-error" id="snc-recipe-feedback" role="status"></p>
    <footer class="snc-coffee-editor__footer"><div><?php if($updated&&$lines): ?><small>Saved <?= snc_recipe_escape((new DateTimeImmutable($updated['updated_at']))->format('M j, Y · g:i A')) ?></small><?php endif; ?></div><div class="snc-menu-actions"><?php if($modal): ?><button class="snc-menu-button" type="button" data-recipe-modal-cancel>Cancel</button><?php else: ?><a class="snc-menu-button" href="inventory.php?view=coffee">Cancel</a><?php endif; ?><button class="snc-menu-button snc-menu-button--primary" type="submit" id="snc-save-recipe"><?= $modal?'Save Recipe':'Continue to Stock' ?></button></div></footer>
  </form>
  <template id="snc-recipe-row-template"><?php snc_recipe_row([],$ingredients,$ingredientMap,true); ?></template>
  <dialog class="snc-new-coffee-ingredient" id="snc-new-coffee-ingredient" aria-labelledby="snc-new-coffee-title">
    <form id="snc-new-coffee-ingredient-form"><h2 id="snc-new-coffee-title">Add Ingredient</h2><p>For <?= snc_recipe_escape($item['name']) ?> · one cup</p>
      <input type="hidden" name="action" value="ingredient"><input type="hidden" name="item_id" value="<?= $itemId ?>"><input type="hidden" name="request_key">
      <label>Ingredient name<input name="name" list="snc-coffee-ingredient-names" maxlength="120" required placeholder="e.g. Coffee beans"></label>
      <datalist id="snc-coffee-ingredient-names"><?php foreach($ingredients as $entry): ?><option value="<?= snc_recipe_escape($entry['name']) ?>"><?php endforeach; ?></datalist>
      <label>Unit<select name="base_unit"><option value="g">Grams (g)</option><option value="ml">Milliliters (ml)</option><option value="pcs">Pieces (pcs)</option></select></label>
      <label>Amount per cup<input name="quantity" type="number" min="0.001" max="9999999.999" step="0.001" required placeholder="e.g. 18"></label>
      <p id="snc-new-coffee-message" class="snc-menu-error" role="status"></p>
      <div class="snc-menu-actions"><button class="snc-menu-button" type="button" data-close-coffee-ingredient>Cancel</button><button class="snc-menu-button snc-menu-button--primary" type="submit">Add Ingredient</button></div>
    </form>
  </dialog>
</section>

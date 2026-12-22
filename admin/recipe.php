<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/recipe.php';
require_once __DIR__.'/../includes/coffee-inventory.php';
require_once __DIR__.'/../includes/kitchen-availability.php';
$user=snc_require_auth(['admin']);$csrfToken=snc_csrf_token();$flash=($_GET['modal']??'')==='1'?null:snc_pop_flash();
header('Cache-Control: no-store');
function snc_recipe_escape(mixed $value): string { return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); }
$itemId=filter_var($_GET['item_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
$modal=($_GET['modal']??'')==='1';
$error='';$fatal=false;$item=null;$ingredients=[];$lines=[];$revision=0;$updated=null;$tracking='manual';$coffee=false;
try {
    $pdo=snc_get_db();
    $stmt=$pdo->prepare('SELECT id,name,category,price,availability_revision,small_status,medium_status,large_status,medium_price,large_price, EXISTS(SELECT 1 FROM menu_item_images i WHERE i.menu_item_id=menu_items.id) AS has_image FROM menu_items WHERE archived_at IS NULL AND id=?');$stmt->execute([$itemId]);$item=$stmt->fetch();
    if (!$item) { http_response_code(404);$fatal=true;$error='Menu item not found. Return to Inventory and choose an item.'; }
    else {
        $q=$pdo->prepare('SELECT 1 FROM coffee_inventory_products WHERE menu_item_id=?');$q->execute([$itemId]);$coffee=(bool)$q->fetchColumn();
        $q=$pdo->prepare('SELECT 1 FROM shared_stock_products WHERE menu_item_id=?');$q->execute([$itemId]);if($q->fetchColumn()){header('Location: shared-stock.php?item_id='.$itemId);exit;}
        if(!$coffee){header('Location: inventory.php?item_id='.$itemId);exit;}
        $sizes=snc_menu_sizes($item);
        $size=$_GET['size']??'';
        if (!is_string($size) || ($size!=='' && !isset($sizes[$size]))) {
            http_response_code(409);exit('Size options changed. Return to Inventory.');
        }
        $recipeUrl='recipe.php?item_id='.$itemId.($size!==''?'&size='.$size:'').($modal?'&modal=1':'');
        if ($size!=='') {
            $item['name'].=' ('.$size.')';
            $item['price']=$sizes[$size];
        }
        $stmt=$pdo->prepare('SELECT r.revision,r.updated_at,r.stock_tracking,u.full_name FROM menu_recipes r LEFT JOIN users u ON u.id=r.updated_by WHERE r.menu_item_id=? AND r.serving_size=?');
        $stmt->execute([$itemId,$size]);$updated=$stmt->fetch();$revision=$updated?(int)$updated['revision']:0;$tracking=$updated['stock_tracking']??'manual';
        $stmt=$pdo->prepare('SELECT ingredient_id,quantity FROM menu_recipe_ingredients WHERE menu_item_id=? AND serving_size=? ORDER BY ingredient_id');$stmt->execute([$itemId,$size]);$lines=$stmt->fetchAll();
        if($coffee){
            $stmt=$pdo->prepare('SELECT i.id,a.ingredient_name AS name,i.base_unit,i.is_active FROM coffee_inventory_allocations a JOIN inventory_ingredients i ON i.id=a.ingredient_id WHERE a.menu_item_id=? ORDER BY a.ingredient_name');$stmt->execute([$itemId]);
        }else{
            $stmt=$pdo->prepare('SELECT i.id,i.name,i.base_unit,i.is_active FROM inventory_ingredients i WHERE i.product_id IS NULL AND NOT EXISTS(SELECT 1 FROM coffee_inventory_allocations a WHERE a.ingredient_id=i.id) AND NOT EXISTS(SELECT 1 FROM shared_stock_products s WHERE s.ingredient_id=i.id) AND (i.is_active=1 OR EXISTS(SELECT 1 FROM menu_recipe_ingredients r WHERE r.ingredient_id=i.id AND r.menu_item_id=?)) ORDER BY i.name');$stmt->execute([$itemId]);
        }
        $ingredients=$stmt->fetchAll();
        if (($_SERVER['REQUEST_METHOD']??'')==='POST') {
            if (!snc_verify_csrf(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:null)) {
                http_response_code(403);$error='Session expired. Reload this page before saving.';
            } else {
                try {
                    if (isset($_POST['size_status']) && $size!=='') {
                        snc_save_menu_status($pdo,$user,['id'=>$itemId,'size'=>$size,'status'=>$_POST['size_status'],'expected_revision'=>$_POST['expected_revision']??null]);
                        snc_set_flash('success','Manual availability saved.','Size Updated');
                        header('Location: '.$recipeUrl,true,303);exit;
                    }
                    if($coffee)snc_coffee_recipe_save($pdo,$user,$itemId,$_POST['revision']??null,$_POST['ingredient_id']??[],$_POST['quantity']??[],$size);
                    else snc_recipe_save($pdo,$user,$itemId,$_POST['revision']??null,$_POST['ingredient_id']??[],$_POST['quantity']??[],$_POST['stock_tracking']??null,$size);
                    snc_set_flash('success',empty($_POST['ingredient_id'])?'Recipe cleared.':'Recipe saved for one menu item.','Recipe Updated');
                    if($modal){header('Location: '.$recipeUrl.'&saved=1',true,303);exit;}
                    header('Location: '.($coffee?'inventory.php?view=coffee&coffee_id='.$itemId.'&setup=stock#coffee-'.$itemId:$recipeUrl),true,303);exit;
                } catch (InvalidArgumentException $e) { http_response_code(422);$error=$e->getMessage(); }
                catch (RuntimeException $e) {
                    if ($e instanceof PDOException || $e->getCode()!==409) throw $e;
                    http_response_code(409);$error=$e->getMessage();
                }
                // Preserve the submitted form, including its revision, on a validation/conflict error.
                if (is_array($_POST['ingredient_id']??[]) && is_array($_POST['quantity']??[])) {
                    $lines=[];
                    foreach (array_slice($_POST['ingredient_id']??[],0,100,true) as $index=>$id) {
                        $quantity=$_POST['quantity'][$index]??'';
                        if (is_scalar($id)&&is_scalar($quantity)) $lines[]=['ingredient_id'=>(string)$id,'quantity'=>(string)$quantity];
                    }
                }
                $tracking=in_array($_POST['stock_tracking']??'', ['manual','recipe'],true)?$_POST['stock_tracking']:'manual';
                $revision=is_scalar($_POST['revision']??null)?(string)$_POST['revision']:'';
            }
        }
    }
} catch (Throwable $e) { http_response_code(503);$fatal=true;$error='Recipe management is unavailable. Please try again.'; }
$ingredientMap=array_column($ingredients,null,'id');
function snc_recipe_row(array $line,array $ingredients,array $ingredientMap,bool $perCup=false): void {
    $id=(string)($line['ingredient_id']??'');$ingredient=$ingredientMap[$id]??null;
    $quantity=(string)($line['quantity']??'');
    if (preg_match('/^\d+(?:\.\d+)?$/D',$quantity)) $quantity=rtrim(rtrim(str_contains($quantity,'.')?$quantity:$quantity.'.000','0'),'.');
    if($perCup){require __DIR__.'/../includes/coffee-recipe-row.php';return;}
    ?>
    <div class="snc-recipe-row" data-recipe-row>
      <label>Ingredient<select name="ingredient_id[]" required><option value="">Choose an ingredient</option><?php foreach($ingredients as $entry): ?><option value="<?= (int)$entry['id'] ?>" data-unit="<?= snc_recipe_escape($entry['base_unit']) ?>" data-active="<?= (int)$entry['is_active'] ?>"<?= $id===(string)$entry['id']?' selected':'' ?>><?= snc_recipe_escape($entry['name']) ?><?= !(int)$entry['is_active']?' (Inactive)':'' ?></option><?php endforeach; ?></select></label>
      <label><?= $perCup?'Amount for 1 cup':'Quantity per item' ?><input name="quantity[]" type="number" min="<?= ($ingredient['base_unit']??'')==='pcs'?'1':'0.001' ?>" max="9999999.999" step="<?= ($ingredient['base_unit']??'')==='pcs'?'1':'0.001' ?>" value="<?= snc_recipe_escape($quantity) ?>" required></label>
      <div class="snc-recipe-unit"><span>Unit</span><strong data-recipe-unit><?= snc_recipe_escape($ingredient['base_unit']??'—') ?></strong></div>
      <button class="snc-menu-button" type="button" data-remove-ingredient>Remove</button>
      <?php if($perCup): ?><p class="snc-recipe-example" data-recipe-example hidden></p><?php endif; ?>
      <p class="snc-menu-error snc-recipe-warning" data-ingredient-warning<?= !$ingredient|| (int)$ingredient['is_active']?' hidden':'' ?>>This ingredient is inactive. Replace it or activate it in Inventory before using this recipe.</p>
    </div>
    <?php
}
?>
<?php if($modal): ?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Edit Recipe</title>
<link rel="stylesheet" href="../assets/css/snc-tokens.css?v=1.0"><link rel="stylesheet" href="../assets/css/snc-menu.css?v=2.9"><link rel="stylesheet" href="../assets/css/snc-recipe.css?v=1.6">
<script src="../assets/js/snc-recipe.js?v=1.5" defer></script><script src="../assets/js/snc-recipe-frame.js?v=1.0" defer></script></head>
<body class="snc-recipe-embedded snc-recipe-workspace snc-coffee-recipe"<?= ($_GET['saved']??'')==='1'?' data-recipe-saved':'' ?>><?php if($coffee&&!$fatal): require __DIR__.'/../includes/coffee-recipe-editor.php';else: ?><p role="alert"><?= snc_recipe_escape($error) ?></p><?php endif; ?></body></html>
<?php exit;endif; ?>
<!DOCTYPE html><html lang="en"><head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Recipe | SNC 2018 Café &amp; Resto</title>
  <link rel="icon" type="image/svg+xml" href="../assets/images/snc-dreamcatcher-emblem.svg">
  <link rel="stylesheet" href="../assets/css/snc-tokens.css?v=1.0">
  <link rel="stylesheet" href="../assets/css/snc-navigation.css?v=1.4">
  <link rel="stylesheet" href="../assets/css/snc-dashboard.css?v=1.16">
  <link rel="stylesheet" href="../assets/css/snc-menu.css?v=2.7">
  <link rel="stylesheet" href="../assets/css/snc-recipe.css?v=1.5">
  <link rel="stylesheet" href="../assets/css/snc-notifications.css?v=1.0">
  <script src="../assets/js/snc-notifications.js?v=1.0" defer></script>
  <script src="../assets/js/snc-navigation.js?v=1.0" defer></script>
  <script src="../assets/js/snc-recipe.js?v=1.5" defer></script>
</head><body<?= $flash?' data-snc-flash="'.snc_recipe_escape(json_encode($flash)).'"':'' ?>>
<div class="snc-shell" id="snc-shell">
<?php $adminPage='inventory'; require __DIR__.'/../includes/admin-shell.php'; ?>
<main class="snc-dashboard snc-owner-overview snc-recipe-workspace<?= $coffee?' snc-coffee-recipe':'' ?>">
<?php if($coffee&&!$fatal):require __DIR__.'/../includes/coffee-recipe-editor.php';else: ?>
  <section class="snc-dashboard__header"><div><h1 class="snc-dashboard__title"><?= $coffee?'Coffee Recipe':'Manage Recipe' ?></h1><p class="snc-dashboard__subtitle"><?= $coffee?'Choose ingredients and the amount for one cup.':'Set the ingredients needed to make one menu item.' ?></p></div><a class="snc-menu-button" href="inventory.php<?= $coffee?'?view=coffee':'' ?>"><span class="snc-menu-hero-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 5-7 7 7 7m-7-7h15"/></svg></span>Back to Inventory</a></section>
  <?php if($fatal): ?><section class="snc-card"><p role="alert"><?= snc_recipe_escape($error) ?></p></section><?php else: ?>
  <?php if ($sizes): ?>
  <section class="snc-card">
    <nav class="snc-menu-actions" aria-label="Recipe size">
      <?php foreach (array_merge([''],array_keys($sizes)) as $tab): ?>
        <a class="snc-menu-button<?= $size===$tab?' snc-menu-button--primary':'' ?>" href="recipe.php?item_id=<?= $itemId ?>&amp;size=<?= $tab ?>" <?= $size===$tab?'aria-current="page"':'' ?>><?= $tab?:'Default' ?></a>
      <?php endforeach; ?>
    </nav>
    <p class="snc-menu-hint">Each size uses Default until you save its own complete recipe. Save before switching tabs.</p>
    <?php if ($size!==''): ?>
      <form class="snc-menu-filters" method="post" action="<?= snc_recipe_escape($recipeUrl) ?>">
        <input type="hidden" name="csrf_token" value="<?= snc_recipe_escape($csrfToken) ?>">
        <input type="hidden" name="expected_revision" value="<?= (int)$item['availability_revision'] ?>">
        <label>Manual availability for <?= $size ?>
          <select name="size_status">
            <?php foreach (['available'=>'Available','sold_out'=>'Sold out','temporarily_unavailable'=>'Temporarily unavailable'] as $value=>$label): ?>
              <option value="<?= $value ?>" <?= snc_size_status($item,$size)===$value?'selected':'' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button class="snc-menu-button" type="submit">Save Availability</button>
      </form>
      <p class="snc-menu-hint">Available still requires enough stock and an available parent item. Save recipe edits separately before changing status.</p>
    <?php endif; ?>
    <?php if ($size!=='' && !$updated): ?><strong>Using the default recipe. Saving here replaces it for <?= $size ?> only.</strong><?php endif; ?>
  </section>
  <?php endif; ?>
  <section class="snc-card snc-recipe-product"><div class="snc-overview-product">
    <?php if ($item['has_image']): ?>
      <img src="../api/menu-image.php?id=<?= $itemId ?>" alt="" width="56" height="42">
    <?php else: ?>
      <img class="is-placeholder" src="../assets/images/snc-dreamcatcher-emblem.svg" alt="" width="56" height="42">
    <?php endif; ?>
    <div><p class="snc-menu-hint"><?= snc_recipe_escape($item['category']) ?></p><h2><?= snc_recipe_escape($item['name']) ?></h2><p><?= $coffee?'Enter what goes into <strong>one cup</strong>.':'Recipe quantities are for <strong>1 item</strong>.' ?></p></div></div><div><span class="snc-overview-pill"><?= count($lines)?'Recipe configured':'No recipe yet' ?></span><p class="snc-menu-hint">Menu price: ₱<?= number_format((float)$item['price'],2) ?></p></div></section>
  <section class="snc-card">
    <?php if($coffee): ?><div class="snc-coffee-recipe-intro"><h2>What goes into one cup?</h2><p>Choose each ingredient and enter the amount used for one <?= snc_recipe_escape($item['name']) ?>. Add stock after saving.</p><small>Example only: Coffee beans → 18 g. Use your café’s actual recipe.</small></div><?php endif; ?>
    <form method="post" action="<?= snc_recipe_escape($recipeUrl) ?>" id="snc-recipe-form" data-coffee-recipe="<?= $coffee?'true':'false' ?>">
      <input type="hidden" name="csrf_token" value="<?= snc_recipe_escape($csrfToken) ?>"><input type="hidden" name="revision" value="<?= snc_recipe_escape($revision) ?>">
      <?php if($coffee): ?><input type="hidden" name="stock_tracking" id="snc-stock-tracking" value="recipe"><?php else: ?>
      <div class="snc-recipe-tracking"><label>Stock tracking<select name="stock_tracking" id="snc-stock-tracking"><?php if(!$coffee): ?><option value="manual"<?= $tracking==='manual'?' selected':'' ?>>Direct quantity</option><?php endif; ?><option value="recipe"<?= $tracking==='recipe'?' selected':'' ?>>Deduct using recipe</option></select></label><p class="snc-menu-hint">Deduct using recipe subtracts these quantities for each item in a successfully saved paid order. Direct quantity deducts one unit per serving from Product Stock in Inventory.</p><p class="snc-menu-hint">Orders cannot be saved if a required ingredient is inactive or insufficient. Prepared ingredients are not automatically returned to stock.</p></div>
      <?php endif; ?>
      <div class="snc-menu-results"><h2><span class="snc-overview-icon snc-overview-heading-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 9 5v8l-9 5-9-5V8l9-5ZM3 8l9 5 9-5m-9 5v8"/></svg></span>Ingredients <span class="snc-menu-count" id="snc-recipe-count"><?= count($lines) ?></span></h2><button class="snc-menu-button" type="button" id="snc-add-recipe-ingredient"<?= !$ingredients?' disabled':'' ?>>Add Ingredient</button></div>
      <p class="snc-menu-hint"><?= $coffee?'Use grams (g) for beans or sugar, and milliliters (ml) for milk or syrups.':'Enter quantities in each ingredient’s base unit: grams (g), milliliters (ml), or whole pieces (pcs).' ?></p>
      <?php if($error): ?><p class="snc-menu-error" role="alert"><?= snc_recipe_escape($error) ?> <a href="<?= snc_recipe_escape($recipeUrl) ?>">Reload Recipe</a></p><?php endif; ?>
      <div id="snc-recipe-lines"><?php foreach($lines as $line) snc_recipe_row($line,$ingredients,$ingredientMap,$coffee); if($coffee&&!$lines&&$ingredients)snc_recipe_row([],$ingredients,$ingredientMap,true); ?></div>
      <p class="snc-menu-hint" id="snc-recipe-empty"<?= $lines?' hidden':'' ?>><?= $coffee?'Add an ingredient to start your one-cup recipe.':'No ingredients in this recipe. Add ingredients above. Saving an empty recipe clears its ingredient links.' ?></p>
      <?php if(!$ingredients): ?><p class="snc-menu-hint">No ingredients are set up yet. <a href="inventory.php?view=ingredients">Add ingredients in Inventory</a>, then return to choose them here.</p><?php endif; ?>
      <p class="snc-menu-error" id="snc-recipe-feedback" role="status"></p>
      <div class="snc-recipe-footer"><div><p class="snc-menu-hint"><?= $coffee?'Saving sets the amount deducted per paid cup. It does not move stock. Next, add stock to this coffee.':'Recipe edits apply to future orders. Saving here does not change current stock or manual menu availability.' ?></p><?php if($updated): ?><p class="snc-menu-hint">Last saved <?= snc_recipe_escape((new DateTimeImmutable($updated['updated_at']))->format('M j, Y · g:i A')) ?><?= $updated['full_name']?' by '.snc_recipe_escape($updated['full_name']):'' ?></p><?php endif; ?></div><div class="snc-menu-actions"><a class="snc-menu-button" href="inventory.php<?= $coffee?'?view=coffee':'' ?>">Cancel</a><button class="snc-menu-button snc-menu-button--primary" type="submit" id="snc-save-recipe">Save Recipe</button></div></div>
    </form>
    <template id="snc-recipe-row-template"><?php snc_recipe_row([],$ingredients,$ingredientMap,$coffee); ?></template>
  </section>
  <?php endif; ?>
<?php endif; ?>
</main></div></div></body></html>

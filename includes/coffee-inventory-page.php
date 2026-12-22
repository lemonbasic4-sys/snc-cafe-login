<?php
declare(strict_types=1);
require_once __DIR__.'/coffee-inventory.php';require_once __DIR__.'/menu-sizes.php';
require_once __DIR__.'/coffee-status.php';
$coffeeError='';$fatal=false;$coffees=[];$sources=[];$choices=[];
$search=is_string($_GET['search']??null)?mb_substr(trim($_GET['search']),0,120):'';
$stockFilter=in_array($_GET['stock']??'', ['available','out'],true)?$_GET['stock']:'';
try{
    $pdo=snc_get_db();
    if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
        if(!snc_verify_csrf(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:null))throw new RuntimeException('Session expired. Reload before saving.',403);
        $message=match($_POST['action']??''){'refill'=>snc_coffee_refill($pdo,$user,$_POST),'count'=>snc_coffee_stock_count($pdo,$user,$_POST),default=>snc_coffee_mutate($pdo,$user,$_POST)};snc_set_flash('success',$message,'Coffee Inventory');header('Location: '.(($_POST['action']??'')==='enroll'?'recipe.php?item_id='.(int)$_POST['item_id']:'inventory.php?view=coffee'),true,303);exit;
    }
}catch(InvalidArgumentException $e){http_response_code(422);$coffeeError=$e->getMessage();}
catch(RuntimeException $e){http_response_code($e instanceof PDOException?503:($e->getCode()===403?403:409));$coffeeError=$e instanceof PDOException?'Coffee inventory is unavailable. Please try again.':$e->getMessage();}
try{
    $choices=$pdo->query('SELECT id,name FROM menu_items m WHERE archived_at IS NULL AND NOT EXISTS(SELECT 1 FROM coffee_inventory_products c WHERE c.menu_item_id=m.id) ORDER BY name')->fetchAll();
    $focus=($_GET['setup']??'')==='stock'?filter_var($_GET['coffee_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]):false;
    $query='SELECT m.*,m.is_available AS manual_available,EXISTS(SELECT 1 FROM menu_item_images img WHERE img.menu_item_id=m.id) AS has_image FROM menu_items m JOIN coffee_inventory_products c ON c.menu_item_id=m.id WHERE m.archived_at IS NULL AND LOCATE(?,m.name)>0';$params=[$search];
    if($focus){$query.=' AND m.id=?';$params[]=$focus;}
    $q=$pdo->prepare($query.' ORDER BY m.name,m.id');$q->execute($params);$coffees=snc_menu_stock($pdo,$q->fetchAll(),true);
    $coffees=array_values(array_filter($coffees,fn($c)=>$stockFilter===''||($stockFilter==='available'?(bool)$c['is_available']:!(bool)$c['is_available'])));
    $total=count($coffees);$pages=max(1,(int)ceil($total/6));$page=min(max(1,(int)($_GET['page']??1)),$pages);$coffees=array_slice($coffees,($page-1)*6,6);
}catch(Throwable $e){http_response_code(503);$fatal=true;$coffeeError='Coffee inventory is unavailable. Confirm the coffee-inventory.sql migration is installed.';}
$token=fn()=>bin2hex(random_bytes(16));
snc_inventory_page_start($user,$csrfToken,'Coffee Inventory',$flash);
?>
<section class="snc-dashboard__header"><div><h1 class="snc-dashboard__title">Inventory</h1><p class="snc-dashboard__subtitle">Manage product stock and ingredient supplies.</p></div><a class="snc-menu-button" href="inventory-history.php">Stock History</a></section>
<section class="snc-card snc-coffee-workspace">
<nav class="snc-menu-actions" aria-label="Inventory views"><a class="snc-menu-button" href="inventory.php">All Products</a><a class="snc-menu-button" href="inventory.php?view=piece">Per Piece</a><a class="snc-menu-button" href="inventory.php?view=shared">Shared Stock</a><a class="snc-menu-button snc-menu-button--primary" href="inventory.php?view=coffee" aria-current="page">Coffee</a></nav>
<div class="snc-coffee-top"><h2>Coffee ingredient supplies</h2><?php if(!$fatal): ?><button type="button" class="snc-menu-button snc-coffee-add-button" data-coffee-refill-open="coffee-add-dialog" aria-haspopup="dialog" aria-controls="coffee-add-dialog">Add Coffee</button><?php endif; ?></div>
<p class="snc-coffee-hint">Each coffee has its own ingredients. Add stock here; paid orders deduct automatically.</p>
<?php if($coffeeError): ?><p class="snc-menu-error" role="alert"><?= snc_inventory_escape($coffeeError) ?></p><?php endif; ?>
<?php if(!$fatal): ?>
<?php $existingCoffeeStep=$coffeeError&&($_POST['action']??'')==='enroll'; ?>
<dialog class="snc-coffee-refill snc-coffee-add" id="coffee-add-dialog" aria-labelledby="coffee-add-title"<?= $existingCoffeeStep?' data-auto-open':'' ?> data-coffee-add>
<form method="post" data-coffee-save>
<header><div><h2 id="coffee-add-title" data-coffee-add-title><?= $existingCoffeeStep?'Use an existing menu item':'Add Coffee' ?></h2></div><button type="button" class="snc-menu-button" data-coffee-refill-close aria-label="Close Add Coffee">&times;</button></header>
<div class="snc-coffee-refill__body">
<div class="snc-coffee-add__choices" data-coffee-add-choices<?= $existingCoffeeStep?' hidden':'' ?>>
<a href="menu.php?new_coffee=1" class="snc-coffee-add__choice"><span aria-hidden="true">&#43;</span><span><strong>Create new coffee</strong><small>Add its name, price, and recipe.</small></span><span aria-hidden="true">&rsaquo;</span></a>
<button type="button" class="snc-coffee-add__choice" data-coffee-add-existing><span aria-hidden="true">&#8599;</span><span><strong>Use an existing menu item</strong><small>Choose a drink and set up its ingredients.</small></span><span aria-hidden="true">&rsaquo;</span></button>
</div>
<div data-coffee-add-fields<?= !$existingCoffeeStep?' hidden':'' ?>>
<?php if($existingCoffeeStep): ?><p class="snc-menu-error" role="alert"><?= snc_inventory_escape($coffeeError) ?></p><?php endif; ?>
<input type="hidden" name="csrf_token" value="<?= snc_inventory_escape($csrfToken) ?>"><input type="hidden" name="action" value="enroll"><input type="hidden" name="request_key" value="<?= $token() ?>">
<p class="snc-coffee-hint">Choose the drink you want to track with coffee ingredients.</p>
<label class="snc-coffee-add__select">Menu item<select name="item_id" required<?= !$existingCoffeeStep?' disabled':'' ?>><option value="">Choose a drink</option><?php foreach($choices as $choice): ?><option value="<?= (int)$choice['id'] ?>"<?= (string)($_POST['item_id']??'')===(string)$choice['id']?' selected':'' ?>><?= snc_inventory_escape($choice['name']) ?></option><?php endforeach; ?></select></label>
<?php if(!$choices): ?><p class="snc-coffee-hint">No menu items are waiting for setup. <a href="menu.php?new_coffee=1">Create new coffee</a></p><?php endif; ?>
</div>
</div><footer data-coffee-add-footer<?= !$existingCoffeeStep?' hidden':'' ?>><button class="snc-menu-button" type="button" data-coffee-add-back>Back</button><button class="snc-menu-button snc-menu-button--primary" type="submit"<?= !$choices?' disabled':'' ?>>Continue to Recipe</button></footer></form></dialog>
<form class="snc-menu-filters snc-coffee-search" method="get"><input type="hidden" name="view" value="coffee"><label>Search coffee<input name="search" value="<?= snc_inventory_escape($search) ?>" maxlength="120" placeholder="Coffee name"></label><label>Availability<select name="stock"><option value="">All statuses</option><option value="available"<?= $stockFilter==='available'?' selected':'' ?>>Available</option><option value="out"<?= $stockFilter==='out'?' selected':'' ?>>Unavailable / out of stock</option></select></label><button class="snc-menu-button" type="submit">Search</button><a class="snc-menu-button" href="inventory.php?view=coffee">Reset</a></form>
<div class="snc-coffee-list">
<?php foreach($coffees as $coffee):
    $coffeeId=(int)$coffee['id'];$sizes=snc_menu_sizes($coffee);$selectedSize='';
    if($sizes){$candidate=($_GET['coffee_id']??'')===(string)$coffeeId?($_GET['size']??''):'';$selectedSize=is_string($candidate)&&isset($sizes[$candidate])?$candidate:array_key_first($sizes);}
    $recipe=snc_order_recipe($pdo,$coffeeId,$selectedSize);$parts=array_column($recipe['parts']??[],null,'ingredient_id');
    $q=$pdo->prepare('SELECT i.*,a.ingredient_name AS display_name FROM coffee_inventory_allocations a JOIN inventory_ingredients i ON i.id=a.ingredient_id WHERE a.menu_item_id=? ORDER BY a.ingredient_name');$q->execute([$coffeeId]);$allocated=$q->fetchAll();
    $servings=$coffee['stock_remaining'][$selectedSize?:'Standard']??0;
    $selling=(bool)$coffee['is_available']&&($selectedSize===''||snc_size_status($coffee,$selectedSize)==='available');
?>
<?php
    $recipeBalances=array_values(array_filter($allocated,fn($balance)=>isset($parts[$balance['id']])));
    $balanceMap=array_column($allocated,null,'id');$previewParts=[];
    foreach($parts as $partId=>$part)$previewParts[]=['id'=>(int)$partId,'stock'=>$balanceMap[$partId]['current_stock']??'0','per'=>$part['quantity'],'active'=>(bool)($balanceMap[$partId]['is_active']??false)];
    [$statusKey,$statusLabel,$statusReason]=snc_coffee_status($coffee,$selectedSize,$parts,array_column($allocated,null,'id'),(int)$servings);
    $stockHistory=$pdo->prepare('SELECT EXISTS(SELECT 1 FROM inventory_movements m JOIN coffee_inventory_allocations a ON a.ingredient_id=m.ingredient_id WHERE a.menu_item_id=? AND m.quantity_delta<>0)');$stockHistory->execute([$coffeeId]);$startingStock=!$stockHistory->fetchColumn();
    $openRefill=$focus===$coffeeId || ($coffeeError&&($_POST['action']??'')==='refill'&&(int)($_POST['item_id']??0)===$coffeeId);
?>
<article class="snc-coffee-card snc-coffee-card--<?= $statusKey ?>" id="coffee-<?= $coffeeId ?>">
  <header class="snc-coffee-card__head">
    <img src="<?= $coffee['has_image']?'../api/menu-image.php?id='.$coffeeId:'../assets/images/snc-dreamcatcher-emblem.svg' ?>" alt="">
    <div class="snc-coffee-card__identity">
      <div class="snc-coffee-card__title"><h3><?= snc_inventory_escape($coffee['name']) ?></h3><form class="snc-coffee-selling-form" method="post" data-coffee-save><input type="hidden" name="csrf_token" value="<?= snc_inventory_escape($csrfToken) ?>"><input type="hidden" name="action" value="availability"><input type="hidden" name="item_id" value="<?= $coffeeId ?>"><input type="hidden" name="request_key" value="<?= $token() ?>"><input type="hidden" name="revision" value="<?= (int)$coffee['availability_revision'] ?>"><input type="hidden" name="available" value="<?= $coffee['manual_available']?'0':'1' ?>"><button type="submit" class="snc-coffee-toggle" role="switch" aria-checked="<?= $coffee['manual_available']?'true':'false' ?>" aria-label="Availability for <?= snc_inventory_escape($coffee['name']) ?>"><span aria-hidden="true"></span><?= $coffee['manual_available']?'Available':'Unavailable' ?></button></form></div>
      <?php if($statusKey!=='available'): ?><small><?= snc_inventory_escape($statusReason) ?></small><?php endif; ?>
    </div>
    <?php if($parts): ?><div class="snc-coffee-capacity"><strong><?= number_format((int)$servings) ?></strong><span><?= (int)$servings===1?'cup remaining':'cups remaining' ?></span><?php if($selectedSize): ?><span class="snc-coffee-capacity__size"><?= snc_inventory_escape($selectedSize) ?></span><?php endif; ?></div><?php endif; ?>
    <div class="snc-menu-actions"><?php if(!$parts): ?><a class="snc-menu-button snc-menu-button--primary" href="recipe.php?item_id=<?= $coffeeId ?><?= $selectedSize?'&amp;size='.$selectedSize:'' ?>">Edit Recipe</a><?php else: ?><button type="button" class="snc-menu-button snc-menu-button--primary" data-coffee-refill-open="coffee-refill-<?= $coffeeId ?>">Add Stock</button><?php endif; ?>

    </div>
  </header>
  <?php if($sizes): ?><nav class="snc-menu-actions" aria-label="Recipe size"><?php foreach($sizes as $size=>$price): ?><a class="snc-menu-button<?= $size===$selectedSize?' snc-menu-button--primary':'' ?>" href="?<?= snc_inventory_escape(http_build_query(['view'=>'coffee','coffee_id'=>$coffeeId,'size'=>$size,'search'=>$search,'stock'=>$stockFilter,'page'=>$page])) ?>#coffee-<?= $coffeeId ?>"><?= snc_inventory_escape($size) ?></a><?php endforeach; ?></nav><?php endif; ?>
  <?php if($parts): ?>
  <div class="snc-table-wrap"><table class="snc-coffee-ingredients"><thead><tr><th>Ingredient</th><th>Current stock</th><th>Used per cup</th><th>Action</th></tr></thead><tbody>
  <?php foreach($recipeBalances as $balance):$per=$parts[$balance['id']]['quantity'];$ingredientState=!(int)$balance['is_active']?'Inactive':((float)$balance['current_stock']===0.0?'Empty':((float)$balance['current_stock']<(float)$per?'Insufficient':'In stock')); ?><tr><td><?= snc_inventory_escape($balance['display_name']) ?><?php if($ingredientState!=='In stock'): ?> <span class="snc-coffee-ingredient-status is-blocked"><?= $ingredientState==='Insufficient'?'Not enough for one cup':$ingredientState ?></span><?php endif; ?></td><td><?= snc_inventory_qty($balance['current_stock']) ?> <?= snc_inventory_escape($balance['base_unit']) ?></td><td><?= snc_inventory_qty($per) ?> <?= snc_inventory_escape($balance['base_unit']) ?></td><td><button type="button" class="snc-menu-button snc-coffee-update-stock" data-coffee-refill-open="coffee-update-<?= $coffeeId ?>-<?= (int)$balance['id'] ?>" aria-label="Update stock for <?= snc_inventory_escape($balance['display_name']) ?>">Update Stock</button></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php else: ?><div class="snc-coffee-setup"><strong>What goes into one cup?</strong><p>Use Edit Recipe to choose ingredients and amounts. You can add stock after saving.</p></div><?php endif; ?>
  <?php if($parts): ?>
  <dialog class="snc-coffee-refill" id="coffee-refill-<?= $coffeeId ?>" aria-labelledby="coffee-refill-title-<?= $coffeeId ?>"<?= $openRefill?' data-auto-open':'' ?>>
    <form method="post" data-coffee-save data-refill-capacity data-refill-recipe="<?= snc_inventory_escape(json_encode($previewParts,JSON_THROW_ON_ERROR)) ?>" data-selling-enabled="<?= $coffee['manual_available']&&($selectedSize===''||snc_size_status($coffee,$selectedSize)==='available')?'1':'0' ?>">
      <header><h2 id="coffee-refill-title-<?= $coffeeId ?>"><?= $startingStock?'Starting Ingredient Stock':'Add Ingredient Stock' ?></h2><p><?= snc_inventory_escape($coffee['name']) ?> · Enter the amounts to add to this coffee’s supply.</p></header>
      <div class="snc-coffee-refill__body">
        <div class="snc-coffee-refill__labels" aria-hidden="true"><span>Ingredient / current stock</span><span>Amount to add</span></div>
        <?php if($coffeeError&&$openRefill): ?><p class="snc-menu-error" role="alert"><?= snc_inventory_escape($coffeeError) ?></p><?php endif; ?>
        <input type="hidden" name="csrf_token" value="<?= snc_inventory_escape($csrfToken) ?>"><input type="hidden" name="request_key" value="<?= $token() ?>"><input type="hidden" name="action" value="refill"><input type="hidden" name="item_id" value="<?= $coffeeId ?>">
        <?php foreach($recipeBalances as $balance):$unit=$balance['base_unit'];$field='coffee-refill-'.$coffeeId.'-'.$balance['id']; ?>
        <div class="snc-coffee-refill__row"><label for="<?= $field ?>"><strong><?= snc_inventory_escape($balance['display_name']) ?></strong><small><?= snc_inventory_qty($balance['current_stock']) ?> <?= snc_inventory_escape($unit) ?> currently</small><small data-refill-preview hidden aria-live="polite"></small></label><div><input data-refill-ingredient="<?= (int)$balance['id'] ?>" data-refill-current="<?= snc_inventory_escape($balance['current_stock']) ?>" data-refill-unit="<?= snc_inventory_escape($unit) ?>" id="<?= $field ?>" aria-label="Amount of <?= snc_inventory_escape($balance['display_name']) ?> to add in <?= snc_inventory_escape($unit) ?>" name="refill[<?= (int)$balance['id'] ?>]" type="number" min="0" step="<?= $unit==='pcs'?'1':'0.001' ?>" max="9999999.999" placeholder="0" value="<?= $openRefill&&is_array($_POST['refill']??null)&&is_scalar($_POST['refill'][$balance['id']]??null)?snc_inventory_escape($_POST['refill'][$balance['id']]):'' ?>"><span><?= snc_inventory_escape($unit) ?></span></div></div>
        <?php endforeach; ?>
        <p class="snc-coffee-hint">Leave blank to keep unchanged.</p>
        <p class="snc-coffee-stock-preview" data-refill-cups hidden aria-live="polite"></p>
      </div>
      <footer><button class="snc-menu-button" type="button" data-coffee-refill-close>Cancel</button><button class="snc-menu-button snc-menu-button--primary" type="submit"><?= $startingStock?'Save Starting Stock':'Add Stock' ?></button></footer>
    </form>
  </dialog>
  <?php endif; ?>
  <?php foreach($recipeBalances as $balance):
    $ingredientId=(int)$balance['id'];$unit=$balance['base_unit'];$openSingle=$coffeeError&&($_POST['action']??'')==='count'&&(int)($_POST['item_id']??0)===$coffeeId&&(int)($_POST['single_ingredient']??0)===$ingredientId;
  ?>
  <dialog class="snc-coffee-refill snc-coffee-update" id="coffee-update-<?= $coffeeId ?>-<?= $ingredientId ?>" aria-labelledby="coffee-update-title-<?= $ingredientId ?>"<?= $openSingle?' data-auto-open':'' ?>>
    <form method="post" data-coffee-save data-stock-update data-coffee-name="<?= snc_inventory_escape($coffee['name'].($selectedSize?' ('.$selectedSize.')':'')) ?>" data-selling-enabled="<?= $coffee['manual_available']&&($selectedSize===''||snc_size_status($coffee,$selectedSize)==='available')?'1':'0' ?>" data-stock-current="<?= snc_inventory_escape($balance['current_stock']) ?>" data-stock-unit="<?= snc_inventory_escape($unit) ?>" data-stock-ingredient="<?= $ingredientId ?>" data-stock-recipe="<?= snc_inventory_escape(json_encode($previewParts,JSON_THROW_ON_ERROR)) ?>">
      <header><div><h2 id="coffee-update-title-<?= $ingredientId ?>">Update <?= snc_inventory_escape($balance['display_name']) ?></h2><p><?= snc_inventory_escape($coffee['name'].($selectedSize?' · '.$selectedSize:'')) ?></p></div><button type="button" class="snc-menu-button" data-coffee-refill-close aria-label="Close Update Stock">&times;</button></header>
      <div class="snc-coffee-refill__body">
        <?php if($openSingle): ?><p class="snc-menu-error" role="alert"><?= snc_inventory_escape($coffeeError) ?></p><?php endif; ?>
        <input type="hidden" name="csrf_token" value="<?= snc_inventory_escape($csrfToken) ?>"><input type="hidden" name="action" value="count"><input type="hidden" name="item_id" value="<?= $coffeeId ?>"><input type="hidden" name="single_ingredient" value="<?= $ingredientId ?>"><input type="hidden" name="request_key" value="<?= $token() ?>"><input type="hidden" name="expected[<?= $ingredientId ?>]" value="<?= snc_inventory_escape($balance['current_stock']) ?>">
        <p class="snc-coffee-current"><span>Currently recorded</span><strong><?= snc_inventory_qty($balance['current_stock']) ?> <?= snc_inventory_escape($unit) ?></strong></p>
        <label class="snc-coffee-actual-label" for="coffee-actual-<?= $ingredientId ?>">How much is actually left?</label>
        <div class="snc-coffee-actual-field"><input id="coffee-actual-<?= $ingredientId ?>" data-stock-actual name="actual[<?= $ingredientId ?>]" type="number" min="0" max="9999999.999" step="<?= $unit==='pcs'?'1':'0.001' ?>" placeholder="Actual quantity" required value="<?= $openSingle&&http_response_code()!==409&&is_array($_POST['actual']??null)&&is_scalar($_POST['actual'][$ingredientId]??null)?snc_inventory_escape($_POST['actual'][$ingredientId]):'' ?>"><span><?= snc_inventory_escape($unit) ?></span></div>
        <button class="snc-menu-button snc-coffee-empty" type="button" data-stock-empty>Nothing left</button>
        <?php $reasonChoice=$openSingle&&is_string($_POST['reason_choice']??null)?$_POST['reason_choice']:''; ?>
        <label class="snc-coffee-count-reason">Reason (optional)<select name="reason_choice" data-stock-reason><option value="">No reason</option><?php foreach(['Used up','Spillage','Stock count','Other'] as $choice): ?><option value="<?= $choice ?>"<?= $reasonChoice===$choice?' selected':'' ?>><?= $choice ?></option><?php endforeach; ?></select></label>
        <label class="snc-coffee-count-reason" data-stock-reason-detail<?= $reasonChoice!=='Other'?' hidden':'' ?>>Details (optional)<input name="reason" maxlength="220" placeholder="Explain the stock change" value="<?= $openSingle&&is_string($_POST['reason']??null)?snc_inventory_escape($_POST['reason']):'' ?>"></label>
        <div class="snc-coffee-stock-preview" data-stock-preview hidden aria-live="polite"><span>After saving</span><strong data-stock-preview-balance></strong><p data-stock-preview-status></p></div>
        <p class="snc-coffee-hint">This replaces the recorded balance. To add stock, use Add Stock.</p>
      </div>
      <footer><button type="button" class="snc-menu-button" data-coffee-refill-close>Cancel</button><button type="submit" class="snc-menu-button snc-menu-button--primary">Save Stock</button></footer>
    </form>
  </dialog>
  <?php endforeach; ?>
  <?php if($allocated): ?><nav class="snc-coffee-footer" aria-label="Tools for <?= snc_inventory_escape($coffee['name']) ?>">
    <span class="snc-coffee-footer__note">Stock reserved for <?= snc_inventory_escape($coffee['name']) ?> only</span>
    <?php if($parts): ?><a data-coffee-recipe-edit href="recipe.php?item_id=<?= $coffeeId ?><?= $selectedSize?'&amp;size='.$selectedSize:'' ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5 4 4M4 20l4-1L20 7a2.8 2.8 0 0 0-4-4L4 15z"/></svg>Edit Recipe</a><?php endif; ?>
    <button type="button" data-coffee-refill-open="coffee-count-<?= $coffeeId ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5H5v16h14V5h-4M9 3h6v4H9zM8 12h8M8 16h8"/></svg>Update all stock</button>
    <a href="inventory-history.php?coffee_id=<?= $coffeeId ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11a9 9 0 1 1 2.6 7.4M3 4v7h7M12 7v5l3 2"/></svg>History</a>

  </nav>
    <?php $openCount=$coffeeError&&empty($_POST['single_ingredient'])&&($_POST['action']??'')==='count'&&(int)($_POST['item_id']??0)===$coffeeId; ?>
    <dialog class="snc-coffee-refill" id="coffee-count-<?= $coffeeId ?>" aria-labelledby="coffee-count-title-<?= $coffeeId ?>"<?= $openCount?' data-auto-open':'' ?>>
      <form method="post" data-coffee-save data-count-preview data-coffee-name="<?= snc_inventory_escape($coffee['name']) ?>" data-count-recipe="<?= snc_inventory_escape(json_encode($previewParts,JSON_THROW_ON_ERROR)) ?>" data-selling-enabled="<?= $coffee['manual_available']&&($selectedSize===''||snc_size_status($coffee,$selectedSize)==='available')?'1':'0' ?>"><header><h2 id="coffee-count-title-<?= $coffeeId ?>">Update all stock</h2><p><?= snc_inventory_escape($coffee['name']) ?> · Enter the actual quantity remaining after weighing or counting.</p></header>
      <div class="snc-coffee-refill__body">
        <?php if($openCount): ?><p class="snc-menu-error" role="alert"><?= snc_inventory_escape($coffeeError) ?></p><?php endif; ?>
        <input type="hidden" name="csrf_token" value="<?= snc_inventory_escape($csrfToken) ?>"><input type="hidden" name="action" value="count"><input type="hidden" name="item_id" value="<?= $coffeeId ?>"><input type="hidden" name="request_key" value="<?= $token() ?>">
        <div class="snc-coffee-refill__labels" aria-hidden="true"><span>Ingredient / recorded stock</span><span>Actual remaining</span></div>
        <?php foreach($allocated as $balance):$unit=$balance['base_unit'];$field='coffee-count-'.$coffeeId.'-'.$balance['id']; ?>
        <div class="snc-coffee-refill__row"><label for="<?= $field ?>"><strong><?= snc_inventory_escape($balance['display_name']) ?></strong><small>Recorded: <?= snc_inventory_qty($balance['current_stock']) ?> <?= snc_inventory_escape($unit) ?></small></label><div><input type="hidden" name="expected[<?= (int)$balance['id'] ?>]" value="<?= snc_inventory_escape($balance['current_stock']) ?>"><input data-count-ingredient="<?= (int)$balance['id'] ?>" data-count-name="<?= snc_inventory_escape($balance['display_name']) ?>" data-count-current="<?= snc_inventory_escape($balance['current_stock']) ?>" data-count-unit="<?= snc_inventory_escape($unit) ?>" id="<?= $field ?>" name="actual[<?= (int)$balance['id'] ?>]" type="number" min="0" max="9999999.999" step="<?= $unit==='pcs'?'1':'0.001' ?>" placeholder="Actual" aria-label="Actual remaining <?= snc_inventory_escape($balance['display_name'].' in '.$unit) ?>"><span><?= snc_inventory_escape($unit) ?></span></div></div>
        <?php endforeach; ?>
        <div class="snc-coffee-stock-preview" data-count-preview-panel hidden aria-live="polite"><span>After saving</span><strong class="snc-coffee-count-balances" data-count-preview-balances></strong><p data-count-preview-status></p></div>
        <label class="snc-coffee-count-reason">Reason (optional)<input name="reason" maxlength="220" placeholder="e.g. Closing stock count" value="<?= $openCount&&is_string($_POST['reason']??null)?snc_inventory_escape($_POST['reason']):'' ?>"></label>
        <p class="snc-coffee-hint">Enter 0 if empty. Leave blank to skip. This replaces the recorded balance and logs the difference as a correction.</p>
      </div><footer><button class="snc-menu-button" type="button" data-coffee-refill-close>Cancel</button><button class="snc-menu-button snc-menu-button--primary" type="submit">Save stock</button></footer></form>
    </dialog>

    <?php $openAdjust=$coffeeError&&($_POST['action']??'')==='adjust'&&(int)($_POST['item_id']??0)===$coffeeId; ?>
    <dialog class="snc-coffee-refill snc-coffee-tool" id="coffee-waste-<?= $coffeeId ?>" aria-labelledby="coffee-waste-title-<?= $coffeeId ?>"<?= $openAdjust?' data-auto-open':'' ?>><form method="post" data-coffee-save>
      <header><h2 id="coffee-waste-title-<?= $coffeeId ?>">Record Waste</h2><p><?= snc_inventory_escape($coffee['name']) ?></p></header><div class="snc-coffee-refill__body">
      <?php if($openAdjust): ?><p class="snc-menu-error" role="alert"><?= snc_inventory_escape($coffeeError) ?></p><?php endif; ?>
      <input type="hidden" name="csrf_token" value="<?= snc_inventory_escape($csrfToken) ?>"><input type="hidden" name="request_key" value="<?= $token() ?>"><input type="hidden" name="item_id" value="<?= $coffeeId ?>">
      <label>Ingredient<select name="ingredient_id" data-waste-ingredient required><?php foreach($allocated as $balance): ?><option value="<?= (int)$balance['id'] ?>" data-unit="<?= snc_inventory_escape($balance['base_unit']) ?>"<?= $openAdjust&&(string)($_POST['ingredient_id']??'')===(string)$balance['id']?' selected':'' ?>><?= snc_inventory_escape($balance['display_name'].' ('.$balance['base_unit'].')') ?></option><?php endforeach; ?></select></label>
      <input type="hidden" name="action" value="adjust">
      <label>Type<select name="movement_type"><?php foreach(['waste'=>'Waste','correction_out'=>'Correction — decrease','correction_in'=>'Correction — increase'] as $value=>$label): ?><option value="<?= $value ?>"<?= $openAdjust&&($_POST['movement_type']??'')===$value?' selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
      <label><span>Amount <span data-waste-unit></span></span><input type="number" name="quantity" step="0.001" min="0.001" max="9999999.999" required value="<?= $openAdjust&&is_scalar($_POST['quantity']??null)?snc_inventory_escape($_POST['quantity']):'' ?>"></label>
      <label>Reason (optional)<input name="reason" maxlength="240" value="<?= $openAdjust&&is_string($_POST['reason']??null)?snc_inventory_escape($_POST['reason']):'' ?>"></label>
      </div><footer><button class="snc-menu-button" type="button" data-coffee-refill-close>Cancel</button><button class="snc-menu-button snc-menu-button--primary" type="submit">Record Change</button></footer>
    </form></dialog>
  <?php endif; ?>
</article><?php endforeach; ?>
<?php if(!$coffees): ?><p class="snc-coffee-hint">No coffees match this view. Use Add Coffee to get started.</p><?php endif; ?>
</div>
<nav class="snc-menu-pagination" aria-label="Coffee pages"><?php if($page>1): ?><a class="snc-menu-button" href="?<?= snc_inventory_escape(http_build_query(['view'=>'coffee','search'=>$search,'stock'=>$stockFilter,'page'=>$page-1])) ?>">Previous</a><?php endif; ?><span>Page <?= $page ?> of <?= $pages ?></span><?php if($page<$pages): ?><a class="snc-menu-button" href="?<?= snc_inventory_escape(http_build_query(['view'=>'coffee','search'=>$search,'stock'=>$stockFilter,'page'=>$page+1])) ?>">Next</a><?php endif; ?></nav>
<?php endif; ?></section>
<dialog class="snc-recipe-modal" id="snc-coffee-recipe-modal" aria-label="Edit coffee recipe"><button type="button" class="snc-menu-button snc-recipe-modal__close" data-recipe-modal-close aria-label="Close recipe">&times;</button><iframe title="Edit coffee recipe"></iframe></dialog>
<script src="../assets/js/snc-coffee-recipe-modal.js?v=1.0" defer></script>
<?php snc_inventory_page_end(); ?>

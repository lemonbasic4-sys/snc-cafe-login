<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/inventory.php';
require_once __DIR__.'/../includes/inventory-view.php';
require_once __DIR__.'/../includes/menu-sizes.php';
$user=snc_require_auth(['admin']); $csrfToken=snc_csrf_token(); $flash=snc_pop_flash();
if(($_GET['view']??'')==='coffee'){require __DIR__.'/../includes/coffee-inventory-page.php';exit;}
if(in_array($_GET['view']??'',['shared','ingredients'],true)){require __DIR__.'/../includes/shared-stock-page.php';exit;}
$products=($_GET['view']??'products')!=='ingredients';
$pieceOnly=($_GET['view']??'')==='piece';
$focusedItem=filter_input(INPUT_GET,'item_id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
$search=is_string($_GET['search']??null)?mb_substr(trim($_GET['search']),0,120):'';
$status=in_array($_GET['status']??'', ['active','all','healthy','low','out','inactive'],true)?$_GET['status']:'active';
$page=filter_input(INPUT_GET,'page',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:1;
$items=[];$stats=null;$error='';$total=0;$pages=1;$productPageSize=6;
try {
    $pdo=snc_get_db();
    if ($products) {
        $pieceCondition='';
        if($pieceOnly){
            $activeBalances=" FROM inventory_ingredients i LEFT JOIN menu_recipes r ON r.menu_item_id=i.product_id AND r.serving_size=i.product_size LEFT JOIN menu_recipes d ON d.menu_item_id=i.product_id AND d.serving_size='' WHERE i.product_id=m.id AND (i.product_size<>'')=(m.medium_price IS NOT NULL AND m.large_price IS NOT NULL)";
            $pieceCondition=" AND NOT EXISTS(SELECT 1 FROM coffee_inventory_products c WHERE c.menu_item_id=m.id) AND NOT EXISTS(SELECT 1 FROM shared_stock_products s WHERE s.menu_item_id=m.id) AND EXISTS(SELECT 1".$activeBalances." AND i.base_unit='pcs' AND COALESCE(r.stock_tracking,d.stock_tracking,'manual')='manual') AND NOT EXISTS(SELECT 1".$activeBalances." AND (i.base_unit<>'pcs' OR COALESCE(r.stock_tracking,d.stock_tracking,'manual')<>'manual'))";
        }
        $category=is_string($_GET['category']??null)?$_GET['category']:'';
        $categories=$pdo->query("SELECT DISTINCT m.category FROM menu_items m WHERE m.archived_at IS NULL AND m.category<>''".$pieceCondition." ORDER BY m.category")->fetchAll(PDO::FETCH_COLUMN);
        $where=" FROM menu_items m WHERE m.archived_at IS NULL AND LOCATE(?,m.name)>0".$pieceCondition;
        $params=[$search];
        if (isset($_GET['item_id'])) { $where.=' AND m.id=?'; $params[]=$focusedItem; }
        if ($category!=='') {
            $where.=' AND m.category=?';
            $params[]=$category;
        }
        $stmt=$pdo->prepare('SELECT COUNT(*)'.$where);
        $stmt->execute($params);
        $total=(int)$stmt->fetchColumn();
        $pages=max(1,(int)ceil($total/$productPageSize));$page=min($page,$pages);$offset=($page-1)*$productPageSize;
        $stmt=$pdo->prepare("SELECT m.id,m.name,m.category,m.price,EXISTS(SELECT 1 FROM coffee_inventory_products c WHERE c.menu_item_id=m.id) AS coffee_inventory,
            (SELECT s.ingredient_id FROM shared_stock_products s WHERE s.menu_item_id=m.id) AS shared_stock,
            (SELECT i.current_stock FROM shared_stock_products s JOIN inventory_ingredients i ON i.id=s.ingredient_id WHERE s.menu_item_id=m.id) AS shared_quantity,
            EXISTS(SELECT 1 FROM menu_item_images img WHERE img.menu_item_id=m.id) AS has_image,m.is_available,m.medium_price,m.large_price,
            m.small_status,m.medium_status,m.large_status,m.availability_revision
            {$where} ORDER BY m.category,m.name,m.id LIMIT {$productPageSize} OFFSET {$offset}");
        $stmt->execute($params);$items=$stmt->fetchAll();
        $snapshots=array_column(snc_menu_stock($pdo,$items,true),null,'id');
        $balances=$pdo->prepare("SELECT i.id,i.name,i.base_unit,i.current_stock,i.product_size,
            COALESCE(r.stock_tracking,d.stock_tracking,'manual') AS tracking,
            EXISTS(SELECT 1 FROM menu_recipe_ingredients l WHERE l.menu_item_id=i.product_id AND l.serving_size=CASE WHEN r.menu_item_id IS NOT NULL THEN r.serving_size ELSE '' END) AS has_recipe,
            (SELECT l.quantity FROM menu_recipe_ingredients l JOIN shared_stock_products s ON s.menu_item_id=l.menu_item_id AND s.ingredient_id=l.ingredient_id WHERE l.menu_item_id=i.product_id AND l.serving_size=CASE WHEN r.menu_item_id IS NOT NULL THEN r.serving_size ELSE '' END) AS portion_quantity
            FROM inventory_ingredients i
            LEFT JOIN menu_recipes r ON r.menu_item_id=i.product_id AND r.serving_size=i.product_size
            LEFT JOIN menu_recipes d ON d.menu_item_id=i.product_id AND d.serving_size=''
            WHERE i.product_id=? AND (i.product_size<>'')=?
            ORDER BY FIELD(i.product_size,'','Small','Medium','Large')");
        foreach ($items as $index=>$product) {
            $balances->execute([$product['id'],(int)isset($product['medium_price'],$product['large_price'])]);
            $items[$index]['balances']=$balances->fetchAll();
            if(!empty($product['coffee_inventory'])){
                foreach(array_keys(snc_menu_sizes($product)?:[''=>0]) as $size){
                    if(in_array($size,array_column($items[$index]['balances'],'product_size'),true))continue;
                    $recipe=snc_order_recipe($pdo,(int)$product['id'],$size);
                    $items[$index]['balances'][]=['id'=>0,'name'=>$product['name'],'base_unit'=>'pcs','current_stock'=>0,'product_size'=>$size,'tracking'=>'recipe','has_recipe'=>!empty($recipe['parts'])];
                }
            }
            foreach($items[$index]['balances'] as &$balance){$balance['remaining']=(int)($snapshots[$product['id']]['stock_remaining'][$balance['product_size']?:'Standard']??0);}unset($balance);
        }
    } else {
    $stats=$pdo->query('SELECT COALESCE(SUM(is_active=1),0) AS active, COALESCE(SUM(is_active=1 AND current_stock>0 AND current_stock<=low_stock_threshold),0) AS low, COALESCE(SUM(is_active=1 AND current_stock=0),0) AS out_count FROM inventory_ingredients WHERE product_id IS NULL AND NOT EXISTS(SELECT 1 FROM coffee_inventory_allocations a WHERE a.ingredient_id=inventory_ingredients.id) AND NOT EXISTS(SELECT 1 FROM shared_stock_products s WHERE s.ingredient_id=inventory_ingredients.id)')->fetch();
    $conditions=['product_id IS NULL','NOT EXISTS(SELECT 1 FROM coffee_inventory_allocations a WHERE a.ingredient_id=inventory_ingredients.id)','NOT EXISTS(SELECT 1 FROM shared_stock_products s WHERE s.ingredient_id=inventory_ingredients.id)'];$params=[];
    if($search!==''){$conditions[]='LOCATE(?,name)>0';$params[]=$search;}
    $states=['active'=>'is_active=1','healthy'=>'is_active=1 AND current_stock>low_stock_threshold','low'=>'is_active=1 AND current_stock>0 AND current_stock<=low_stock_threshold','out'=>'is_active=1 AND current_stock=0','inactive'=>'is_active=0'];
    if(isset($states[$status]))$conditions[]=$states[$status];
    $where=$conditions?' WHERE '.implode(' AND ',$conditions):'';
    $stmt=$pdo->prepare('SELECT COUNT(*) FROM inventory_ingredients'.$where);$stmt->execute($params);$total=(int)$stmt->fetchColumn();
    $pages=max(1,(int)ceil($total/10));$page=min($page,$pages);$offset=($page-1)*10;
    $stmt=$pdo->prepare("SELECT * FROM inventory_ingredients{$where} ORDER BY name,id LIMIT 10 OFFSET {$offset}");$stmt->execute($params);$items=$stmt->fetchAll();
    }
}catch(Throwable $e){http_response_code(503);$error='Inventory is unavailable. Please try again.';}
$filters=['view'=>'ingredients','search'=>$search,'status'=>$status];
snc_inventory_page_start($user,$csrfToken,'Inventory',$flash);
?>
  <section class="snc-dashboard__header"><div><h1 class="snc-dashboard__title">Inventory</h1><p class="snc-dashboard__subtitle">Manage product quantities, recipes and ingredients.</p></div><div class="snc-menu-actions"><a class="snc-menu-button" href="inventory-history.php"><span class="snc-menu-hero-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 7v5l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg></span>Stock History</a><?php if(!$error && !$products): ?><button class="snc-menu-button snc-menu-button--primary" type="button" id="snc-add-ingredient"><span class="snc-menu-hero-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></span>Add Ingredient</button><?php endif; ?></div></section>
  <?php if($error): ?><section class="snc-card"><p role="alert"><?= snc_inventory_escape($error) ?></p></section><?php else: ?>
  <section class="snc-card snc-stock-panel<?= $products?' snc-stock-workspace':'' ?>">
    <div class="snc-stock-tools">
  <nav class="snc-menu-actions" aria-label="Inventory views">
    <a href="inventory.php" class="snc-menu-button<?= $products&&!$pieceOnly?' snc-menu-button--primary':'' ?>"<?= !$pieceOnly?' aria-current="page"':'' ?>>All Products</a>
    <a href="inventory.php?view=piece" class="snc-menu-button<?= $pieceOnly?' snc-menu-button--primary':'' ?>"<?= $pieceOnly?' aria-current="page"':'' ?>>Per Piece</a>
    <a href="inventory.php?view=shared" class="snc-menu-button">Shared Stock</a>
    <a href="inventory.php?view=coffee" class="snc-menu-button">Coffee</a>
  </nav>
      <?php if ($products): ?>
        <form class="snc-stock-search" method="get" action="inventory.php">
          <?php if($pieceOnly): ?><input type="hidden" name="view" value="piece"><?php endif; ?>
          <?php if (isset($_GET['item_id'])): ?><input type="hidden" name="item_id" value="<?= $focusedItem ?>"><?php endif; ?>
          <label>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="7.5"/><path d="m16 16 6 6"/></svg>
            <input type="search" aria-label="Search products" name="search" value="<?= snc_inventory_escape($search) ?>" placeholder="Search products..." maxlength="120">
          </label>
          <select name="category" aria-label="Category">
            <option value="">All Categories</option>
            <?php foreach ($categories as $name): ?>
              <option value="<?= snc_inventory_escape($name) ?>"<?= $category===$name?' selected':'' ?>><?= snc_inventory_escape($name) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="snc-menu-button" type="submit">Search</button>
          <?php if ($search!=='' || $category!=='' || isset($_GET['item_id'])): ?><a class="snc-menu-button" href="inventory.php<?= $pieceOnly?'?view=piece':'' ?>">Reset</a><?php endif; ?>
        </form>
      <?php endif; ?>
    </div>
  <?php if ($products): ?>
    <?php require __DIR__.'/../includes/product-stock-view.php'; ?>
  <?php else: ?>
  <section class="snc-kpi-grid snc-inventory-stats" aria-label="Stock summary across all active ingredients">
    <?php foreach([['Active Ingredients',$stats['active'],'Ingredients currently in use'],['Low Stock',$stats['low'],'Above zero and at or below the threshold'],['Out of Stock',$stats['out_count'],'Active ingredients with zero stock']] as [$label,$value,$hint]): ?><article class="snc-kpi-card"><h2 class="snc-kpi-card__label"><?= $label ?></h2><p class="snc-kpi-card__value"><?= (int)$value ?></p><p class="snc-kpi-card__meta"><?= $hint ?></p></article><?php endforeach; ?>
  </section>
    <form class="snc-menu-filters" method="get" action="inventory.php"><label>Search ingredients<input name="search" maxlength="120" value="<?= snc_inventory_escape($search) ?>" placeholder="Ingredient name"></label><input type="hidden" name="view" value="ingredients"><label>Stock status<select name="status"><?php foreach(['active'=>'All Active','all'=>'All Ingredients','healthy'=>'In Stock','low'=>'Low Stock','out'=>'Out of Stock','inactive'=>'Inactive'] as $key=>$label): ?><option value="<?= $key ?>"<?= $status===$key?' selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label><button class="snc-menu-button" type="submit">Search</button><a class="snc-menu-button" href="inventory.php?view=ingredients">Reset</a></form>
    <div class="snc-menu-results"><h2><span class="snc-overview-icon snc-overview-heading-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 9 5v8l-9 5-9-5V8l9-5ZM3 8l9 5 9-5m-9 5v8"/></svg></span>Ingredients <span class="snc-menu-count"><?= $total ?></span></h2><span>Page <?= $page ?> of <?= $pages ?></span></div>
    <div class="snc-table-wrap" role="region" aria-label="Ingredients" tabindex="0"><table class="snc-table snc-inventory-table"><thead><tr><th>Ingredient</th><th>Base Unit</th><th>Current Stock</th><th>Low-stock Threshold</th><th>Status</th><th>Actions</th></tr></thead><tbody>
    <?php foreach($items as $item): $stockStatus=!(int)$item['is_active']?'inactive':((float)$item['current_stock']===0.0?'out':((float)$item['current_stock']<=(float)$item['low_stock_threshold']?'low':'healthy')); ?>
      <tr><td><?= snc_inventory_escape($item['name']) ?></td><td><?= snc_inventory_escape($item['base_unit']) ?></td><td class="snc-inventory-number"><?= snc_inventory_qty($item['current_stock']) ?> <?= snc_inventory_escape($item['base_unit']) ?></td><td class="snc-inventory-number"><?= snc_inventory_qty($item['low_stock_threshold']) ?> <?= snc_inventory_escape($item['base_unit']) ?></td><td><span class="snc-inventory-status" data-stock-status="<?= $stockStatus ?>"><?= ['inactive'=>'Inactive','out'=>'Out of Stock','low'=>'Low Stock','healthy'=>'In Stock'][$stockStatus] ?></span></td><td><div class="snc-menu-actions"><button class="snc-menu-button" type="button" data-edit-ingredient="<?= snc_inventory_escape(json_encode($item)) ?>" aria-label="Edit <?= snc_inventory_escape($item['name']) ?>">Edit</button><button class="snc-menu-button" type="button" data-stock-movement="<?= snc_inventory_escape(json_encode($item)) ?>"<?= !(int)$item['is_active']?' disabled':'' ?> aria-label="Adjust stock for <?= snc_inventory_escape($item['name']) ?>">Adjust Stock</button><a class="snc-menu-button" href="inventory-history.php?ingredient_id=<?= (int)$item['id'] ?>">History</a></div></td></tr>
    <?php endforeach; ?><?php if(!$items): ?><tr><td colspan="6">No ingredients match this view. Add an ingredient or change the filters.</td></tr><?php endif; ?>
    </tbody></table></div>
    <nav class="snc-menu-pagination" aria-label="Ingredient pages"><?php if($page>1): ?><a class="snc-menu-button" href="?<?= snc_inventory_escape(http_build_query($filters+['page'=>$page-1])) ?>">Previous</a><?php endif; ?><?php if($page<$pages): ?><a class="snc-menu-button" href="?<?= snc_inventory_escape(http_build_query($filters+['page'=>$page+1])) ?>">Next</a><?php endif; ?></nav>
    <p class="snc-menu-hint">All stock adjustments are recorded in Stock History.</p>
  <?php endif; ?>
  </section>
  <?php endif; ?>
  <input type="hidden" id="snc-inventory-csrf" value="<?= snc_inventory_escape($csrfToken) ?>">
  <dialog class="snc-menu-dialog" id="snc-ingredient-dialog" aria-labelledby="snc-ingredient-title">
    <div class="snc-menu-dialog__head"><div><h2 id="snc-ingredient-title">Add Ingredient</h2><p class="snc-menu-hint" id="snc-ingredient-subtitle">Choose a base unit for stock and future recipes.</p></div><button class="snc-menu-button" type="button" data-inventory-close>Close</button></div>
    <form data-inventory-save id="snc-ingredient-form"><input type="hidden" name="action" value="save_ingredient"><input type="hidden" name="id" value="0"><input type="hidden" name="request_key">
      <div class="snc-item-fields"><label class="snc-item-fields__wide">Ingredient name<input name="name" maxlength="120" required placeholder="e.g. Fresh Milk"></label>
      <label>Base unit<select name="base_unit"><option value="g">Grams (g)</option><option value="ml">Milliliters (ml)</option><option value="pcs">Pieces (pcs)</option></select></label><label>Active status<select name="is_active"><option value="1">Active</option><option value="0">Inactive</option></select></label>
      <label data-opening-field>Opening stock<input name="opening_stock" type="number" min="0" max="9999999.999" step="0.001" value="0" required></label><label><span id="snc-threshold-label">Low-stock threshold (g)</span><input name="low_stock_threshold" type="number" min="0" max="9999999.999" step="0.001" value="0" required></label>
      <label class="snc-item-fields__wide" data-opening-field>Opening stock note (optional)<input name="reason" maxlength="240" placeholder="e.g. Initial stock count"></label></div>
      <p class="snc-menu-hint" id="snc-unit-hint">Opening stock and threshold use the selected base unit.</p><p class="snc-menu-error" role="status" data-form-message></p>
      <div class="snc-menu-actions"><button class="snc-menu-button" type="button" data-inventory-close>Cancel</button><button class="snc-menu-button snc-menu-button--primary" type="submit">Save Ingredient</button></div>
    </form>
  </dialog>
  <dialog class="snc-menu-dialog" id="snc-movement-dialog" aria-labelledby="snc-movement-title">
    <div class="snc-menu-dialog__head"><div><h2 id="snc-movement-title">Adjust Stock</h2><p class="snc-menu-hint" id="snc-movement-ingredient"></p></div><button class="snc-menu-button" type="button" data-inventory-close>Close</button></div>
    <form data-inventory-save id="snc-movement-form"><input type="hidden" name="action" value="movement"><input type="hidden" name="id"><input type="hidden" name="request_key">
      <div class="snc-item-fields"><label class="snc-item-fields__wide">Movement type<select name="movement_type"><?php foreach(['correction_in','correction_out'] as $key): ?><option value="<?= $key ?>"><?= SNC_INVENTORY_TYPES[$key] ?></option><?php endforeach; ?></select></label>
      <label>Quantity<input name="quantity" type="number" min="0.001" max="9999999.999" step="0.001" required></label><label>Entry unit<select name="entry_unit"></select></label>
      <label class="snc-item-fields__wide">Reason (optional)<input name="reason" maxlength="240" placeholder="e.g. Stock count correction"></label></div>
      <p class="snc-menu-hint" id="snc-movement-hint"></p><div class="snc-stock-preview" aria-live="polite" aria-atomic="true"><span>Resulting balance</span><strong id="snc-stock-preview">Enter a quantity to preview the balance.</strong><small>Based on the displayed stock. The latest balance is checked when saving.</small></div><p class="snc-menu-error" role="status" data-form-message></p>
      <div class="snc-menu-actions"><button class="snc-menu-button" type="button" data-inventory-close>Cancel</button><button class="snc-menu-button snc-menu-button--primary" type="submit">Save Adjustment</button></div>
    </form>
  </dialog>
<?php require __DIR__.'/../includes/piece-stock-dialog.php'; ?>
<?php snc_inventory_page_end(); ?>

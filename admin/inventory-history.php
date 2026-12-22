<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';require_once __DIR__.'/../includes/auth.php';require_once __DIR__.'/../includes/inventory.php';require_once __DIR__.'/../includes/inventory-view.php';
$user=snc_require_auth(['admin']);$csrfToken=snc_csrf_token();
$ingredient=filter_var($_GET['ingredient_id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
$coffeeId=filter_var($_GET['coffee_id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;$coffeeName='';
$coffeeRequested=array_key_exists('coffee_id',$_GET);
$from=is_string($_GET['from']??null)?$_GET['from']:'';$to=is_string($_GET['to']??null)?$_GET['to']:'';
$page=filter_var($_GET['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:1;
$error='';$rows=[];$ingredients=[];$total=0;$pages=1;
foreach([$from,$to] as $date)if($date!==''){
    $parsed=preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)?DateTimeImmutable::createFromFormat('!Y-m-d',$date):false;
    if(!$parsed||$parsed->format('Y-m-d')!==$date)$error='Choose valid dates.';
}
if($from!==''&&$to!==''&&$from>$to)$error='The start date must be on or before the end date.';
if($error)http_response_code(400);
try{
    $pdo=snc_get_db();
    if($coffeeRequested){
        $q=$pdo->prepare('SELECT m.name FROM coffee_inventory_products c JOIN menu_items m ON m.id=c.menu_item_id WHERE c.menu_item_id=?');$q->execute([$coffeeId]);$coffeeName=$q->fetchColumn();
        if($coffeeName===false){http_response_code(404);$error='Coffee not found.';$coffeeName='';}
        $q=$pdo->prepare('SELECT a.ingredient_id AS id,a.ingredient_name AS name FROM coffee_inventory_allocations a WHERE a.menu_item_id=? ORDER BY a.ingredient_name');$q->execute([$coffeeId]);$ingredients=$q->fetchAll();
        if($ingredient&&!in_array($ingredient,array_map('intval',array_column($ingredients,'id')),true)){http_response_code(400);$error='Choose an ingredient belonging to this coffee.';}
    }else{$ingredients=$pdo->query('SELECT id,name FROM inventory_ingredients ORDER BY name')->fetchAll();}
    if(!$error){
        $conditions=[];$params=[];
        if($coffeeRequested){$conditions[]='EXISTS (SELECT 1 FROM coffee_inventory_allocations a WHERE a.ingredient_id=inventory_movements.ingredient_id AND a.menu_item_id=?)';$params[]=$coffeeId;}
        if($ingredient){$conditions[]='ingredient_id=?';$params[]=$ingredient;}
        if($from!==''){$conditions[]='created_at>=?';$params[]=$from;}
        if($to!==''){$conditions[]='created_at<DATE_ADD(?,INTERVAL 1 DAY)';$params[]=$to;}
        $where=$conditions?' WHERE '.implode(' AND ',$conditions):'';
        $stmt=$pdo->prepare('SELECT COUNT(*) FROM inventory_movements'.$where);$stmt->execute($params);$total=(int)$stmt->fetchColumn();$pages=max(1,(int)ceil($total/10));$page=min($page,$pages);$offset=($page-1)*10;
        $stmt=$pdo->prepare("SELECT inventory_movements.*, (SELECT order_number FROM orders WHERE id=inventory_movements.order_id) AS order_number FROM inventory_movements{$where} ORDER BY id DESC LIMIT 10 OFFSET {$offset}");$stmt->execute($params);$rows=$stmt->fetchAll();
    }
}catch(Throwable $e){http_response_code(503);$error='Stock history is unavailable. Please try again.';}
$filters=($coffeeRequested?['coffee_id'=>$coffeeId]:[])+['ingredient_id'=>$ingredient?:'','from'=>$from,'to'=>$to];$resetUrl='inventory-history.php'.($coffeeRequested?'?coffee_id='.$coffeeId:'');$backUrl=$coffeeRequested?'inventory.php?view=coffee#coffee-'.$coffeeId:'inventory.php';
snc_inventory_page_start($user,$csrfToken,'Stock History');
?>
  <section class="snc-dashboard__header"><div><h1 class="snc-dashboard__title">Stock History</h1><p class="snc-dashboard__subtitle"><?= $coffeeName!==''?snc_inventory_escape($coffeeName).' · All ingredient stock changes.':'Review stock changes, sales deductions, and corrections.' ?></p></div><a class="snc-menu-button" href="<?= snc_inventory_escape($backUrl) ?>"><span class="snc-menu-hero-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 5-7 7 7 7m-7-7h15"/></svg></span><?= $coffeeRequested?'Back to Coffee':'Back to Inventory' ?></a></section>
  <section class="snc-card"><form class="snc-menu-filters" method="get" action="inventory-history.php"><?php if($coffeeRequested): ?><input type="hidden" name="coffee_id" value="<?= $coffeeId ?>"><?php endif; ?><label><?= $coffeeRequested?'Ingredient':'Item / Ingredient' ?><select name="ingredient_id"><option value=""><?= $coffeeRequested?'All ingredients':'All Items / Ingredients' ?></option><?php foreach($ingredients as $item): ?><option value="<?= (int)$item['id'] ?>"<?= $ingredient===(int)$item['id']?' selected':'' ?>><?= snc_inventory_escape(snc_inventory_display_name($item['name'])) ?></option><?php endforeach; ?></select></label><label>From<input type="date" name="from" value="<?= snc_inventory_escape($from) ?>"></label><label>To<input type="date" name="to" value="<?= snc_inventory_escape($to) ?>"></label><button class="snc-menu-button" type="submit">Apply Filters</button><a class="snc-menu-button" href="<?= snc_inventory_escape($resetUrl) ?>">Reset</a></form>
  <?php if($error): ?><p role="alert"><?= snc_inventory_escape($error) ?></p><?php else: ?>
    <div class="snc-menu-results"><h2><span class="snc-overview-icon snc-overview-heading-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h15m-4-4 4 4-4 4M20 17H5m4-4-4 4 4 4"/></svg></span>Stock Movements <span class="snc-menu-count"><?= $total ?></span></h2><span>Page <?= $page ?> of <?= $pages ?></span></div>
    <div class="snc-table-wrap" role="region" aria-label="Stock movement history" tabindex="0"><table class="snc-table snc-inventory-table snc-inventory-history"><thead><tr><th>Recorded at</th><th>Item / Ingredient</th><th>Movement</th><th>Change</th><th>Before</th><th>After</th><th>Reason</th><th>Recorded by</th></tr></thead><tbody>
    <?php foreach($rows as $row): ?><tr><td><?= snc_inventory_escape((new DateTimeImmutable($row['created_at']))->format('M j, Y')) ?><span class="snc-inventory-history__time"><?= snc_inventory_escape((new DateTimeImmutable($row['created_at']))->format('g:i A')) ?></span></td><td><?= snc_inventory_escape(snc_inventory_display_name($row['ingredient_name'])) ?></td><td><?= SNC_INVENTORY_TYPES[$row['movement_type']] ?></td><td class="snc-inventory-number" data-direction="<?= (float)$row['quantity_delta']<0?'out':'in' ?>"><?= (float)$row['quantity_delta']>0?'+':'' ?><?= snc_inventory_qty($row['quantity_delta']) ?> <?= snc_inventory_escape($row['base_unit']) ?></td><td class="snc-inventory-number"><?= snc_inventory_qty($row['balance_before']) ?> <?= snc_inventory_escape($row['base_unit']) ?></td><td class="snc-inventory-number"><?= snc_inventory_qty($row['balance_after']) ?> <?= snc_inventory_escape($row['base_unit']) ?></td><td class="snc-inventory-reason"><?php if($row['order_id']): ?>
      <?php if($row['reason']!==('Sold order '.($row['order_number']??''))): ?><p><?= snc_inventory_escape($row['reason']) ?></p><?php endif; ?>
      <a class="snc-inventory-history__order" href="order.php?order_id=<?= (int)$row['order_id'] ?>" aria-label="View <?= snc_inventory_escape($row['order_number']?:'order '.$row['order_id']) ?>">Order #<?= snc_inventory_escape($row['order_number']?substr($row['order_number'],strrpos($row['order_number'],'-')+1):str_pad((string)$row['order_id'],4,'0',STR_PAD_LEFT)) ?></a>
    <?php else: ?><?= snc_inventory_escape($row['reason']) ?><?php endif; ?></td><td><?= snc_inventory_escape($row['actor_name']) ?></td></tr><?php endforeach; ?>
    <?php if(!$rows): ?><tr><td colspan="8">No stock movements match these filters.</td></tr><?php endif; ?></tbody></table></div>
    <nav class="snc-menu-pagination" aria-label="Stock history pages"><?php if($page>1): ?><a class="snc-menu-button" href="?<?= snc_inventory_escape(http_build_query($filters+['page'=>$page-1])) ?>">Previous</a><?php endif; ?><?php if($page<$pages): ?><a class="snc-menu-button" href="?<?= snc_inventory_escape(http_build_query($filters+['page'=>$page+1])) ?>">Next</a><?php endif; ?></nav>
    <p class="snc-menu-hint">Quantities use each ingredientâ€™s base unit. Correct mistakes with a new correction movement so the original entry stays in history.</p>
  <?php endif; ?></section>
<?php snc_inventory_page_end(); ?>

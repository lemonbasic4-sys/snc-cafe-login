<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';require_once __DIR__.'/../includes/auth.php';require_once __DIR__.'/../includes/inventory-view.php';require_once __DIR__.'/../includes/shared-stock.php';
$user=snc_require_auth(['admin']);$csrfToken=snc_csrf_token();$flash=snc_pop_flash();$p=snc_get_db();
$id=filter_var($_GET['item_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
$backUrl=($_GET['from']??'')==='shared'?'inventory.php?view=shared':'inventory.php';$origin=($_GET['from']??'')==='shared'?'&from=shared':'';
$q=$p->prepare('SELECT * FROM menu_items WHERE id=? AND archived_at IS NULL');$q->execute([$id]);$item=$q->fetch();if(!$item){http_response_code(404);exit('Item not found. Return to Inventory.');}
$q=$p->prepare('SELECT 1 FROM coffee_inventory_products WHERE menu_item_id=?');$q->execute([$id]);if($q->fetchColumn()){header('Location: inventory.php?view=coffee#coffee-'.$id);exit;}
$q=$p->prepare('SELECT s.*,i.current_stock FROM shared_stock_products s JOIN inventory_ingredients i ON i.id=s.ingredient_id WHERE s.menu_item_id=?');$q->execute([$id]);$profile=$q->fetch();
$sizes=array_keys(snc_menu_sizes($item)?:[''=>0]);$portions=[];
foreach($sizes as $size){$r=snc_order_recipe($p,$id,$size);$portions[$size]=$profile&&count($r['parts']??[])===1&&(int)$r['parts'][0]['ingredient_id']===(int)$profile['ingredient_id']?$r['parts'][0]['quantity']:'';}
$starting=!$profile||(int)$profile['revision']===0;$error='';$review=false;
if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
    try{
        if(!snc_verify_csrf(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:null))throw new RuntimeException('Session expired. Reload this page.',403);
        if((int)($_POST['item_id']??0)!==$id)throw new InvalidArgumentException('Item changed. Reopen the stock form.');
        if(($_POST['stage']??'')==='review'){
            if(!in_array($_POST['action']??'',['setup','portions'],true))throw new InvalidArgumentException('Choose a setup action.');
            if(!is_array($_POST['portions']??null)||count($_POST['portions'])!==count($sizes))throw new InvalidArgumentException('Enter a portion for every size.');
            foreach($sizes as $size)if(snc_inventory_parse($_POST['portions'][$size?:'Standard']??null)<=0)throw new InvalidArgumentException('Each portion must be above zero.');
            if($_POST['action']==='setup')snc_inventory_parse($_POST['quantity']??null);
            $review=true;
        }elseif(($_POST['stage']??'')!=='edit'){
            snc_shared_stock_save($p,$user,$_POST);snc_set_flash('success','Shared stock saved. All sizes deduct from the same supply.','Inventory');header('Location: shared-stock.php?item_id='.$id.$origin,true,303);exit;
        }
    }catch(InvalidArgumentException|RuntimeException $e){http_response_code($e instanceof PDOException?503:($e->getCode()===403?403:409));$error=$e instanceof PDOException?'Unable to save shared stock. Please try again.':$e->getMessage();}
}
snc_inventory_page_start($user,$csrfToken,$starting?'Set Up Shared Stock':'Manage Shared Stock',$flash);
$escape='snc_inventory_escape';$current=$profile['current_stock']??'0.000';
$hidden=static function(array $values)use($escape):void{foreach($values as $name=>$value){if(is_array($value)){foreach($value as $key=>$entry)if(is_scalar($entry))echo '<input type="hidden" name="'.$escape($name.'['.$key.']').'" value="'.$escape($entry).'">';}elseif(is_scalar($value))echo '<input type="hidden" name="'.$escape($name).'" value="'.$escape($value).'">';}};
$identity=['csrf_token'=>$csrfToken,'item_id'=>(string)$id,'revision'=>(string)($profile['revision']??0),'menu_revision'=>(string)$item['availability_revision'],'expected_stock'=>$current,'request_key'=>bin2hex(random_bytes(16))];
?>
<section class="snc-card snc-coffee-editor snc-shared-editor">
<header class="snc-coffee-editor__head"><div><h1><?= $escape($item['name']) ?></h1><p><?= $review?'Review Setup':($starting?'Stock setup':'Manage stock') ?></p></div><a class="snc-menu-button" href="<?= $escape($backUrl) ?>"><?= $origin?'Back to Shared Stock':'Back to Inventory' ?></a></header>
<?php if($error): ?><p class="snc-menu-error" role="alert"><?= $escape($error) ?></p><?php endif; ?>
<?php if($review): ?>
<p><?= $_POST['action']==='setup'?'Switch to shared stock by weight using the measured starting balance below.':'Save these portions for future orders.' ?></p>
<?php if($_POST['action']==='setup'): ?><p>Total stock available: <strong><?= snc_inventory_qty($_POST['quantity']) ?> g</strong></p><?php endif; ?>
<div class="snc-table-wrap"><table class="snc-table"><thead><tr><th>Size</th><th>Grams per serving</th></tr></thead><tbody><?php foreach($sizes as $size): ?><tr><td><?= $escape($size?:'Standard') ?></td><td><?= snc_inventory_qty($_POST['portions'][$size?:'Standard']) ?> g</td></tr><?php endforeach; ?></tbody></table></div>
<p class="snc-coffee-hint">Piece counts are not converted to grams. Existing stock history is kept.</p>
<form method="post" class="snc-menu-actions"><?php $confirmed=$_POST;unset($confirmed['stage']);$hidden($confirmed); ?><button type="submit" name="stage" value="edit" class="snc-menu-button">Back</button><button type="submit" class="snc-menu-button snc-menu-button--primary">Confirm <?= $_POST['action']==='setup'?'Shared Stock':'Portions' ?></button></form>
<?php else: ?>
<?php if(!$starting): ?><div class="snc-shared-summary"><span>Current stock</span><strong><?= snc_inventory_qty($current) ?> g</strong></div>
<div class="snc-shared-changes"><?php foreach(['add'=>'Add Stock','count'=>'Update Stock'] as $action=>$label): ?><details><summary><?= $label ?></summary><form method="post" class="snc-coffee-form"><?php $hidden(array_replace($identity,['request_key'=>bin2hex(random_bytes(16)),'action'=>$action])); ?><label><?= $action==='add'?'Amount to add (g)':'Actual stock remaining (g)' ?><input name="quantity" type="number" min="<?= $action==='add'?'0.001':'0' ?>" max="9999999.999" step="0.001" required></label><label>Reason<input name="reason" minlength="1" maxlength="220" required></label><button type="submit" class="snc-menu-button snc-menu-button--primary"><?= $label ?></button></form></details><?php endforeach; ?></div><?php endif; ?>
<form method="post" data-shared-estimates data-shared-stock="<?= $escape($current) ?>">
<?php $values=array_replace($identity,['action'=>$starting?'setup':'portions','stage'=>'review']);if($error&&in_array($_POST['action']??'',['setup','portions'],true)){foreach(['revision','menu_revision','expected_stock','request_key'] as $key)$values[$key]=$_POST[$key]??$values[$key];}$hidden($values); ?>
<?php if($starting): ?><p class="snc-coffee-hint snc-shared-intro">Enter your total stock, then the grams used for each size.</p><label class="snc-shared-start">Total <?= $escape(mb_strtolower($item['name'])) ?> available<span class="snc-shared-unit-field"><input data-shared-total name="quantity" type="number" min="0" max="9999999.999" step="0.001" placeholder="Measured weight" required value="<?= $escape(is_scalar($_POST['quantity']??null)?$_POST['quantity']:'') ?>"><span>g</span></span></label><?php endif; ?>
<h2><?= $escape($item['name']) ?> used per serving</h2>
<div class="snc-shared-portions"><?php foreach($sizes as $size):$field=$size?:'Standard';$value=is_array($_POST['portions']??null)&&is_scalar($_POST['portions'][$field]??null)?$_POST['portions'][$field]:$portions[$size]; ?><label><?= $escape($field) ?><span class="snc-shared-unit-field"><input data-shared-portion data-size="<?= $escape($size) ?>" name="portions[<?= $escape($field) ?>]" type="number" min="0.001" max="9999999.999" step="0.001" required placeholder="Grams per serving" value="<?= $escape($value) ?>"><span>g</span></span><small data-shared-preview hidden aria-live="polite"></small></label><?php endforeach; ?></div>
<footer class="snc-coffee-editor__footer"><?php if($profile&&!$starting): ?><a href="inventory-history.php?ingredient_id=<?= (int)$profile['ingredient_id'] ?>">Stock History</a><?php else: ?><span></span><?php endif; ?><div class="snc-menu-actions"><a class="snc-menu-button" href="<?= $escape($backUrl) ?>">Cancel</a><button type="submit" class="snc-menu-button snc-menu-button--primary">Review Setup</button></div></footer>
</form>
<?php endif; ?></section>
<script src="../assets/js/snc-shared-stock.js?v=1.0" defer></script>
<?php snc_inventory_page_end(); ?>

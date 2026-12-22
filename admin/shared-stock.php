<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';require_once __DIR__.'/../includes/auth.php';require_once __DIR__.'/../includes/inventory-view.php';require_once __DIR__.'/../includes/shared-stock.php';
$user=snc_require_auth(['admin']);$csrfToken=snc_csrf_token();$flash=snc_pop_flash();$p=snc_get_db();
$id=filter_var($_GET['item_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
$backUrl=($_GET['from']??'')==='shared'?'inventory.php?view=shared':'inventory.php';$origin=($_GET['from']??'')==='shared'?'&from=shared':'';
$q=$p->prepare('SELECT * FROM menu_items WHERE id=? AND archived_at IS NULL');$q->execute([$id]);$item=$q->fetch();if(!$item){http_response_code(404);exit('Item not found. Return to Inventory.');}
$q=$p->prepare('SELECT 1 FROM coffee_inventory_products WHERE menu_item_id=?');$q->execute([$id]);if($q->fetchColumn()){header('Location: inventory.php?view=coffee#coffee-'.$id);exit;}
$q=$p->prepare('SELECT s.*,i.current_stock FROM shared_stock_products s JOIN inventory_ingredients i ON i.id=s.ingredient_id WHERE s.menu_item_id=?');$q->execute([$id]);$profile=$q->fetch();
$sizes=array_keys(snc_menu_sizes($item)?:[''=>0]);$singleSize=count($sizes)===1;$portions=[];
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
            snc_shared_stock_save($p,$user,$_POST);
            $setupSaved=($_POST['action']??'')==='setup';
            snc_set_flash('success',$setupSaved?'Shared stock created.':'Stock saved. Paid orders deduct the amount set for each serving.','Inventory');
            header('Location: '.($setupSaved||($origin&&in_array($_POST['action']??'',['add','count','portions'],true))?'inventory.php?view=shared&highlight='.$id.'#shared-'.$id:'shared-stock.php?item_id='.$id.$origin),true,303);exit;
        }
    }catch(InvalidArgumentException|RuntimeException $e){http_response_code($e instanceof PDOException?503:($e->getCode()===403?403:409));$error=$e instanceof PDOException?'Unable to save shared stock. Please try again.':$e->getMessage();}
}
snc_inventory_page_start($user,$csrfToken,$starting?'Set Up Shared Stock':'Manage Shared Stock',$flash);
$escape='snc_inventory_escape';$current=$profile['current_stock']??'0.000';
$hidden=static function(array $values)use($escape):void{foreach($values as $name=>$value){if(is_array($value)){foreach($value as $key=>$entry)if(is_scalar($entry))echo '<input type="hidden" name="'.$escape($name.'['.$key.']').'" value="'.$escape($entry).'">';}elseif(is_scalar($value))echo '<input type="hidden" name="'.$escape($name).'" value="'.$escape($value).'">';}};
$identity=['csrf_token'=>$csrfToken,'item_id'=>(string)$id,'revision'=>(string)($profile['revision']??0),'menu_revision'=>(string)$item['availability_revision'],'expected_stock'=>$current,'request_key'=>bin2hex(random_bytes(16))];
?>
<section class="snc-card snc-coffee-editor snc-shared-editor">
<header class="snc-coffee-editor__head"><div><h1><?= $review?($_POST['action']==='setup'?'Review Setup':'Review Portions'):($starting?'Set Up Stock':'Manage Stock') ?></h1><p><?= $escape($item['name']) ?></p></div><a class="snc-menu-button" href="<?= $escape($backUrl) ?>"><?= $origin?'Back to Shared Stock':'Back to Inventory' ?></a></header>
<?php if($error): ?><p class="snc-menu-error" role="alert"><?= $escape($error) ?></p><?php endif; ?>
<?php if($review): ?>
<?php $reviewStock=$_POST['action']==='setup'?$_POST['quantity']:$current; ?>
<p class="snc-coffee-hint">Check these amounts before saving.</p>
<?php if($singleSize): $reviewPortion=$_POST['portions'][$sizes[0]?:'Standard'];$reviewServings=intdiv(snc_inventory_parse($reviewStock),snc_inventory_parse($reviewPortion)); ?>
<div class="snc-shared-review">
<div><span>Total stock</span><strong><?= snc_inventory_qty($reviewStock) ?> g</strong></div>
<div><span>Used per serving</span><strong><?= snc_inventory_qty($reviewPortion) ?> g</strong></div>
<div><span>Enough for</span><strong><?= number_format($reviewServings) ?> <?= $reviewServings===1?'serving':'servings' ?></strong></div>
</div>
<p class="snc-coffee-hint">Each paid order deducts <?= snc_inventory_qty($reviewPortion) ?> g from this stock.</p>
<?php else: ?>
<p>Total stock: <strong><?= snc_inventory_qty($reviewStock) ?> g</strong></p>
<div class="snc-table-wrap"><table class="snc-table"><thead><tr><th>Size</th><th>Grams per serving</th><th>Estimated servings</th></tr></thead><tbody><?php foreach($sizes as $size):$reviewPortion=$_POST['portions'][$size?:'Standard']; ?><tr><td><?= $escape($size) ?></td><td><?= snc_inventory_qty($reviewPortion) ?> g</td><td><?= number_format(intdiv(snc_inventory_parse($reviewStock),snc_inventory_parse($reviewPortion))) ?></td></tr><?php endforeach; ?></tbody></table></div>
<p class="snc-coffee-hint">All sizes use the same stock. Serving estimates are alternatives, not separate quantities.</p>
<?php endif; ?>
<?php if(!$profile): ?><p class="snc-coffee-hint">Existing piece counts stay in stock history. The measured weight becomes the stock used for future orders.</p><?php endif; ?>
<form method="post" class="snc-shared-review-actions"><?php $confirmed=$_POST;unset($confirmed['stage']);$hidden($confirmed); ?><button type="submit" name="stage" value="edit" class="snc-menu-button">Back</button><button type="submit" class="snc-menu-button snc-menu-button--primary"><?= $_POST['action']==='setup'?'Save Setup':'Save Portions' ?></button></form>
<?php else: ?>
<?php if(!$starting): ?>
<div class="snc-shared-summary"><span>Current stock</span><strong><?= snc_inventory_qty($current) ?> g</strong><?php if($singleSize&&snc_inventory_parse($portions[$sizes[0]])>0): ?><span><?= snc_inventory_qty($portions[$sizes[0]]) ?> g per serving · <?= number_format(intdiv(snc_inventory_parse($current),snc_inventory_parse($portions[$sizes[0]]))) ?> servings remaining</span><?php endif; ?></div>
<div class="snc-menu-actions"><button type="button" class="snc-menu-button snc-menu-button--primary" data-coffee-refill-open="shared-add">Add Stock</button><button type="button" class="snc-menu-button" data-coffee-refill-open="shared-count">Update Stock</button></div>
<div class="snc-shared-saved-portions"><h2>Serving <?= $singleSize?'amount':'amounts' ?></h2><?php foreach($sizes as $size): ?><p><?= $size?$escape($size).' · ':'' ?><strong><?= snc_inventory_qty($portions[$size]) ?> g</strong><?php if(!$singleSize&&snc_inventory_parse($portions[$size])>0): ?> · <?= number_format(intdiv(snc_inventory_parse($current),snc_inventory_parse($portions[$size]))) ?> servings remaining<?php endif; ?></p><?php endforeach; ?><div class="snc-menu-actions"><button type="button" class="snc-menu-button" data-coffee-refill-open="shared-portions">Edit <?= $singleSize?'Portion':'Portions' ?></button><a class="snc-menu-button" href="inventory-history.php?ingredient_id=<?= (int)$profile['ingredient_id'] ?>">Stock History</a></div></div>
<?php foreach(['add'=>'Add Stock','count'=>'Update Stock'] as $action=>$label): $openChange=$error&&($_POST['action']??'')===$action;$openDialog=$openChange||($_SERVER['REQUEST_METHOD']??'GET')==='GET'&&($_GET['open']??'')===$action; ?>
<dialog class="snc-coffee-refill snc-coffee-tool" id="shared-<?= $action ?>" aria-labelledby="shared-<?= $action ?>-title"<?= $openDialog?' data-auto-open':'' ?>><form method="post" data-coffee-save data-shared-adjust="<?= $action ?>" data-current-stock="<?= $escape($current) ?>" data-product-name="<?= $escape($item['name']) ?>">
<header><h2 id="shared-<?= $action ?>-title"><?= $label ?></h2><p><?= $escape($item['name']) ?> · Current stock: <?= snc_inventory_qty($current) ?> g</p></header>
<div class="snc-coffee-refill__body"><?php if($openChange): ?><p role="alert" class="snc-menu-error"><?= $escape($error) ?></p><?php endif; ?>
<?php $hidden(array_replace($identity,['request_key'=>bin2hex(random_bytes(16)),'action'=>$action])); ?>
<label><?= $action==='add'?'How many grams are you adding?':'How many grams are actually left?' ?><span class="snc-shared-unit-field"><input name="quantity" type="number" min="<?= $action==='add'?'0.001':'0' ?>" max="9999999.999" step="0.001" required><span>g</span></span></label>
<?php if($action==='count'): ?><button type="button" class="snc-menu-button snc-shared-zero" data-shared-zero>Set to 0 g</button><?php endif; ?><div class="snc-coffee-stock-preview" data-shared-add-preview hidden aria-live="polite"><span><?= $action==='add'?'After adding stock':'After saving' ?></span><strong data-shared-add-result></strong><p data-shared-preview-status hidden></p></div>
<p class="snc-coffee-hint"><?= $action==='add'?'This adds to the current stock.':'Enter the weight you measured.' ?></p><label>Reason (optional)<input name="reason" maxlength="220" placeholder="e.g. Stock count or spillage"></label></div>
<footer><button type="button" class="snc-menu-button" data-coffee-refill-close>Cancel</button><button type="submit" class="snc-menu-button snc-menu-button--primary"><?= $action==='add'?'Add Stock':'Save Stock' ?></button></footer></form></dialog>
<?php endforeach; ?>
<dialog class="snc-coffee-refill snc-shared-portion-dialog" id="shared-portions" aria-labelledby="shared-portions-title"<?= ($error&&($_POST['action']??'')==='portions')||($_POST['stage']??'')==='edit'||(($_SERVER['REQUEST_METHOD']??'GET')==='GET'&&($_GET['open']??'')==='portions')?' data-auto-open':'' ?>>
<?php endif; ?>
<form method="post" data-shared-estimates data-shared-stock="<?= $escape($current) ?>">
<?php if(!$starting): ?><header><h2 id="shared-portions-title">Edit <?= $singleSize?'Portion':'Portions' ?></h2><p><?= $escape($item['name']) ?></p></header><div class="snc-coffee-refill__body"><?php endif; ?>
<?php $values=array_replace($identity,['action'=>$starting?'setup':'portions','stage'=>'review']);if($error&&in_array($_POST['action']??'',['setup','portions'],true)){foreach(['revision','menu_revision','expected_stock','request_key'] as $key)$values[$key]=$_POST[$key]??$values[$key];}$hidden($values); ?>
<?php if($starting): ?><p class="snc-coffee-hint snc-shared-intro"><?= $singleSize?'Enter your total stock, then the grams used per serving.':'Enter your total stock, then the grams used for each size.' ?></p><label class="snc-shared-start">Total stock (g)<span class="snc-shared-unit-field"><input data-shared-total name="quantity" type="number" min="0" max="9999999.999" step="0.001" placeholder="Measured weight" required value="<?= $escape(is_scalar($_POST['quantity']??null)?$_POST['quantity']:'') ?>"><span>g</span></span><small class="snc-shared-field-hint">Enter the total weight you have.</small></label><?php endif; ?>
<h2>Grams used per serving</h2>
<div class="snc-shared-portions<?= $singleSize?' snc-shared-portions--single':'' ?>"><?php foreach($sizes as $size):$field=$size?:'Standard';$value=is_array($_POST['portions']??null)&&is_scalar($_POST['portions'][$field]??null)?$_POST['portions'][$field]:$portions[$size]; ?><label><?php if(!$singleSize): ?><?= $escape($field) ?><?php else: ?><span class="snc-shared-sr-only">Grams used per serving</span><?php endif; ?><span class="snc-shared-unit-field"><input data-shared-portion data-size="<?= $escape($size) ?>" name="portions[<?= $escape($field) ?>]" type="number" min="0.001" max="9999999.999" step="0.001" required placeholder="Grams per serving" value="<?= $escape(str_contains((string)$value,'.')?rtrim(rtrim((string)$value,'0'),'.'):$value) ?>"><span>g</span></span><small data-shared-preview hidden aria-live="polite"></small></label><?php endforeach; ?></div>
<p class="snc-coffee-hint" data-shared-order-hint hidden aria-live="polite"></p>
<?php if(!$starting): ?></div><?php endif; ?><footer class="<?= $starting?'snc-coffee-editor__footer':'' ?>"><span></span><div class="snc-menu-actions"><?php if($starting): ?><a class="snc-menu-button" href="<?= $escape($backUrl) ?>">Cancel</a><?php else: ?><button type="button" class="snc-menu-button" data-coffee-refill-close>Cancel</button><?php endif; ?><button type="submit" class="snc-menu-button snc-menu-button--primary"><?= $starting?'Review Setup':'Review Portions' ?></button></div></footer>
</form><?php if(!$starting): ?></dialog><?php endif; ?>
<?php endif; ?></section>
<script src="../assets/js/snc-shared-stock.js?v=1.5" defer></script>
<?php snc_inventory_page_end(); ?>

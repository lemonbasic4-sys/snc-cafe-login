<?php
declare(strict_types=1);
require_once __DIR__.'/recipe.php';
require_once __DIR__.'/menu-sizes.php';

function snc_shared_stock_enroll(PDO $p,array $user,int $id): void {
    if(!$p->inTransaction())throw new LogicException('Shared-stock setup requires a transaction.');
    $q=$p->prepare("SELECT id FROM users WHERE id=? AND role='admin' AND is_active=1 FOR UPDATE");$q->execute([$user['id']]);if(($user['role']??'')!=='admin'||!$q->fetchColumn())throw new RuntimeException('An active owner account is required.',403);
    $q=$p->prepare('SELECT * FROM menu_items WHERE id=? AND archived_at IS NULL FOR UPDATE');$q->execute([$id]);$menu=$q->fetch();if(!$menu)throw new RuntimeException('Choose an active menu item.',409);
    $q=$p->prepare('SELECT 1 FROM coffee_inventory_products WHERE menu_item_id=?');$q->execute([$id]);if($q->fetchColumn())throw new RuntimeException('Coffee uses its own ingredient setup.',409);
    $q=$p->prepare('SELECT 1 FROM shared_stock_products WHERE menu_item_id=?');$q->execute([$id]);if($q->fetchColumn())return;
    $name=mb_substr($menu['name'],0,85).' shared supply [S'.$id.']';
    $p->prepare("INSERT INTO inventory_ingredients(name,base_unit,current_stock) VALUES(?,'g',0)")->execute([$name]);$ingredient=(int)$p->lastInsertId();
    $p->prepare('INSERT INTO shared_stock_products(menu_item_id,ingredient_id,actor_id) VALUES(?,?,?)')->execute([$id,$ingredient,$user['id']]);
    snc_audit_write($p,$user,'inventory','created','ingredient',$ingredient,$name,null,['name'=>$name,'base_unit'=>'g','is_active'=>1]);
    // An empty automatic recipe blocks sales until portions have been saved.
    foreach(array_merge([''],array_keys(snc_menu_sizes($menu))) as $size){
        $q=$p->prepare('SELECT stock_tracking FROM menu_recipes WHERE menu_item_id=? AND serving_size=? FOR UPDATE');$q->execute([$id,$size]);$before=$q->fetch();
        $q=$p->prepare('SELECT i.name,i.base_unit AS unit,l.quantity FROM menu_recipe_ingredients l JOIN inventory_ingredients i ON i.id=l.ingredient_id WHERE l.menu_item_id=? AND l.serving_size=?');$q->execute([$id,$size]);$parts=$q->fetchAll();
        $p->prepare("INSERT INTO menu_recipes(menu_item_id,serving_size,stock_tracking,revision,updated_by,updated_at) VALUES(?,?,'recipe',1,?,NOW()) ON DUPLICATE KEY UPDATE stock_tracking='recipe',revision=revision+1,updated_by=VALUES(updated_by),updated_at=NOW()")->execute([$id,$size,$user['id']]);
        $p->prepare('DELETE FROM menu_recipe_ingredients WHERE menu_item_id=? AND serving_size=?')->execute([$id,$size]);
        snc_audit_write($p,$user,'recipe','cleared','recipe',$id,$menu['name'].($size?' ('.$size.')':''),$before?['stock_tracking'=>$before['stock_tracking'],'ingredients'=>$parts]:null,['stock_tracking'=>'recipe','ingredients'=>[]]);
    }
}

function snc_shared_stock_save(PDO $p,array $user,array $data): void {
    if(($user['role']??'')!=='admin')throw new RuntimeException('Only the owner can manage shared stock.',403);
    $id=filter_var($data['item_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$key=$data['request_key']??'';$action=$data['action']??'';
    if(!$id||!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key)||!in_array($action,['setup','portions','add','count'],true))throw new InvalidArgumentException('Reopen the shared stock form.');
    $hashData=$data;unset($hashData['csrf_token']);ksort($hashData);$hash=hash('sha256',json_encode($hashData,JSON_THROW_ON_ERROR));
    $owns=!$p->inTransaction();if($owns)$p->beginTransaction();
    try{
        $q=$p->prepare("SELECT id FROM users WHERE id=? AND role='admin' AND is_active=1 FOR UPDATE");$q->execute([$user['id']]);if(!$q->fetchColumn())throw new RuntimeException('An active owner account is required.',403);
        $q=$p->prepare('SELECT * FROM menu_items WHERE id=? AND archived_at IS NULL FOR UPDATE');$q->execute([$id]);$menu=$q->fetch();if(!$menu)throw new RuntimeException('Menu item is unavailable.',409);
        $q=$p->prepare('SELECT * FROM shared_stock_products WHERE menu_item_id=? FOR UPDATE');$q->execute([$id]);$profile=$q->fetch();
        if($profile&&$profile['request_key']===$key){if(!hash_equals($profile['request_hash'],$hash)||(int)$profile['actor_id']!==(int)$user['id'])throw new RuntimeException('This request was used with different details.',409);if($owns)$p->commit();return;}
        if((string)($profile['revision']??0)!==($data['revision']??null)||(string)$menu['availability_revision']!==($data['menu_revision']??null))throw new RuntimeException('Setup changed. Reload and review before saving.',409);
        if(!$profile){if($action!=='setup')throw new RuntimeException('Set up shared stock first.',409);snc_shared_stock_enroll($p,$user,$id);$q->execute([$id]);$profile=$q->fetch();}
        $q=$p->prepare('SELECT * FROM inventory_ingredients WHERE id=? FOR UPDATE');$q->execute([$profile['ingredient_id']]);$stock=$q->fetch();
        $before=snc_inventory_parse($stock['current_stock']);$after=$before;
        if($action==='setup'&&(int)$profile['revision']!==0)throw new RuntimeException('Shared stock is already set up. Use Update Stock.',409);
        if(in_array($action,['setup','add','count'],true)){
            $amount=snc_inventory_parse($data['quantity']??null);
            if($action!=='add'&&(string)$stock['current_stock']!==($data['expected_stock']??null))throw new RuntimeException('Stock changed after this form opened. Reload and count again.',409);
            if($action==='add'&&$amount===0)throw new InvalidArgumentException('Enter an amount above zero.');
            $after=$action==='add'?$before+$amount:$amount;if($after>9999999999)throw new InvalidArgumentException('Stock exceeds the supported limit.');
            $note=$data['reason']??'';
            if($action!=='setup'&&!is_string($note))throw new InvalidArgumentException('Enter a valid stock change reason.');
            $reason=$action==='setup'?'Measured starting stock for shared-weight tracking':(trim($note)===''?'':snc_inventory_text($note,220,'a stock change reason'));
            $delta=$after-$before;$type=$action==='setup'?'opening':($action==='add'?'delivery':($delta<0?'correction_out':'correction_in'));
            $p->prepare('UPDATE inventory_ingredients SET current_stock=? WHERE id=?')->execute([snc_inventory_decimal($after),$stock['id']]);
            if($delta!==0||$action==='setup')$p->prepare('INSERT INTO inventory_movements(ingredient_id,ingredient_name,base_unit,movement_type,quantity_delta,balance_before,balance_after,reason,actor_id,actor_name,request_key,request_hash) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$stock['id'],$stock['name'],'g',$type,snc_inventory_decimal($delta),snc_inventory_decimal($before),snc_inventory_decimal($after),$reason,$user['id'],$user['full_name'],bin2hex(random_bytes(16)),$hash]);
            snc_audit_write($p,$user,'inventory',$action==='count'?'counted':$type,'ingredient',(int)$stock['id'],$stock['name'],['stock'=>snc_inventory_decimal($before),'unit'=>'g'],['stock'=>snc_inventory_decimal($after),'unit'=>'g','quantity_delta'=>snc_inventory_decimal($delta),'reason'=>$reason]);
        }
        if(in_array($action,['setup','portions'],true)){
            $sizes=array_keys(snc_menu_sizes($menu)?:[''=>0]);$portions=$data['portions']??null;
            if(!is_array($portions)||count($portions)!==count($sizes))throw new InvalidArgumentException('Enter the grams used for every size.');
            foreach($sizes as $size){$grams=snc_inventory_parse($portions[$size?:'Standard']??null);if($grams<=0)throw new InvalidArgumentException('Each portion must be above zero.');
                $q=$p->prepare('SELECT revision FROM menu_recipes WHERE menu_item_id=? AND serving_size=?');$q->execute([$id,$size]);$revision=(int)($q->fetchColumn()?:0);
                snc_recipe_save($p,$user,$id,$revision,[(int)$stock['id']],[snc_inventory_decimal($grams)],'recipe',$size);
            }
        }
        $p->prepare('UPDATE shared_stock_products SET revision=revision+1,request_key=?,request_hash=?,actor_id=? WHERE menu_item_id=?')->execute([$key,$hash,$user['id'],$id]);
        if($owns)$p->commit();
    }catch(Throwable $e){if($owns&&$p->inTransaction())$p->rollBack();throw $e;}
}

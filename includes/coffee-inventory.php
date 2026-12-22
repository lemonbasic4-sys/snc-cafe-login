<?php
declare(strict_types=1);
require_once __DIR__.'/recipe.php';

function snc_coffee_enabled(PDO $p,int $item): bool {
    $q=$p->prepare('SELECT 1 FROM coffee_inventory_products WHERE menu_item_id=?');$q->execute([$item]);return (bool)$q->fetchColumn();
}
function snc_coffee_recipe_save(PDO $p,array $user,int $item,mixed $revision,mixed $ids,mixed $quantities,string $size=''): void {
    if(($user['role']??'')!=='admin')throw new RuntimeException('Only the owner can set coffee recipes.',403);
    $owns=!$p->inTransaction();if($owns)$p->beginTransaction();
    try{
        $q=$p->prepare("SELECT id FROM users WHERE id=? AND role='admin' AND is_active=1 FOR UPDATE");$q->execute([$user['id']]);if(!$q->fetchColumn())throw new RuntimeException('An active owner account is required.',403);
        $q=$p->prepare('SELECT id FROM menu_items WHERE id=? AND archived_at IS NULL FOR UPDATE');$q->execute([$item]);if(!$q->fetchColumn()||!snc_coffee_enabled($p,$item))throw new RuntimeException('Choose a coffee from Inventory.',409);
        snc_recipe_save($p,$user,$item,$revision,$ids,$quantities,'recipe',$size);
        if($owns)$p->commit();
    }catch(Throwable $e){if($owns&&$p->inTransaction())$p->rollBack();throw $e;}
}
function snc_coffee_ledger(PDO $p,array $actor,array $stock,string $type,int $delta,string $reason,string $hash): void {
    $before=snc_inventory_parse($stock['current_stock']);$after=$before+$delta;
    if($after<0||$after>9999999999)throw new RuntimeException('Not enough '.$stock['name'].' in this coffee supply, or the stock limit would be exceeded.',409);
    $p->prepare('UPDATE inventory_ingredients SET current_stock=? WHERE id=?')->execute([snc_inventory_decimal($after),$stock['id']]);
    $p->prepare('INSERT INTO inventory_movements(ingredient_id,ingredient_name,base_unit,movement_type,quantity_delta,balance_before,balance_after,reason,actor_id,actor_name,request_key,request_hash) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$stock['id'],$stock['name'],$stock['base_unit'],$type,snc_inventory_decimal($delta),snc_inventory_decimal($before),snc_inventory_decimal($after),mb_substr($reason,0,240),$actor['id'],$actor['full_name'],bin2hex(random_bytes(16)),$hash]);
}
/** Owner, operation identity and product are locked before any stock changes. */
function snc_coffee_operation(PDO $p,array $user,int $id,string $key,string $hash,string $action): array {
    if(($user['role']??'')!=='admin')throw new RuntimeException('Only the owner can manage coffee supplies.',403);
    $q=$p->prepare("SELECT id,full_name FROM users WHERE id=? AND role='admin' AND is_active=1 FOR UPDATE");$q->execute([$user['id']]);$actor=$q->fetch();if(!$actor)throw new RuntimeException('An active owner account is required.',403);
    $q=$p->prepare('INSERT INTO coffee_inventory_operations(request_key,request_hash,actor_id,menu_item_id,action) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE request_key=VALUES(request_key)');$q->execute([$key,$hash,$actor['id'],$id,$action]);
    $q=$p->prepare('SELECT * FROM coffee_inventory_operations WHERE request_key=? FOR UPDATE');$q->execute([$key]);$op=$q->fetch();
    if(!hash_equals($op['request_hash'],$hash)||(int)$op['actor_id']!==(int)$actor['id'])throw new RuntimeException('This request was used with different details.',409);
    if(str_starts_with($op['action'],'done:'))return [$actor,null,true];
    $q=$p->prepare('SELECT * FROM menu_items WHERE id=? FOR UPDATE');$q->execute([$id]);$menu=$q->fetch();if(!$menu||$menu['archived_at']!==null)throw new RuntimeException('Choose an active menu item.',409);
    return [$actor,$menu,false];
}
function snc_coffee_private_balance(PDO $p,int $coffee,int $ingredient): array {
    $q=$p->prepare('SELECT i.* FROM inventory_ingredients i JOIN coffee_inventory_allocations a ON a.ingredient_id=i.id WHERE a.menu_item_id=? AND i.id=? FOR UPDATE');$q->execute([$coffee,$ingredient]);$stock=$q->fetch();
    if(!$stock)throw new InvalidArgumentException('Choose an ingredient belonging to this coffee.');return $stock;
}
function snc_coffee_refill(PDO $p,array $user,array $data): string {
    $id=filter_var($data['item_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$key=$data['request_key']??'';$input=$data['refill']??null;
    if(!$id||!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key)||!is_array($input)||count($input)>100)throw new InvalidArgumentException('Reopen Refill Ingredients and enter valid amounts.');
    $amounts=[];foreach($input as $ingredient=>$value){$ingredient=filter_var($ingredient,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$ingredient)throw new InvalidArgumentException('Choose valid coffee ingredients.');$amount=snc_inventory_parse($value===''?'0':$value);if($amount>0)$amounts[$ingredient]=snc_inventory_decimal($amount);}
    if(!$amounts)throw new InvalidArgumentException('Enter an amount for at least one ingredient.');ksort($amounts);
    $hash=hash('sha256',json_encode([$id,$amounts],JSON_THROW_ON_ERROR));$owns=!$p->inTransaction();if($owns)$p->beginTransaction();
    try{
        [$actor,$menu,$done]=snc_coffee_operation($p,$user,$id,$key,$hash,'refill');
        if(!$done){
            foreach($amounts as $ingredient=>$quantity){$stock=snc_coffee_private_balance($p,$id,$ingredient);if(!(int)$stock['is_active'])throw new RuntimeException('This coffee ingredient is inactive.',409);$amount=snc_inventory_parse($quantity);if($stock['base_unit']==='pcs'&&$amount%1000)throw new InvalidArgumentException('Pieces must be whole numbers.');snc_coffee_ledger($p,$actor,$stock,'delivery',$amount,'Refilled independent coffee supply: '.$menu['name'],$hash);}
            $p->prepare("UPDATE coffee_inventory_operations SET action='done:refill' WHERE request_key=?")->execute([$key]);
        }
        if($owns)$p->commit();return $done?'This refill was already recorded. No duplicate was added.':'Coffee ingredients refilled. Other inventories are unchanged.';
    }catch(Throwable $e){if($owns&&$p->inTransaction())$p->rollBack();throw $e;}
}
/** Counts set an observed balance and reject sales/refills since the form snapshot. */
function snc_coffee_stock_count(PDO $p,array $user,array $data): string {
    $id=filter_var($data['item_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$key=$data['request_key']??'';$input=$data['actual']??null;$expected=$data['expected']??null;
    if(!$id||!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key)||!is_array($input)||!is_array($expected)||count($input)>100)throw new InvalidArgumentException('Reopen Stock Count and enter valid balances.');
    $reasonInput=$data['reason']??'';
    if(array_key_exists('reason_choice',$data)){
        if(!in_array($data['reason_choice'],['','Used up','Spillage','Stock count','Other'],true))throw new InvalidArgumentException('Choose a valid stock change reason.');
        if($data['reason_choice']!==''&&$data['reason_choice']!=='Other')$reasonInput=$data['reason_choice'];
    }
    if(!is_string($reasonInput))throw new InvalidArgumentException('Enter a valid stock count reason.');
    $reason=trim($reasonInput)===''?'':snc_inventory_text($reasonInput,220,'a stock count reason');
    $counts=[];foreach($input as $ingredient=>$actual){$ingredient=filter_var($ingredient,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$ingredient)throw new InvalidArgumentException('Choose valid coffee ingredients.');if($actual==='')continue;$counts[$ingredient]=['actual'=>snc_inventory_parse($actual),'expected'=>snc_inventory_parse($expected[$ingredient]??null)];}
    if(!$counts)throw new InvalidArgumentException('Enter an actual remaining quantity for at least one ingredient, including zero if empty.');ksort($counts);
    $hash=hash('sha256',json_encode([$id,$counts,$reason],JSON_THROW_ON_ERROR));$owns=!$p->inTransaction();if($owns)$p->beginTransaction();
    try{
        [$actor,$menu,$done]=snc_coffee_operation($p,$user,$id,$key,$hash,'count');
        if(!$done){foreach($counts as $ingredient=>$count){
            $stock=snc_coffee_private_balance($p,$id,$ingredient);$before=snc_inventory_parse($stock['current_stock']);
            if($before!==$count['expected'])throw new RuntimeException('Stock changed after this form loaded. Reload Stock Count and check the physical balance again. No count was saved.',409);
            if($stock['base_unit']==='pcs'&&$count['actual']%1000)throw new InvalidArgumentException('Pieces must be whole numbers.');
            $delta=$count['actual']-$before;
            if($delta)snc_coffee_ledger($p,$actor,$stock,$delta>0?'correction_in':'correction_out',$delta,$reason!==''?'Stock count: '.$reason:'Stock count',$hash);
            snc_audit_write($p,$actor,'inventory','counted','ingredient',$ingredient,$stock['name'],['stock'=>snc_inventory_decimal($before),'unit'=>$stock['base_unit']],['stock'=>snc_inventory_decimal($count['actual']),'unit'=>$stock['base_unit'],'quantity_delta'=>snc_inventory_decimal($delta),'reason'=>$reason]);
        }$p->prepare("UPDATE coffee_inventory_operations SET action='done:count' WHERE request_key=?")->execute([$key]);}
        if($owns)$p->commit();return $done?'This stock count was already recorded.':'Stock count saved. Coffee availability now reflects the counted quantities.';
    }catch(Throwable $e){if($owns&&$p->inTransaction())$p->rollBack();throw $e;}
}
function snc_coffee_mutate(PDO $p,array $user,array $data): string {
    $action=$data['action']??'';$id=filter_var($data['item_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$key=$data['request_key']??'';
    if(!$id||!in_array($action,['enroll','ingredient','adjust','availability'],true)||!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key))throw new InvalidArgumentException('Reopen the coffee form. Transfers from Ingredients are no longer supported.');
    $identity=$data;unset($identity['request_key'],$identity['csrf_token']);ksort($identity);$hash=hash('sha256',json_encode($identity,JSON_THROW_ON_ERROR));$owns=!$p->inTransaction();if($owns)$p->beginTransaction();
    try{
        [$actor,$menu,$done]=snc_coffee_operation($p,$user,$id,$key,$hash,$action);
        if($done){if($owns)$p->commit();return 'This coffee change was already recorded. No duplicate was added.';}
        if($action==='enroll'){
            $q=$p->prepare('SELECT 1 FROM shared_stock_products WHERE menu_item_id=?');$q->execute([$id]);if($q->fetchColumn())throw new RuntimeException('This item uses shared stock by weight. Manage it in Product Stock.',409);
            if(snc_coffee_enabled($p,$id))throw new RuntimeException('This coffee is already configured.',409);
            $p->prepare('INSERT INTO coffee_inventory_products(menu_item_id,created_by) VALUES(?,?)')->execute([$id,$actor['id']]);
            $sizes=[''];if(isset($menu['medium_price'],$menu['large_price']))$sizes=array_merge($sizes,['Small','Medium','Large']);
            $copies=[];
            foreach($sizes as $size){
                $q=$p->prepare('SELECT stock_tracking FROM menu_recipes WHERE menu_item_id=? AND serving_size=? FOR UPDATE');$q->execute([$id,$size]);$old=$q->fetch();
                $q=$p->prepare('SELECT i.id,i.name,i.base_unit AS unit,i.is_active,l.quantity FROM menu_recipe_ingredients l JOIN inventory_ingredients i ON i.id=l.ingredient_id WHERE l.menu_item_id=? AND l.serving_size=?');$q->execute([$id,$size]);$previous=$q->fetchAll();
                if($size!==''&&!$old)continue; // Preserve inheritance from the default recipe.
                $p->prepare("INSERT INTO menu_recipes(menu_item_id,serving_size,stock_tracking,revision,updated_by,updated_at) VALUES(?,?,'recipe',1,?,NOW()) ON DUPLICATE KEY UPDATE stock_tracking='recipe',revision=revision+1,updated_by=VALUES(updated_by),updated_at=NOW()")->execute([$id,$size,$actor['id']]);
                $p->prepare('DELETE FROM menu_recipe_ingredients WHERE menu_item_id=? AND serving_size=?')->execute([$id,$size]);
                foreach($previous as $part){
                    if(!isset($copies[$part['id']])){
                        $stored=mb_substr($menu['name'],0,40).' · '.mb_substr($part['name'],0,50).' [C'.$id.'-'.bin2hex(random_bytes(3)).']';
                        $p->prepare('INSERT INTO inventory_ingredients(name,base_unit,current_stock,is_active) VALUES(?,?,0,?)')->execute([$stored,$part['unit'],$part['is_active']]);$private=(int)$p->lastInsertId();
                        $p->prepare('INSERT INTO coffee_inventory_allocations(menu_item_id,source_ingredient_id,ingredient_id,ingredient_name) VALUES(?,NULL,?,?)')->execute([$id,$private,$part['name']]);$copies[$part['id']]=$private;
                        snc_audit_write($p,$actor,'inventory','created','ingredient',$private,$stored,null,['name'=>$stored,'base_unit'=>$part['unit'],'is_active'=>(int)$part['is_active']]);
                    }
                    $p->prepare('INSERT INTO menu_recipe_ingredients(menu_item_id,serving_size,ingredient_id,quantity) VALUES(?,?,?,?)')->execute([$id,$size,$copies[$part['id']],$part['quantity']]);
                }
                snc_audit_write($p,$actor,'recipe',$previous?'saved':'cleared','recipe',$id,$menu['name'].($size?' ('.$size.')':''),$old?['stock_tracking'=>$old['stock_tracking'],'ingredients'=>$previous]:null,['stock_tracking'=>'recipe','ingredients'=>array_map(fn($part)=>['ingredient_id'=>$copies[$part['id']],'name'=>$part['name'],'quantity'=>$part['quantity'],'unit'=>$part['unit']],$previous)]);
            }
            $message='Coffee added. Review its recipe, then enter starting stock. Existing ingredient quantities were not moved.';
        }else{
            if(!snc_coffee_enabled($p,$id))throw new RuntimeException('Set up this coffee first.',409);
            if($action==='availability'){
                if(!in_array($data['available']??null,['0','1'],true)||(string)$menu['availability_revision']!==($data['revision']??null))throw new RuntimeException('Selling status changed. Refresh before updating it.',409);
                $available=(int)$data['available'];$status=$available?'available':'temporarily_unavailable';
                $p->prepare('UPDATE menu_items SET is_available=?,availability_status=?,availability_revision=availability_revision+1 WHERE id=?')->execute([$available,$status,$id]);
                snc_audit_write($p,$actor,'menu','availability_changed','menu_item',$id,$menu['name'],['is_available'=>(int)$menu['is_available'],'availability_status'=>$menu['availability_status']],['is_available'=>$available,'availability_status'=>$status]);$message=$available?'Coffee made available. Ingredient stock must still cover each sale.':'Coffee made unavailable. Stock quantities were not changed.';
            }elseif($action==='ingredient'){
                $name=snc_inventory_text($data['name']??null,120,'an ingredient name');$unit=$data['base_unit']??'';if(!in_array($unit,['g','ml','pcs'],true))throw new InvalidArgumentException('Choose grams, milliliters, or pieces.');
                $q=$p->prepare('SELECT 1 FROM coffee_inventory_allocations WHERE menu_item_id=? AND ingredient_name=?');$q->execute([$id,$name]);if($q->fetchColumn())throw new InvalidArgumentException('This coffee already has that ingredient. Select it in the recipe.');
                $stored=mb_substr($menu['name'],0,40).' · '.mb_substr($name,0,50).' [C'.$id.'-'.bin2hex(random_bytes(3)).']';
                $p->prepare('INSERT INTO inventory_ingredients(name,base_unit,current_stock) VALUES(?,?,0)')->execute([$stored,$unit]);$ingredient=(int)$p->lastInsertId();
                $p->prepare('INSERT INTO coffee_inventory_allocations(menu_item_id,source_ingredient_id,ingredient_id,ingredient_name) VALUES(?,NULL,?,?)')->execute([$id,$ingredient,$name]);
                snc_audit_write($p,$actor,'inventory','created','ingredient',$ingredient,$stored,null,['name'=>$stored,'base_unit'=>$unit,'is_active'=>1]);$message='Ingredient created only for this coffee. Refill it here when needed.';
            }else{
                $ingredient=filter_var($data['ingredient_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$ingredient)throw new InvalidArgumentException('Choose a coffee ingredient.');$stock=snc_coffee_private_balance($p,$id,$ingredient);
                $quantity=snc_inventory_parse($data['quantity']??null);if($quantity<=0||($stock['base_unit']==='pcs'&&$quantity%1000))throw new InvalidArgumentException('Enter a positive amount; pieces must be whole numbers.');
                $note=$data['reason']??'';if(!is_string($note))throw new InvalidArgumentException('Enter a valid reason.');$reason=trim($note)===''?'':snc_inventory_text($note,240,'a reason');$type=$data['movement_type']??'';if(!in_array($type,['waste','correction_out','correction_in'],true))throw new InvalidArgumentException('Choose waste or a stock correction.');
                snc_coffee_ledger($p,$actor,$stock,$type,$type==='correction_in'?$quantity:-$quantity,$reason,$hash);$message='Coffee stock adjustment recorded.';
            }
        }
        $p->prepare('UPDATE coffee_inventory_operations SET action=? WHERE request_key=?')->execute(['done:'.$action,$key]);if($owns)$p->commit();return $message;
    }catch(Throwable $e){if($owns&&$p->inTransaction())$p->rollBack();throw $e;}
}

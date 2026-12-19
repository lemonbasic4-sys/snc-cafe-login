<?php
declare(strict_types=1);
require_once __DIR__.'/discounts.php';

function snc_held_actor(array $user): void {
    if (($user['role']??'') !== 'cashier') throw new RuntimeException('Only cashiers can manage held carts.',403);
}
function snc_held_reference(array $data): ?array {
    if (!isset($data['held_cart'])) return null;
    $ref=$data['held_cart'];
    if (!is_array($ref)) throw new InvalidArgumentException('Choose a valid held cart.');
    $id=filter_var($ref['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $revision=filter_var($ref['revision']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if (!$id||!$revision) throw new InvalidArgumentException('Reopen the held cart.');
    return ['id'=>$id,'revision'=>$revision];
}
function snc_held_lock(PDO $p,array $user,array $ref): array {
    snc_held_actor($user);
    $q=$p->prepare('SELECT * FROM held_carts WHERE id=? FOR UPDATE');$q->execute([$ref['id']]);$r=$q->fetch();
    if (!$r||(int)$r['cashier_id']!==(int)$user['id']) throw new RuntimeException('Held cart not found.',404);
    if ($r['status']!=='held'||(int)$r['revision']!==$ref['revision']) throw new RuntimeException('This held cart changed, was removed, or was already paid. Reopen Held Orders.',409);
    return $r;
}
function snc_held_save(PDO $p,array $user,array $data): array {
    snc_held_actor($user);
    $key=$data['request_key']??null;
    if (!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key)) throw new InvalidArgumentException('Reopen Hold Order.');
    $quantities=snc_discount_quantities($data);$notes=snc_item_notes($data['items']);[$type,$note]=snc_discount_context($data);
    $discount=$data['discount']??['kind'=>'none'];
    if (!is_array($discount)||!in_array($discount['kind']??'', ['none','preset'],true)||isset($discount['request_id'])) throw new InvalidArgumentException('Use the discount approval hold for custom discount requests.');
    $ref=snc_held_reference($data);$method=$data['payment_method']??'cash';
    if(!in_array($method,['cash','card','gcash'],true))throw new InvalidArgumentException('Choose a payment method.');
    ksort($discount);$hash=hash('sha256',json_encode([$quantities,$notes,$type,$note,$discount,$method,$ref],JSON_THROW_ON_ERROR));
    if($p->inTransaction())throw new LogicException('Holding must own its transaction.');
    $p->beginTransaction();
    try {
        snc_discount_actor($p,$user,'cashier');
        $p->prepare('INSERT INTO held_cart_saves(request_key,request_hash,cashier_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE request_key=VALUES(request_key)')->execute([$key,$hash,$user['id']]);
        $q=$p->prepare('SELECT * FROM held_cart_saves WHERE request_key=? FOR UPDATE');$q->execute([$key]);$save=$q->fetch();
        if((int)$save['cashier_id']!==(int)$user['id']||!hash_equals($save['request_hash'],$hash))throw new RuntimeException('This hold request was already used with different details.',409);
        if($save['held_cart_id']){$p->commit();return ['ok'=>true,'id'=>(int)$save['held_cart_id'],'revision'=>(int)$save['revision']];}
        if($ref)snc_held_lock($p,$user,$ref);
        // A hold may contain a newly sold-out item; availability is enforced at payment.
        $cart=['items'=>[],'subtotal'=>0];
        foreach($quantities as $lineKey=>$qty){
            $itemId=(int)$lineKey;
            $q=$p->prepare('SELECT name,price,medium_price,large_price FROM menu_items WHERE archived_at IS NULL AND id=? FOR UPDATE');$q->execute([$itemId]);$menu=$q->fetch();
            if(!$menu)throw new InvalidArgumentException('An item was removed from the menu. Remove it from the cart before holding.');
            $menu=snc_sized_menu($menu,$lineKey);
            $price=snc_discount_cents($menu['price']);$cart['subtotal']+=$price*$qty;
            if($cart['subtotal']>9999999999)throw new InvalidArgumentException('Cart exceeds the supported total.');
            $cart['items'][]=['id'=>$itemId,'name'=>$menu['name'],'qty'=>$qty,'price'=>$price]+snc_size_field($menu)+(isset($notes[$lineKey])?['notes'=>$notes[$lineKey]]:[]);
        }
        $choice=snc_discount_choice($p,$discount,true);
        $record=['items'=>$cart['items'],'subtotal'=>snc_discount_money($cart['subtotal']),'order_type'=>$type,'table_or_note'=>$note,'payment_method'=>$method,'discount'=>$discount,'discount_name'=>$choice['name']??null];
        $json=json_encode($record,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        if($ref){$id=$ref['id'];$revision=$ref['revision']+1;$p->prepare('UPDATE held_carts SET cart_json=?,revision=? WHERE id=?')->execute([$json,$revision,$id]);}
        else{$p->prepare('INSERT INTO held_carts(cashier_id,request_key,request_hash,cart_json) VALUES(?,?,?,?)')->execute([$user['id'],$key,$hash,$json]);$id=(int)$p->lastInsertId();$revision=1;}
        $p->prepare('UPDATE held_cart_saves SET held_cart_id=?,revision=? WHERE request_key=?')->execute([$id,$revision,$key]);
        $p->commit();return ['ok'=>true,'id'=>$id,'revision'=>$revision];
    }catch(Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
}
function snc_held_list(PDO $p,array $user,int $page=1): array {
    snc_held_actor($user);$q=$p->prepare("SELECT COUNT(*) FROM held_carts WHERE cashier_id=? AND status='held'");$q->execute([$user['id']]);$total=(int)$q->fetchColumn();$pages=max(1,(int)ceil($total/20));$page=max(1,min($page,$pages));$offset=($page-1)*20;
    $q=$p->prepare("SELECT id,revision,cart_json,created_at,updated_at FROM held_carts WHERE cashier_id=? AND status='held' ORDER BY id DESC LIMIT 20 OFFSET $offset");$q->execute([$user['id']]);$carts=[];
    foreach($q->fetchAll() as $r){$cart=json_decode($r['cart_json'],true,512,JSON_THROW_ON_ERROR);unset($r['cart_json']);$carts[]=array_merge($cart,$r);}
    return ['ok'=>true,'carts'=>$carts,'total'=>$total,'page'=>$page,'pages'=>$pages];
}
function snc_held_resume(PDO $p,array $user,int $id): array {
    snc_held_actor($user);$q=$p->prepare('SELECT * FROM held_carts WHERE id=? AND cashier_id=?');$q->execute([$id,$user['id']]);$r=$q->fetch();
    if(!$r)throw new RuntimeException('Held cart not found.',404);
    if($r['status']!=='held')throw new RuntimeException('This cart was already paid or removed.',409);
    $cart=json_decode($r['cart_json'],true,512,JSON_THROW_ON_ERROR);$issues=[];
    $ids=array_unique(array_column($cart['items'],'id'));
    $marks=implode(',',array_fill(0,count($ids),'?'));
    $q=$p->prepare("SELECT id,name,price,medium_price,large_price,small_status,medium_status,large_status,is_available FROM menu_items WHERE archived_at IS NULL AND id IN ($marks)");
    $q->execute(array_values($ids));
    $available=array_column(snc_menu_stock($p,$q->fetchAll()),null,'id');
    foreach($cart['items'] as &$item){
        $menu=$available[$item['id']]??null;
        if ($menu && (bool)snc_menu_sizes($menu) !== isset($item['size'])) {
            $issues[]=$item['name'].' size options changed. Remove it and add it again.';
            continue;
        } elseif ($menu) {
            $menu=snc_sized_menu($menu,snc_line_key((int)$item['id'],$item));
        }
        if(!$menu||!(int)$menu['is_available']||(isset($item['size']) && $menu['size_status'][$item['size']]!=='available'))$issues[]=$item['name'].' is sold out or unavailable. Remove it before charging.';
        if($menu){$price=snc_discount_cents($menu['price']);if($price!==$item['price'])$issues[]=$menu['name'].' price changed. Review the total.';$item['name']=$menu['name'];$item['price']=$price;}
    }unset($item);
    try{snc_discount_choice($p,$cart['discount']);}catch(RuntimeException|InvalidArgumentException $e){$cart['discount']=['kind'=>'none'];$issues[]='Saved discount changed or is unavailable. Apply a current discount.';}
    return ['ok'=>true,'cart'=>array_merge($cart,['id'=>(int)$r['id'],'revision'=>(int)$r['revision'],'issues'=>$issues])];
}
function snc_held_dismiss(PDO $p,array $user,array $ref): array {
    snc_held_actor($user);$p->beginTransaction();try{snc_held_lock($p,$user,$ref);$p->prepare("UPDATE held_carts SET status='dismissed',revision=revision+1 WHERE id=?")->execute([$ref['id']]);$p->commit();return ['ok'=>true];}catch(Throwable $e){$p->rollBack();throw $e;}
}

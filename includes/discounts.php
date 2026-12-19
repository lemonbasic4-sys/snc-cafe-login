<?php
declare(strict_types=1);
require_once __DIR__.'/item-notes.php';
require_once __DIR__.'/audit.php';require_once __DIR__.'/array-utils.php';
function snc_discount_cents(mixed $value): int {
 if(is_int($value)||is_float($value))$value=(string)$value;
 if(!is_string($value)||!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D',$value))throw new InvalidArgumentException('Enter a positive amount with up to two decimal places.');
 $parts=explode('.',$value);return (int)$parts[0]*100+(int)str_pad($parts[1]??'',2,'0');
}
function snc_discount_money(int $cents): string {return intdiv($cents,100).'.'.str_pad((string)($cents%100),2,'0',STR_PAD_LEFT);}
function snc_discount_amount(int $subtotal,string $type,mixed $value): int {
 $units=snc_discount_cents($value);if($units<=0||!in_array($type,['fixed','percent'],true)||($type==='percent'&&$units>10000))throw new InvalidArgumentException('Choose a fixed amount above zero, or a percentage above zero and up to 100.');
 return min($subtotal,$type==='fixed'?$units:intdiv($subtotal*$units+5000,10000));
}
function snc_discount_reason(mixed $value,bool $required): string {
 if(!is_string($value)||mb_strlen(trim($value))>240||preg_match('/[\x00-\x1f\x7f]/u',$value)||($required&&mb_strlen(trim($value))<3))throw new InvalidArgumentException('Enter a reason between 3 and 240 characters when required.');return trim($value);
}
function snc_discount_actor(PDO $p,array $user,string $role): array {
 $q=$p->prepare('SELECT id,full_name,role,is_active FROM users WHERE id=? FOR UPDATE');$q->execute([$user['id']??0]);$actor=$q->fetch();if(($user['role']??'')!==$role||!$actor||$actor['role']!==$role||!(int)$actor['is_active'])throw new RuntimeException('Your role cannot perform this discount action.',403);return $actor;
}
function snc_discount_preset_save(PDO $p,array $user,array $data): array {
 if(($user['role']??'')!=='admin')throw new RuntimeException('Only the owner can manage discounts.',403);
 $name=$data['name']??null;$type=$data['discount_type']??'';if(!is_string($name)||mb_strlen(trim($name))<2||mb_strlen(trim($name))>80||preg_match('/[\x00-\x1f\x7f]/u',$name))throw new InvalidArgumentException('Enter a discount name between 2 and 80 characters.');
 $amount=snc_discount_cents($data['discount_value']??null);snc_discount_amount(10000,$type,$data['discount_value']);
 $id=filter_var($data['id']??'0',FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);$revision=filter_var($data['revision']??'0',FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($id===false||$revision===false)throw new InvalidArgumentException('Reopen this discount.');
 if(!in_array($data['is_active']??null,['0','1',0,1],true))throw new InvalidArgumentException('Choose valid availability.');
 $values=['name'=>trim($name),'discount_type'=>$type,'discount_value'=>snc_discount_money($amount),'requires_approval'=>0,'reason_required'=>0,'is_active'=>(int)$data['is_active']];
 $owns=!$p->inTransaction();if($owns)$p->beginTransaction();try{
  $actor=snc_discount_actor($p,$user,'admin');$before=null;
  if($id){$q=$p->prepare('SELECT * FROM discount_presets WHERE id=? FOR UPDATE');$q->execute([$id]);$old=$q->fetch();if(!$old)throw new RuntimeException('Discount not found.',404);if((int)$old['revision']!==$revision)throw new RuntimeException('This discount changed. Refresh before saving.',409);$before=array_intersect_key($old,$values);$changed=false;foreach($values as $key=>$v)if((string)$v!==(string)$before[$key])$changed=true;
   if($changed){$p->prepare('UPDATE discount_presets SET name=?,discount_type=?,discount_value=?,requires_approval=?,reason_required=?,is_active=?,revision=revision+1 WHERE id=?')->execute([...array_values($values),$id]);snc_audit_write($p,$actor,'discount','preset_updated','discount_preset',$id,$values['name'],$before,$values);}
  }else{$p->prepare('INSERT INTO discount_presets(name,discount_type,discount_value,requires_approval,reason_required,is_active) VALUES(?,?,?,?,?,?)')->execute(array_values($values));$id=(int)$p->lastInsertId();snc_audit_write($p,$actor,'discount','preset_created','discount_preset',$id,$values['name'],null,$values);}
  if($owns)$p->commit();return ['ok'=>true,'message'=>'Discount saved.'];
 }catch(Throwable $e){if($owns&&$p->inTransaction())$p->rollBack();throw $e;}
}
function snc_discount_choice(PDO $p,array $data,bool $lock=false): ?array {
 $kind=$data['kind']??'none';if($kind==='none')return null;
 if($kind==='custom'){$type=$data['discount_type']??'';snc_discount_amount(10000,$type,$data['discount_value']??null);return ['id'=>null,'revision'=>null,'name'=>'Custom Discount','discount_type'=>$type,'discount_value'=>snc_discount_money(snc_discount_cents($data['discount_value'])),'requires_approval'=>1,'reason_required'=>1,'reason'=>snc_discount_reason($data['reason']??'',true)];}
 if($kind!=='preset')throw new InvalidArgumentException('Choose a valid discount.');$id=filter_var($data['preset_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)throw new InvalidArgumentException('Choose a discount preset.');
 $q=$p->prepare('SELECT * FROM discount_presets WHERE id=?'.($lock?' FOR UPDATE':''));$q->execute([$id]);$choice=$q->fetch();if(!$choice||!(int)$choice['is_active'])throw new RuntimeException('This discount is unavailable. Choose another discount.',409);
 if(isset($data['preset_revision'])&&(string)$data['preset_revision']!==(string)$choice['revision'])throw new RuntimeException('This discount changed. Reload the page and review its current value.',409);
 $choice['requires_approval']=0;$choice['reason_required']=0;$choice['reason']='';return $choice;
}
function snc_discount_quantities(array $data): array {
 $input=$data['items']??null;if(!is_array($input)||!snc_is_list($input)||!count($input)||count($input)>100)throw new InvalidArgumentException('Add items before requesting a discount.');$quantities=[];
 foreach($input as $item){if(!is_array($item))throw new InvalidArgumentException('Choose valid items.');$id=filter_var($item['menu_item_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$qty=filter_var($item['quantity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>99]]);if($id)$id=snc_line_key($id,$item);if(!$id||!$qty||($quantities[$id]??0)+$qty>99)throw new InvalidArgumentException('Choose valid item quantities.');$quantities[$id]=($quantities[$id]??0)+$qty;}ksort($quantities);return $quantities;
}
function snc_discount_cart(PDO $p,array $data): array {
 $quantities=snc_discount_quantities($data);$notes=snc_item_notes($data['items']);$items=[];$subtotal=0;
 foreach($quantities as $lineKey=>$qty){$id=(int)$lineKey;$q=$p->prepare('SELECT id,name,price,medium_price,large_price,small_status,medium_status,large_status,is_available FROM menu_items WHERE id=? FOR UPDATE');$q->execute([$id]);$item=$q->fetch();if(!$item||!(int)$item['is_available'])throw new RuntimeException('An item is unavailable. Review the cart.',409);$item=snc_sized_menu($item,$lineKey);if(isset($item['size']) && snc_size_status($item,$item['size'])!=='available')throw new RuntimeException('Size unavailable. Review the cart.',409);$price=snc_discount_cents($item['price']);$subtotal+=$price*$qty;if($subtotal>9999999999)throw new InvalidArgumentException('Cart exceeds the supported total.');$items[]=['id'=>(int)$id,'name'=>$item['name'],'qty'=>$qty,'price'=>$price]+snc_size_field($item)+(isset($notes[$lineKey])?['notes'=>$notes[$lineKey]]:[]);}
 return ['items'=>$items,'subtotal'=>$subtotal];
}
function snc_discount_context(array $data): array {
 $type=$data['order_type']??'dine_in';$note=$data['table_or_note']??'';if(!in_array($type,['dine_in','takeout'],true)||!is_string($note)||mb_strlen(trim($note))>80||preg_match('/[\x00-\x1f\x7f]/u',$note))throw new InvalidArgumentException('Choose a valid order type and customer.');return [$type,trim($note)];
}
function snc_discount_hash(array $items,string $type,string $note): string {return hash('sha256',json_encode([$items,$type,$note],JSON_THROW_ON_ERROR));}
function snc_discount_notify(PDO $p,int $id): void {
 $q=$p->prepare('SELECT * FROM discount_requests WHERE id=?');$q->execute([$id]);$r=$q->fetch();if($r['status']==='pending'){$recipients=$p->query("SELECT id FROM users WHERE role='admin' AND is_active=1")->fetchAll(PDO::FETCH_COLUMN);$role='admin';$title='Discount approval requested';$message=$r['requester_name'].' requested '.$r['discount_name'].' on a '.snc_discount_money(snc_discount_cents($r['subtotal'])).' PHP cart. Reason: '.$r['reason'];}else{$recipients=$r['requester_id']?[$r['requester_id']]:[];$role='cashier';$title='Discount request '.$r['status'];$message=$r['discount_name'].' · '.$r['reviewer_name'].' '.$r['status'].' your request. '.$r['decision_reason'];}
 $q=$p->prepare('INSERT INTO in_app_notifications(recipient_id,recipient_role,discount_request_id,event_type,title,message) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id');foreach($recipients as $recipient)$q->execute([$recipient,$role,$id,$r['status']==='pending'?'discount_requested':'discount_'.$r['status'],$title,mb_substr($message,0,500)]);
}
function snc_discount_request(PDO $p,array $user,array $data): array {
 $key=$data['request_key']??null;if(!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key))throw new InvalidArgumentException('Reopen the discount form.');
 if(!is_array($data['discount']??null))throw new InvalidArgumentException('Choose a valid discount.');
 $owns=!$p->inTransaction();if($owns)$p->beginTransaction();try{
  $actor=snc_discount_actor($p,$user,'cashier');$quantities=snc_discount_quantities($data);$notes=snc_item_notes($data['items']);[$type,$note]=snc_discount_context($data);
  // Recover an earlier hold even if menu prices changed after its response was lost.
  $q=$p->prepare('SELECT * FROM discount_requests WHERE request_key=? FOR UPDATE');$q->execute([$key]);$old=$q->fetch();
  if($old){
   $saved=[];$savedNotes=[];foreach(json_decode($old['items_json'],true,512,JSON_THROW_ON_ERROR) as $item){$lineKey=snc_line_key((int)$item['id'],$item);$saved[$lineKey]=(int)$item['qty'];if(isset($item['notes']) && $item['notes'] !== '')$savedNotes[$lineKey]=$item['notes'];}ksort($saved);ksort($savedNotes);
   $choice=$data['discount'];$kind=$choice['kind']??'';$sameChoice=false;
   if($old['preset_id'])$sameChoice=$kind==='preset'&&(string)($choice['preset_id']??'')===(string)$old['preset_id']&&(!isset($choice['preset_revision'])||(string)$choice['preset_revision']===(string)$old['preset_revision']);
   elseif($kind==='custom')$sameChoice=($choice['discount_type']??'')===$old['discount_type']&&snc_discount_money(snc_discount_cents($choice['discount_value']??null))===$old['discount_value'];
   if((int)$old['requester_id']!==(int)$actor['id']||$saved!==$quantities||$savedNotes!==$notes||$old['order_type']!==$type||$old['table_or_note']!==$note||!$sameChoice||snc_discount_reason($choice['reason']??'',true)!==$old['reason'])throw new RuntimeException('This request was already used with different details.',409);
   if($owns)$p->commit();return ['ok'=>true,'request_id'=>(int)$old['id'],'status'=>$old['status'],'held_status'=>$old['held_status'],'message'=>'Existing held order recovered.'];
  }
  require_once __DIR__.'/held-carts.php';$heldRef=snc_held_reference($data);if($heldRef)snc_held_lock($p,$user,$heldRef);
  $cart=snc_discount_cart($p,$data);$choice=snc_discount_choice($p,$data['discount'],true);if(!$choice||!(int)$choice['requires_approval'])throw new InvalidArgumentException('This discount does not need an approval request.');
  $hash=snc_discount_hash($cart['items'],$type,$note);$amount=snc_discount_amount($cart['subtotal'],$choice['discount_type'],$choice['discount_value']);
  $p->prepare('INSERT INTO discount_requests(requester_id,requester_name,preset_id,preset_revision,discount_name,discount_type,discount_value,reason,items_json,cart_hash,order_type,table_or_note,subtotal,discount_amount,request_key) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$actor['id'],$actor['full_name'],$choice['id'],$choice['revision'],$choice['name'],$choice['discount_type'],$choice['discount_value'],$choice['reason'],json_encode($cart['items'],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$hash,$type,$note,snc_discount_money($cart['subtotal']),snc_discount_money($amount),$key]);
  $id=(int)$p->lastInsertId();if($heldRef)$p->prepare("UPDATE held_carts SET status='converted',revision=revision+1 WHERE id=?")->execute([$heldRef['id']]);snc_audit_write($p,$actor,'discount','requested','discount_request',$id,$choice['name'],null,['reason'=>$choice['reason'],'discount_amount'=>snc_discount_money($amount),'request_status'=>'pending']);snc_discount_notify($p,$id);
  if($owns)$p->commit();return ['ok'=>true,'request_id'=>$id,'status'=>'pending','held_status'=>'held','message'=>'Order held and discount requested. You can serve the next customer.'];
 }catch(Throwable $e){if($owns&&$p->inTransaction())$p->rollBack();throw $e;}
}
function snc_discount_review(PDO $p,array $user,array $data): array {
 $id=filter_var($data['request_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$decision=$data['decision']??'';if(!$id||!in_array($decision,['approved','rejected'],true))throw new InvalidArgumentException('Choose a valid discount request.');$reason=$decision==='rejected'?snc_discount_reason($data['reason']??'',true):'Approved for this cart only.';
 $owns=!$p->inTransaction();if($owns)$p->beginTransaction();try{$actor=snc_discount_actor($p,$user,'admin');$q=$p->prepare('SELECT * FROM discount_requests WHERE id=? FOR UPDATE');$q->execute([$id]);$r=$q->fetch();if(!$r)throw new RuntimeException('Request not found.',404);
  if($r['status']!=='pending'){if($r['status']!==$decision||(int)$r['reviewer_id']!==(int)$actor['id']||$r['decision_reason']!==$reason)throw new RuntimeException('This request was already reviewed. Refresh its decision.',409);}
  else{$p->prepare('UPDATE discount_requests SET status=?,reviewer_id=?,reviewer_name=?,decision_reason=?,reviewed_at=NOW() WHERE id=?')->execute([$decision,$actor['id'],$actor['full_name'],$reason,$id]);snc_audit_write($p,$actor,'discount',$decision,'discount_request',$id,$r['discount_name'],['request_status'=>'pending'],['request_status'=>$decision,'reason'=>$reason]);snc_discount_notify($p,$id);}
  if($owns)$p->commit();return ['ok'=>true,'message'=>'Discount request '.$decision.'.'];
 }catch(Throwable $e){if($owns&&$p->inTransaction())$p->rollBack();throw $e;}
}
function snc_discount_checkout(PDO $p,array $user,array $data,array $menu,int $subtotal,string $type,string $note): ?array {
 $choice=snc_discount_choice($p,$data,true);if(!$choice)return null;$amount=snc_discount_amount($subtotal,$choice['discount_type'],$choice['discount_value']);$approvedBy=null;$requestId=null;
 if((int)$choice['requires_approval']||isset($data['request_id'])){
  $requestId=filter_var($data['request_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$requestId)throw new RuntimeException('This discount needs owner approval before payment.',409);
  $q=$p->prepare('SELECT * FROM discount_requests WHERE id=? FOR UPDATE');$q->execute([$requestId]);$r=$q->fetch();
  $items=array_map(static fn($item)=>['id'=>(int)$item['id'],'name'=>$item['name'],'qty'=>$item['qty'],'price'=>$item['price']]+snc_size_field($item)+(isset($item['notes']) && $item['notes'] !== ''?['notes'=>$item['notes']]:[]),$menu);
  if(!$r||(int)$r['requester_id']!==(int)$user['id']||((int)$choice['requires_approval']&&$r['status']!=='approved')||$r['status']==='cancelled'||$r['held_status']!=='held'||$r['used_order_id']||$r['cart_hash']!==snc_discount_hash($items,$type,$note)||($r['preset_id']??null)!=($choice['id']??null)||($r['preset_revision']??null)!=($choice['revision']??null)||$r['discount_type']!==$choice['discount_type']||$r['discount_value']!==$choice['discount_value']||((int)$choice['requires_approval']&&$r['reason']!==$choice['reason']))throw new RuntimeException('Discount approval is missing, used, or does not match this cart. Request approval again.',409);
  $approvedBy=(int)$choice['requires_approval']?$r['reviewer_name']:null;
 }
 return ['name'=>$choice['name'],'type'=>$choice['discount_type'],'value'=>$choice['discount_value'],'amount'=>snc_discount_money($amount),'reason'=>$choice['reason'],'approved_by'=>$approvedBy,'request_id'=>$requestId];
}

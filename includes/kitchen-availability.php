<?php
declare(strict_types=1);
require_once __DIR__.'/audit.php';
function snc_availability_actor(PDO $p,array $user): void {
    if(($user['role']??'')!=='kitchen')throw new RuntimeException('Only kitchen staff can use these availability controls.',403);
    $q=$p->prepare("SELECT id FROM users WHERE id=? AND role='kitchen' AND is_active=1");$q->execute([$user['id']]);
    if(!$q->fetch())throw new RuntimeException('Your kitchen account is unavailable. Sign in again.',403);
}
function snc_availability_public(array $row): array {
    $row['id']=(int)$row['id'];$row['availability_revision']=(int)$row['availability_revision'];$row['is_available']=(int)$row['is_available'];
    $row['availability_status']=$row['is_available']?'available':($row['availability_status']==='temporarily_unavailable'?'temporarily_unavailable':'sold_out');return $row;
}
function snc_availability_list(PDO $p,array $user): array {
    snc_availability_actor($p,$user);
    return ['ok'=>true,'items'=>array_map('snc_availability_public',$p->query('SELECT id,name,category,is_available,availability_status,availability_revision FROM menu_items ORDER BY category,name,id')->fetchAll())];
}
function snc_availability_save(PDO $p,array $user,array $data): array {
    snc_availability_actor($p,$user);
    $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $revision=filter_var($data['expected_revision']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $status=$data['status']??null;
    if(!$id||!$revision||!in_array($status,['available','sold_out','temporarily_unavailable'],true))throw new InvalidArgumentException('Choose a valid product and availability.');
    if($p->inTransaction())throw new LogicException('Availability must own its transaction.');$p->beginTransaction();
    try{
        $q=$p->prepare('SELECT id,name,category,is_available,availability_status,availability_revision FROM menu_items WHERE id=? FOR UPDATE');$q->execute([$id]);$row=$q->fetch();
        if(!$row)throw new RuntimeException('Product no longer exists. Refresh the list.',404);
        $row=snc_availability_public($row);
        if($row['availability_status']!==$status){
            if($row['availability_revision']!==$revision)throw new RuntimeException('Availability changed on another screen. Refresh before saving.',409);
            $available=$status==='available'?1:0;
            $p->prepare('UPDATE menu_items SET is_available=?,availability_status=?,availability_revision=availability_revision+1 WHERE id=?')->execute([$available,$status,$id]);
            snc_audit_write($p,$user,'menu','availability_changed','menu_item',$id,$row['name'],['is_available'=>$row['is_available'],'availability_status'=>$row['availability_status']],['is_available'=>$available,'availability_status'=>$status]);
            $row['is_available']=$available;$row['availability_status']=$status;$row['availability_revision']++;
        }
        $p->commit();return ['ok'=>true,'item'=>$row,'message'=>'Availability saved.'];
    }catch(Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
}

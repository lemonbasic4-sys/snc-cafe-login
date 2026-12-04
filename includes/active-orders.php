<?php
declare(strict_types=1);
function snc_cashier_active_orders(PDO $p,string $status='all',int $page=1): array {
    if(!in_array($status,['all','pending','preparing','ready'],true))throw new InvalidArgumentException('Choose a valid kitchen status.');
    $where=" FROM orders WHERE payment_status='paid' AND kitchen_status IN ('pending','preparing','ready')";
    $counts=['pending'=>0,'preparing'=>0,'ready'=>0];
    foreach($p->query('SELECT kitchen_status,COUNT(*) AS total'.$where.' GROUP BY kitchen_status')->fetchAll() as $r)$counts[$r['kitchen_status']]=(int)$r['total'];
    $args=[];if($status!=='all'){$where.=' AND kitchen_status=?';$args[]=$status;}
    $q=$p->prepare('SELECT COUNT(*)'.$where);$q->execute($args);$total=(int)$q->fetchColumn();$pages=max(1,(int)ceil($total/10));$page=max(1,min($page,$pages));$offset=($page-1)*10;
    $q=$p->prepare('SELECT id,order_number,order_type,table_or_note,kitchen_status,created_at'.$where." ORDER BY created_at ASC,id ASC LIMIT 10 OFFSET $offset");$q->execute($args);
    return ['ok'=>true,'orders'=>$q->fetchAll(),'counts'=>$counts,'total'=>$total,'page'=>$page,'pages'=>$pages];
}

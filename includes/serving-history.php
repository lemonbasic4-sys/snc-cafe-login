<?php
declare(strict_types=1);

/** Paginate by order so a completed order's matching products stay together. */
function snc_serving_history_report(PDO $db, array $where, array $params, int $page): array {
    $sql=' FROM orders o JOIN order_items i ON i.order_id=o.id WHERE '.implode(' AND ',$where);
    $stmt=$db->prepare('SELECT COUNT(DISTINCT o.id) AS tickets, COALESCE(SUM(i.quantity),0) AS servings'.$sql);
    $stmt->execute($params);$stats=$stmt->fetch();
    $pages=max(1,(int)ceil((int)$stats['tickets']/20));$page=max(1,min($page,$pages));$offset=($page-1)*20;
    $stmt=$db->prepare('SELECT DISTINCT o.id,o.completed_at'.$sql." ORDER BY o.completed_at DESC,o.id DESC LIMIT 20 OFFSET $offset");
    $stmt->execute($params);$ids=array_column($stmt->fetchAll(),'id');$orders=[];
    if($ids){
        $placeholders=implode(',',array_fill(0,count($ids),'?'));
        $stmt=$db->prepare('SELECT o.id,o.order_number,o.completed_at,o.order_type,o.table_or_note,i.item_name,i.quantity'.$sql.
            " AND o.id IN ($placeholders) ORDER BY o.completed_at DESC,o.id DESC,i.id");
        $stmt->execute(array_merge($params,$ids));
        foreach($stmt->fetchAll() as $row){
            $id=(int)$row['id'];
            if(!isset($orders[$id]))$orders[$id]=array_merge($row,['items'=>[],'items_served'=>0]);
            $orders[$id]['items'][]=['name'=>$row['item_name'],'quantity'=>(int)$row['quantity']];
            $orders[$id]['items_served']+=(int)$row['quantity'];
        }
    }
    return compact('stats','pages','page','orders');
}

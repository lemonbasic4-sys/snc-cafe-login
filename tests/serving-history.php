<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../config/database.php';
require __DIR__.'/../includes/serving-history.php';
function history_expect(bool $ok,string $label): void {if(!$ok)throw new LogicException($label);echo "PASS: $label\n";}
$db=snc_get_db();$tag='QA history '.bin2hex(random_bytes(6));$db->beginTransaction();
try{
    $insert=$db->prepare("INSERT INTO orders(order_number,table_or_note,payment_status,kitchen_status,completed_at) VALUES(?,?,'paid','completed',NOW())");
    $item=$db->prepare('INSERT INTO order_items(order_id,item_name,quantity,unit_price,line_total) VALUES(?,?,?,?,?)');
    for($n=1;$n<=21;$n++){
        $insert->execute([$tag.' '.$n,$tag]);$id=(int)$db->lastInsertId();
        $item->execute([$id,'Coffee',1,10,10]);$item->execute([$id,'Tea',2,10,20]);
    }
    $where=["o.payment_status='paid'","o.kitchen_status='completed'",'o.completed_at IS NOT NULL','o.table_or_note=?'];
    $report=snc_serving_history_report($db,$where,[$tag],1);
    history_expect((int)$report['stats']['tickets']===21&&(int)$report['stats']['servings']===63,'totals include all matching orders and units');
    history_expect($report['pages']===2&&count($report['orders'])===20,'pagination counts orders rather than product rows');
    foreach($report['orders'] as $order)history_expect(count($order['items'])===2&&$order['items_served']===3,'each order retains its complete product group');
    $last=snc_serving_history_report($db,$where,[$tag],999);
    history_expect($last['page']===2&&count($last['orders'])===1,'last page is clamped and contains the remaining order');
    history_expect(!array_intersect(array_keys($last['orders']),array_keys($report['orders'])),'orders do not repeat across pages');
    $where[]='LOCATE(?,i.item_name)>0';$filtered=snc_serving_history_report($db,$where,[$tag,'Tea'],1);
    history_expect((int)$filtered['stats']['servings']===42,'product filter totals count only matching units');
    foreach($filtered['orders'] as $order)if(count($order['items'])!==1||$order['items'][0]['name']!=='Tea')throw new LogicException('Product filter mismatch');
    $empty=snc_serving_history_report($db,$where,[$tag,'Missing product'],1);
    history_expect(!$empty['orders']&&(int)$empty['stats']['servings']===0,'empty filters return no order groups');
}finally{$db->rollBack();echo "History fixtures rolled back.\n";}

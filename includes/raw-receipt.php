<?php
declare(strict_types=1);

/** Read-only receipt envelope. Only this local installation can authorize print jobs. */
function snc_raw_receipt(array $order,array $items,array $profile,?array $discount): array
{
    $secretPath=__DIR__.'/../config/local-printer-secret.php';
    if(!is_file($secretPath))throw new RuntimeException('Start the local receipt helper first, then try Print Receipt again.');
    $config=require $secretPath;
    if(!is_array($config)||!is_string($config['secret']??null)||!preg_match('/^[a-f0-9]{64}$/D',$config['secret']))throw new RuntimeException('The local printer configuration is invalid. Restart the helper.');
    $receipt=[
        'version'=>1,'issued_at'=>time(),'job_id'=>bin2hex(random_bytes(16)),
        'profile'=>$profile,
        'order'=>array_intersect_key($order,array_flip(['order_number','order_type','table_or_note','cashier_name','paid_at','subtotal','discount_amount','total_amount','method','amount_tendered','change_amount'])),
        'items'=>array_map(static fn($item)=>array_intersect_key($item,array_flip(['item_name','notes','quantity','unit_price','line_total'])),$items),
        'discount'=>$discount?array_intersect_key($discount,array_flip(['name','reason','approved_by'])):null,
    ];
    $json=json_encode($receipt,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    return ['ok'=>true,'payload'=>base64_encode($json),'signature'=>hash_hmac('sha256',$json,$config['secret'])];
}

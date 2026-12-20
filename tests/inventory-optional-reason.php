<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../config/database.php';
require __DIR__.'/../includes/inventory.php';
$pdo=snc_get_db();
$user=$pdo->query("SELECT id,full_name,role FROM users WHERE role='admin' AND is_active=1 LIMIT 1")->fetch();
if (!$user) throw new RuntimeException('An active owner is required.');
$pdo->beginTransaction();
try {
    $pdo->prepare("INSERT INTO inventory_ingredients(name,base_unit,current_stock,is_active) VALUES(?,'pcs',0,1)")->execute(['Optional reason test']);
    $id=(int)$pdo->lastInsertId();
    $base=['action'=>'movement','id'=>(string)$id,'movement_type'=>'delivery','quantity'=>'1','entry_unit'=>'pcs'];
    foreach ([[],['reason'=>''],['reason'=>'  '],['reason'=>'Delivery reference']] as $note) {
        $input=$base+$note+['request_key'=>bin2hex(random_bytes(16))];
        snc_inventory_mutate($pdo,$user,$input);
        snc_inventory_mutate($pdo,$user,$input);
    }
    $q=$pdo->prepare('SELECT reason FROM inventory_movements WHERE ingredient_id=? ORDER BY id');$q->execute([$id]);
    if ($q->fetchAll(PDO::FETCH_COLUMN)!==['','','','Delivery reference']) throw new LogicException('Reason values or retry behavior changed.');
    $q=$pdo->prepare('SELECT current_stock FROM inventory_ingredients WHERE id=?');$q->execute([$id]);
    if ((float)$q->fetchColumn()!==4.0) throw new LogicException('A retry duplicated stock.');
    foreach ([['bad'],str_repeat('x',241),"bad\nnote"] as $bad) {
        try { snc_inventory_mutate($pdo,$user,$base+['reason'=>$bad,'request_key'=>bin2hex(random_bytes(16))]); }
        catch (InvalidArgumentException $e) { continue; }
        throw new LogicException('Invalid supplied reason accepted.');
    }
    echo "PASS: missing, blank, and whitespace reasons accepted; supplied notes validated; retries do not duplicate stock.\n";
} finally { $pdo->rollBack(); }

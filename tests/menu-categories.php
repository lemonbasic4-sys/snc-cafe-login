<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../config/database.php';
require __DIR__.'/../includes/menu-categories.php';
function category_expect(bool $ok,string $label): void {
    if (!$ok) throw new LogicException($label);
    echo "PASS: $label\n";
}
function category_reject(callable $fn,string $label): void {
    try { $fn(); } catch (RuntimeException $e) { if ($e instanceof PDOException) throw $e; echo "PASS: $label\n"; return; }
    throw new LogicException($label);
}
$pdo=snc_get_db();$pdo->beginTransaction();
try {
    $name='Category test '.bin2hex(random_bytes(5));
    $pdo->prepare('INSERT INTO menu_categories(name) VALUES(?)')->execute([$name]);$id=(int)$pdo->lastInsertId();
    $change=snc_menu_category_change($pdo,$id,$name,'archive_category','');
    $q=$pdo->prepare('SELECT archived_at FROM menu_categories WHERE id=?');$q->execute([$id]);$archived=(string)$q->fetchColumn();
    category_expect($archived!=='' && $change['action']==='category_archived','empty category can be archived');
    category_reject(fn()=>snc_menu_category_change($pdo,$id,$name,'delete_category',''),'stale category state is rejected');
    snc_menu_category_change($pdo,$id,$name,'restore_category',$archived);
    $q->execute([$id]);category_expect($q->fetchColumn()===null,'archived category can be restored');
    $pdo->prepare('INSERT INTO menu_items(name,category,price,is_available) VALUES(?,?,10,0)')->execute([$name,$name]);$item=(int)$pdo->lastInsertId();
    category_reject(fn()=>snc_menu_category_change($pdo,$id,$name,'archive_category',''),'category containing active items cannot be archived');
    category_reject(fn()=>snc_menu_category_change($pdo,$id,$name,'delete_category',''),'category containing active items cannot be deleted');
    $pdo->prepare('UPDATE menu_items SET archived_at=NOW() WHERE id=?')->execute([$item]);
    category_reject(fn()=>snc_menu_category_change($pdo,$id,$name,'archive_category',''),'archived items also block category archive');
    category_reject(fn()=>snc_menu_category_change($pdo,$id,$name,'delete_category',''),'archived items also block category deletion');
    $row=array_values(array_filter(snc_menu_categories($pdo),fn($c)=>(int)$c['id']===$id))[0];
    category_expect((int)$row['item_count']===0 && (int)$row['total_count']===1,'list counts distinguish active and archived items');
    $pdo->prepare('UPDATE menu_items SET category=? WHERE id=?')->execute(['Moved test item',$item]);
    snc_menu_category_change($pdo,$id,$name,'delete_category','');
    $q->execute([$id]);category_expect($q->fetch()===false,'empty category can be permanently deleted');
} finally { $pdo->rollBack(); }

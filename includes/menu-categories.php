<?php
declare(strict_types=1);

function snc_menu_categories(PDO $pdo): array
{
    return $pdo->query('SELECT c.id,c.name,c.archived_at,COUNT(m.id) AS total_count,
        COALESCE(SUM(m.archived_at IS NULL AND m.id IS NOT NULL),0) AS item_count
        FROM menu_categories c LEFT JOIN menu_items m ON m.category=c.name
        GROUP BY c.id,c.name,c.archived_at ORDER BY c.archived_at IS NOT NULL,c.name')->fetchAll();
}

// The caller owns the transaction and audit write. Menu saves lock the same category row.
function snc_menu_category_change(PDO $pdo, int $id, string $name, string $action, string $expectedArchive): array
{
    if (!$pdo->inTransaction()) throw new LogicException('Category changes require a transaction.');
    if (!in_array($action,['archive_category','restore_category','delete_category'],true)) throw new InvalidArgumentException('Choose a category action.');
    $q=$pdo->prepare('SELECT name,archived_at FROM menu_categories WHERE id=? FOR UPDATE');
    $q->execute([$id]);$row=$q->fetch();
    if (!$row || $row['name']!==$name || (string)$row['archived_at']!==$expectedArchive) throw new RuntimeException('Category changed. Refresh and try again.');
    $archived=$row['archived_at']!==null;
    if (($action==='archive_category' && $archived) || ($action==='restore_category' && !$archived)) throw new RuntimeException('Category status changed. Refresh and try again.');
    if ($action!=='restore_category') {
        $q=$pdo->prepare('SELECT id FROM menu_items WHERE category=? LIMIT 1 FOR UPDATE');$q->execute([$row['name']]);
        if ($q->fetchColumn()) throw new RuntimeException('Move all items to another category first, including archived items.');
    }
    $before=['name'=>$row['name'],'archived'=>$archived];
    if ($action==='delete_category') {
        $pdo->prepare('DELETE FROM menu_categories WHERE id=?')->execute([$id]);
        return ['before'=>$before,'after'=>null,'action'=>'category_deleted','message'=>'Category deleted.'];
    }
    $pdo->prepare('UPDATE menu_categories SET archived_at='.($action==='archive_category'?'NOW()':'NULL').' WHERE id=?')->execute([$id]);
    return ['before'=>$before,'after'=>['name'=>$row['name'],'archived'=>$action==='archive_category'],
        'action'=>$action==='archive_category'?'category_archived':'category_restored',
        'message'=>$action==='archive_category'?'Category archived.':'Category restored.'];
}

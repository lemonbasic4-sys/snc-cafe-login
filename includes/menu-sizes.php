<?php
declare(strict_types=1);

function snc_menu_sizes(array $menu): array
{
    if (!isset($menu['medium_price'], $menu['large_price'])) return [];
    return ['Small'=>$menu['price'], 'Medium'=>$menu['medium_price'], 'Large'=>$menu['large_price']];
}

function snc_line_key(int $id, array $item): int|string
{
    if (!array_key_exists('size', $item)) return $id;
    if (!is_string($item['size']) || !in_array($item['size'], ['Small','Medium','Large'], true)) {
        throw new InvalidArgumentException('Choose a valid size.');
    }
    return $id.':'.$item['size'];
}

function snc_sized_menu(array $menu, int|string $key): array
{
    $sizes = snc_menu_sizes($menu);
    $size = explode(':', (string)$key, 2)[1] ?? null;
    if (!$sizes && $size === null) return $menu;
    if (!isset($sizes[$size])) throw new InvalidArgumentException('Review the menu and choose a valid size for '.$menu['name'].'.');
    $menu['name'] .= ' ('.$size.')';
    $menu['price'] = $sizes[$size];
    $menu['size'] = $size;
    return $menu;
}

function snc_size_field(array $item): array
{
    return isset($item['size']) ? ['size'=>$item['size']] : [];
}

function snc_size_status(array $item, string $size): string
{
    return $item[strtolower($size).'_status'] ?? 'available';
}

// Resolve the size override before considering the shared recipe, including manual overrides.
function snc_order_recipe(PDO $pdo, int $id, string $size, bool $lock=false): ?array
{
    $suffix=$lock?' FOR UPDATE':'';
    $q=$pdo->prepare("SELECT serving_size,stock_tracking,revision FROM menu_recipes WHERE menu_item_id=? AND serving_size IN ('',?) ORDER BY serving_size DESC LIMIT 1".$suffix);
    $q->execute([$id,$size]);
    $recipe=$q->fetch();
    if (!$recipe || $recipe['stock_tracking']!=='recipe') {
        $q=$pdo->prepare('SELECT id FROM inventory_ingredients WHERE product_id=? AND product_size=?'.$suffix);
        $q->execute([$id,$size]);
        $stockId=$q->fetchColumn();
        if (!$stockId) return null;
        return ['direct'=>true,'parts'=>[['ingredient_id'=>$stockId,'quantity'=>'1']]];
    }
    $q=$pdo->prepare('SELECT ingredient_id,quantity FROM menu_recipe_ingredients WHERE menu_item_id=? AND serving_size=? ORDER BY ingredient_id'.$suffix);
    $q->execute([$id,$recipe['serving_size']]);
    $recipe['parts']=$q->fetchAll();
    return $recipe;
}

// One stock snapshot per menu refresh. Checkout still locks and checks the combined demand.
function snc_menu_stock(PDO $pdo, array $items, bool $includeStockDetails=false): array
{
    $recipes=[];
    $rows=$pdo->query("SELECT r.menu_item_id,r.serving_size,r.stock_tracking,
        MIN(CASE WHEN i.is_active=1 AND l.quantity>0 THEN i.current_stock DIV l.quantity ELSE 0 END) AS servings
        FROM menu_recipes r LEFT JOIN menu_recipe_ingredients l
          ON l.menu_item_id=r.menu_item_id AND l.serving_size=r.serving_size
        LEFT JOIN inventory_ingredients i ON i.id=l.ingredient_id
        GROUP BY r.menu_item_id,r.serving_size,r.stock_tracking");
    foreach ($rows as $r) {
        $recipes[$r['menu_item_id']][$r['serving_size']]=$r['stock_tracking']==='manual'?'direct':(int)$r['servings'];
    }
    $direct=[];
    foreach ($pdo->query('SELECT product_id,product_size,current_stock,is_active FROM inventory_ingredients WHERE product_id IS NOT NULL') as $row) {
        $direct[$row['product_id']][$row['product_size']]=(int)$row['is_active'] ? (int)$row['current_stock'] : 0;
    }
    foreach ($items as &$item) {
        $stock=$recipes[$item['id']]??[];
        $sizes=snc_menu_sizes($item);
        $balances=$direct[$item['id']]??[];
        $item['stock_qty']=[];
        if ($includeStockDetails) { $item['stock_remaining']=[]; $item['stock_tracking']=[]; }
        if (!$sizes) {
            $qty=$stock['']??'direct';
            if ($includeStockDetails) $item['stock_tracking']['Standard']=$qty==='direct'?'direct':'recipe';
            if ($qty==='direct') $qty=$balances['']??0;
            if ($includeStockDetails) $item['stock_remaining']['Standard']=$qty;
            $item['stock_qty']['Standard']=$item['is_available']?$qty:0;
            if ($item['is_available'] && !$qty) {
                $item['is_available']=0;
                $item['availability_status']='sold_out';
            }
            continue;
        }
        $item['size_status']=[];
        foreach ($sizes as $size=>$price) {
            $manual=snc_size_status($item,$size);
            $qty=$stock[$size]??$stock['']??'direct';
            if ($includeStockDetails) $item['stock_tracking'][$size]=$qty==='direct'?'direct':'recipe';
            if ($qty==='direct') $qty=$balances[$size]??0;
            if ($includeStockDetails) $item['stock_remaining'][$size]=$qty;
            $item['stock_qty'][$size]=$item['is_available'] && $manual==='available' ? $qty : 0;
            $item['size_status'][$size]=$manual==='available' && !$qty?'sold_out':$manual;
        }
        $sellable=array_intersect_key($sizes,array_filter($item['size_status'],fn($state)=>$state==='available'));
        $item['starting_price']=min($sellable ?: $sizes);
        if ($item['is_available'] && !$sellable) {
            $item['is_available']=0;
            $item['availability_status']=in_array('sold_out',$item['size_status'],true)?'sold_out':'temporarily_unavailable';
        }
    }
    return $items;
}

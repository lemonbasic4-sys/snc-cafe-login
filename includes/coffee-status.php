<?php
declare(strict_types=1);

// Presentation uses the selected recipe and raw selling switch, not another size's stock.
function snc_coffee_status(array $coffee, string $size, array $parts, array $balances, int $servings): array
{
    if (!$coffee['manual_available']) return ['paused','Unavailable','Selling is manually turned off.'];
    if ($size !== '' && ($coffee[strtolower($size).'_status'] ?? 'available') !== 'available') {
        return ['paused','Unavailable',$size.' is turned off.'];
    }
    if (!$parts) return ['setup','Recipe needed','Add a recipe before selling.'];
    $blocked=[];
    foreach ($parts as $id=>$part) {
        $balance=$balances[$id] ?? null;
        if (!$balance || !$balance['is_active'] || (float)$balance['current_stock'] < (float)$part['quantity']) {
            $blocked[]=$balance['display_name'] ?? 'Missing ingredient';
        }
    }
    if ($blocked || $servings < 1) return ['out','Out of stock',$blocked?'Check ingredients: '.implode(', ',array_unique($blocked)).'.':'Not enough ingredients for one cup.'];
    return ['available','Available',$servings.' '.($servings===1?'cup':'cups').' available'.($size!==''?' · '.$size:'')];
}

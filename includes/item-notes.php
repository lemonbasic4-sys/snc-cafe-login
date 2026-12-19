<?php
declare(strict_types=1);
require_once __DIR__.'/menu-sizes.php';

/** Notes belong to a menu-item row and apply to every unit in that row. */
function snc_item_notes(array $items): array
{
    $notes = [];
    $seen = [];
    foreach ($items as $item) {
        if (!is_array($item)) throw new InvalidArgumentException('Choose valid order items.');
        $id = snc_line_key((int) ($item['menu_item_id'] ?? 0), $item);
        $note = $item['notes'] ?? '';
        if (!is_string($note) || !mb_check_encoding($note, 'UTF-8') || mb_strlen(trim($note)) > 240 || preg_match('/[\x00-\x1f\x7f]/u', $note)) {
            throw new InvalidArgumentException('Item notes must be a single line of up to 240 characters.');
        }
        $note = trim($note);
        if (isset($seen[$id]) && $seen[$id] !== $note) throw new InvalidArgumentException('Use one note per menu item; it applies to the entire quantity.');
        $seen[$id] = $note;
        if ($note !== '') $notes[$id] = $note;
    }
    ksort($notes);
    return $notes;
}

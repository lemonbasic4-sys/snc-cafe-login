<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/menu-categories.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
function snc_menu_json(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
$user = snc_current_user();
if (!$user) snc_menu_json(401, ['ok' => false, 'message' => 'Your session expired. Sign in again.']);
if (($user['role'] ?? '') !== 'admin') snc_menu_json(403, ['ok' => false, 'message' => 'Only the owner can manage the menu.']);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    snc_menu_json(405, ['ok' => false, 'message' => 'Method not allowed.']);
}
if (!snc_verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) snc_menu_json(403, ['ok' => false, 'message' => 'Session expired. Refresh and try again.']);
$isMultipart = str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data');
$data = $isMultipart ? $_POST : json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($data)) snc_menu_json(400, ['ok' => false, 'message' => 'Invalid request.']);
$action = $data['action'] ?? '';
$categoryActions=['add_category','rename_category','archive_category','restore_category','delete_category'];
if (!in_array($action, ['restore_item', 'delete_item', 'save_item', 'availability', ...$categoryActions], true)) snc_menu_json(422, ['ok' => false, 'message' => 'Invalid menu action.']);
$id = filter_var($data['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
if ($id === false || ($id===0 && $action!=='add_category' && $action!=='save_item')) snc_menu_json(422, ['ok' => false, 'message' => 'Choose a valid item or category.']);
$name = is_string($data['name'] ?? null) ? trim($data['name']) : '';
if (!in_array($action, ['availability','restore_item'], true)) {
    $maxLength = in_array($action, ['save_item','delete_item'], true) ? 120 : 60;
    if ($name === '' || mb_strlen($name) > $maxLength || preg_match('/[\x00-\x1F\x7F]/u', $name)) snc_menu_json(422, ['ok' => false, 'message' => "Enter a name between 1 and {$maxLength} characters."]);
}
if ($action === 'availability' && !in_array($data['is_available'] ?? null, ['0', '1', 0, 1], true)) snc_menu_json(422, ['ok' => false, 'message' => 'Choose an availability.']);
if ($action === 'save_item') {
    $price = is_string($data['price'] ?? null) ? trim($data['price']) : '';
    if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $price) || (float) $price <= 0) snc_menu_json(422, ['ok' => false, 'message' => 'Enter a price above zero, with up to two decimal places (maximum ₱99,999,999.99).']);
    $pricing = $data['pricing'] ?? 'single';
    if (!in_array($pricing, ['single','sizes'], true)) snc_menu_json(422, ['ok'=>false,'message'=>'Choose a pricing option.']);
    $sizes = ['medium_price'=>null, 'large_price'=>null];
    if ($pricing === 'sizes') {
        if (mb_strlen($name) > 111) snc_menu_json(422, ['ok'=>false,'message'=>'Use up to 111 characters to leave room for the size.']);
        foreach ($sizes as $field => $unused) {
            $value = $data[$field] ?? null;
            if (!is_string($value) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $value) || (float)$value <= 0) {
                snc_menu_json(422, ['ok'=>false,'message'=>'Enter a positive price for each size with up to two decimal places.']);
            }
            $sizes[$field] = number_format((float)$value, 2, '.', '');
        }
    }
    $categoryId = filter_var($data['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$categoryId) snc_menu_json(422, ['ok' => false, 'message' => 'Choose a category from the list.']);
}
$imageData = null;
$imageMime = null;
$sourceData = null;
$sourceMime = null;
$cropState = '{"zoom":100,"panX":0,"panY":0}';
foreach (['product_image', 'original_image'] as $imageField) {
    $upload = $_FILES[$imageField] ?? null;
    if ($action !== 'save_item' || !$upload || $upload['error'] === UPLOAD_ERR_NO_FILE) continue;
    if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 2 * 1024 * 1024 || !is_uploaded_file($upload['tmp_name'])) {
        snc_menu_json(422, ['ok' => false, 'message' => 'Choose a product image up to 2 MB.']);
    }
    $imageInfo = @getimagesize($upload['tmp_name']);
    $mime = $imageInfo['mime'] ?? null;
    if (!$imageInfo || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
        || $imageInfo[0] > 4096 || $imageInfo[1] > 4096) {
        snc_menu_json(422, ['ok' => false, 'message' => 'Use a JPEG, PNG, or WebP image up to 4096 × 4096 pixels.']);
    }
    $bytes = file_get_contents($upload['tmp_name']);
    if ($bytes === false) snc_menu_json(422, ['ok' => false, 'message' => 'Unable to read the uploaded image.']);
    if ($imageField === 'original_image') {
        $sourceData = $bytes;
        $sourceMime = $mime;
    } else {
        $imageData = $bytes;
        $imageMime = $mime;
    }
}
if ($sourceData !== null) {
    if ($imageData === null) snc_menu_json(422, ['ok'=>false,'message'=>'The cropped image is missing.']);
    $crop = is_string($data['image_crop'] ?? null) ? json_decode($data['image_crop'], true) : null;
    if (!is_array($crop)) snc_menu_json(422, ['ok'=>false,'message'=>'Invalid image crop.']);
    foreach (['zoom'=>[25,200], 'panX'=>[-10000,10000], 'panY'=>[-10000,10000]] as $field=>$bounds) {
        if (!is_numeric($crop[$field] ?? null) || !is_finite((float)$crop[$field]) || (float)$crop[$field] < $bounds[0] || (float)$crop[$field] > $bounds[1]) {
            snc_menu_json(422, ['ok'=>false,'message'=>'Invalid image crop.']);
        }
    }
    if (isset($crop['frame']) && $crop['frame']!=='16:9') snc_menu_json(422, ['ok'=>false,'message'=>'Invalid image frame.']);
    $cropState = json_encode(['zoom'=>(float)$crop['zoom'],'panX'=>(float)$crop['panX'],'panY'=>(float)$crop['panY']] + (isset($crop['frame'])?['frame'=>'16:9']:[]));
}
$pdo = null;
try {
    $pdo = snc_get_db();
    $pdo->beginTransaction();
    $auditBefore=null;$auditAfter=null;$auditAction='';$auditType='menu_item';$auditTarget=$id;$auditName=$name;
    if ($action === 'add_category') {
        $stmt = $pdo->prepare('INSERT INTO menu_categories (name) VALUES (?)');
        $stmt->execute([$name]);
        $id = (int) $pdo->lastInsertId();
        $message = 'Category added.';
        $auditType='category';$auditTarget=$id;$auditAction='category_created';$auditAfter=['name'=>$name];
    } elseif (in_array($action,['archive_category','restore_category','delete_category'],true)) {
        if (!is_string($data['archived_at']??null)) throw new RuntimeException('Refresh the category list and try again.');
        $change=snc_menu_category_change($pdo,$id,$name,$action,$data['archived_at']);
        $auditType='category';$auditAction=$change['action'];$auditBefore=$change['before'];$auditAfter=$change['after'];$message=$change['message'];
    } elseif ($action === 'rename_category') {
        $stmt = $pdo->prepare('SELECT name FROM menu_categories WHERE id = ? AND archived_at IS NULL FOR UPDATE');
        $stmt->execute([$id]);
        $oldName = $stmt->fetchColumn();
        if ($oldName === false) throw new RuntimeException('Category no longer exists. Refresh and try again.');
        $stmt = $pdo->prepare('UPDATE menu_categories SET name = ? WHERE id = ?');
        $stmt->execute([$name, $id]);
        $stmt = $pdo->prepare('UPDATE menu_items SET category = ? WHERE category = ?');
        $stmt->execute([$name, $oldName]);
        $message = 'Category renamed.';
        $auditType='category';$auditAction='category_renamed';$auditBefore=['name'=>$oldName];$auditAfter=['name'=>$name,'affected_items'=>$stmt->rowCount()];
    } elseif ($action === 'restore_item') {
        $stmt = $pdo->prepare('SELECT name,category,price,medium_price,large_price,is_available,availability_status,availability_revision FROM menu_items WHERE id=? AND archived_at IS NOT NULL FOR UPDATE');
        $stmt->execute([$id]);
        $auditBefore = $stmt->fetch();
        if (!$auditBefore || (string)$auditBefore['availability_revision'] !== ($data['revision'] ?? null)) {
            throw new RuntimeException('The archived item changed. Refresh the list and try again.');
        }
        $auditName = $auditBefore['name'];
        $auditAction = 'item_restored';
        $auditBefore['archived'] = true;
        $auditAfter = array_replace($auditBefore, ['archived'=>false,'is_available'=>0,'availability_status'=>'temporarily_unavailable']);
        $pdo->prepare("UPDATE menu_items SET archived_at=NULL, is_available=0, availability_status='temporarily_unavailable', availability_revision=availability_revision+1 WHERE id=?")->execute([$id]);
        $message = 'Item restored. Select Make Available in Inventory to sell it.';
    } elseif ($action === 'delete_item') {
        $stmt = $pdo->prepare('SELECT name,category,price,medium_price,large_price,is_available,availability_status FROM menu_items WHERE id=? AND archived_at IS NULL FOR UPDATE');
        $stmt->execute([$id]);
        $auditBefore = $stmt->fetch();
        if (!$auditBefore || $auditBefore['name'] !== $name) throw new RuntimeException('Item changed or removed. Refresh the menu.');
        $stmt = $pdo->prepare('SELECT 1 FROM order_items WHERE menu_item_id=? LIMIT 1 FOR UPDATE');
        $stmt->execute([$id]);
        $archive = (bool)$stmt->fetchColumn();
        if (($data['history'] ?? null) !== ($archive ? '1' : '0')) throw new RuntimeException('Order history changed. Refresh the menu and confirm again.');
        if ($archive) {
            $pdo->prepare("UPDATE menu_items SET archived_at=NOW(),is_available=0,availability_status='temporarily_unavailable',availability_revision=availability_revision+1 WHERE id=?")->execute([$id]);
            $auditAction='item_archived';
            $auditAfter=['is_available'=>0,'availability_status'=>'temporarily_unavailable','archived'=>true];
            $message='Item archived. Past orders are preserved.';
        } else {
            $stock=$pdo->prepare('SELECT id FROM inventory_ingredients WHERE product_id=? AND current_stock>0 FOR UPDATE');
            $stock->execute([$id]);
            if ($stock->fetch()) throw new RuntimeException('Clear the product quantity in Inventory before deleting this item.');
            $pdo->prepare('UPDATE inventory_ingredients SET is_active=0 WHERE product_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM menu_recipe_ingredients WHERE menu_item_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM menu_recipes WHERE menu_item_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM menu_items WHERE id=?')->execute([$id]);
            $auditAction='item_deleted';
            $message='Item permanently deleted.';
        }
    } elseif ($action === 'availability') {
        $stmt = $pdo->prepare('SELECT name,category,price,medium_price,large_price,is_available,availability_status FROM menu_items WHERE id = ? AND archived_at IS NULL FOR UPDATE');
        $stmt->execute([$id]);
        $oldItem=$stmt->fetch();if (!$oldItem) throw new RuntimeException('Item no longer exists. Refresh and try again.');
        $oldItem['is_available']=(int)$oldItem['is_available'];$auditBefore=$oldItem;
        $stmt = $pdo->prepare("UPDATE menu_items SET availability_status=IF(?=1,'available','temporarily_unavailable'),is_available=?,availability_revision=availability_revision+1 WHERE id=?");
        $stmt->execute([(int)$data['is_available'],(int)$data['is_available'],$id]);
        $message = (int) $data['is_available'] === 1 ? 'Item made available.' : 'Item made unavailable.';
        $auditAction='availability_changed';$auditName=$oldItem['name'];$auditAfter=array_replace($oldItem,['availability_status'=>(int)$data['is_available']?'available':'temporarily_unavailable','is_available'=>(int)$data['is_available']]);
    } else {
        $stmt = $pdo->prepare('SELECT name FROM menu_categories WHERE id = ? AND archived_at IS NULL FOR UPDATE');
        $stmt->execute([$categoryId]);
        $category = $stmt->fetchColumn();
        if ($category === false) throw new RuntimeException('Category no longer exists. Refresh and try again.');
        $values = [$name, $category, $price, ...array_values($sizes)];
        $status='available';
        $available=1;
        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT name,category,price,medium_price,large_price,is_available,availability_status FROM menu_items WHERE id = ? AND archived_at IS NULL FOR UPDATE');
            $stmt->execute([$id]);
            $oldItem=$stmt->fetch();if (!$oldItem) throw new RuntimeException('Item no longer exists. Refresh and try again.');
            if (!isset($data['pricing']) && isset($oldItem['medium_price'])) throw new RuntimeException('Refresh the menu to edit size prices.');
            $oldItem['is_available']=(int)$oldItem['is_available'];$auditBefore=$oldItem;
            $stmt = $pdo->prepare('UPDATE menu_items SET name=?,category=?,price=?,medium_price=?,large_price=?,availability_revision=availability_revision+1 WHERE id=?');
            $status=$oldItem['availability_status'];
            $available=$oldItem['is_available'];
            if (isset($oldItem['medium_price']) !== ($pricing==='sizes')) {
                $check=$pdo->prepare('SELECT id FROM inventory_ingredients WHERE product_id=? AND current_stock>0 FOR UPDATE');
                $check->execute([$id]);
                if ($check->fetch()) throw new RuntimeException('Clear remaining product quantities in Inventory before changing the pricing type.');
            }
            $stmt->execute([...$values,$id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO menu_items (name, category, price, medium_price, large_price, is_available,availability_status) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([...$values,$available,$status]);$auditTarget=(int)$pdo->lastInsertId();
        }
        $findStock=$pdo->prepare('SELECT id FROM inventory_ingredients WHERE product_id=? AND product_size=? FOR UPDATE');
        $newStock=$pdo->prepare("INSERT INTO inventory_ingredients(product_id,product_size,name,base_unit) VALUES(?,?,?,'pcs')");
        foreach ($pricing==='sizes'?['Small','Medium','Large']:[''] as $size) {
            $stockName=mb_substr("[POS $auditTarget $size] ".$name,0,120);
            $findStock->execute([$auditTarget,$size]);
            $stockId=$findStock->fetchColumn();
            if ($stockId) $pdo->prepare('UPDATE inventory_ingredients SET name=? WHERE id=?')->execute([$stockName,$stockId]);
            else $newStock->execute([$auditTarget,$size,$stockName]);
        }
        $message = $id > 0 ? 'Menu item updated.' : 'Menu item added.';
        $auditAction=$id>0?'item_updated':'item_created';$auditAfter=$sizes+['name'=>$name,'category'=>$category,'price'=>number_format((float)$price,2,'.',''),'is_available'=>$available,'availability_status'=>$status];
    }
    if ($imageData !== null) {
        $stmt = $pdo->prepare('INSERT INTO menu_item_images (menu_item_id, mime_type, image_data) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE mime_type = VALUES(mime_type), image_data = VALUES(image_data)');
        $stmt->bindValue(1, $auditTarget, PDO::PARAM_INT);
        $stmt->bindValue(2, $imageMime);
        $stmt->bindValue(3, $imageData, PDO::PARAM_LOB);
        $stmt->execute();
        if ($sourceData !== null) {
            $stmt = $pdo->prepare('INSERT INTO menu_item_image_sources (menu_item_id,mime_type,image_data,crop_state) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE mime_type=VALUES(mime_type),image_data=VALUES(image_data),crop_state=VALUES(crop_state)');
            $stmt->bindValue(1, $auditTarget, PDO::PARAM_INT);
            $stmt->bindValue(2, $sourceMime);
            $stmt->bindValue(3, $sourceData, PDO::PARAM_LOB);
            $stmt->bindValue(4, $cropState);
            $stmt->execute();
        } else {
            // Older clients replacing a photo must not leave an unrelated source behind.
            $pdo->prepare('DELETE FROM menu_item_image_sources WHERE menu_item_id=?')->execute([$auditTarget]);
        }
        $auditAfter['product_image_updated'] = true;
    }
    if($action==='rename_category'&&$oldName===$name)$auditAfter=$auditBefore;
    snc_audit_write($pdo,$user,'menu',$auditAction,$auditType,$auditTarget,$auditName,$auditBefore,$auditAfter);
    if (in_array($action, $categoryActions, true)) {
        $allCategories=snc_menu_categories($pdo);
        $categories=array_values(array_filter($allCategories,fn($c)=>$c['archived_at']===null));
        $pdo->commit();
        snc_menu_json(200, ['ok' => true, 'message' => $message, 'categories' => $categories, 'all_categories'=>$allCategories, 'category_action'=>$action, 'category_id' => $id, 'old_name' => $oldName ?? null]);
    }
    $pdo->commit();
    snc_set_flash('success', $message, 'Menu Updated');
    snc_menu_json(200, ['ok' => true, 'message' => $message]);
} catch (Throwable $e) {
    if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
    if ($e instanceof PDOException && (string) $e->getCode() === '23000') snc_menu_json(409, ['ok' => false, 'message' => 'That name already exists. Use a different name.']);
    if ($e instanceof RuntimeException && !($e instanceof PDOException)) snc_menu_json(409, ['ok' => false, 'message' => $e->getMessage()]);
    snc_menu_json(503, ['ok' => false, 'message' => 'Unable to save the menu. Please try again.']);
}

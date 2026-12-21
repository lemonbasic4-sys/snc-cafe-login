<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';require_once __DIR__.'/../includes/auth.php';require_once __DIR__.'/../includes/coffee-inventory.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');
function coffee_ingredient_json(int $status,array $data):void{http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;}
$user=snc_current_user();if(!$user||$user['role']!=='admin')coffee_ingredient_json(403,['ok'=>false,'message'=>'An owner account is required.']);
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){header('Allow: POST');coffee_ingredient_json(405,['ok'=>false,'message'=>'Use the ingredient form.']);}
if(!snc_verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN']??null))coffee_ingredient_json(403,['ok'=>false,'message'=>'Session expired. Reload before saving.']);
$data=json_decode(file_get_contents('php://input')?:'',true);if(!is_array($data)||($data['action']??'')!=='ingredient')coffee_ingredient_json(422,['ok'=>false,'message'=>'Choose a valid ingredient action.']);
if(is_string($data['name']??null))$data['name']=trim($data['name']);
try{
    $p=snc_get_db();$message=snc_coffee_mutate($p,$user,$data);
    $q=$p->prepare('SELECT a.ingredient_id AS id,a.ingredient_name AS name,i.base_unit,i.is_active FROM coffee_inventory_allocations a JOIN inventory_ingredients i ON i.id=a.ingredient_id WHERE a.menu_item_id=? AND a.ingredient_name=?');$q->execute([$data['item_id'],$data['name']]);$ingredient=$q->fetch();
    coffee_ingredient_json(200,['ok'=>true,'message'=>$message,'ingredient'=>$ingredient]);
}catch(InvalidArgumentException $e){coffee_ingredient_json(422,['ok'=>false,'message'=>$e->getMessage()]);}
catch(RuntimeException $e){coffee_ingredient_json($e instanceof PDOException?503:($e->getCode()===403?403:409),['ok'=>false,'message'=>$e instanceof PDOException?'Unable to create the ingredient. Retry this form.':$e->getMessage()]);}

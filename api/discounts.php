<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/held-discounts.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');
function discount_json(int $status,array $data): void {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;}
$user=snc_current_user();if(!$user)discount_json(401,['ok'=>false,'message'=>'Sign in first.']);
if(!in_array($user['role'],['admin','cashier'],true))discount_json(403,['ok'=>false,'message'=>'Access denied.']);
try{
 $pdo=snc_get_db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
  if(isset($_GET['held']))discount_json(200,snc_discount_held_list($pdo,$user,filter_input(INPUT_GET,'page',FILTER_VALIDATE_INT)?:1));
  if(isset($_GET['request_id'])){
   $id=filter_input(INPUT_GET,'request_id',FILTER_VALIDATE_INT);if(isset($_GET['resume']))discount_json(200,snc_discount_resume($pdo,$user,$id?:0));$q=$pdo->prepare('SELECT * FROM discount_requests WHERE id=?');$q->execute([$id?:0]);$r=$q->fetch();
   if(!$r||($user['role']!=='admin'&&(int)$r['requester_id']!==(int)$user['id']))throw new RuntimeException('Discount request not found.',404);
   discount_json(200,['ok'=>true,'request'=>snc_discount_public_request($r)]);
  }
  discount_json(200,['ok'=>true,'presets'=>$pdo->query('SELECT id,name,discount_type,discount_value,revision FROM discount_presets WHERE is_active=1 ORDER BY name')->fetchAll()]);
 }
 if($_SERVER['REQUEST_METHOD']!=='POST')discount_json(405,['ok'=>false,'message'=>'Method not allowed.']);
 if(!snc_verify_csrf(is_string($_SERVER['HTTP_X_CSRF_TOKEN']??null)?$_SERVER['HTTP_X_CSRF_TOKEN']:null))throw new RuntimeException('Session expired. Refresh and try again.',403);
 $data=json_decode(file_get_contents('php://input'),true);if(!is_array($data))throw new InvalidArgumentException('Invalid request.');
 if(($data['action']??'request')==='cancel')discount_json(200,snc_discount_cancel($pdo,$user,$data['request_id']??null));
 if(($data['action']??'request')!=='request')throw new InvalidArgumentException('Choose a valid discount action.');
 discount_json(201,snc_discount_request($pdo,$user,$data));
}catch(InvalidArgumentException $e){discount_json(422,['ok'=>false,'message'=>$e->getMessage()]);}
catch(Throwable $e){$code=!($e instanceof PDOException)&&in_array($e->getCode(),[403,404,409],true)?$e->getCode():503;discount_json($code,['ok'=>false,'message'=>$code===503?'Unable to confirm the result. Retry the same request.':$e->getMessage()]);}

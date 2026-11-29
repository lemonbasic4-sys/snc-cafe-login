<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';require_once __DIR__.'/../includes/auth.php';require_once __DIR__.'/../includes/kitchen-availability.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');
function availability_json(int $status,array $data): void {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;}
$user=snc_current_user();if(!$user)availability_json(401,['ok'=>false,'message'=>'Sign in again.']);
try{
    $p=snc_get_db();snc_availability_actor($p,$user);$method=$_SERVER['REQUEST_METHOD']??'GET';
    if($method==='GET')availability_json(200,snc_availability_list($p,$user));
    if($method!=='POST'){header('Allow: GET, POST');availability_json(405,['ok'=>false,'message'=>'Method not allowed.']);}
    $token=$_SERVER['HTTP_X_CSRF_TOKEN']??null;if(!snc_verify_csrf(is_string($token)?$token:null))throw new RuntimeException('Session expired. Refresh and try again.',403);
    $data=json_decode(file_get_contents('php://input'),true);if(!is_array($data))throw new InvalidArgumentException('Invalid request.');
    availability_json(200,snc_availability_save($p,$user,$data));
}catch(InvalidArgumentException $e){availability_json(422,['ok'=>false,'message'=>$e->getMessage()]);}
catch(Throwable $e){$code=!($e instanceof PDOException)&&in_array($e->getCode(),[403,404,409],true)?$e->getCode():503;availability_json($code,['ok'=>false,'message'=>$code===503?'Unable to confirm availability. Refresh to check the current status before retrying.':$e->getMessage()]);}

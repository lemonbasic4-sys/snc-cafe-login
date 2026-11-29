<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/held-carts.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');
function held_json(int $status,array $data): void {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;}
$user=snc_current_user();if(!$user)held_json(401,['ok'=>false,'message'=>'Sign in first.']);
try{
    snc_held_actor($user);$p=snc_get_db();$method=$_SERVER['REQUEST_METHOD'];
    if($method==='GET'){
        if(isset($_GET['id']))held_json(200,snc_held_resume($p,$user,filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT)?:0));
        held_json(200,snc_held_list($p,$user,filter_input(INPUT_GET,'page',FILTER_VALIDATE_INT)?:1));
    }
    if($method!=='POST')held_json(405,['ok'=>false,'message'=>'Method not allowed.']);
    if(!snc_verify_csrf(is_string($_SERVER['HTTP_X_CSRF_TOKEN']??null)?$_SERVER['HTTP_X_CSRF_TOKEN']:null))throw new RuntimeException('Session expired. Refresh and try again.',403);
    $data=json_decode(file_get_contents('php://input'),true);if(!is_array($data))throw new InvalidArgumentException('Invalid request.');
    if(($data['action']??'save')==='dismiss'){$ref=snc_held_reference($data);if(!$ref)throw new InvalidArgumentException('Choose a held cart.');held_json(200,snc_held_dismiss($p,$user,$ref));}
    if(($data['action']??'save')!=='save')throw new InvalidArgumentException('Choose a valid action.');
    held_json(200,snc_held_save($p,$user,$data));
}catch(InvalidArgumentException $e){held_json(422,['ok'=>false,'message'=>$e->getMessage()]);}
catch(Throwable $e){$code=!($e instanceof PDOException)&&in_array($e->getCode(),[403,404,409],true)?$e->getCode():503;held_json($code,['ok'=>false,'message'=>$code===503?'Unable to confirm the hold. Retry the same request.':$e->getMessage()]);}

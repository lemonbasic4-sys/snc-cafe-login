<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

header('Content-Type: application/json; charset=UTF-8');

function snc_kitchen_json(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    snc_kitchen_json(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

$user = snc_current_user();
if ($user === null) {
    snc_kitchen_json(401, ['ok' => false, 'message' => 'Authentication required.']);
}

if (($user['role'] ?? '') !== 'kitchen') {
    snc_kitchen_json(403, ['ok' => false, 'message' => 'Only kitchen staff can update preparation status.']);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
if (!snc_verify_csrf(is_string($csrfToken) ? $csrfToken : null)) {
    snc_kitchen_json(403, ['ok' => false, 'message' => 'Session expired. Refresh and try again.']);
}

$payload = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($payload)) {
    snc_kitchen_json(400, ['ok' => false, 'message' => 'Invalid request payload.']);
}

require_once __DIR__.'/../includes/kitchen-preparation.php';
try {
    snc_kitchen_json(200,snc_kitchen_prepare(snc_get_db(),$user,$payload));
} catch (InvalidArgumentException $e) {
    snc_kitchen_json(422,['ok'=>false,'message'=>$e->getMessage()]);
} catch (Throwable $e) {
    $code=!($e instanceof PDOException)&&in_array($e->getCode(),[403,409],true)?$e->getCode():500;
    snc_kitchen_json($code,['ok'=>false,'message'=>$code===500?'Unable to confirm preparation. Refresh the queue before retrying.':$e->getMessage()]);
}

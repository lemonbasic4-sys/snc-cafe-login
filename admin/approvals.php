<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';require_once __DIR__.'/../includes/auth.php';require_once __DIR__.'/../includes/cashier-view.php';require_once __DIR__.'/../includes/void-requests.php';
$user=snc_require_auth(['admin']);$csrfToken=snc_csrf_token();header('Cache-Control: no-store');
if(($_GET['kind']??'')==='discount'){require __DIR__.'/../includes/discount-approvals-page.php';exit;}
$status=is_string($_GET['status']??null)?$_GET['status']:'pending';if(!in_array($status,['pending','approved','rejected','all'],true))$status='pending';
$search=is_string($_GET['search']??null)?mb_substr(trim($_GET['search']),0,120):'';
$page=max(1,(int)(filter_input(INPUT_GET,'page',FILTER_VALIDATE_INT)?:1));$selectedId=filter_input(INPUT_GET,'request_id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
$error='';$report=null;$counts=null;$selected=null;$flash=snc_pop_flash();
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        if(!snc_verify_csrf(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:null))throw new RuntimeException('Session expired. Refresh and try again.',403);
        if(!$selectedId||(string)$selectedId!==($_POST['request_id']??''))throw new InvalidArgumentException('Review the request shown on this page.');
        $result=snc_review_void_request(snc_get_db(),$user,$_POST);snc_set_flash('success',$result['message'],'Request Reviewed');
        header('Location: approvals.php?'.http_build_query(['status'=>$status,'search'=>$search,'page'=>$page,'request_id'=>$selectedId]),true,303);exit;
    }catch(InvalidArgumentException $e){http_response_code(422);$error=$e->getMessage();}
    catch(RuntimeException $e){$code=!($e instanceof PDOException)&&in_array($e->getCode(),[403,404,409],true)?$e->getCode():503;http_response_code($code);$error=$code===503?'Unable to confirm the result. Refresh this request before trying again.':$e->getMessage();}
}
try{
    $pdo=snc_get_db();$where=[];$params=[];
    if($status!=='all'){$where[]='r.status=?';$params[]=$status;}
    if($search!==''){$where[]='(LOCATE(?,o.order_number)>0 OR LOCATE(?,r.requester_name)>0)';$params[]=$search;$params[]=$search;}
    $sql=' FROM order_void_requests r JOIN orders o ON o.id=r.order_id';$filter=$where?' WHERE '.implode(' AND ',$where):'';
    $q=$pdo->prepare('SELECT COUNT(*)'.$sql.$filter);$q->execute($params);$total=(int)$q->fetchColumn();$pages=max(1,(int)ceil($total/10));$page=min($page,$pages);$offset=($page-1)*10;
    $q=$pdo->prepare('SELECT r.*,o.order_number,o.total_amount,o.kitchen_status,o.payment_status'.$sql.$filter." ORDER BY r.created_at DESC,r.id DESC LIMIT 10 OFFSET $offset");$q->execute($params);$rows=$q->fetchAll();$report=true;
    $counts=['pending'=>0,'approved'=>0,'rejected'=>0];foreach($pdo->query('SELECT status,COUNT(*) AS n FROM order_void_requests GROUP BY status') as $row)$counts[$row['status']]=(int)$row['n'];
    $counts['all']=array_sum($counts);
    if($selectedId){$q=$pdo->prepare('SELECT r.*,o.order_number,o.total_amount,o.kitchen_status,o.payment_status'.$sql.' WHERE r.id=?');$q->execute([$selectedId]);$selected=$q->fetch();
        $returnLines=$selected && $selected['status']==='pending' ? snc_void_stock_lines($pdo,(int)$selected['order_id'],$selected['kitchen_status']) : [];
        if(!$selected){http_response_code(404);$error='Request not found.';}}
}catch(Throwable $e){http_response_code(503);$error='Approval records are unavailable. Please try again.';}
function approval_url(array $changes=[]): string {global $status,$search,$page;return '?'.http_build_query(array_replace(['status'=>$status,'search'=>$search,'page'=>$page],$changes));}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Approvals | SNC 2018 Café &amp; Resto</title>
<link rel="icon" type="image/svg+xml" href="../assets/images/snc-dreamcatcher-emblem.svg">
<link rel="stylesheet" href="../assets/css/snc-tokens.css?v=1.0"><link rel="stylesheet" href="../assets/css/snc-pos.css?v=3.8"><link rel="stylesheet" href="../assets/css/snc-navigation.css?v=1.4"><link rel="stylesheet" href="../assets/css/snc-dashboard.css?v=1.13"><link rel="stylesheet" href="../assets/css/snc-menu.css?v=1.4"><link rel="stylesheet" href="../assets/css/snc-approvals.css?v=1.4"><link rel="stylesheet" href="../assets/css/snc-notifications.css?v=1.0">
<script src="../assets/js/snc-navigation.js?v=1.0" defer></script><script src="../assets/js/snc-notifications.js?v=1.0" defer></script><script src="../assets/js/snc-void-order.js?v=1.0" defer></script><script src="../assets/js/snc-void-request.js?v=1.1" defer></script><script src="../assets/js/snc-order-details.js?v=2.1" defer></script>
<script src="../assets/js/snc-approvals.js?v=1.1" defer></script>
</head><body<?= $flash?' data-snc-flash="'.snc_cashier_escape(json_encode($flash)).'"':'' ?>><div class="snc-shell" id="snc-shell"><?php $adminPage='approvals';require __DIR__.'/../includes/admin-shell.php'; ?><main class="snc-dashboard snc-owner-overview snc-menu-workspace">
<section class="snc-dashboard__header"><div class="snc-approval-hero-title">
<span class="snc-overview-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10m-7 8 4 4 9-10"/></svg></span>
<div><h1 class="snc-dashboard__title">Approvals</h1><p class="snc-dashboard__subtitle">Review cashier void requests and record your decision.</p></div></div><a class="snc-menu-button" href="<?= snc_cashier_escape(approval_url(['request_id'=>$selectedId?:null])) ?>"><span class="snc-menu-hero-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5m-4-4a8 8 0 0 1 13-2l2 3M4 15l2 3a8 8 0 0 0 13-2"/></svg></span>Refresh</a></section>
<?php if ($counts !== null): ?>
<nav class="snc-approval-status-grid" aria-label="Request status">
  <?php foreach ([
      'pending' => ['Pending Requests', 'M7 3h10M7 21h10M8 3v3l4 6-4 6v3m8-18v3l-4 6 4 6v3'],
      'approved' => ['Approved Requests', 'm5 12 4 4L19 6'],
      'rejected' => ['Rejected Requests', 'm6 6 12 12M18 6 6 18'],
      'all' => ['All Requests', 'm12 3 9 5-9 5-9-5 9-5zm-9 9 9 5 9-5m-18 5 9 5 9-5'],
  ] as $value => [$label, $path]): ?>
    <a class="snc-approval-status" data-request-status="<?= $value ?>" href="<?= snc_cashier_escape(approval_url(['status' => $value, 'page' => 1])) ?>"<?= $status === $value ? ' aria-current="page"' : '' ?>>
      <span class="snc-approval-status-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $path ?>"/></svg></span>
      <span><?= $label ?><strong><?= number_format($counts[$value]) ?></strong></span>
    </a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
<nav class="snc-approval-tabs" aria-label="Request type">
  <a aria-current="page" href="approvals.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18H5z M8 8h8 M8 12h8 M8 16h5"/></svg>Void Requests</a>
  <a href="approvals.php?kind=discount"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12 12 20 3 11V3h8l9 9Z"/><circle cx="7.5" cy="7.5" r="1"/></svg>Discount Requests</a>
</nav>
<?php if($error): ?><p class="snc-menu-error" role="alert"><?= snc_cashier_escape($error) ?></p><?php endif; ?>
<?php if($report): ?>
<section class="snc-card snc-menu-panel">
<form class="snc-menu-filters snc-approval-search" method="get"><input type="hidden" name="status" value="<?= $status ?>"><label>Order / Requested by<span class="snc-approval-search-field"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg><input name="search" maxlength="120" value="<?= snc_cashier_escape($search) ?>" placeholder="Enter order number or cashier name"></span></label><button class="snc-menu-button snc-menu-button--primary" type="submit">Search</button><a class="snc-menu-button" href="?status=<?= $status ?>">Reset</a></form></section>
<section class="snc-card snc-menu-panel"><div class="snc-menu-results"><h2><span class="snc-overview-icon snc-overview-heading-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10m-7 8 4 4 9-10"/></svg></span>Void Requests <span class="snc-menu-count"><?= $total ?></span></h2><span>Page <?= $page ?> of <?= $pages ?></span></div><p class="snc-menu-hint">Pending requests leave orders paid and active. Review stock returns before approval. Refunds are handled separately.</p><div class="snc-orders-scroll" role="region" aria-label="Void requests" tabindex="0"><table class="snc-orders-table"><thead><tr><th>Order / Requested at</th><th>Requested by</th><th>Reason</th><th>Total</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php if(!$rows): ?><tr><td colspan="6" class="snc-approval-empty">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5H6a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-3M9 3h6v5H9z M8 12h8 M8 16h8"/></svg>
  <strong>No <?= $status==='all'?'':snc_cashier_escape($status).' ' ?>void requests found.</strong>
  <?php if ($search !== ''): ?><p>Try a different order number or cashier name.</p>
  <?php elseif ($status === 'pending'): ?><p>There are currently no void requests that require your approval.</p><?php endif; ?>
</td></tr><?php endif; ?>
<?php foreach($rows as $row): ?><tr><td><?= snc_cashier_escape($row['order_number']) ?><br><small><?= snc_cashier_escape($row['created_at']) ?></small></td><td><?= snc_cashier_escape($row['requester_name']) ?></td><td class="snc-approval-reason"><?= snc_cashier_escape($row['reason']) ?></td><td><?= snc_cashier_money($row['total_amount']) ?></td><td><span class="snc-status-pill" data-status="<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></td><td><a class="snc-menu-button" data-approval-review href="<?= snc_cashier_escape(approval_url(['request_id'=>$row['id']])) ?>"><?= $row['status']==='pending'?'Review Request':'View Decision' ?></a></td></tr><?php endforeach; ?></tbody></table></div>
<nav class="snc-menu-pagination" aria-label="Request pages"><?php if($page>1): ?><a class="snc-menu-button" href="<?= snc_cashier_escape(approval_url(['page'=>$page-1])) ?>">Previous</a><?php endif; ?><?php if($page<$pages): ?><a class="snc-menu-button" href="<?= snc_cashier_escape(approval_url(['page'=>$page+1])) ?>">Next</a><?php endif; ?></nav></section>
<?php endif; ?>
<?php if($selected): require __DIR__.'/../includes/approval-review.php'; endif; ?>
<?php $sncOrderDialogReadOnly=true;require __DIR__.'/../includes/cashier-order-dialog.php'; ?></main></div></div></body></html>

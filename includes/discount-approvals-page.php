<?php
require_once __DIR__.'/discounts.php';
$error='';$flash=snc_pop_flash();$rows=[];$selected=null;$status=is_string($_GET['status']??null)?$_GET['status']:'pending';if(!in_array($status,['pending','approved','rejected','cancelled','all'],true))$status='pending';
$selectedId=filter_input(INPUT_GET,'request_id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
$search=is_string($_GET['search']??null)?mb_substr(trim($_GET['search']),0,120):'';$page=max(1,(int)(filter_input(INPUT_GET,'page',FILTER_VALIDATE_INT)?:1));$pages=1;
function discount_approval_url(array $changes=[]): string {global $status,$search,$page;return '?'.http_build_query(array_replace(['kind'=>'discount','status'=>$status,'search'=>$search,'page'=>$page],$changes));}
if($_SERVER['REQUEST_METHOD']==='POST')try{
 if(!snc_verify_csrf(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:null))throw new RuntimeException('Session expired. Refresh before reviewing.',403);
 if((string)$selectedId!==($_POST['request_id']??''))throw new InvalidArgumentException('Review the selected request.');
 $result=snc_discount_review(snc_get_db(),$user,$_POST);snc_set_flash('success',$result['message'],'Discount Reviewed');header('Location: approvals.php'.discount_approval_url(['request_id'=>$selectedId]),true,303);exit;
}catch(Throwable $e){$code=$e instanceof InvalidArgumentException?422:(!($e instanceof PDOException)&&in_array($e->getCode(),[403,404,409],true)?$e->getCode():503);http_response_code($code);$error=$code===503?'Unable to confirm the decision. Refresh before retrying.':$e->getMessage();}
try{
 $p=snc_get_db();$where=[];$params=[];if($status!=='all'){$where[]='status=?';$params[]=$status;}if($search!==''){$where[]='(LOCATE(?,requester_name)>0 OR LOCATE(?,discount_name)>0)';$params[]=$search;$params[]=$search;}$filter=$where?' WHERE '.implode(' AND ',$where):'';
 $q=$p->prepare('SELECT COUNT(*) FROM discount_requests'.$filter);$q->execute($params);$total=(int)$q->fetchColumn();$pages=max(1,(int)ceil($total/10));$page=min($page,$pages);$offset=($page-1)*10;
 $q=$p->prepare('SELECT * FROM discount_requests'.$filter." ORDER BY id DESC LIMIT 10 OFFSET $offset");$q->execute($params);$rows=$q->fetchAll();
 if($selectedId){$q=$p->prepare('SELECT * FROM discount_requests WHERE id=?');$q->execute([$selectedId]);$selected=$q->fetch();if(!$selected){http_response_code(404);$error='Request not found.';}}
}catch(Throwable $e){http_response_code(503);$error='Discount requests are unavailable.';}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Discount Approvals | SNC 2018</title><link rel="stylesheet" href="../assets/css/snc-tokens.css?v=1.0"><link rel="stylesheet" href="../assets/css/snc-pos.css?v=2.5"><link rel="stylesheet" href="../assets/css/snc-navigation.css?v=1.4"><link rel="stylesheet" href="../assets/css/snc-dashboard.css?v=1.13"><link rel="stylesheet" href="../assets/css/snc-menu.css?v=1.4"><link rel="stylesheet" href="../assets/css/snc-discounts.css?v=1.2"><link rel="stylesheet" href="../assets/css/snc-approvals.css?v=1.3"><script src="../assets/js/snc-navigation.js?v=1.0" defer></script><link rel="stylesheet" href="../assets/css/snc-table-pagination.css?v=1"><script src="../assets/js/snc-table-pagination.js?v=1" defer></script></head><body<?= $flash?' data-snc-flash="'.snc_cashier_escape(json_encode($flash)).'"':'' ?>><div class="snc-shell" id="snc-shell"><?php $adminPage='approvals';require __DIR__.'/admin-shell.php'; ?><main class="snc-dashboard snc-owner-overview snc-menu-workspace snc-discount-workspace">
<section class="snc-dashboard__header"><div><h1 class="snc-dashboard__title">Approvals</h1><p class="snc-dashboard__subtitle">Review discounts before the cashier accepts payment.</p></div><a class="snc-menu-button" href="discounts.php"><span class="snc-menu-hero-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20 20 4M7 7h.01M17 17h.01"/></svg></span>Manage Discounts</a></section>
<nav class="snc-approval-tabs" aria-label="Request type">
  <a href="approvals.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18H5z M8 8h8 M8 12h8 M8 16h5"/></svg>Void Requests</a>
  <a aria-current="page" href="?kind=discount"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12 12 20 3 11V3h8l9 9Z"/><circle cx="7.5" cy="7.5" r="1"/></svg>Discount Requests</a>
</nav>
<?php if($error): ?><p class="snc-menu-error" role="alert"><?= snc_cashier_escape($error) ?></p><?php endif; ?>
<?php if($selected): $r=$selected; ?>
<section class="snc-card snc-menu-panel snc-discount-detail">
  <div class="snc-discount-section-head"><h2 class="snc-card__title">Discount Request #<?= (int)$r['id'] ?></h2><span class="snc-discount-status" data-status="<?= snc_cashier_escape($r['status']) ?>"><?= ucfirst($r['status']) ?></span></div>
  <dl class="snc-discount-facts">
    <div><dt>Requested by</dt><dd><?= snc_cashier_escape($r['requester_name']) ?></dd></div>
    <div><dt>Requested at</dt><dd><?= snc_cashier_escape($r['created_at']) ?><small>UTC+08:00</small></dd></div>
    <div><dt>Order type</dt><dd><?= $r['order_type']==='takeout'?'Takeout':'Dine-In' ?></dd></div>
    <div><dt>Table / Customer</dt><dd><?= snc_cashier_escape($r['table_or_note']?:'—') ?></dd></div>
  </dl>
  <div class="snc-discount-note"><h3>Request reason</h3><p><?= snc_cashier_escape($r['reason']) ?></p></div>
  <div class="snc-orders-scroll" role="region" aria-label="Requested cart items" tabindex="0"><table data-table-pagination class="snc-orders-table snc-discount-table snc-discount-items"><thead><tr><th scope="col">Item</th><th scope="col" class="snc-discount-number">Quantity</th><th scope="col" class="snc-discount-number">Unit Price</th></tr></thead><tbody>
  <?php foreach(json_decode($r['items_json'],true)??[] as $item): ?><tr><td><?= snc_cashier_escape($item['name']) ?></td><td class="snc-discount-number"><?= (int)$item['qty'] ?></td><td class="snc-discount-number"><?= snc_cashier_money($item['price']/100) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <div class="snc-discount-summary"><div class="snc-discount-description"><span>Requested discount</span><strong><?= snc_cashier_escape($r['discount_name']) ?></strong><span><?= $r['discount_type']==='percent'?snc_cashier_escape($r['discount_value']).'%':snc_cashier_money($r['discount_value']) ?></span></div>
    <dl class="snc-discount-totals"><div><dt>Subtotal</dt><dd><?= snc_cashier_money($r['subtotal']) ?></dd></div><div><dt>Discount</dt><dd>−<?= snc_cashier_money($r['discount_amount']) ?></dd></div><div class="snc-discount-totals__total"><dt>Total after discount</dt><dd><?= snc_cashier_money((float)$r['subtotal']-(float)$r['discount_amount']) ?></dd></div></dl>
  </div>
  <?php if($r['status']==='pending'): ?>
  <div class="snc-discount-decision"><p class="snc-menu-hint">Approval applies once to this exact cart. It does not charge the customer or send an order to the kitchen.</p><form method="post" class="snc-discount-decision-form"><input type="hidden" name="csrf_token" value="<?= snc_cashier_escape($csrfToken) ?>"><input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>"><label>Decision note <span class="snc-discount-field-hint">(required for rejection)</span><input name="reason" maxlength="240" value="<?= snc_cashier_escape(is_string($_POST['reason']??null)?$_POST['reason']:'') ?>"></label><div class="snc-menu-actions"><button class="snc-menu-button snc-menu-button--primary" name="decision" value="approved">Approve Discount</button><button class="snc-menu-button" name="decision" value="rejected">Reject Request</button></div></form></div>
  <?php elseif($r['status']==='cancelled'): ?><div class="snc-discount-decision"><p class="snc-menu-hint">The cashier removed this request. It cannot be approved or used for payment.</p></div>
  <?php else: ?>
  <div class="snc-discount-decision"><h3>Owner decision</h3><p class="snc-discount-reviewer"><?= snc_cashier_escape($r['reviewer_name']) ?> · <?= snc_cashier_escape($r['reviewed_at']) ?></p><p><?= snc_cashier_escape($r['decision_reason']) ?></p>
  <?php if($r['used_order_id']): ?><a class="snc-menu-button" href="order.php?order_id=<?= (int)$r['used_order_id'] ?>">View Paid Order</a><?php elseif($r['status']==='approved'): ?><p class="snc-menu-hint">Ready for checkout. Cart or discount changes require a new approval.</p><?php endif; ?></div>
  <?php endif; ?>
</section>
<?php endif; ?>
<section class="snc-card snc-menu-panel snc-discount-list">
  <nav class="snc-menu-actions" aria-label="Request status"><?php foreach(['pending','approved','rejected','cancelled','all'] as $value): ?><a class="snc-menu-button<?= $status===$value?' snc-menu-button--primary':'' ?>" href="<?= snc_cashier_escape(discount_approval_url(['status'=>$value,'page'=>1])) ?>"<?= $status===$value?' aria-current="page"':'' ?>><?= ucfirst($value) ?></a><?php endforeach; ?></nav>
  <form method="get" class="snc-menu-filters snc-discount-search"><input type="hidden" name="kind" value="discount"><input type="hidden" name="status" value="<?= $status ?>"><label>Discount / Requested by<input name="search" maxlength="120" placeholder="Discount name or cashier name" value="<?= snc_cashier_escape($search) ?>"></label><button class="snc-menu-button">Search</button><a class="snc-menu-button" href="<?= snc_cashier_escape(discount_approval_url(['search'=>'','page'=>1])) ?>">Reset</a></form>
  <div class="snc-discount-section-head"><h2 class="snc-card__title"><span class="snc-overview-icon snc-overview-heading-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10m-7 8 4 4 9-10"/></svg></span>Discount Requests <span class="snc-menu-count"><?= $total??0 ?></span></h2><span class="snc-menu-hint">Page <?= $page ?> of <?= $pages ?></span></div>
  <div class="snc-orders-scroll" role="region" aria-label="Discount requests" tabindex="0"><table class="snc-orders-table snc-discount-table"><thead><tr><th scope="col">Discount / Requested at</th><th scope="col">Cashier</th><th scope="col" class="snc-discount-number">Subtotal</th><th scope="col" class="snc-discount-number">Discount</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead><tbody>
  <?php if(!$rows): ?><tr><td colspan="6">No matching discount requests.</td></tr><?php endif; ?>
  <?php foreach($rows as $r): ?><tr><td><strong><?= snc_cashier_escape($r['discount_name']) ?></strong><small class="snc-discount-secondary"><?= snc_cashier_escape($r['created_at']) ?></small></td><td><?= snc_cashier_escape($r['requester_name']) ?></td><td class="snc-discount-number"><?= snc_cashier_money($r['subtotal']) ?></td><td class="snc-discount-number">−<?= snc_cashier_money($r['discount_amount']) ?></td><td><span class="snc-discount-status" data-status="<?= snc_cashier_escape($r['status']) ?>"><?= ucfirst($r['status']) ?></span><?php if($r['used_order_id']): ?><small class="snc-discount-secondary">Used at checkout</small><?php endif; ?></td><td><a class="snc-menu-button" href="<?= snc_cashier_escape(discount_approval_url(['request_id'=>$r['id']])) ?>"><?= $r['status']==='pending'?'Review Request':'View Decision' ?></a></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <nav class="snc-menu-pagination" aria-label="Request pages"><?php foreach([-1=>'Previous',1=>'Next'] as $delta=>$label): if($page+$delta<1||$page+$delta>$pages)continue; ?><a class="snc-menu-button" href="<?= snc_cashier_escape(discount_approval_url(['page'=>$page+$delta])) ?>"><?= $label ?></a><?php endforeach; ?></nav>
</section>
</main></div></div></body></html>

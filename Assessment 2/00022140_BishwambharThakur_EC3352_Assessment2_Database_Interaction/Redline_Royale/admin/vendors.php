<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $userId = (int)($_POST['user_id'] ?? 0);
    $status = $_POST['status'] ?? 'pending';
    if (!in_array($status, ['pending','active','rejected'], true)) $status = 'pending';
    if ($userId > 0) {
        $st = $pdo->prepare("UPDATE vendor_profiles SET status=? WHERE user_id=? AND user_id IN (SELECT user_id FROM users WHERE role='vendor')");
        $st->execute([$status, $userId]);
        flash($st->rowCount() ? 'Vendor account status updated.' : 'No change made.');
    }
    header('Location: '.app_url('admin/vendors.php')); exit;
}

$st = $pdo->prepare("SELECT u.user_id,u.full_name,u.email,u.phone,u.created_at,
       v.business_name,v.owner_name,v.address,v.status vendor_status,
       (SELECT COUNT(*) FROM products p WHERE p.vendor_id=u.user_id) products,
       (SELECT COALESCE(SUM(i.quantity*i.unit_price),0) FROM order_items i WHERE i.vendor_id=u.user_id) sales
       FROM users u LEFT JOIN vendor_profiles v ON v.user_id=u.user_id
       WHERE u.role='vendor' ORDER BY u.created_at DESC");
$st->execute();
$vendors = $st->fetchAll();

$pageClass = 'admin-premium-page';
$pageTitle = 'Admin vendors';
include __DIR__.'/../includes/header.php';
?>
<section class="admin-premium-hero">
  <div>
    <p class="admin-premium-kicker">Redline Royale · Administration</p>
    <h1>Vendor partners</h1>
    <p>Business profiles, catalogue size and sales for every seller on the platform.</p>
  </div>
  <div class="admin-premium-monogram" aria-hidden="true"><span>RR</span><small>Atelier</small></div>
</section>

<div class="admin-premium-stats" aria-label="Vendor summary">
  <article class="admin-premium-stat"><span>Vendors</span><strong><?=count($vendors)?></strong><small>Registered makers</small></article>
  <article class="admin-premium-stat"><span>Listings</span><strong><?=array_sum(array_column($vendors,'products'))?></strong><small>Products across all shops</small></article>
  <article class="admin-premium-stat"><span>Sales value</span><strong>Rs. <?=number_format(array_sum(array_column($vendors,'sales')),2)?></strong><small>All vendor orders</small></article>
</div>

<section class="admin-premium-collection">
  <div class="admin-premium-collection-head">
    <div><p class="admin-premium-kicker">Partners</p><h2>All vendors <span class="admin-premium-count"><?=count($vendors)?></span></h2></div>
  </div>
  <?php if (!$vendors): ?>
    <p class="notice" role="status">No vendor accounts have registered yet.</p>
  <?php else: ?>
  <div class="table-scroll" role="region" aria-label="Vendor accounts" tabindex="0">
    <table>
      <thead><tr><th>Business</th><th>Owner</th><th>Email</th><th>Phone</th><th>Products</th><th>Sales</th><th>Account</th></tr></thead>
      <tbody>
      <?php foreach ($vendors as $v): ?>
        <tr>
          <td><strong><?=e($v['business_name'] ?: $v['full_name'])?></strong><br><small><?=e($v['address'] ?: 'Kathmandu')?></small></td>
          <td><?=e($v['owner_name'] ?: $v['full_name'])?></td>
          <td><?=e($v['email'])?></td>
          <td><?=e($v['phone'] ?: '—')?></td>
          <td><?=(int)$v['products']?></td>
          <td>Rs. <?=number_format((float)$v['sales'],2)?></td>
          <td><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="user_id" value="<?=(int)$v['user_id']?>"><select name="status" aria-label="Vendor account status"><?php foreach(['active'=>'Active','pending'=>'Pending','rejected'=>'Rejected'] as $key=>$label):?><option value="<?=$key?>" <?=$v['vendor_status']===$key?'selected':''?>><?=$label?></option><?php endforeach;?></select><button>Save</button></form></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
<?php include __DIR__.'/../includes/footer.php'; ?>

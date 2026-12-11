<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $userId = (int)($_POST['user_id'] ?? 0);
    $status = ($_POST['status'] ?? '') === 'active' ? 'active' : 'inactive';
    if ($userId > 0) {
        $st = $pdo->prepare("UPDATE users SET status=? WHERE user_id=? AND role='customer'");
        $st->execute([$status, $userId]);
        flash($st->rowCount() ? 'Customer account updated.' : 'No change made.');
    }
    header('Location: '.app_url('admin/customers.php')); exit;
}

$q = trim((string)($_GET['q'] ?? ''));
$where = "u.role='customer'";
$args = [];
if ($q !== '') { $where .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)'; $args = ["%$q%", "%$q%"]; }
$countSt = $pdo->prepare("SELECT COUNT(*) FROM users u WHERE $where");
$countSt->execute($args);
$totalCustomers = (int)$countSt->fetchColumn();
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$pageCount = max(1, (int)ceil($totalCustomers / $perPage));
$page = min($page, $pageCount);
$offset = ($page - 1) * $perPage;
$st = $pdo->prepare("SELECT u.user_id,u.full_name,u.email,u.phone,u.created_at,u.status,
       (SELECT COUNT(*) FROM orders o WHERE o.customer_id=u.user_id) orders,
       (SELECT COALESCE(SUM(o.total),0) FROM orders o WHERE o.customer_id=u.user_id AND o.status<>'discarded') spent
       FROM users u WHERE $where ORDER BY u.created_at DESC LIMIT $perPage OFFSET $offset");
$st->execute($args);
$customers = $st->fetchAll();

$pageClass = 'admin-premium-page';
$pageTitle = 'Admin customers';
include __DIR__.'/../includes/header.php';
?>
<section class="admin-premium-hero">
  <div>
    <p class="admin-premium-kicker">Redline Royale · Administration</p>
    <h1>Customer accounts</h1>
    <p>Every registered shopper, their order history and lifetime spend on the platform.</p>
  </div>
  <div class="admin-premium-monogram" aria-hidden="true"><span>RR</span><small>Atelier</small></div>
</section>

<div class="admin-premium-stats" aria-label="Customer summary">
  <article class="admin-premium-stat"><span>Customers</span><strong><?=$totalCustomers?></strong><small>Matching this view</small></article>
  <article class="admin-premium-stat"><span>Orders</span><strong><?=array_sum(array_column($customers,'orders'))?></strong><small>Placed by these accounts</small></article>
  <article class="admin-premium-stat"><span>Order value</span><strong>Rs. <?=number_format(array_sum(array_column($customers,'spent')),2)?></strong><small>Lifetime spend</small></article>
</div>

<section class="admin-premium-collection">
  <div class="admin-premium-collection-head">
    <div><p class="admin-premium-kicker">Directory</p><h2>All customers <span class="admin-premium-count"><?=count($customers)?></span></h2></div>
    <form method="get" action="<?= e(app_url('admin/customers.php')) ?>" role="search">
      <input type="search" name="q" value="<?=e($q)?>" placeholder="Search name or email" aria-label="Search customers">
      <button class="button" type="submit">Search</button>
    </form>
  </div>
  <?php if (!$customers): ?>
    <p class="notice" role="status">No customers match this search.</p>
  <?php else: ?>
  <div class="table-scroll" role="region" aria-label="Customer accounts" tabindex="0">
    <table>
      <thead><tr><th>Customer</th><th>Email</th><th>Phone</th><th>Orders</th><th>Total spent</th><th>Status</th><th>Joined</th></tr></thead>
      <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td><strong><?=e($c['full_name'])?></strong></td>
          <td><?=e($c['email'])?></td>
          <td><?=e($c['phone'] ?: '—')?></td>
          <td><?=(int)$c['orders']?></td>
          <td>Rs. <?=number_format((float)$c['spent'],2)?></td>
      <td><form method="post" class="customer-status-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="user_id" value="<?=(int)$c['user_id']?>"><select name="status" aria-label="Customer account status"><option value="active" <?=$c['status']==='active'?'selected':''?>>Active</option><option value="inactive" <?=$c['status']!=='active'?'selected':''?>>Inactive</option></select><button>Save</button></form></td>
          <td><?=e(date('d M Y', strtotime($c['created_at'])))?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pageCount > 1): ?><nav class="customer-pagination" aria-label="Customer list pages">
    <?php if ($page > 1): ?><a class="button button-secondary" href="?<?=http_build_query(['q'=>$q,'page'=>$page-1])?>">Previous</a><?php endif; ?>
    <span>Page <?=$page?> of <?=$pageCount?></span>
    <?php if ($page < $pageCount): ?><a class="button button-secondary" href="?<?=http_build_query(['q'=>$q,'page'=>$page+1])?>">Next</a><?php endif; ?>
  </nav><?php endif; ?>
  <?php endif; ?>
</section>
<?php include __DIR__.'/../includes/footer.php'; ?>

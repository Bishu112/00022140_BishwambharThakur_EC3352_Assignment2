<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['vendor']);
$vendorId = (int)signed_in()['user_id'];
$name = (string)signed_in()['full_name'];
$initials = strtoupper(substr(preg_replace('/\s+/', ' ', trim($name)), 0, 1));

$st = $pdo->prepare("SELECT COUNT(*) total,SUM(status='active') active,SUM(status='inactive') inactive FROM products WHERE vendor_id=?");
$st->execute([$vendorId]); $catalog = $st->fetch();
$products = (int)$catalog['active'];

$st = $pdo->prepare("SELECT COALESCE(SUM(i.quantity),0) units,COALESCE(SUM(i.quantity*i.unit_price),0) revenue FROM order_items i JOIN orders o ON o.order_id=i.order_id WHERE i.vendor_id=? AND o.created_at>=DATE_FORMAT(CURRENT_DATE,'%Y-%m-01') AND o.status<>'discarded'");
$st->execute([$vendorId]); $sales = $st->fetch(); $sales['revenue'] = revenue_total($pdo, date('Y-m-01'), null, $vendorId);

$st = $pdo->prepare("SELECT COUNT(DISTINCT o.order_id) FROM orders o JOIN order_items i ON i.order_id=o.order_id WHERE i.vendor_id=? AND o.status='placed'");
$st->execute([$vendorId]); $pending = (int)$st->fetchColumn();

$st = $pdo->prepare("SELECT COALESCE(SUM(i.quantity),0) units,COALESCE(SUM(i.quantity*i.unit_price),0) earnings FROM order_items i JOIN orders o ON o.order_id=i.order_id WHERE i.vendor_id=? AND o.status<>'discarded'");
$st->execute([$vendorId]); $lifetime = $st->fetch(); $lifetime['earnings'] = revenue_total($pdo, null, null, $vendorId);

$st = $pdo->prepare('SELECT p.product_id,p.title,p.image_url,SUM(i.quantity) units,SUM(i.quantity*i.unit_price) revenue FROM products p JOIN order_items i ON i.product_id=p.product_id WHERE p.vendor_id=? GROUP BY p.product_id,p.title,p.image_url ORDER BY units DESC LIMIT 4');
$st->execute([$vendorId]); $bestSellers = $st->fetchAll();

$st = $pdo->prepare('SELECT o.order_id,o.status,o.created_at,u.full_name, SUM(i.quantity*i.unit_price) vendor_total FROM orders o JOIN order_items i ON i.order_id=o.order_id JOIN users u ON u.user_id=o.customer_id WHERE i.vendor_id=? GROUP BY o.order_id,o.status,o.created_at,u.full_name ORDER BY o.created_at DESC LIMIT 5');
$st->execute([$vendorId]); $orders = $st->fetchAll();

$st = $pdo->prepare('SELECT p.title,COUNT(*) views FROM product_views v JOIN products p ON p.product_id=v.product_id WHERE p.vendor_id=? GROUP BY p.product_id ORDER BY views DESC LIMIT 3');
$st->execute([$vendorId]); $topViewed = $st->fetchAll();

$st = $pdo->prepare("SELECT DATE_FORMAT(o.created_at,'%Y-%m') ym, SUM(i.quantity*i.unit_price) total FROM order_items i JOIN orders o ON o.order_id=i.order_id WHERE i.vendor_id=? AND o.status<>'discarded' AND o.created_at>=DATE_SUB(CURRENT_DATE, INTERVAL 5 MONTH) GROUP BY ym");
$st->execute([$vendorId]); $rawMonths = [];
foreach ($st->fetchAll() as $row) { $rawMonths[$row['ym']] = (float)$row['total']; }
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("first day of -$i months"));
    $months[] = ['label'=>date('M', strtotime($key.'-01')), 'value'=>$rawMonths[$key] ?? 0.0];
}
$peak = max(1.0, max(array_column($months, 'value')));

$profile = $pdo->prepare('SELECT business_name FROM vendor_profiles WHERE user_id=?');
$profile->execute([$vendorId]); $business = $profile->fetchColumn() ?: $name;

$pageTitle = 'Vendor dashboard';
$workspaceType = 'vendor';
$workspaceActive = 'Overview';
include __DIR__.'/../includes/header.php';
?>
<div class="portal">
  <header class="portal-head">
    <div>
      <p class="portal-kicker">Vendor portal / Overview</p>
      <?php $hr=(int)date('G'); $hello=$hr<12?'Good morning':($hr<18?'Good afternoon':'Good evening'); ?>
      <h1><?=$hello?>, <?=e(preg_replace('/\s+/', ' ', trim(explode(' ', $name)[0])))?>!</h1>
      <p class="portal-sub">Welcome back to your Redline Royale store. Here is what is happening today.</p>
    </div>
    <div class="portal-head-actions">
      <a class="portal-bell" href="<?= e(app_url('vendor/orders.php')) ?>" aria-label="<?=$pending?> pending order requests"><?=$pending?></a>
      <div class="portal-user"><span class="portal-avatar"><?=e($initials)?></span><span><strong><?=e($name)?></strong><small><?=e($business)?> · Vendor</small></span></div>
    </div>
  </header>

  <section class="portal-stats" aria-label="Store summary">
    <article class="portal-stat portal-stat--feature">
      <div class="portal-stat-top"><span>Total sales</span><span class="portal-pill portal-pill--light">This month</span></div>
      <strong>Rs. <?=number_format((float)$sales['revenue'], 2)?></strong>
      <small><?=number_format((int)$sales['units'])?> units sold this month</small>
    </article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Total products</span><span class="portal-pill"><?=number_format($products)?> active</span></div><strong><?=number_format((int)$catalog['total'])?></strong><small><?=number_format((int)$catalog['inactive'])?> inactive</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Total revenue</span><span class="portal-pill">Lifetime</span></div><strong>Rs. <?=number_format((float)$lifetime['earnings'], 2)?></strong><small><?=number_format((int)$lifetime['units'])?> units sold</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Pending orders</span><span class="portal-pill portal-pill--warn">Needs action</span></div><strong><?=number_format($pending)?></strong><small>Order requests waiting</small></article>
  </section>

  <div class="portal-grid">
    <section class="portal-panel portal-chart-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Analytics</p><h2>Sales overview</h2></div><span class="portal-pill">Last 6 months</span></header>
      <div class="portal-chart" role="img" aria-label="Monthly sales chart">
        <svg viewBox="0 0 640 210" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
          <?php for ($y = 30; $y <= 165; $y += 45): ?><line x1="30" y1="<?=$y?>" x2="620" y2="<?=$y?>" class="portal-gridline"/><?php endfor; ?>
          <?php foreach ($months as $i => $m): $h = round(($m['value'] / $peak) * 130); $x = 45 + $i * 96; $y = 165 - $h; ?>
          <rect x="<?=$x?>" y="<?=$y?>" width="52" height="<?=$h?>" rx="4" class="<?=$i === count($months) - 1 ? 'portal-bar portal-bar--current' : 'portal-bar'?>"/>
          <text x="<?=$x + 26?>" y="188" text-anchor="middle" class="portal-axis"><?=e($m['label'])?></text>
          <?php endforeach; ?>
        </svg>
      </div>
      <p class="portal-chart-note">Peak month: Rs. <?=number_format($peak, 2)?></p>
    </section>

    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Catalogue</p><h2>Best-selling products</h2></div><a href="<?= e(app_url('vendor/reports.php')) ?>">View report</a></header>
      <?php if (!$bestSellers): ?><p class="muted">No sales recorded yet.</p><?php else: ?>
      <ul class="portal-product-list">
        <?php foreach ($bestSellers as $p): ?>
        <li><span class="portal-thumb"><img src="<?=e(asset_url(product_image_url($p)))?>" alt="<?=e($p['title'])?>" loading="lazy"></span><span class="portal-product-name"><strong><?=e($p['title'])?></strong><small><?=(int)$p['units']?> sold · Rs. <?=number_format((float)$p['revenue'], 2)?></small></span></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
  </div>

  <div class="portal-grid portal-grid--lower">
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Operations</p><h2>Recent orders</h2></div><a href="<?= e(app_url('vendor/orders.php')) ?>">View all</a></header>
      <?php if (!$orders): ?><p class="muted">No orders yet. Customer orders will appear here.</p><?php else: ?>
      <div class="portal-table-wrap"><table class="portal-table"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Amount</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($orders as $o): ?><tr><td><?=e(format_order_number($o['order_id']))?></td><td><?=e($o['full_name'])?></td><td><?=e(date('d M Y', strtotime($o['created_at'])))?></td><td>Rs. <?=number_format((float)$o['vendor_total'], 2)?></td><td><span class="portal-status portal-status--<?=e(str_replace(' ', '-', $o['status']))?>"><?=e(ucfirst($o['status']))?></span></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <?php endif; ?>
    </section>

    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Shortcuts</p><h2>Quick actions</h2></div></header>
      <div class="portal-actions">
        <a class="button workspace-action" href="<?= e(app_url('vendor/products.php#add-product')) ?>">Add a product</a>
        <a class="button workspace-action" href="<?= e(app_url('vendor/products.php')) ?>">Manage inventory</a>
        <a class="button workspace-action" href="<?= e(app_url('vendor/orders.php')) ?>">Review order requests</a>
        <a class="button button-secondary workspace-action" href="<?= e(app_url('vendor/reports.php')) ?>">Sales &amp; reports</a>
      </div>
      <p class="portal-business">Business profile: <span class="status-active">Active</span><br><small><?=e($business)?></small></p>
      <p class="portal-mini-title">Most viewed</p>
      <?php if (!$topViewed): ?><p class="muted">No views recorded yet.</p><?php else: ?><ul class="portal-mini-list"><?php foreach ($topViewed as $v): ?><li><span><?=e($v['title'])?></span><span><?=(int)$v['views']?> views</span></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>

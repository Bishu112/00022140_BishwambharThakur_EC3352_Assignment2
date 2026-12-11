<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['customer']);
$customerId=(int)signed_in()['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $orderId = (int)($_POST['order_id'] ?? 0);
    $st = $pdo->prepare('SELECT status FROM orders WHERE order_id=? AND customer_id=?');
    $st->execute([$orderId, $customerId]);
    $current = $st->fetchColumn();
    if ($current === false) {
        flash('We could not find that order on your account.');
    } elseif (!in_array($current, ['placed', 'vendor accepted'], true)) {
        flash('Order #'.$orderId.' can no longer be cancelled. Please contact the store for help.');
    } else {
        $pdo->beginTransaction();
        $upd = $pdo->prepare("UPDATE orders SET status='discarded' WHERE order_id=? AND customer_id=? AND status IN ('placed','vendor accepted')");
        $upd->execute([$orderId, $customerId]);
        if ($upd->rowCount()) {
            $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id=?');
            $itemsStmt->execute([$orderId]);
            foreach ($itemsStmt->fetchAll() as $item) {
                if (!empty($item['product_id'])) {
                    $pdo->prepare('UPDATE products SET stock = stock + ? WHERE product_id = ?')->execute([(int)$item['quantity'], (int)$item['product_id']]);
                }
            }
            $pdo->prepare('INSERT INTO order_status_history(order_id,changed_by,status,note) VALUES(?,?,?,?)')
                ->execute([$orderId, $customerId, 'discarded', 'Cancelled by customer']);
            $pdo->prepare("UPDATE transactions SET payment_status='void' WHERE order_id=?")->execute([$orderId]);
            $pdo->commit();
            flash('Order #'.$orderId.' has been cancelled.');
        } else {
            $pdo->rollBack();
            flash('That order could not be cancelled. Refresh the page and try again.');
        }
    }
    header('Location: '.app_url('customer/dashboard.php'));
    exit;
}

$st=$pdo->prepare("SELECT COUNT(*) total_orders,COALESCE(SUM(total),0) total_spend FROM orders WHERE customer_id=? AND status<>'discarded'");
$st->execute([$customerId]);
$summary=$st->fetch();
$st=$pdo->prepare("SELECT SUM(status IN ('placed','vendor accepted','ready for delivery','shipped')) in_progress,SUM(status='delivered') delivered FROM orders WHERE customer_id=?");
$st->execute([$customerId]);
$orderStats=$st->fetch()?:['in_progress'=>0,'delivered'=>0];
$st=$pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id=? AND status='discarded'");
$st->execute([$customerId]);
$cancelled=(int)$st->fetchColumn();
$st=$pdo->prepare('SELECT o.order_id,o.status,o.fulfillment,o.total,o.created_at,COUNT(i.order_item_id) item_count FROM orders o LEFT JOIN order_items i ON i.order_id=o.order_id WHERE o.customer_id=? GROUP BY o.order_id ORDER BY o.created_at DESC LIMIT 20');
$st->execute([$customerId]);
$orders=$st->fetchAll();
$statusFilter=$_GET['status'] ?? 'all';
$filteredOrders=array_values(array_filter($orders, static function($o) use ($statusFilter) {
    return match ($statusFilter) {
        'in-progress' => in_array($o['status'], ['placed','vendor accepted','ready for delivery','shipped'], true),
        'delivered' => $o['status'] === 'delivered',
        'cancelled' => $o['status'] === 'discarded',
        default => true,
    };
}));
$name=(string)signed_in()['full_name'];
$pageTitle='My account | Redline Royale';$workspaceType='customer';$workspaceActive='Overview';
include __DIR__.'/../includes/header.php';
?>
<div class="portal">
  <header class="portal-head">
    <div>
      <p class="portal-kicker">Customer account / Overview</p>
      <h1>Welcome back, <?=e(preg_replace('/\s+/',' ',trim(explode(' ',$name)[0])))?>!</h1>
      <p class="portal-sub">Your orders, account activity and recommendations in one place. <a href="<?= e(app_url('customer/my-reviews.php')) ?>">View my reviews &rarr;</a></p>
    </div>
    <div class="portal-head-actions">
      <a class="portal-bell" href="#orders" aria-label="<?=(int)$orderStats['in_progress']?> orders in progress"><?=(int)$orderStats['in_progress']?></a>
      <div class="portal-user"><span class="portal-avatar"><?=e(strtoupper(substr($name,0,1)))?></span><span><strong><?=e($name)?></strong><small>Customer</small></span></div>
    </div>
  </header>

  <section class="portal-stats" aria-label="Order summary">
    <article class="portal-stat portal-stat--feature"><div class="portal-stat-top"><span>Orders placed</span><span class="portal-pill portal-pill--light">All time</span></div><strong><?=(int)$summary['total_orders']?></strong><small>Rs. <?=number_format((float)$summary['total_spend'],2)?> total spend</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>In progress</span><span class="portal-pill portal-pill--warn">On the way</span></div><strong><?=(int)$orderStats['in_progress']?></strong><small>Awaiting fulfilment</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Delivered</span><span class="portal-pill portal-pill--ok">Complete</span></div><strong><?=(int)$orderStats['delivered']?></strong><small>Successfully received</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Cancelled</span></div><strong><?=$cancelled?></strong><small>Discarded orders</small></article>
  </section>

  <div class="portal-grid">
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Activity</p><h2>Recent order<?php if($orders):?> &middot; <?=e(format_order_number($orders[0]['order_id']))?><?php endif;?></h2></div><a href="#orders">View all</a></header>
      <?php if($orders):$latest=$orders[0]; ?>
      <p class="portal-sub">Placed <?=e(date('d M Y',strtotime($latest['created_at'])))?> &middot; <?=e(strtoupper($latest['fulfillment']==='delivery'?'COD':'Collection'))?> &middot; Rs. <?=number_format((float)$latest['total'],2)?></p>
      <p class="portal-big-number"><?=e(ucfirst($latest['status']))?></p>
      <p class="muted"><?=(int)$latest['item_count']?> item(s) in this order.</p>
      <p><a class="button" href="<?= e(app_url('customer/order-tracking.php?id=')) ?><?=(int)$latest['order_id']?>">Track order</a></p>
      <?php else:?><p class="muted">Your recent orders will appear here.</p><p><a class="button" href="<?= e(app_url('shop.php')) ?>">Browse products</a></p><?php endif; ?>
    </section>
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Discover</p><h2>Recommended for you</h2></div></header>
      <p class="portal-sub">Linen layers &middot; Recent &middot; Most viewed</p>
      <div class="portal-actions portal-actions--compact">
        <a class="button workspace-action" href="<?= e(app_url('shop.php?sort=recommended')) ?>">Browse products</a>
        <a class="button button-secondary workspace-action" href="<?= e(app_url('customer/my-reviews.php')) ?>">My reviews</a>
      </div>
    </section>
  </div>

  <section class="portal-panel" id="orders">
    <header class="portal-panel-head"><div><p class="portal-kicker">Account</p><h2>My orders</h2></div><span class="portal-pill"><?=count($filteredOrders)?> shown</span></header>
    <nav class="portal-tabs" aria-label="Filter orders">
      <?php foreach(['all'=>'All','in-progress'=>'In progress','delivered'=>'Delivered','cancelled'=>'Cancelled'] as $key=>$label): ?><a class="<?= $statusFilter===$key?'is-selected':'' ?>" href="?status=<?=$key?>#orders"><?=$label?></a><?php endforeach; ?>
    </nav>
    <?php if($filteredOrders): ?>
    <div class="portal-table-wrap"><table class="portal-table"><thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Fulfilment</th><th>Status</th><th>Total</th><th>Actions</th></tr></thead><tbody>
      <?php foreach($filteredOrders as $order): ?>
      <tr>
        <td><?=e(format_order_number($order['order_id']))?></td>
        <td><?=e(date('d M Y', strtotime($order['created_at'])))?></td>
        <td><?=(int)$order['item_count']?></td>
        <td><?=e(ucfirst($order['fulfillment']))?></td>
        <td><span class="portal-status portal-status--<?=e(str_replace(' ','-',$order['status']))?>"><?=e(ucfirst($order['status']))?></span></td>
        <td>Rs. <?=number_format((float)$order['total'],2)?></td>
        <td><div class="portal-action-links"><a href="<?= e(app_url('customer/order-details.php?id=')) ?><?=(int)$order['order_id']?>">Details</a><a href="<?= e(app_url('customer/order-tracking.php?id=')) ?><?=(int)$order['order_id']?>">Track</a>
          <?php if(in_array($order['status'], ['placed','vendor accepted'], true)): ?>
          <form method="post" data-confirm="Cancel order #<?=(int)$order['order_id']?>? This cannot be undone."><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="order_id" value="<?=(int)$order['order_id']?>"><button class="text-button" type="submit">Cancel</button></form>
          <?php endif; ?>
        </div></td>
      </tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?><p class="muted">No orders match this filter. <a href="<?= e(app_url('shop.php')) ?>">Browse clothing</a></p><?php endif; ?>
  </section>
</div>
<?php include __DIR__.'/../includes/footer.php';?>

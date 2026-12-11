<?php
require_once __DIR__.'/../includes/bootstrap.php';require_role(['vendor']);$vendorId=(int)signed_in()['user_id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
  check_csrf();
  $allowed=['vendor accepted','ready for delivery','shipped','delivered','discarded'];
  $status=$_POST['status']??'';
  $orderId=(int)($_POST['order_id']??0);
  if(!in_array($status,$allowed,true)){
    flash('Choose a valid order status.');
  }else{
    $st=$pdo->prepare('SELECT o.status FROM orders o JOIN order_items i ON i.order_id=o.order_id WHERE o.order_id=? AND i.vendor_id=? LIMIT 1');
    $st->execute([$orderId,$vendorId]);
    $current=$st->fetchColumn();
    if($current===false){
      flash('That order is not part of your store.');
    }elseif($current==='discarded'&&$status!=='discarded'){
      flash('A cancelled order cannot be reopened; the customer must place a new order.');
    }elseif($current===$status){
      flash(format_order_number($orderId).' is already marked “'.$status.'”.');
    }else{
      $totalItemsStmt=$pdo->prepare('SELECT COUNT(*) FROM order_items WHERE order_id=?');
      $totalItemsStmt->execute([$orderId]);
      $vendorItemsStmt=$pdo->prepare('SELECT COUNT(*) FROM order_items WHERE order_id=? AND vendor_id=?');
      $vendorItemsStmt->execute([$orderId,$vendorId]);
      if ((int)$vendorItemsStmt->fetchColumn() !== (int)$totalItemsStmt->fetchColumn()) {
        flash(format_order_number($orderId).' contains products from more than one vendor and can only be changed by the store administrator.');
      } else {
        $st=$pdo->prepare('UPDATE orders o JOIN order_items i ON i.order_id=o.order_id SET o.status=? WHERE o.order_id=? AND i.vendor_id=?');
        $st->execute([$status,$orderId,$vendorId]);
        if ($status === 'discarded' && $current !== 'discarded') {
            $itemsStmt=$pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id=? AND vendor_id=?');
            $itemsStmt->execute([$orderId,$vendorId]);
            foreach ($itemsStmt->fetchAll() as $item) {
                if (!empty($item['product_id'])) {
                    $pdo->prepare('UPDATE products SET stock = stock + ? WHERE product_id = ?')->execute([(int)$item['quantity'], (int)$item['product_id']]);
                }
            }
        }
        $log=$pdo->prepare('INSERT INTO order_status_history(order_id,changed_by,status,note) VALUES(?,?,?,?)');
        $log->execute([$orderId,$vendorId,$status,'Updated by vendor']);
        $txn=$pdo->prepare("UPDATE transactions SET payment_status=IF(?='delivered','paid',IF(?='discarded','void',payment_status)) WHERE order_id=?");
        $txn->execute([$status,$status,$orderId]);
        flash(format_order_number($orderId).' updated to “'.$status.'”.');
      }
    }
  }
  header('Location: '.app_url('vendor/orders.php'));exit;
}
$st=$pdo->prepare('SELECT DISTINCT o.order_id,o.fulfillment,o.status,o.total,o.created_at,o.recipient_name,o.phone,o.address,u.full_name customer FROM orders o JOIN order_items i ON i.order_id=o.order_id JOIN users u ON u.user_id=o.customer_id WHERE i.vendor_id=? ORDER BY o.created_at DESC');$st->execute([$vendorId]);$orders=$st->fetchAll();
$it=$pdo->prepare("SELECT i.order_id,i.quantity,i.unit_price,COALESCE(NULLIF(i.product_title,''),p.title) title,o.created_at,o.status FROM order_items i LEFT JOIN products p ON p.product_id=i.product_id JOIN orders o ON o.order_id=i.order_id WHERE i.vendor_id=? ORDER BY o.created_at DESC, i.order_item_id");
$it->execute([$vendorId]);
$soldItems=$it->fetchAll();
$statusFilter=$_GET['status'] ?? 'all';
$filteredOrders=array_values(array_filter($orders, static function($o) use ($statusFilter) {
    return match ($statusFilter) {
        'new' => $o['status'] === 'placed',
        'in-progress' => in_array($o['status'], ['vendor accepted','ready for delivery','shipped'], true),
        'delivered' => $o['status'] === 'delivered',
        'cancelled' => $o['status'] === 'discarded',
        default => true,
    };
}));
$newCount=count(array_filter($orders, static fn($o) => $o['status'] === 'placed'));
$inProgressCount=count(array_filter($orders, static fn($o) => in_array($o['status'], ['vendor accepted','ready for delivery','shipped'], true)));
$deliveredCount=count(array_filter($orders, static fn($o) => $o['status'] === 'delivered'));
$name=(string)signed_in()['full_name'];
$section=($_GET['section']??'')==='requests'?'requests':'';
$sectionQuery=$section!==''?'&amp;section='.e($section):'';
$pageTitle='Vendor orders';$workspaceType='vendor';$workspaceActive='Orders';include __DIR__.'/../includes/header.php';?><div class="portal">
  <header class="portal-head">
    <div>
      <p class="portal-kicker">Vendor portal / Orders</p>
      <h1>Customer orders</h1>
      <p class="portal-sub">Accept order requests, update fulfilment status and review everything you have sold.</p>
    </div>
    <div class="portal-head-actions">
      <a class="portal-bell" href="?status=new" aria-label="<?=$newCount?> new order requests"><?=$newCount?></a>
      <div class="portal-user"><span class="portal-avatar"><?=e(strtoupper(substr($name,0,1)))?></span><span><strong><?=e($name)?></strong><small>Vendor</small></span></div>
    </div>
  </header>

  <section class="portal-stats" aria-label="Order summary">
    <article class="portal-stat portal-stat--feature"><div class="portal-stat-top"><span>Total orders</span><span class="portal-pill portal-pill--light">All time</span></div><strong><?=count($orders)?></strong><small>Orders containing your products</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>New requests</span><span class="portal-pill portal-pill--warn">Needs action</span></div><strong><?=$newCount?></strong><small>Waiting for your acceptance</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>In progress</span></div><strong><?=$inProgressCount?></strong><small>Accepted, ready or shipped</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Delivered</span><span class="portal-pill portal-pill--ok">Complete</span></div><strong><?=$deliveredCount?></strong><small>Successfully fulfilled</small></article>
  </section>

  <section class="portal-panel">
    <header class="portal-panel-head"><div><p class="portal-kicker">Order management</p><h2>Order requests</h2></div><span class="portal-pill"><?=count($filteredOrders)?> shown</span></header>
    <nav class="portal-tabs" aria-label="Filter orders">
      <?php foreach(['all'=>'All','new'=>'New','in-progress'=>'In progress','delivered'=>'Delivered','cancelled'=>'Cancelled'] as $key=>$label): ?><a class="<?= $statusFilter===$key?'is-selected':'' ?>" href="?status=<?=$key?><?=$sectionQuery?><?=$key==='all'?'':'#orders'?>"><?=$label?></a><?php endforeach; ?>
    </nav>
    <?php if($filteredOrders): ?>
    <div class="portal-table-wrap"><table class="portal-table"><thead><tr><th>Order / Customer</th><th>Fulfilment</th><th>Status</th><th>Total</th><th>Update</th></tr></thead><tbody>
      <?php foreach($filteredOrders as $o): ?>
      <tr>
        <td><strong><?=e(format_order_number($o['order_id']))?></strong> &middot; <?=e($o['customer'])?><br><small><?=e(date('d M Y', strtotime($o['created_at'])))?></small></td>
        <td><?=e(ucfirst($o['fulfillment']))?><br><small><?=e($o['recipient_name'])?> &middot; <?=e($o['phone'])?><br><?=e($o['address'])?></small></td>
        <td><span class="portal-status portal-status--<?=e(str_replace(' ','-',$o['status']))?>"><?=e(ucfirst($o['status']))?></span></td>
        <td>Rs. <?=number_format((float)$o['total'],2)?></td>
        <td><form method="post" class="portal-inline-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="order_id" value="<?=$o['order_id']?>"><select name="status" aria-label="Status for order #<?=$o['order_id']?>"><?php if($o['status']==='placed'):?><option value="placed" selected disabled>Placed · awaiting vendor</option><?php endif;?><?php foreach(['vendor accepted','ready for delivery','shipped','delivered','discarded'] as $s):?><option value="<?=e($s)?>" <?=$o['status']===$s?'selected':''?>><?=e(ucfirst($s))?></option><?php endforeach;?></select><button>Save</button></form></td>
      </tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?><p class="muted">No orders match this filter. <a href="<?= e(app_url('vendor/orders.php')) ?>">Show all orders</a></p><?php endif; ?>
  </section>

  <section class="portal-panel" id="orders">
    <header class="portal-panel-head"><div><p class="portal-kicker">Fulfilment</p><h2>Sold items (order detail)</h2></div><span class="portal-pill"><?=count($soldItems)?> lines</span></header>
    <?php if($soldItems): ?>
    <div class="portal-table-wrap"><table class="portal-table"><thead><tr><th>Order</th><th>Product</th><th>Qty</th><th>Unit price</th><th>Line total</th><th>Date</th><th>Status</th></tr></thead><tbody>
      <?php foreach($soldItems as $s): ?><tr><td><?=e(format_order_number($s['order_id']))?></td><td><?=e($s['title'])?></td><td><?=(int)$s['quantity']?></td><td>Rs. <?=number_format((float)$s['unit_price'],2)?></td><td>Rs. <?=number_format((float)$s['unit_price']*(int)$s['quantity'],2)?></td><td><?=e(date('d M Y', strtotime($s['created_at'])))?></td><td><span class="portal-status portal-status--<?=e(str_replace(' ','-',$s['status']))?>"><?=e(ucfirst($s['status']))?></span></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?><p class="muted">No items sold yet.</p><?php endif; ?>
  </section>
</div>
<?php include __DIR__.'/../includes/footer.php';?>

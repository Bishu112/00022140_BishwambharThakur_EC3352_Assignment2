<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['customer', 'admin']);
$isAdmin = signed_in()['role'] === 'admin';
$customerId = (int) signed_in()['user_id'];
$orderId = (int) ($_GET['id'] ?? 0);
$ownerClause = $isAdmin ? '' : ' AND customer_id=?';
$st = $pdo->prepare('SELECT order_id,fulfillment,recipient_name,phone,address,payment_method,total,status,created_at FROM orders WHERE order_id=?'.$ownerClause);
$st->execute($isAdmin ? [$orderId] : [$orderId, $customerId]);
$order = $st->fetch();
if (!$order) { http_response_code(404); error_page(404, 'Order not found', $isAdmin ? 'That order does not exist.' : 'This order does not belong to your account.'); }

$st = $pdo->prepare("SELECT i.product_id,i.product_title,i.quantity,i.unit_price,COALESCE(v.business_name,u.full_name) vendor,p.image_url
                     FROM order_items i JOIN users u ON u.user_id=i.vendor_id
                     LEFT JOIN vendor_profiles v ON v.user_id=i.vendor_id
                     LEFT JOIN products p ON p.product_id=i.product_id
                     WHERE i.order_id=? ORDER BY i.order_item_id");
$st->execute([$orderId]);
$items = $st->fetchAll();
$st = $pdo->prepare('SELECT status,note,changed_at FROM order_status_history WHERE order_id=? ORDER BY changed_at,history_id');
$st->execute([$orderId]);
$history = $st->fetchAll();

$pageTitle = 'Order #'.$orderId.' details | '.($isAdmin ? 'Admin' : 'Redline Royale');
$workspaceType = $isAdmin ? 'admin' : 'customer';
$workspaceActive = $isAdmin ? 'Order Management' : 'My orders';
include __DIR__.'/../includes/header.php';
?>
<div class="portal">
  <header class="portal-head order-detail-head">
    <div>
      <p class="portal-kicker"><?= $isAdmin ? 'Admin control panel / Order details' : 'Customer account / Order details' ?></p>
      <h1>Order <?=e(format_order_number($order['order_id']))?></h1>
      <p class="order-detail-meta">Placed <?=e(date('d M Y, g:i A',strtotime($order['created_at'])))?> &middot; <?=e(ucfirst($order['fulfillment']))?></p>
    </div>
    <div class="portal-head-actions">
      <span class="portal-status portal-status--<?=e(str_replace(' ','-',$order['status']))?>"><?=e(ucfirst($order['status']))?></span>
    </div>
  </header>

  <nav class="portal-tabs" aria-label="Order actions">
    <?php if ($isAdmin): ?>
    <a href="<?= e(app_url('admin/orders.php')) ?>">&larr; Back to order management</a>
    <?php else: ?>
    <a href="<?= e(app_url('customer/dashboard.php#orders')) ?>">&larr; Back to your orders</a>
    <a href="<?= e(app_url('customer/order-tracking.php?id=')) ?><?=(int)$order['order_id']?>">Track this order</a>
    <?php endif; ?>
  </nav>

  <div class="order-detail-bands">
    <div><span>Order total</span><strong>Rs. <?=number_format((float)$order['total'],2)?></strong></div>
    <div><span>Payment</span><strong><?=e(ucfirst(str_replace('_',' ',$order['payment_method'])))?></strong></div>
    <div><span>Items</span><strong><?=count($items)?> line(s)</strong></div>
  </div>

  <section class="portal-panel">
    <header class="portal-panel-head"><div><p class="portal-kicker">Catalogue</p><h2>Items in this order</h2></div></header>
    <?php if(!$items): ?><p class="muted">No item records found for this order.</p><?php else: ?>
    <div class="portal-table-wrap"><table class="portal-table"><thead><tr><th>Product</th><th>Vendor</th><th>Qty</th><th>Unit price</th><th>Line total</th></tr></thead><tbody>
      <?php foreach($items as $item): ?><tr>
        <td><div class="portal-product-cell"><span class="portal-thumb"><img src="<?=e(asset_url(product_image_url($item)))?>" alt="<?=e($item['product_title'] ?: 'Product')?>" loading="lazy"></span><span><strong><?=e($item['product_title'] ?: 'Product #'.(int)$item['product_id'])?></strong></span></div></td>
        <td><?=e($item['vendor'])?></td>
        <td><?=(int)$item['quantity']?></td>
        <td>Rs. <?=number_format((float)$item['unit_price'],2)?></td>
        <td>Rs. <?=number_format((float)$item['quantity']*(float)$item['unit_price'],2)?></td>
      </tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>

  <div class="portal-grid portal-grid--lower">
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Fulfilment</p><h2><?=$order['fulfillment']==='delivery'?'Delivery':'Collection'?> details</h2></div></header>
      <ul class="portal-mini-list">
        <li><span>Recipient</span><strong><?=e($order['recipient_name'])?></strong></li>
        <li><span>Phone</span><strong><?=e($order['phone'])?></strong></li>
        <li><span><?=$order['fulfillment']==='delivery'?'Address':'Collection point'?></span><strong><?=e($order['fulfillment']==='delivery'?$order['address']:'Selected pickup point')?></strong></li>
      </ul>
    </section>
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Timeline</p><h2>Status history</h2></div></header>
      <?php if(!$history): ?><p class="muted">No status updates recorded yet.</p><?php else: ?>
      <ul class="portal-mini-list"><?php foreach($history as $event): ?><li><span><strong><?=e(ucfirst($event['status']))?></strong><br><small><?=e(date('d M Y, g:i A',strtotime($event['changed_at'])))?></small></span><span class="muted"><?=e($event['note'] ?? '')?></span></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </section>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php';?>

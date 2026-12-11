<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['customer']);
$id=(int)($_GET['order_id']??0);
$st=$pdo->prepare('SELECT o.order_id,o.total,o.fulfillment,o.status,o.created_at,o.recipient_name,o.phone,o.address,COALESCE(SUM(i.quantity),0) items FROM orders o LEFT JOIN order_items i ON i.order_id=o.order_id WHERE o.order_id=? AND o.customer_id=? GROUP BY o.order_id');
$st->execute([$id,signed_in()['user_id']]);
$order=$st->fetch();
if(!$order){error_page(404,'Order not found','We could not find that order on your account. Open My orders to see everything you have placed.');}
$itemsStmt=$pdo->prepare('SELECT product_title,quantity,unit_price FROM order_items WHERE order_id=?');
$itemsStmt->execute([$id]);
$orderItems=$itemsStmt->fetchAll();
$paymentLabel=$order['fulfillment']==='collection'?'Cash at collection':'Cash on delivery';
$pageTitle='Order confirmed | Redline Royale';
$pageClass='thankyou-page';
include __DIR__.'/../includes/header.php';
?>
<div class="checkout-head">
  <p class="page-kicker">CONFIRMATION</p>
  <?=checkout_steps(4)?>
</div>
<section class="thankyou-card checkout-card">
  <div class="thankyou-success">
    <div class="success-check" role="img" aria-label="Success">&#10003;</div>
    <h1>Thank you &mdash; your order is placed</h1>
    <p>We have sent your order to the vendor. You can follow its progress at any time from your account.</p>
  </div>
  <div class="thankyou-order-band"><span>ORDER NUMBER</span><strong><?=e(format_order_number($order['order_id']))?></strong></div>
  <div class="thankyou-facts">
    <div><span>Order date</span><strong><?=e(date('d M Y',strtotime($order['created_at'])))?></strong></div>
    <div><span>Items</span><strong><?=(int)$order['items']?></strong></div>
    <div><span>Fulfilment</span><strong><?=e(ucfirst($order['fulfillment']))?></strong></div>
    <div><span>Payment</span><strong><?=e($paymentLabel)?></strong></div>
    <div><span>Status</span><strong><span class="portal-status portal-status--<?=e(str_replace(' ','-',$order['status']))?>"><?=e(ucfirst($order['status']))?></span></strong></div>
    <div><span>Order total</span><strong>Rs. <?=number_format((float)$order['total'],2)?></strong></div>
  </div>
  <div class="thankyou-columns">
    <div class="thankyou-items"><h2>Products ordered</h2><ul><?php foreach ($orderItems as $item): ?><li><span><?=e($item['product_title'] ?: 'Product')?> <small>&times; <?= (int)$item['quantity'] ?></small></span><strong>Rs. <?=number_format((float)$item['unit_price']*(int)$item['quantity'],2)?></strong></li><?php endforeach; ?></ul></div>
    <div class="thankyou-ship"><h2><?=$order['fulfillment']==='collection'?'Collection':'Delivery'?></h2><p><strong><?=e($order['recipient_name'])?></strong><br><?=e($order['phone'])?><br><span class="muted"><?=e($order['address'])?></span></p></div>
  </div>
  <p class="muted thankyou-note">No card details were requested or stored. Please keep <?=e($paymentLabel === 'Cash on delivery' ? 'the exact amount' : 'payment')?> ready for when your order arrives.</p>
  <div class="thankyou-actions">
    <a class="button" href="<?= e(app_url('customer/order-tracking.php?id=')) ?><?=(int)$order['order_id']?>">Track your order</a>
    <a class="button button-secondary" href="<?= e(app_url('customer/dashboard.php')) ?>">Go to my account</a>
    <a class="button button-secondary" href="<?= e(app_url('index.php')) ?>">Continue shopping</a>
  </div>
</section>
<?php include __DIR__.'/../includes/footer.php';?>

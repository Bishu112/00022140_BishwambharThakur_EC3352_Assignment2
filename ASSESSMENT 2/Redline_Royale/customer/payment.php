<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['customer']);
if (empty($_SESSION['cart'])) { header('Location: '.app_url('cart.php')); exit; }
if (empty($_SESSION['checkout_details'])) { header('Location: '.app_url('checkout.php')); exit; }

$details = $_SESSION['checkout_details'];
$isDelivery = ($details['fulfillment'] ?? 'delivery') === 'delivery';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $_SESSION['payment_method'] = $isDelivery ? 'cash_on_delivery' : 'cash_at_collection';
    header('Location: '.app_url('customer/review.php'));
    exit;
}

$cart = $_SESSION['cart'];
$ids = array_map('intval', array_keys($cart));
$marks = implode(',', array_fill(0, count($ids), '?'));
$st = $pdo->prepare("SELECT product_id,title,image_url,price FROM products WHERE product_id IN ($marks)");
$st->execute($ids);
$rows = $st->fetchAll();
$subtotal = 0.0;
$count = 0;
foreach ($rows as $p) {
    $q = (int)$cart[$p['product_id']];
    $subtotal += $q * (float)$p['price'];
    $count += $q;
}
$delivery = $isDelivery ? 150 : 0;

$pageTitle = 'Payment | Redline Royale';
$pageClass = 'payment-page';
include __DIR__.'/../includes/header.php';
?>
<div class="checkout-head">
  <p class="page-kicker">PAYMENT</p>
  <h1 class="page-heading">Choose a payment method</h1>
  <?=checkout_steps(2)?>
</div>
<div class="checkout-layout">
  <form class="payment-card checkout-card" method="post">
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <h2>Payment method</h2>
    <label class="payment-option is-selected">
      <input type="radio" name="method" value="cod" checked>
      <span class="payment-option-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6 9.5v.01M18 14.5v.01"/></svg></span>
      <span class="payment-option-body">
        <strong><?=$isDelivery ? 'Cash on delivery' : 'Cash at collection'?></strong>
        <small><?=$isDelivery ? 'Pay in cash when your order arrives at your door.' : 'Pay in cash at the pickup point when you collect your order.'?></small>
      </span>
      <span class="payment-option-tick" aria-hidden="true">&#10003;</span>
    </label>
    <div class="payment-notice">No card details are requested or stored.</div>
    <dl class="payment-recap">
      <div><dt><?=$isDelivery ? 'Deliver to' : 'Collect from'?></dt><dd><?=e($details['recipient_name'] ?? '')?> &middot; <?=e($details['phone'] ?? '')?><br><span class="muted"><?= $isDelivery ? e(trim(($details['address'] ?? '').', '.($details['city'] ?? ''), ', ')) : 'Redline Royale pickup point' ?></span></dd></div>
      <div><dt>Order total</dt><dd class="payment-total">Rs. <?=number_format($subtotal + $delivery, 2)?></dd></div>
    </dl>
    <div class="checkout-actions">
      <a class="checkout-back" href="<?=e(app_url('checkout.php'))?>">&larr; Edit delivery details</a>
      <button type="submit">Continue to review</button>
    </div>
  </form>
  <aside class="checkout-summary" aria-label="Order summary">
    <h2>Order summary</h2>
    <ul class="summary-items">
      <?php foreach ($rows as $p): $q = (int)$cart[$p['product_id']]; $vl = cart_variant_label((int)$p['product_id']); ?>
      <li><span class="summary-thumb"><img src="<?=e(asset_url(product_image_url($p)))?>" alt="" loading="lazy"><b><?=$q?></b></span><span class="summary-name"><strong><?=e($p['title'])?></strong><?php if ($vl): ?><small><?=e($vl)?></small><?php endif; ?></span><span class="summary-price">Rs. <?=number_format($q * (float)$p['price'], 2)?></span></li>
      <?php endforeach; ?>
    </ul>
    <p><span>Subtotal (<?=$count?> <?=$count === 1 ? 'item' : 'items'?>)</span><span>Rs. <?=number_format($subtotal, 2)?></span></p>
    <p><span>Delivery</span><span><?=$delivery ? 'Rs. '.number_format($delivery, 2) : 'Free'?></span></p>
    <p class="checkout-total"><strong>Total</strong><strong>Rs. <?=number_format($subtotal + $delivery, 2)?></strong></p>
  </aside>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>

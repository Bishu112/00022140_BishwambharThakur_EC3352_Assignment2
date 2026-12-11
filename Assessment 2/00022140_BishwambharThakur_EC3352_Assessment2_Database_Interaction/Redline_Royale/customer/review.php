<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['customer']);
if(empty($_SESSION['cart'])){header('Location: '.app_url('cart.php'));exit;}
if(empty($_SESSION['checkout_details'])){header('Location: '.app_url('checkout.php'));exit;}
if(empty($_SESSION['payment_method'])){header('Location: '.app_url('customer/payment.php'));exit;}
$cart=$_SESSION['cart'];$details=$_SESSION['checkout_details'];
$ids=array_map('intval',array_keys($cart));$marks=implode(',',array_fill(0,count($ids),'?'));

/* One-time token: a refresh or double-click cannot place a second order. */
if (empty($_SESSION['order_nonce'])) $_SESSION['order_nonce']=bin2hex(random_bytes(16));

if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $nonce=(string)($_POST['order_nonce']??'');
    if($nonce===''||$nonce!==($_SESSION['order_nonce']??'')){
        flash('This order form has expired. Please review your cart and try again.');
        header('Location: '.app_url('cart.php'));exit;
    }
    unset($_SESSION['order_nonce']);
    try{
        $pdo->beginTransaction();
        $st=$pdo->prepare("SELECT product_id,vendor_id,price,stock,title FROM products WHERE status='active' AND product_id IN ($marks) FOR UPDATE");
        $st->execute($ids);$products=$st->fetchAll();
        if(count($products)!==count($ids))throw new RuntimeException('A product is no longer available.');
        $total=0;
        foreach($products as $product){$qty=(int)$cart[$product['product_id']];if($qty<1||$qty>(int)$product['stock'])throw new RuntimeException('Stock changed. Please review your cart.');$total+=$qty*(float)$product['price'];}
        $fulfillment=$details['fulfillment']==='collection'?'collection':'delivery';
        $delivery=$fulfillment==='delivery'?150:0;$total+=$delivery;
        $address=$fulfillment==='delivery'?mb_substr(trim(($details['address']??'').', '.($details['city']??'').(!empty($details['notes'])?' ('.$details['notes'].')':'')),0,255):mb_substr((string)($details['pickup_point']??'Redline Royale pickup point'),0,255);
        $payment=$fulfillment==='delivery'?'cash_on_delivery':'cash_at_collection';
        $st=$pdo->prepare('INSERT INTO orders(customer_id,fulfillment,recipient_name,phone,address,payment_method,total) VALUES(?,?,?,?,?,?,?)');
        $st->execute([signed_in()['user_id'],$fulfillment,$details['recipient_name'],$details['phone'],$address,$payment,$total]);
        $orderId=(int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO transactions(order_id,payment_method,amount,payment_status) VALUES(?,?,?,?)')->execute([$orderId,$payment,$total,'pending']);
        $pdo->prepare('INSERT INTO order_status_history(order_id,changed_by,status,note) VALUES(?,?,?,?)')->execute([$orderId,signed_in()['user_id'],'placed','Order placed by customer']);
        $line=$pdo->prepare('INSERT INTO order_items(order_id,product_id,product_title,vendor_id,quantity,unit_price) VALUES(?,?,?,?,?,?)');
        $updateStock=$pdo->prepare('UPDATE products SET stock=stock-? WHERE product_id=?');
        foreach($products as $product){$qty=(int)$cart[$product['product_id']];$variant=cart_variant_label((int)$product['product_id']);$lineTitle=mb_substr($product['title'].($variant!==''?' ('.$variant.')':''),0,180);$line->execute([$orderId,$product['product_id'],$lineTitle,$product['vendor_id'],$qty,$product['price']]);$updateStock->execute([$qty,$product['product_id']]);}
        $pdo->commit();
        unset($_SESSION['cart'],$_SESSION['cart_variants'],$_SESSION['checkout_details'],$_SESSION['payment_method']);
        header('Location: '.app_url('customer/thank-you.php?order_id=').$orderId);exit;
    }catch(Throwable $error){if($pdo->inTransaction())$pdo->rollBack();error_log('Order placement failed: '.$error->getMessage());flash('Order could not be placed. Please review your cart and try again.');header('Location: '.app_url('cart.php'));exit;}
}

$items=[];$subtotal=0;$st=$pdo->prepare("SELECT product_id,title,price,image_url FROM products WHERE product_id IN ($marks)");$st->execute($ids);
foreach($st as $product){$qty=(int)$cart[$product['product_id']];$items[]=['product'=>$product,'qty'=>$qty];$subtotal+=$qty*(float)$product['price'];}
$delivery=($details['fulfillment']??'delivery')==='delivery'?150:0;
$pageTitle='Review order | Redline Royale';$pageClass='review-page';include __DIR__.'/../includes/header.php';
?>
<div class="checkout-head">
  <p class="page-kicker">REVIEW</p>
  <h1 class="page-heading">Review your order</h1>
  <?=checkout_steps(3)?>
</div>
<?php $isDelivery=($details['fulfillment']??'delivery')==='delivery'; $grand=$subtotal+$delivery; ?>
<div class="checkout-layout">
  <div class="review-main">
    <section class="checkout-card review-block">
      <header class="review-block-head"><h2><?=$isDelivery?'Delivery':'Collection'?> details</h2><a href="<?=e(app_url('checkout.php'))?>">Edit</a></header>
      <p><strong><?=e($details['recipient_name'])?></strong> &middot; <?=e($details['phone'])?></p>
      <p class="muted"><?php if($isDelivery): ?><?=e($details['address']??'')?>, <?=e($details['city']??'')?><?=!empty($details['notes'])?' &mdash; '.e($details['notes']):''?><?php else: ?>Collect from the Redline Royale pickup point.<?php endif; ?></p>
    </section>
    <section class="checkout-card review-block">
      <header class="review-block-head"><h2>Payment</h2><a href="<?=e(app_url('customer/payment.php'))?>">Edit</a></header>
      <p><strong><?=$isDelivery?'Cash on delivery':'Cash at collection'?></strong></p>
      <p class="muted">No card details are requested or stored.</p>
    </section>
    <section class="checkout-card review-block">
      <header class="review-block-head"><h2>Items (<?=array_sum(array_column($items,'qty'))?>)</h2><a href="<?=e(app_url('cart.php'))?>">Edit cart</a></header>
      <ul class="review-items">
        <?php foreach($items as $item): $vl=cart_variant_label((int)$item['product']['product_id']); ?>
        <li><span class="summary-thumb summary-thumb--lg"><img src="<?=e(asset_url(product_image_url($item['product'])))?>" alt="<?=e($item['product']['title'])?>" loading="lazy"></span>
          <span class="summary-name"><strong><?=e($item['product']['title'])?></strong><?php if($vl):?><small><?=e($vl)?></small><?php endif;?><small>Qty <?=$item['qty']?> &times; Rs. <?=number_format((float)$item['product']['price'],2)?></small></span>
          <span class="summary-price">Rs. <?=number_format($item['qty']*(float)$item['product']['price'],2)?></span></li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
  <aside class="checkout-summary" aria-label="Order total">
    <h2>Order total</h2>
    <p><span>Items subtotal</span><span>Rs. <?=number_format($subtotal,2)?></span></p>
    <p><span>Delivery</span><span><?=$delivery?'Rs. '.number_format($delivery,2):'Free'?></span></p>
    <p class="checkout-total"><strong><?=$isDelivery?'Payable on delivery':'Payable at collection'?></strong><strong>Rs. <?=number_format($grand,2)?></strong></p>
    <form method="post" class="portal-place-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="order_nonce" value="<?=e($_SESSION['order_nonce'])?>"><button type="submit">Place order &middot; Rs. <?=number_format($grand,2)?></button></form>
    <small>By placing your order you agree to pay the total above in cash. You will see your confirmation on the next page.</small>
    <a class="checkout-back" href="<?=e(app_url('customer/payment.php'))?>">&larr; Back to payment</a>
  </aside>
</div>
<?php include __DIR__.'/../includes/footer.php';?>

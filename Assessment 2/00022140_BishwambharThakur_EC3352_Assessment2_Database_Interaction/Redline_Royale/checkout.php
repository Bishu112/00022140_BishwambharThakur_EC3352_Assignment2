<?php
require_once __DIR__.'/includes/bootstrap.php';
require_role(['customer']);

$cart=$_SESSION['cart']??[];
if(!$cart){flash('Your cart is empty.');header('Location: '.app_url('cart.php'));exit;}

$details=$_SESSION['checkout_details']??[];
$profileStmt = $pdo->prepare('SELECT full_name,phone,address,city FROM users WHERE user_id=?');
$profileStmt->execute([signed_in()['user_id']]);
$profile = $profileStmt->fetch() ?: signed_in();
if (!$details) { $details = ['recipient_name'=>$profile['full_name']??'', 'phone'=>$profile['phone']??'', 'address'=>$profile['address']??'', 'city'=>$profile['city']??'']; }
$ids=array_map('intval',array_keys($cart));
$marks=implode(',',array_fill(0,count($ids),'?'));
$st=$pdo->prepare("SELECT product_id,title,image_url,price,stock,status FROM products WHERE product_id IN ($marks)");
$st->execute($ids);
$cartProducts=$st->fetchAll();
$items=0;$subtotal=0.0;
foreach($cartProducts as $product){
    $qty=(int)($cart[$product['product_id']]??0);
    if($product['status']!=='active'||$qty<1||$qty>(int)$product['stock']){
        flash('A cart item is unavailable or its stock changed. Please review your cart.');
        header('Location: '.app_url('cart.php'));exit;
    }
    $items+=$qty;$subtotal+=$qty*(float)$product['price'];
}
if(count($cartProducts)!==count($ids)){
    flash('A cart item is unavailable. Please review your cart.');
    header('Location: '.app_url('cart.php'));exit;
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $fulfillment=($_POST['fulfillment']??'delivery')==='collection'?'collection':'delivery';
    $details=[
        'fulfillment'=>$fulfillment,
        'recipient_name'=>trim($_POST['recipient_name']??signed_in()['full_name']),
        'phone'=>mb_substr(trim($_POST['phone']??''),0,40),
        'address'=>mb_substr(trim($_POST['address']??''),0,180),
        'city'=>mb_substr(trim($_POST['city']??''),0,60),
        'notes'=>mb_substr(trim($_POST['notes']??''),0,120),
        'pickup_point'=>trim($_POST['pickup_point']??'Redline Royale pickup point'),
    ];
    $phone = preg_replace('/[\s()-]/', '', $details['phone']);
    if($details['recipient_name']===''||!preg_match('/^(?:98[0-9]{8}|\+97798[0-9]{8})$/', $phone)||($fulfillment==='delivery'&&($details['address']===''||$details['city']===''))){
        $_SESSION['checkout_details']=$details;
        flash('Enter a valid Nepal mobile number (98XXXXXXXX or +97798XXXXXXXX) and complete the required address.');
        header('Location: '.app_url('checkout.php'));exit;
    }
    if ($fulfillment === 'delivery') {
        $save = $pdo->prepare('UPDATE users SET phone=?,address=?,city=? WHERE user_id=?');
        $save->execute([$details['phone'],$details['address'],$details['city'],signed_in()['user_id']]);
        $_SESSION['user']['phone']=$details['phone'];
        $_SESSION['user']['address']=$details['address'];
        $_SESSION['user']['city']=$details['city'];
    }
    $_SESSION['checkout_details']=$details;
    header('Location: '.app_url('customer/payment.php'));exit;
}

$fulfillment=$details['fulfillment']??'delivery';
$delivery=$fulfillment==='delivery'?150:0;
$pageTitle='Delivery details | Redline Royale';$pageClass='checkout-page';
include __DIR__.'/includes/header.php';
?>
<div class="checkout-head">
  <p class="page-kicker">CHECKOUT</p>
  <h1 class="page-heading">Delivery details</h1>
  <?=checkout_steps(1)?>
</div>
<div class="checkout-layout">
  <form id="delivery-form" class="delivery-form checkout-card" method="post" data-fulfilment-form>
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <h2>How would you like to receive your order?</h2>
    <div class="fulfillment-options" role="radiogroup" aria-label="Delivery or collection">
      <label class="fulfillment-card"><input type="radio" name="fulfillment" value="delivery" <?=$fulfillment==='delivery'?'checked':''?>><span class="fulfillment-card-body"><strong>Home delivery</strong><small>Rs. 150.00 &middot; cash on delivery</small></span></label>
      <label class="fulfillment-card"><input type="radio" name="fulfillment" value="collection" <?=$fulfillment==='collection'?'checked':''?>><span class="fulfillment-card-body"><strong>Collect in person</strong><small>Free &middot; pay at the pickup point</small></span></label>
    </div>
    <h2 class="checkout-subheading">Contact &amp; address</h2>
    <div class="delivery-fields">
      <div><label for="recipient">Recipient name</label><input id="recipient" name="recipient_name" autocomplete="name" placeholder="Enter recipient name" value="<?=e($details['recipient_name']??signed_in()['full_name'])?>" required></div>
      <div><label for="phone">Phone number</label><input id="phone" name="phone" type="tel" autocomplete="tel" pattern="(?:98[0-9]{8}|\+97798[0-9]{8})" title="Use 98XXXXXXXX or +97798XXXXXXXX" placeholder="98XXXXXXXX" value="<?=e($details['phone']??'')?>" required></div>
      <div class="address-field" data-collection-only hidden><label for="pickup-point">Pickup point</label><select id="pickup-point" name="pickup_point"><option value="Redline Royale pickup point">Redline Royale pickup point</option></select></div>
      <div class="address-field" data-delivery-only><label for="address">Address</label><input id="address" name="address" autocomplete="street-address" placeholder="Enter address" value="<?=e($details['address']??'')?>" data-delivery-field required></div>
      <div data-delivery-only><label for="city">City / area</label><input id="city" name="city" autocomplete="address-level2" placeholder="Enter city / area" value="<?=e($details['city']??'')?>" data-delivery-field required></div>
      <div data-delivery-only><label for="notes">Delivery notes <span class="optional">(optional)</span></label><input id="notes" name="notes" maxlength="120" placeholder="Landmark, gate code, preferred time" value="<?=e($details['notes']??'')?>"></div>
    </div>
    <div class="checkout-actions">
      <a class="checkout-back" href="<?=e(app_url('cart.php'))?>">&larr; Back to cart</a>
      <button type="submit">Continue to payment</button>
    </div>
  </form>
  <aside class="checkout-summary" aria-label="Order summary" data-subtotal="<?=e(number_format($subtotal,2,'.',''))?>" data-delivery-fee="150">
    <h2>Order summary</h2>
    <ul class="summary-items">
      <?php foreach($cartProducts as $cp): $q=(int)$cart[$cp['product_id']]; $vl=cart_variant_label((int)$cp['product_id']); ?>
      <li><span class="summary-thumb"><img src="<?=e(asset_url(product_image_url($cp)))?>" alt="" loading="lazy"><b><?=$q?></b></span><span class="summary-name"><strong><?=e($cp['title'])?></strong><?php if($vl):?><small><?=e($vl)?></small><?php endif;?></span><span class="summary-price">Rs. <?=number_format($q*(float)$cp['price'],2)?></span></li>
      <?php endforeach; ?>
    </ul>
    <p><span>Subtotal (<?=$items?> <?=($items===1?'item':'items')?>)</span><span>Rs. <?=number_format($subtotal,2)?></span></p>
    <p><span>Delivery</span><span data-delivery-cost><?=$delivery?'Rs. '.number_format($delivery,2):'Free'?></span></p>
    <p class="checkout-total"><strong>Total</strong><strong data-order-total>Rs. <?=number_format($subtotal+$delivery,2)?></strong></p>
    <small>Cash on delivery or collection. Payment is due when your order arrives or is picked up.</small>
  </aside>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>

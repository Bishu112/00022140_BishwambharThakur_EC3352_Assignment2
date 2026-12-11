<?php
require_once __DIR__.'/includes/bootstrap.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $id=(int)($_POST['product_id']??0);
    $action=$_POST['action']??'';
    $returnTo='cart.php';
    $buyNow=!empty($_POST['buy_now']);
    $addedProductTitle='';
    if($action==='add'){
        $candidate=(string)($_POST['return_to']??'');
        if(preg_match('/^index\.php(?:\?sort=(?:popular|recent|viewed|purchased|recommended))?$/D',$candidate)||preg_match('/^product\.php\?id=\d+$/D',$candidate))$returnTo=$candidate;
        $qty=max(1,min(10,(int)($_POST['quantity']??1)));
        $st=$pdo->prepare("SELECT product_id,title,sizes,colours FROM products WHERE product_id=? AND status='active' AND stock>=?");
        $st->execute([$id,$qty]);
        $product=$st->fetch();
        if($product){
            $addedProductTitle=(string)$product['title'];
            $availableSizes=array_values(array_filter(array_map('trim',explode(',',(string)($product['sizes']??'S,M,L,XL')))));
            $availableColours=array_values(array_filter(array_map('trim',explode(',',(string)($product['colours']??'Natural,Olive,Black')))));
            if(!$availableSizes)$availableSizes=['M'];
            if(!$availableColours)$availableColours=['Natural'];
            $size=trim((string)($_POST['size']??''));
            $color=trim((string)($_POST['color']??''));
            if(!in_array($size,$availableSizes,true))$size=$availableSizes[0];
            if(!in_array($color,$availableColours,true))$color=$availableColours[0];
            $stockNow=(int)$pdo->query('SELECT stock FROM products WHERE product_id='.(int)$id)->fetchColumn();
            $_SESSION['cart'][$id]=max(1,min(10,$stockNow,(int)($_SESSION['cart'][$id]??0)+$qty));
            $_SESSION['cart_variants'][$id]=['size'=>$size,'color'=>$color];
            flash('Added '.(string)$product['title'].' to your bag.');
        }else flash('Product unavailable or stock too low.');
    }elseif($action==='remove'){
        unset($_SESSION['cart'][$id],$_SESSION['cart_variants'][$id]);
    }elseif($action==='quantity'){
        $stockStmt=$pdo->prepare("SELECT stock FROM products WHERE product_id=? AND status='active'");
        $stockStmt->execute([$id]);
        $stock=(int)$stockStmt->fetchColumn();
        $wanted=max(1,min(10,(int)($_POST['quantity']??1)));
        if(isset($_SESSION['cart'][$id])){
            if($stock>0&&$wanted>$stock){$wanted=$stock;flash('Only '.$stock.' in stock — quantity set to '.$stock.'.');}
            $_SESSION['cart'][$id]=$wanted;
        }
    }
    if (!$buyNow && $action === 'add' && strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok'=>$addedProductTitle!=='','message'=>$addedProductTitle!==''?'Added '.$addedProductTitle.' to your bag.':'Product unavailable or stock too low.','count'=>array_sum($_SESSION['cart']??[])]);
        exit;
    }
    if ($buyNow && $action === 'add') {
        header('Location: '.app_url('checkout.php'));
        exit;
    }
    header('Location: '.$returnTo);
    exit;
}
$cart=$_SESSION['cart']??[];$rows=[];$subtotal=0;if($cart){$ids=array_map('intval',array_keys($cart));$marks=implode(',',array_fill(0,count($ids),'?'));$st=$pdo->prepare("SELECT product_id,title,price,image_url FROM products WHERE product_id IN ($marks)");$st->execute($ids);$rows=$st->fetchAll();}
$pageTitle='Your cart | Redline Royale';$pageClass='cart-page';$cartNoticePlacement=true;include __DIR__.'/includes/header.php';$count=array_sum($cart);
?>
<div class="page-kicker">SHOPPING CART</div>
<h1 class="page-heading">Your cart · <?=$count?> <?=($count===1?'item':'items')?></h1>
<?php if(!$rows): ?>
  <section class="empty-cart">
    <?php if ($notice): ?><div class="notice <?=e(notice_class($notice))?> cart-add-notice" role="status" aria-live="polite"><?=e($notice)?></div><?php endif; ?>
    <p>Your cart is empty.</p>
    <a class="primary-link" href="<?= e(app_url('shop.php')) ?>">Browse clothing</a>
  </section>
<?php else: ?>
  <div class="cart-layout">
    <section class="cart-items" aria-label="Items in your cart">
      <?php if ($notice): ?><div class="notice <?=e(notice_class($notice))?> cart-add-notice" role="status" aria-live="polite"><?=e($notice)?></div><?php endif; ?>
      <?php foreach($rows as $p):$qty=(int)$cart[$p['product_id']];$subtotal+=$qty*(float)$p['price'];$variant=$_SESSION['cart_variants'][$p['product_id']]??['color'=>'Natural','size'=>'M']; ?>
        <article class="cart-item"><img src="<?=e(asset_url(product_image_url($p)))?>" alt="<?=e($p['title'])?>"><div><h2><?=e($p['title'])?> · <?=e($variant['color'])?> · <?=e($variant['size'])?></h2><p class="price">Rs. <?=number_format((float)$p['price'],2)?></p><div class="cart-actions"><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="quantity"><input type="hidden" name="product_id" value="<?=$p['product_id']?>"><button name="quantity" value="<?=max(1,$qty-1)?>" aria-label="Decrease quantity">−</button><span><?=$qty?></span><button name="quantity" value="<?=$qty+1?>" aria-label="Increase quantity">+</button></form><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?=$p['product_id']?>"><button class="text-button">Remove</button></form></div></div></article>
      <?php endforeach; ?>
    </section>
    <aside class="order-summary"><h2>Order summary</h2><p><span>Subtotal</span><strong>Rs. <?=number_format($subtotal,2)?></strong></p><p><span>Delivery</span><span>Rs. 150.00 · free on collection</span></p><p class="summary-total"><strong>Total</strong><strong>Rs. <?=number_format($subtotal+150,2)?></strong></p><small>Cash on delivery or cash on collection — the delivery fee is removed at checkout for collection orders.</small><a class="primary-link" href="<?= e(app_url('checkout.php')) ?>">Proceed to checkout</a></aside>
  </div>
<?php endif; ?>
<?php include __DIR__.'/includes/footer.php';?>

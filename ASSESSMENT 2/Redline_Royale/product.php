<?php
require_once __DIR__.'/includes/bootstrap.php';
$id=(int)($_GET['id']??0);
$st=$pdo->prepare("SELECT p.*,c.name category,COALESCE(vp.business_name,u.full_name) vendor,COALESCE(NULLIF(vp.phone,''),NULLIF(u.phone,'')) vendor_phone,COALESCE(NULLIF(vp.address,''),NULLIF(u.address,'')) vendor_address,u.city vendor_city FROM products p JOIN categories c ON c.category_id=p.category_id JOIN users u ON u.user_id=p.vendor_id LEFT JOIN vendor_profiles vp ON vp.user_id=p.vendor_id WHERE p.product_id=? AND p.status='active'");
$st->execute([$id]);
$p=$st->fetch();
if(!$p){error_page(404,'Product not found','This product is no longer available or the link is incorrect. Browse the shop to find something similar.');}
$sizes=array_filter(array_map('trim',explode(',',(string)($p['sizes']??'S,M,L,XL'))));
$colours=array_filter(array_map('trim',explode(',',(string)($p['colours']??'Natural,Olive,Black'))));
if(!$sizes)$sizes=['M'];if(!$colours)$colours=['Natural'];
/* Count one view per visitor session per product, so refreshes do not inflate the vendor's numbers. */
if(empty($_SESSION['viewed_products'][$id])){
    $_SESSION['viewed_products'][$id]=true;
    $pdo->prepare('UPDATE products SET views=views+1 WHERE product_id=?')->execute([$id]);
    $pdo->prepare('INSERT INTO product_views(product_id,session_id) VALUES(?,?)')->execute([$id,session_id()]);
}
$rv=$pdo->prepare('SELECT ROUND(AVG(r.rating),1) rating,COUNT(*) total FROM reviews r WHERE r.product_id=?');$rv->execute([$id]);$rating=$rv->fetch();
$reviewPage = max(1, (int)($_GET['review_page'] ?? 1));
$reviewsPerPage = 5;
$reviewCount = (int)$rating['total'];
$reviewPages = max(1, (int)ceil($reviewCount / $reviewsPerPage));
if ($reviewPage > $reviewPages) $reviewPage = $reviewPages;
$reviewOffset = ($reviewPage - 1) * $reviewsPerPage;
$st=$pdo->prepare('SELECT r.rating,r.comment,r.created_at,u.full_name FROM reviews r JOIN users u ON u.user_id=r.customer_id WHERE r.product_id=? ORDER BY r.created_at DESC LIMIT '.$reviewsPerPage.' OFFSET '.$reviewOffset);
$st->execute([$id]);
$reviews=$st->fetchAll();
$canReview=false;$hasReviewed=false;
if(signed_in()&&signed_in()['role']==='customer'){
    $st=$pdo->prepare("SELECT EXISTS(SELECT 1 FROM order_items i JOIN orders o ON o.order_id=i.order_id WHERE i.product_id=? AND o.customer_id=? AND o.status<>'discarded')");
    $st->execute([$id,signed_in()['user_id']]);$canReview=(bool)$st->fetchColumn();
    $st=$pdo->prepare('SELECT EXISTS(SELECT 1 FROM reviews WHERE product_id=? AND customer_id=?)');$st->execute([$id,signed_in()['user_id']]);$hasReviewed=(bool)$st->fetchColumn();
}
$alternatives=[];
if((int)$p['stock']<1){
    $alt=$pdo->prepare("SELECT product_id,title,price,image_url FROM products WHERE status='active' AND stock>0 AND category_id=? AND product_id<>? ORDER BY views DESC LIMIT 4");
    $alt->execute([(int)$p['category_id'],(int)$p['product_id']]);
    $alternatives=$alt->fetchAll();
    if(count($alternatives)<4){
        $alt2=$pdo->prepare("SELECT product_id,title,price,image_url FROM products WHERE status='active' AND stock>0 AND product_id<>? AND category_id<>? ORDER BY views DESC LIMIT 4");
        $alt2->execute([(int)$p['product_id'],(int)$p['category_id']]);
        foreach($alt2->fetchAll() as $row){
            if(count($alternatives)>=4) break;
            $already=false;
            foreach($alternatives as $a){ if((int)$a['product_id']===(int)$row['product_id']){$already=true;break;} }
            if(!$already) $alternatives[]=$row;
        }
    }
}
$pageTitle=e($p['title']).' | Redline Royale';$pageClass='product-detail-page';include __DIR__.'/includes/header.php';
$gallery = product_gallery($pdo, (int)$p['product_id']);
$galleryImages = $gallery ?: [['image_path' => product_image_url($p)]];
$ratingValue = (float)$rating['rating'];
$ratingTotal = (int)$rating['total'];
?>
<nav class="product-breadcrumbs" aria-label="Breadcrumb"><a href="<?= e(app_url('index.php')) ?>">Home</a><span aria-hidden="true">/</span><a href="<?= e(app_url('shop.php?category=')) ?><?=(int)$p['category_id']?>"><?=e($p['category'])?></a><span aria-hidden="true">/</span><span aria-current="page"><?=e($p['title'])?></span></nav>
<section class="product-view-reference" aria-label="Product details">
  <div class="product-gallery">
    <div class="product-gallery-frame"><img class="detail-image" src="<?=e(asset_url(product_image_url($p)))?>" alt="<?=e($p['title'])?>"></div>
    <?php if(count($galleryImages)>1): ?>
      <div class="product-gallery-dots" aria-label="Product image indicators">
        <?php foreach ($galleryImages as $index => $image): ?>
          <button class="product-gallery-dot" type="button" aria-label="Show product image <?=$index+1?>" aria-pressed="<?=$index===0?'true':'false'?>" data-image="<?=e(asset_url($image['image_path']))?>"></button>
        <?php endforeach; ?>
      </div>
      <div class="detail-thumbs" aria-label="Product images">
        <?php foreach ($galleryImages as $index => $image): ?>
          <button class="product-gallery-thumb" type="button" aria-label="View product image <?=$index+1?>" aria-pressed="<?=$index===0?'true':'false'?>" data-image="<?=e(asset_url($image['image_path']))?>">
            <img class="<?=$index===0?'is-selected':''?>" src="<?=e(asset_url($image['image_path']))?>" alt="<?=e($p['title'])?> image <?=$index+1?>">
          </button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  <section class="detail-info" aria-label="Purchase options">
    <h1 id="product-title" class="product-detail-title"><?=e($p['title'])?></h1>
    <div class="product-rating-price">
      <p class="rating"><?php if($ratingTotal>0):?><span class="review-stars" role="img" aria-label="<?=e($ratingValue)?> out of 5 stars"><?=str_repeat('★',(int)round($ratingValue)) . str_repeat('☆',5-(int)round($ratingValue))?></span> <span><?=e($ratingValue)?> · <?=$ratingTotal?> <?=$ratingTotal===1?'review':'reviews'?></span><?php else:?><span>No customer reviews yet</span><?php endif;?></p>
      <strong class="product-detail-price">Rs. <?=number_format((float)$p['price'],2)?></strong>
    </div>
    <?php if((int)$p['stock']<1): ?>
    <section class="out-of-stock-panel" aria-label="Product unavailable">
      <p class="out-of-stock-title">This item is currently out of stock</p>
      <p class="muted">You cannot add it to your bag right now. Choose one of these available pieces instead.</p>
      <?php if($alternatives): ?>
      <div class="out-of-stock-options">
        <?php foreach($alternatives as $alt): ?>
        <a class="portal-product-cell" href="<?= e(app_url('product.php?id=')) ?><?=(int)$alt['product_id']?>"><span class="portal-thumb"><img src="<?=e(asset_url(product_image_url($alt)))?>" alt="<?=e($alt['title'])?>" loading="lazy"></span><span class="portal-product-name"><strong><?=e($alt['title'])?></strong><small>Rs. <?=number_format((float)$alt['price'],2)?> &middot; In stock</small></span></a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="out-of-stock-links"><a class="button" href="<?= e(app_url('shop.php?category=')) ?><?=(int)$p['category_id']?>">View all in <?=e($p['category'])?></a><a class="button button-secondary" href="<?= e(app_url('shop.php')) ?>">Browse all products</a></div>
    </section>
    <?php else: ?>
    <div class="product-shipping-row">
      <span class="product-shipping-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M2.5 6.5h11v10h-11zM13.5 9.5h4l4 4v3h-8zM6 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm12 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z"/></svg></span>
      <span><strong>Delivery / collection</strong><small>Choose at checkout</small></span>
      <details class="product-shipping-link"><summary>See options</summary><p>Choose delivery or collection at checkout.</p></details>
    </div>
    <form id="add-to-cart" action="<?= e(app_url('cart.php')) ?>" method="post" class="detail-buy">
      <input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="add"><input type="hidden" name="return_to" value="<?= e(app_url('product.php?id=')) ?><?=(int)$p['product_id']?>"><input type="hidden" name="product_id" value="<?=$p['product_id']?>">
      <fieldset class="color-picker"><legend class="sr-only">Colour</legend><span class="color-picker-label" aria-hidden="true">Colour</span><div class="color-options"><?php foreach($colours as $i=>$colour):?><label class="color-choice"><input type="radio" name="color" value="<?=e($colour)?>" <?=$i===0?'checked':''?>><span><?=e($colour)?></span></label><?php endforeach;?></div></fieldset>
      <div class="detail-buy-controls">
        <div class="size-field">
          <div class="size-heading"><label for="size">Size</label><details class="product-size-guide" id="size-guide"><summary>Size guide</summary><p>Available sizes for this item: <?=e(implode(', ',$sizes))?>. Select your preferred size before adding the item to your cart.</p></details></div>
          <select id="size" name="size" required><option value="">Choose a size</option><?php foreach($sizes as $i=>$size):?><option value="<?=e($size)?>" <?=$i===0?'selected':''?>><?=e($size)?></option><?php endforeach;?></select>
        </div>
        <div class="qty-field"><label for="quantity"><span aria-hidden="true">Qty</span><span class="sr-only">Quantity</span></label><input id="quantity" type="number" name="quantity" min="1" max="<?=min(10,max(1,(int)$p['stock']))?>" value="1" required></div>
      </div>
      <p class="product-stock-note"><?=(int)$p['stock']<=5?'Hurry — only '.(int)$p['stock'].' left in stock.':'In stock · '.(int)$p['stock'].' available'?></p>
      <div class="detail-buy-actions">
        <button class="product-add-button product-add-to-cart" type="submit">Add to bag</button>
        <button class="product-add-button product-buy-now" type="submit" name="buy_now" value="1">Buy now</button>
      </div>
    </form>
    <?php endif; ?>
    <?php if(trim((string)$p['description'])!==''): ?>
      <ul class="product-description-list"><li><?=nl2br(e($p['description']))?></li></ul>
    <?php endif; ?>
  </section>
</section>
<section class="product-reviews" id="reviews" aria-labelledby="reviews-title">
  <div class="product-reviews-heading"><div><p class="page-kicker">COMMUNITY NOTES</p><h2 id="reviews-title">Customer reviews</h2></div><span><?=$ratingTotal?> <?=$ratingTotal===1?'review':'reviews'?></span></div>
  <?php if($canReview&&!$hasReviewed):?><form class="review-form" action="<?= e(app_url('customer/product-review.php')) ?>" method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="product_id" value="<?=$id?>"><label for="review-rating">Your rating</label><select id="review-rating" name="rating" required><option value="">Choose a rating</option><?php for($score=5;$score>=1;$score--):?><option value="<?=$score?>"><?=$score?> out of 5</option><?php endfor;?></select><label for="review-comment">Your review</label><textarea id="review-comment" name="comment" maxlength="1000" rows="4" placeholder="Share a few words about the product" required></textarea><button type="submit">Submit review</button></form>
  <?php elseif($hasReviewed):?><p class="review-hint">Thank you for sharing your review of this item.</p>
  <?php elseif(signed_in()&&signed_in()['role']==='customer'):?><p class="review-hint">Place an order for this item to leave a review.</p>
  <?php else:?><p class="review-hint"><a href="<?= e(app_url('customer/login.php')) ?>">Sign in</a> after ordering this item to write a review.</p><?php endif;?>
  <?php if($reviews):?><div class="review-list"><?php foreach($reviews as $review):?><article class="review-entry"><div><strong><?=e($review['full_name'])?></strong><span class="review-stars" role="img" aria-label="<?=$review['rating']?> out of 5 stars"><?=str_repeat('★',(int)$review['rating']).str_repeat('☆',5-(int)$review['rating'])?></span></div><time datetime="<?=e(date('c',strtotime($review['created_at'])))?>"><?=e(date('d M Y',strtotime($review['created_at'])))?></time><p><?=nl2br(e($review['comment']))?></p></article><?php endforeach;?></div><?php else:?><p class="review-hint">No reviews yet. An eligible customer can be the first to review this product.</p><?php endif;?>
  <?php if ($reviewPages > 1): ?><nav class="pagination" aria-label="Review pages"><?php for ($i = 1; $i <= $reviewPages; $i++): $rq = $_GET; $rq['review_page'] = $i; ?><a href="<?= e(app_url('product.php?'.http_build_query($rq))) ?>" <?= $i === $reviewPage ? 'aria-current="page"' : '' ?>><?=$i?></a><?php endfor; ?></nav><?php endif; ?>
</section>
<script>
document.querySelectorAll('.product-gallery-thumb, .product-gallery-dot').forEach(function (control) {
  control.addEventListener('click', function () {
    var main = document.querySelector('.detail-image');
    if (main) main.src = control.dataset.image;
    document.querySelectorAll('.product-gallery-thumb, .product-gallery-dot').forEach(function (item) {
      var selected = item.dataset.image === control.dataset.image;
      item.setAttribute('aria-pressed', selected ? 'true' : 'false');
      var thumbImage = item.querySelector('img');
      if (thumbImage) thumbImage.classList.toggle('is-selected', selected);
    });
  });
});
</script>
<?php include __DIR__.'/includes/footer.php';?>

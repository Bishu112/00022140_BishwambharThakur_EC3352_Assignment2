<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['vendor']);
$vendorId=(int)signed_in()['user_id'];
$id=(int)($_GET['id']??0);
$st=$pdo->prepare('SELECT p.*,c.name category FROM products p JOIN categories c ON c.category_id=p.category_id WHERE p.product_id=? AND p.vendor_id=?');
$st->execute([$id,$vendorId]);
$product=$st->fetch();
if(!$product) error_page(404,'Product not found','This product is not available in your vendor catalogue.');
$gallery=product_gallery($pdo,(int)$product['product_id']);
$pageTitle='View '.$product['title'].' | Vendor workspace';$workspaceType='vendor';$workspaceActive='My Products';
include __DIR__.'/../includes/header.php';
?>
<p class="page-kicker">PRODUCT DETAILS</p>
<p><a href="<?= e(app_url('vendor/products.php')) ?>">← Back to products</a></p>
<h1 class="vendor-product-heading"><?=e($product['title'])?></h1>
<section class="product-view-reference vendor-product-view-reference" aria-label="Product details">
  <div class="product-gallery">
    <div class="product-gallery-frame">
      <img class="detail-image" src="<?=e(asset_url(product_image_url($product)))?>" alt="<?=e($product['title'])?>">
    </div>
    <?php if(count($gallery)>1): ?>
      <div class="detail-thumbs" aria-label="Product images">
        <?php foreach($gallery as $index=>$image): ?>
          <button class="vendor-product-thumb" type="button" aria-label="View product image <?=$index+1?>" data-image="<?=e(asset_url($image['image_path']))?>">
            <img src="<?=e(asset_url($image['image_path']))?>" alt="<?=e($product['title'])?> image <?=$index+1?>">
          </button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  <div class="detail-info vendor-product-view-copy">
    <p class="product-category-kicker"><?=e($product['category'])?> · Product #<?=(int)$product['product_id']?></p>
    <div class="product-price-stock">
      <strong class="product-detail-price">Rs. <?=number_format((float)$product['price'],2)?></strong>
      <span class="stock-pill <?=$product['stock']>0?'is-in-stock':'is-out-of-stock'?>">
        <?=$product['stock']>0?(int)$product['stock'].' in stock':'Out of stock'?>
      </span>
    </div>
    <dl class="vendor-product-facts">
      <div><dt>Stock</dt><dd><?=(int)$product['stock']?></dd></div>
      <div><dt>Status</dt><dd><span class="<?=$product['status']==='active'?'status-active':''?>"><?=e(ucfirst($product['status']))?></span></dd></div>
      <div><dt>Sizes</dt><dd><?=e($product['sizes'])?></dd></div>
      <div><dt>Colours</dt><dd><?=e($product['colours'])?></dd></div>
    </dl>
    <section class="product-view-detail-card vendor-product-description">
      <h2>Description</h2>
      <p><?=nl2br(e($product['description']))?></p>
    </section>
    <a class="button vendor-product-edit-action" href="<?= e(app_url('vendor/product-edit.php?id=')) ?><?=(int)$product['product_id']?>">Edit this product</a>
  </div>
</section>
<?php if(count($gallery)>1): ?>
<script>
document.querySelectorAll('.vendor-product-view-reference .vendor-product-thumb').forEach(function (thumb, index) {
  var image = thumb.querySelector('img');
  if (index === 0 && image) image.classList.add('is-selected');
  thumb.addEventListener('click', function () {
    var main = document.querySelector('.vendor-product-view-reference .detail-image');
    if (main) main.src = thumb.dataset.image;
    document.querySelectorAll('.vendor-product-view-reference .detail-thumbs img').forEach(function (item) { item.classList.remove('is-selected'); });
    if (image) image.classList.add('is-selected');
  });
});
</script>
<?php endif; ?>
<?php include __DIR__.'/../includes/footer.php'; ?>

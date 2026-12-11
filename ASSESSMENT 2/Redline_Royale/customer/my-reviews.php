<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['customer']);

$customerId = (int)signed_in()['user_id'];
$st = $pdo->prepare("SELECT r.rating,r.comment,r.created_at,p.product_id,p.title,
       COALESCE(p.image_url,'') image_url
       FROM reviews r JOIN products p ON p.product_id=r.product_id
       WHERE r.customer_id=? ORDER BY r.created_at DESC");
$st->execute([$customerId]);
$reviews = $st->fetchAll();

$pageClass = 'review-page';
$pageTitle = 'My reviews | Redline Royale';
include __DIR__.'/../includes/header.php';
?>
<div class="page-kicker">MY ACCOUNT</div>
<h1 class="page-heading">My reviews</h1>
<p class="muted">The ratings and notes you have shared with the Redline Royale community.</p>

<?php if (!$reviews): ?>
  <section class="panel"><p>You have not reviewed any products yet.</p><a class="primary-link" href="<?= e(app_url('shop.php')) ?>">Browse the collection</a></section>
<?php else: ?>
  <section class="review-list" aria-label="Reviews you wrote">
    <?php foreach ($reviews as $r): ?>
      <article class="review-entry">
        <div>
          <strong><a href="<?= e(app_url('product.php?id=')) ?><?=(int)$r['product_id']?>"><?=e($r['title'])?></a></strong>
          <span class="review-stars" role="img" aria-label="<?= (int)$r['rating'] ?> out of 5 stars"><?=str_repeat('★',(int)$r['rating']).str_repeat('☆',5-(int)$r['rating'])?></span>
        </div>
        <time datetime="<?=e(date('c',strtotime($r['created_at'])))?>"><?=e(date('d M Y',strtotime($r['created_at'])))?></time>
        <p><?=nl2br(e($r['comment']))?></p>
      </article>
    <?php endforeach; ?>
  </section>
<?php endif; ?>
<?php include __DIR__.'/../includes/footer.php'; ?>

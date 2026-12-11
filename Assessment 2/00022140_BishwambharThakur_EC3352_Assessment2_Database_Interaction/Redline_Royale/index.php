<?php
require_once __DIR__.'/includes/bootstrap.php';

/* ---- Newsletter sign-up (stored in data/newsletter.json, which is not web-accessible) ---- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'newsletter') {
    check_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 160) {
        $_SESSION['newsletter_msg'] = ['error', 'Please enter a valid email address.'];
    } else {
        $file = __DIR__.'/data/newsletter.json';
        $fh = @fopen($file, 'c+');
        if ($fh && flock($fh, LOCK_EX)) {
            $list = json_decode((string)stream_get_contents($fh), true);
            if (!is_array($list)) $list = [];
            $known = array_map(static fn($row) => strtolower((string)($row['email'] ?? '')), $list);
            if (!in_array(strtolower($email), $known, true)) {
                $list[] = ['email' => $email, 'subscribed_at' => date('c')];
                ftruncate($fh, 0);
                rewind($fh);
                fwrite($fh, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            }
            flock($fh, LOCK_UN);
            fclose($fh);
            $_SESSION['newsletter_msg'] = ['ok', 'Thank you! You are on the list for deals and new arrivals.'];
        } else {
            $_SESSION['newsletter_msg'] = ['error', 'We could not save your sign-up right now. Please try again later.'];
        }
    }
    header('Location: '.app_url('index.php').'#newsletter');
    exit;
}
$newsletterMsg = $_SESSION['newsletter_msg'] ?? null;
unset($_SESSION['newsletter_msg']);

/* ---- Catalogue data ---- */
$sort = $_GET['sort'] ?? 'popular';
if (!in_array($sort, ['popular','recent','viewed','purchased','recommended'], true)) $sort = 'popular';
$order = match($sort) { 'recent'=>'p.created_at DESC', 'viewed'=>'p.views DESC', 'purchased'=>'purchased DESC', 'recommended'=>'rating DESC, (p.stock > 0) DESC, purchased DESC, p.views DESC', default=>'(purchased * 2 + p.views) DESC, p.created_at DESC' };
$select = "SELECT p.product_id,p.title,p.price,p.stock,p.image_url,p.sizes,p.colours,c.name category,COALESCE((SELECT SUM(oi.quantity) FROM order_items oi JOIN orders o ON o.order_id=oi.order_id WHERE oi.product_id=p.product_id AND o.status<>'discarded'),0) purchased,COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.product_id=p.product_id),0) rating,(SELECT COUNT(*) FROM reviews r WHERE r.product_id=p.product_id) review_count FROM products p JOIN categories c ON c.category_id=p.category_id WHERE p.status='active'";
$featured = $pdo->query("$select ORDER BY $order LIMIT 5")->fetchAll();
$arrivals = $pdo->query("$select ORDER BY p.created_at DESC, p.product_id DESC LIMIT 6")->fetchAll();
$productTotal = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn();

// One circle per category, pictured with its most-viewed active product.
$categories = [];
foreach ($pdo->query("SELECT c.category_id, c.name FROM categories c ORDER BY c.category_id")->fetchAll() as $c) {
    $categories[(int)$c['category_id']] = $c + ['image' => null, 'count' => 0];
}
foreach ($pdo->query("SELECT category_id,title,image_url FROM products WHERE status='active' ORDER BY views DESC, product_id")->fetchAll() as $p) {
    $id = (int)$p['category_id'];
    if (!isset($categories[$id])) continue;
    $categories[$id]['count']++;
    if ($categories[$id]['image'] === null) $categories[$id]['image'] = product_image_url($p);
}
$categories = array_filter($categories, static fn($c) => $c['count'] > 0);
$catId = static function (string $name) use ($categories): int {
    foreach ($categories as $id => $c) if (strcasecmp($c['name'], $name) === 0) return (int)$id;
    return 0;
};
$catImage = static function (string $name, string $fallback) use ($categories, $catId): string {
    $id = $catId($name);
    return $id && $categories[$id]['image'] ? $categories[$id]['image'] : $fallback;
};
$catUrl = static fn(string $name): string => app_url($catId($name) ? 'shop.php?category='.$catId($name) : 'shop.php');

function sv_stars(float $rating, int $count): string {
    if ($count < 1) return '<div class="sv-rating sv-rating-empty">No reviews yet</div>';
    return '<div class="sv-rating" title="'.e(number_format($rating, 1)).' out of 5"><span class="sv-stars" style="--r:'.e(number_format($rating, 2, '.', '')).'" aria-hidden="true">★★★★★</span><span class="sv-sr">'.e(number_format($rating, 1)).' out of 5 stars, </span><span class="sv-count">('.$count.')</span></div>';
}
function sv_price($v): string { return 'Rs. '.number_format((float)$v, 2); }

$pageTitle='Redline Royale | Pieces to wear on repeat';
$pageClass='home-page';
include __DIR__.'/includes/header.php';

$sortLabels = ['popular'=>'Popular','recent'=>'Recent','viewed'=>'Most viewed','purchased'=>'Most purchased','recommended'=>'Recommended'];
$returnTo = 'index.php'.($sort !== 'popular' ? '?sort='.rawurlencode($sort) : '');
?>
<div class="page-kicker">HOME</div><h1 class="page-heading">Pieces to wear on repeat</h1>

<!-- Hero -->
<section class="sv-hero" aria-labelledby="sv-hero-title">
  <div class="sv-container sv-hero-inner">
    <div class="sv-hero-copy">
      <p class="sv-kicker">New season collection</p>
      <h2 id="sv-hero-title">Elevate<br>Your Everyday</h2>
      <p class="sv-hero-text">Discover heritage essentials for a better, brighter you. Quality pieces from independent Nepali makers, all in one place.</p>
      <a class="sv-btn sv-btn-accent" href="<?= e(app_url('shop.php')) ?>">Shop Now <span aria-hidden="true">→</span></a>
    </div>
    <div class="sv-hero-visual" aria-hidden="true">
      <img src="<?= e(app_url('assets/images/products/heritage-jacket.png')) ?>" alt="" width="800" height="1000">
      <p class="sv-script">Good<br>Style<br>Brighter<br>Days</p>
      <div class="sv-badge"><span>Handcrafted</span><strong>in Nepal</strong></div>
    </div>
  </div>
</section>

<!-- Categories -->
<section class="sv-container sv-categories" aria-label="Shop by category">
  <?php $tints = ['#fde4e8','#e5ecf6','#e6f0f4','#f3ebe2','#fbe3e6','#e8eef0']; $i = 0; foreach ($categories as $id => $c): ?>
  <a class="sv-category" href="<?= e(app_url('shop.php?category='.(int)$id)) ?>">
    <span class="sv-category-img" style="--tint:<?= $tints[$i++ % count($tints)] ?>"><img src="<?= e(asset_url($c['image'] ?? 'assets/images/products/kurta.png')) ?>" alt="" loading="lazy" width="96" height="96"></span>
    <span class="sv-category-name"><?= e($c['name']) ?></span>
  </a>
  <?php endforeach; ?>
</section>

<!-- Featured products -->
<section class="sv-container sv-section" id="featured" aria-labelledby="sv-featured-title">
  <div class="sv-section-head">
    <h2 id="sv-featured-title">Featured Products</h2>
    <nav class="sv-tabs" aria-label="Sort featured products">
      <?php foreach ($sortLabels as $key => $label): ?><a href="<?= e(app_url('index.php?sort='.$key)) ?>#featured"<?= $key === $sort ? ' class="is-active" aria-current="true"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
    </nav>
    <a class="sv-view-all" href="<?= e(app_url('shop.php')) ?>">View All <span aria-hidden="true">→</span></a>
  </div>
  <?php if (!$featured): ?><p class="sv-empty">No products are available right now. Please check back soon.</p><?php endif; ?>
  <div class="sv-grid sv-grid-5">
    <?php foreach ($featured as $n => $p):
      $sizes = array_values(array_filter(array_map('trim', explode(',', (string)($p['sizes'] ?? 'S,M,L,XL')))));
      $colours = array_values(array_filter(array_map('trim', explode(',', (string)($p['colours'] ?? 'Natural,Olive,Black')))));
      $badge = (int)$p['stock'] < 1 ? ['Sold out','sv-badge-muted'] : (((float)$p['purchased'] > 0 && $n < 2) ? ['Best Seller','sv-badge-red'] : ((int)$p['stock'] <= 5 ? ['Only '.(int)$p['stock'].' left','sv-badge-red'] : null));
    ?>
    <article class="sv-card">
      <a class="sv-card-link" href="<?= e(app_url('product.php?id='.(int)$p['product_id'])) ?>">
        <span class="sv-card-img"><?php if ($badge): ?><span class="sv-tag <?= $badge[1] ?>"><?= e($badge[0]) ?></span><?php endif; ?><img src="<?= e(asset_url(product_image_url($p))) ?>" alt="<?= e($p['title']) ?>" loading="lazy"></span>
        <span class="sv-card-title"><?= e($p['title']) ?></span>
        <?= sv_stars((float)$p['rating'], (int)$p['review_count']) ?>
        <span class="sv-price"><?= e(sv_price($p['price'])) ?></span>
      </a>
      <?php if ((int)$p['stock'] > 0): ?>
      <form class="home-add-form sv-add-form" action="<?= e(app_url('cart.php')) ?>" method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add"><input type="hidden" name="return_to" value="<?= e($returnTo) ?>"><input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>"><input type="hidden" name="quantity" value="1"><input type="hidden" name="size" value="<?= e($sizes[0] ?? 'M') ?>"><input type="hidden" name="color" value="<?= e($colours[0] ?? 'Natural') ?>">
        <button class="sv-add-btn" type="submit" aria-label="Add <?= e($p['title']) ?> to cart">Add to Cart <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.4 11h10.2l2-8H6.2M9 20.2a.8.8 0 1 0 0-.01M17 20.2a.8.8 0 1 0 0-.01"/></svg></button>
      </form>
      <?php else: ?><p class="sv-unavailable">Currently unavailable</p><?php endif; ?>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<!-- Promo banners -->
<section class="sv-promos" aria-label="Featured collections">
  <a class="sv-promo sv-promo-pink" href="<?= e($catUrl('Jackets')) ?>">
    <div class="sv-promo-copy"><h3>The Jacket<br><strong>Edit</strong></h3><p class="sv-promo-sub">Structured outerwear<br>from local makers.</p><span class="sv-promo-link">Shop Jackets <span aria-hidden="true">→</span></span></div>
    <img src="<?= e(asset_url($catImage('Jackets', 'assets/images/products/heritage-jacket.png'))) ?>" alt="" loading="lazy">
  </a>
  <a class="sv-promo sv-promo-mint" href="<?= e($catUrl('Shoes')) ?>">
    <div class="sv-promo-copy"><h3>Step Out<br>In Style</h3><p class="sv-promo-sub">Handcrafted shoes for<br>every occasion.</p><span class="sv-promo-link">Shop Shoes <span aria-hidden="true">→</span></span></div>
    <img src="<?= e(asset_url($catImage('Shoes', 'assets/images/products/leather-shoes.png'))) ?>" alt="" loading="lazy">
  </a>
  <a class="sv-promo sv-promo-grey" href="<?= e($catUrl('Accessories')) ?>">
    <div class="sv-promo-copy"><h3>Finishing<br>Touches</h3><p class="sv-promo-sub">Dhaka topi, belts<br>and more.</p><span class="sv-promo-link">Shop Accessories <span aria-hidden="true">→</span></span></div>
    <img src="<?= e(app_url('assets/images/products/belt.png')) ?>" alt="" loading="lazy">
  </a>
</section>

<!-- New arrivals -->
<section class="sv-container sv-section" aria-labelledby="sv-arrivals-title">
  <div class="sv-section-head">
    <h2 id="sv-arrivals-title">New Arrivals</h2>
    <a class="sv-view-all" href="<?= e(app_url('shop.php?sort=new')) ?>">View All <span aria-hidden="true">→</span></a>
  </div>
  <div class="sv-grid sv-grid-6">
    <?php foreach ($arrivals as $p): ?>
    <a class="sv-card sv-card-compact sv-card-link" href="<?= e(app_url('product.php?id='.(int)$p['product_id'])) ?>">
      <span class="sv-card-img"><span class="sv-tag sv-badge-green">New</span><img src="<?= e(asset_url(product_image_url($p))) ?>" alt="<?= e($p['title']) ?>" loading="lazy"></span>
      <span class="sv-card-title"><?= e($p['title']) ?></span>
      <?= sv_stars((float)$p['rating'], (int)$p['review_count']) ?>
      <span class="sv-price"><?= e(sv_price($p['price'])) ?></span>
    </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- Service strip -->
<section class="sv-features" aria-label="Why shop with us">
  <div class="sv-container sv-features-inner">
    <div class="sv-feature"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9v.01M18 15v.01"/></svg><div><strong>Cash on Delivery</strong><span>Pay when your order arrives</span></div></div>
    <div class="sv-feature"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 7h11v9H2zM13 10h4l3 3v3h-7"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="16.5" cy="17.5" r="1.8"/></svg><div><strong>Delivery or Collection</strong><span>Rs. 150 delivery · free collection</span></div></div>
    <div class="sv-feature"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z"/><path d="M9 12l2 2 4-4"/></svg><div><strong>Handcrafted Quality</strong><span>From independent Nepali makers</span></div></div>
    <div class="sv-feature"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/></svg><div><strong>Order Support</strong><span>Questions? We're here to help</span></div></div>
  </div>
</section>

<!-- Newsletter -->
<section class="sv-newsletter" id="newsletter" aria-labelledby="sv-news-title">
  <div class="sv-container sv-newsletter-inner">
    <div>
      <h2 id="sv-news-title">Join Our Newsletter</h2>
      <p>Get exclusive deals, new arrivals, and special offers straight to your inbox.</p>
    </div>
    <form class="sv-news-form" action="<?= e(app_url('index.php')) ?>#newsletter" method="post">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="newsletter">
      <label class="sv-sr" for="sv-news-email">Email address</label>
      <input id="sv-news-email" type="email" name="email" placeholder="Enter your email address" autocomplete="email" maxlength="160" required>
      <button type="submit">Subscribe</button>
    </form>
    <?php if ($newsletterMsg): ?><p class="sv-news-msg <?= $newsletterMsg[0] === 'ok' ? 'is-ok' : 'is-error' ?>" role="status"><?= e($newsletterMsg[1]) ?></p><?php endif; ?>
  </div>
</section>
<?php include __DIR__.'/includes/footer.php';?>

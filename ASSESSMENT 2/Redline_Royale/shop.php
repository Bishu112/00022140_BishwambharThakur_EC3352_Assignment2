<?php
require_once __DIR__.'/includes/bootstrap.php';
$pageTitle = 'Shop all clothing | Redline Royale';
$pageClass = 'catalog-page';
$q = trim($_GET['q'] ?? '');
$cat = (int)($_GET['category'] ?? 0);
$priceRange = $_GET['price'] ?? '';
$sort = $_GET['sort'] ?? 'new';
$view = ($_GET['view'] ?? '') === 'table' ? 'table' : 'grid';
$viewQuery = static function (string $mode): string { $q = $_GET; $q['view'] = $mode; return 'shop.php?'.http_build_query($q); };
$availability = $_GET['availability'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$excerpt = static function ($text, $len = 90) {
    $t = trim(preg_replace('/\s+/', ' ', (string)$text));
    $long = function_exists('mb_strlen') ? mb_strlen($t) > $len : strlen($t) > $len;
    if (!$long) return $t;
    return (function_exists('mb_substr') ? mb_substr($t, 0, $len) : substr($t, 0, $len)).'…';
};

$sql = "SELECT p.product_id,p.title,p.description,p.price,p.stock,p.image_url,p.created_at,c.name category,
       (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.product_id=p.product_id) rating,
       (SELECT COUNT(*) FROM reviews r WHERE r.product_id=p.product_id) review_count
       FROM products p JOIN categories c ON c.category_id=p.category_id WHERE p.status='active'";
$args = [];
if ($q !== '') { $sql .= ' AND (p.title LIKE ? OR p.description LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
if ($cat > 0) { $sql .= ' AND p.category_id=?'; $args[] = $cat; }
if ($priceRange === 'under-2500') $sql .= ' AND p.price < 2500';
if ($priceRange === '2500-5000') $sql .= ' AND p.price BETWEEN 2500 AND 5000';
if ($priceRange === 'over-5000') $sql .= ' AND p.price > 5000';
if ($availability === 'in-stock') $sql .= ' AND p.stock > 0';
if ($availability === 'out-of-stock') $sql .= ' AND p.stock = 0';
$sql .= match ($sort) {
    'price' => ' ORDER BY p.price ASC',
    'price-high' => ' ORDER BY p.price DESC',
    'most-viewed' => ' ORDER BY p.views DESC, p.created_at DESC',
    'most-purchased' => " ORDER BY (SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi JOIN orders o ON o.order_id=oi.order_id WHERE oi.product_id=p.product_id AND o.status<>'discarded') DESC, p.created_at DESC",
    default => ' ORDER BY p.created_at DESC',
};
$fromPos = stripos($sql, 'FROM products');
$countSql = 'SELECT COUNT(*) ' . substr($sql, $fromPos);
$countSql = preg_replace('/\s+ORDER BY.*$/s', '', $countSql);
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($args);
$totalProducts = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalProducts / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;
$sql .= ' LIMIT ' . $perPage . ' OFFSET ' . $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$products = $stmt->fetchAll();
$categories = $pdo->query('SELECT category_id,name FROM categories ORDER BY name')->fetchAll();

$chipQuery = $_GET;
unset($chipQuery['page']);
$activeFilters = [];
if ($q !== '') {
    $remove = $chipQuery; unset($remove['q']);
    $activeFilters[] = ['label' => 'Search: ' . $q, 'url' => 'shop.php?' . http_build_query($remove)];
}
if ($cat > 0) {
    $categoryName = 'Category';
    foreach ($categories as $category) {
        if ((int)$category['category_id'] === $cat) { $categoryName = $category['name']; break; }
    }
    $remove = $chipQuery; unset($remove['category']);
    $activeFilters[] = ['label' => 'Category: ' . $categoryName, 'url' => 'shop.php?' . http_build_query($remove)];
}
if ($priceRange !== '') {
    $labels = ['under-2500' => 'Under Rs. 2,500', '2500-5000' => 'Rs. 2,500–5,000', 'over-5000' => 'Over Rs. 5,000'];
    $remove = $chipQuery; unset($remove['price']);
    $activeFilters[] = ['label' => 'Price: ' . ($labels[$priceRange] ?? $priceRange), 'url' => 'shop.php?' . http_build_query($remove)];
}
if ($availability !== '') {
    $remove = $chipQuery; unset($remove['availability']);
    $activeFilters[] = ['label' => 'Availability: ' . ucfirst(str_replace('-', ' ', $availability)), 'url' => 'shop.php?' . http_build_query($remove)];
}
if ($sort !== 'new') {
    $labels = ['price' => 'Price low to high', 'price-high' => 'Price high to low', 'most-viewed' => 'Most viewed', 'most-purchased' => 'Most purchased'];
    $remove = $chipQuery; unset($remove['sort']);
    $activeFilters[] = ['label' => 'Sort: ' . ($labels[$sort] ?? $sort), 'url' => 'shop.php?' . http_build_query($remove)];
}

include __DIR__.'/includes/header.php';
?>
<div class="page-kicker">PRODUCT LISTING</div>
<h1 class="page-heading">Shop all clothing</h1>
<div class="catalog-layout">
  <aside class="filter-panel">
    <h2>Refine results</h2>
    <form method="get" action="<?= e(app_url('shop.php')) ?>" data-auto-submit>
      <input type="hidden" name="q" value="<?=e($q)?>">
      <input type="hidden" name="view" value="<?=e($view)?>">
      <div class="filter-field">
      <label for="category">Category</label>
      <select id="category" name="category" aria-label="Filter by category">
        <option value="0">Select</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?=$c['category_id']?>" <?=$cat === (int)$c['category_id'] ? 'selected' : ''?>><?=e($c['name'])?></option>
        <?php endforeach; ?>
      </select>
      </div>

      <div class="filter-field">
      <label for="price">Price</label>
      <select id="price" name="price" aria-label="Filter by price">
        <option value="">Select</option>
        <option value="under-2500" <?=$priceRange === 'under-2500' ? 'selected' : ''?>>Under Rs. 2,500</option>
        <option value="2500-5000" <?=$priceRange === '2500-5000' ? 'selected' : ''?>>Rs. 2,500 – 5,000</option>
        <option value="over-5000" <?=$priceRange === 'over-5000' ? 'selected' : ''?>>Over Rs. 5,000</option>
      </select>
      </div>

      <div class="filter-field">
      <label for="sort">Sort order</label>
      <select id="sort" name="sort" aria-label="Sort order">
        <option value="new" <?=$sort === 'new' ? 'selected' : ''?>>Select</option>
        <option value="price" <?=$sort === 'price' ? 'selected' : ''?>>Price: low to high</option>
        <option value="price-high" <?=$sort === 'price-high' ? 'selected' : ''?>>Price: high to low</option>
        <option value="most-viewed" <?=$sort === 'most-viewed' ? 'selected' : ''?>>Most viewed</option>
        <option value="most-purchased" <?=$sort === 'most-purchased' ? 'selected' : ''?>>Most purchased</option>
      </select>
      </div>

      <div class="filter-field">
      <label for="availability">Availability</label>
      <select id="availability" name="availability" aria-label="Filter by availability">
        <option value="" <?=$availability === '' ? 'selected' : ''?>>Select</option>
        <option value="in-stock" <?=$availability === 'in-stock' ? 'selected' : ''?>>In stock</option>
        <option value="out-of-stock" <?=$availability === 'out-of-stock' ? 'selected' : ''?>>Out of stock</option>
      </select>
      </div>
      <div class="filter-field filter-submit"><button type="submit">Apply filters</button></div>
      <p class="filter-reset"><a href="<?= e(app_url('shop.php')) ?>">Clear all filters</a></p>
    </form>
  </aside>

  <section class="catalog-results" aria-label="Product results">
    <p class="result-count">Showing <?=count($products)?> of <?=$totalProducts?> <?= $totalProducts === 1 ? 'product' : 'products' ?> (page <?=$page?> of <?=$totalPages?>)</p>
    <?php if ($activeFilters): ?>
      <div class="active-filters" aria-label="Active filters">
        <?php foreach ($activeFilters as $filter): ?>
          <a class="filter-chip" href="<?=e(app_url($filter['url']))?>"><?=e($filter['label'])?> <span aria-hidden="true">×</span></a>
        <?php endforeach; ?>
        <a class="filter-chip filter-chip-clear" href="<?=e(app_url('shop.php'))?>">Clear all filters</a>
      </div>
    <?php endif; ?>
    <p class="view-toggle">View: <a href="<?=e($viewQuery('grid'))?>" <?=$view === 'grid' ? 'aria-current="page"' : ''?>>Cards</a> · <a href="<?=e($viewQuery('table'))?>" <?=$view === 'table' ? 'aria-current="page"' : ''?>>Table</a></p>
    <?php if ($products && $view === 'table'): ?>
      <div class="table-scroll" role="region" aria-label="Product table" tabindex="0">
        <table>
          <thead><tr><th>Image</th><th>Product</th><th>Category</th><th>Price</th><th>Rating</th><th>Stock</th><th>Details</th></tr></thead>
          <tbody>
          <?php foreach ($products as $p): ?>
            <tr>
              <td><img class="admin-product-image" src="<?=e(asset_url(product_image_url($p)))?>" alt="<?=e($p['title'])?>" loading="lazy"></td>
              <td><?=e($p['title'])?></td>
              <td><?=e($p['category'])?></td>
              <td>Rs. <?=number_format((float)$p['price'],2)?></td>
              <td><a href="<?= e(app_url('product.php?id=')) ?><?=$p['product_id']?>#reviews"><?=(int)$p['review_count'] > 0 ? '★ '.e($p['rating']).' ('.(int)$p['review_count'].')' : 'No reviews'?></a></td>
              <td><?=$p['stock'] > 0 ? (int)$p['stock'] : 'Out of stock'?></td>
              <td><a href="<?= e(app_url('product.php?id=')) ?><?=$p['product_id']?>">View</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php elseif ($products): ?>
      <div class="catalog-grid">
        <?php foreach ($products as $p): ?>
          <article class="catalog-card">
            <div class="catalog-badges">
              <?php if (strtotime((string)$p['created_at']) >= strtotime('-30 days')): ?><span class="catalog-badge catalog-badge-new">New</span><?php endif; ?>
              <?php if ((int)$p['stock'] > 0 && (int)$p['stock'] <= 5): ?><span class="catalog-badge catalog-badge-low">Low stock</span><?php endif; ?>
              <?php if ((int)$p['stock'] === 0): ?><span class="catalog-badge catalog-badge-out">Out of stock</span><?php endif; ?>
            </div>
            <a href="<?= e(app_url('product.php?id=')) ?><?=$p['product_id']?>" aria-label="View <?=e($p['title'])?>"><img class="catalog-image" src="<?=e(asset_url(product_image_url($p)))?>" alt="<?=e($p['title'])?>" loading="lazy"></a>
            <h2><?=e($p['title'])?></h2>
            <p class="catalog-desc"><?=e($excerpt($p['description']))?></p>
            <a class="catalog-rating" href="<?= e(app_url('product.php?id=')) ?><?=$p['product_id']?>#reviews"><?=(int)$p['review_count'] > 0 ? '★ '.e($p['rating']).' · '.(int)$p['review_count'].' review'.((int)$p['review_count'] === 1 ? '' : 's') : 'No reviews yet'?></a>
            <p class="price">Rs. <?=number_format((float)$p['price'],2)?></p>
            <p class="catalog-category"><?=e($p['category'])?> · <?=$p['stock'] > 0 ? (int)$p['stock'].' in stock' : 'Out of stock'?></p>
            <?php if ($p['stock'] > 0): ?>
              <a class="product-details-link" href="<?= e(app_url('product.php?id=')) ?><?=$p['product_id']?>">Product details <span aria-hidden="true">→</span></a>
              <?php $cardSizes=array_values(array_filter(array_map('trim',explode(',', (string)($p['sizes'] ?? 'S,M,L,XL'))))); $cardColours=array_values(array_filter(array_map('trim',explode(',', (string)($p['colours'] ?? 'Natural,Olive,Black'))))); $cardSize=$cardSizes[0] ?? 'M'; $cardColour=$cardColours[0] ?? 'Natural'; ?>
              <form class="catalog-quick-add-form" method="post" action="<?=e(app_url('cart.php'))?>">
                <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?=$p['product_id']?>">
                <input type="hidden" name="quantity" value="1">
                <input type="hidden" name="size" value="<?=e($cardSize)?>">
                <input type="hidden" name="color" value="<?=e($cardColour)?>">
                <button type="submit" class="catalog-quick-add">Add to bag</button>
              </form>
            <?php else: ?><p class="catalog-unavailable">Currently unavailable</p><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="empty-results">No products match these filters.</p>
    <?php endif; ?>
    <?php if ($totalPages > 1): ?>
      <nav class="pagination" aria-label="Product pages">
        <?php for ($i = 1; $i <= $totalPages; $i++): $pageQuery = $_GET; $pageQuery['page'] = $i; ?>
          <a href="<?= e(app_url('shop.php?'.http_build_query($pageQuery))) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?=$i?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  </section>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>

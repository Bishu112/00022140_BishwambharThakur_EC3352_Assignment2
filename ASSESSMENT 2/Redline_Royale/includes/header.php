<?php
require_once __DIR__ . '/bootstrap.php';
$notice = flash();
$currentQuery = trim($_GET['q'] ?? '');
$route = current_route();
$accessoriesId = 0;
$shoesId = 0;
if ($pdo !== null) {
    try { $accessoriesId = (int)($pdo->query("SELECT category_id FROM categories WHERE name='Accessories' LIMIT 1")->fetchColumn() ?: 0); } catch (Throwable $e) { $accessoriesId = 0; }
    try { $shoesId = (int)($pdo->query("SELECT category_id FROM categories WHERE name='Shoes' LIMIT 1")->fetchColumn() ?: 0); } catch (Throwable $e) { $shoesId = 0; }
}
$user = signed_in();
if (empty($workspaceType) && $user && ($user['role'] ?? '') === 'admin' && str_starts_with($route, 'admin/')) {
    $workspaceType = 'admin';
}
if (empty($workspaceType) && $user && ($user['role'] ?? '') === 'vendor' && str_starts_with($route, 'vendor/') && !in_array(basename($route), ['login.php', 'register.php'], true)) {
    $workspaceType = 'vendor';
}
if (empty($workspaceType) && $user && ($user['role'] ?? '') === 'customer' && in_array($route, ['customer/dashboard.php', 'customer/reports.php', 'customer/order-tracking.php', 'customer/order-details.php', 'customer/profile.php', 'customer/my-reviews.php'], true)) {
    $workspaceType = 'customer';
}
$workspace = in_array(($workspaceType ?? ''), ['vendor', 'customer', 'admin'], true);
$workspaceLinks = ($workspaceType ?? '') === 'vendor'
    ? ['Overview' => app_url('vendor/dashboard.php'), 'My Products' => app_url('vendor/products.php'), 'Orders' => app_url('vendor/orders.php'), 'Sales & Reports' => app_url('vendor/reports.php'), 'Business Profile' => app_url('vendor/profile.php')]
    : (($workspaceType ?? '') === 'admin'
        ? ['Dashboard' => app_url('admin/dashboard.php'), 'Product Management' => app_url('admin/products.php'), 'Order Management' => app_url('admin/orders.php'), 'Vendor Management' => app_url('admin/vendors.php'), 'Customers' => app_url('admin/customers.php'), 'Reports' => app_url('admin/reports.php'), 'Business Profile & Settings' => app_url('admin/settings.php')]
        : ['Overview' => app_url('customer/dashboard.php'), 'My orders' => app_url('customer/dashboard.php#orders'), 'Order tracking' => app_url('customer/order-tracking.php'), 'Reports' => app_url('customer/reports.php'), 'Profile' => app_url('customer/profile.php')]);
$portalLabels = ['vendor' => 'Vendor portal', 'admin' => 'Admin control panel', 'customer' => 'Customer account'];
$requestedSection = trim((string)($_GET['section'] ?? ''));
if ($requestedSection !== '') {
    foreach ($workspaceLinks as $label => $href) {
        if (str_contains($href, 'section=' . $requestedSection)) {
            $workspaceActive = $label;
            break;
        }
    }
}
if (empty($workspaceActive)) {
    foreach ($workspaceLinks as $label => $href) {
        if (basename(parse_url($href, PHP_URL_PATH) ?: $href) === basename($route)) {
            $workspaceActive = $label;
            break;
        }
    }
}
$showBag = true;
$showSignIn = !$user;
$showAccount = (bool)$user;
$showOrders = !$user;
$bagCount = array_sum(array_map(static fn($item) => is_array($item) ? (int)($item['quantity'] ?? 0) : (int)$item, $_SESSION['cart'] ?? []));
$activeCategory = (int)($_GET['category'] ?? 0);
$activeSort = (string)($_GET['sort'] ?? '');
$activeNav = '';
if ($route === 'shop.php') {
    $activeNav = 'shop';
    if ($activeSort === 'new') $activeNav = 'new';
    elseif ($activeCategory > 0 && $activeCategory === $shoesId) $activeNav = 'shoes';
    elseif ($activeCategory > 0 && $activeCategory === $accessoriesId) $activeNav = 'accessories';
} elseif ($route === 'customer/contact.php') {
    $activeNav = 'contact.php';
}
$navState = static function ($key) use ($activeNav) {
    return $activeNav === $key ? ' class="is-active" aria-current="page"' : '';
};
$accountHref = app_url('customer/login.php');
$accountLabel = 'Sign in';
if (in_array($route, ['vendor/login.php', 'vendor/register.php'], true)) {
    $accountHref = app_url('vendor/login.php');
}
if ($user && $showAccount) {
    $accountHref = match ($user['role']) {
        'vendor' => app_url('vendor/dashboard.php'),
        'admin' => app_url('admin/dashboard.php'),
        default => app_url('customer/dashboard.php'),
    };
    $accountLabel = match ($user['role']) {
        'vendor' => 'Vendor home',
        'admin' => 'Admin',
        default => 'My orders',
    };
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php $documentTitle = (string)($pageTitle ?? 'Redline Royale'); if (!str_contains($documentTitle, 'Redline Royale')) $documentTitle .= ' | Redline Royale'; ?>
  <title><?=e($documentTitle)?></title>
  <?php
  $pageDescription = $pageDescription ?? 'Redline Royale — heritage menswear and apparel from independent Nepali makers. Browse, shop and track orders with cash on delivery.';
  $canonicalPath = strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '?') ?: '/';
  $canonicalUrl = 'http://' . (string)($_SERVER['HTTP_HOST'] ?? 'localhost') . $canonicalPath;
  ?>
  <meta name="description" content="<?=e($pageDescription)?>">
  <link rel="canonical" href="<?=e($canonicalUrl)?>">
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?=e($pageTitle ?? 'Redline Royale')?>">
  <meta property="og:description" content="<?=e($pageDescription)?>">
  <meta property="og:url" content="<?=e($canonicalUrl)?>">
  <link rel="icon" type="image/svg+xml" href="<?=e(app_url('assets/images/favicon.svg'))?>">
  <link rel="stylesheet" href="<?=e(app_url('assets/css/style.css'))?>?v=20261202-heritage-fixes-1">
  <link rel="stylesheet" href="<?=e(app_url('assets/css/enhance.css'))?>?v=<?=(int)@filemtime(APP_ROOT . '/assets/css/enhance.css')?>">
<?php if (($pageClass ?? '') === 'home-page'): ?>
  <link rel="stylesheet" href="<?=e(app_url('assets/css/home.css'))?>?v=20261202-home-2">
<?php endif; ?>
<?php if (($pageClass ?? '') === 'admin-dashboard-page'): ?>
  <link rel="stylesheet" href="<?=e(app_url('assets/css/admin.css'))?>?v=<?=(int)@filemtime(APP_ROOT . '/assets/css/admin.css')?>">
<?php endif; ?>
</head>
<body class="<?=e(trim(($pageClass ?? '') . ' ' . ($workspace ? 'ws-' . $workspaceType : '')))?>">
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="site-header<?= $workspace ? ' workspace-header' : '' ?>">
  <a class="brand" href="<?= app_url('index.php') ?>">Redline Royale<span class="brand-tag">Heritage menswear</span></a>
<?php if ($workspace): ?>
  <div class="workspace-header-actions"><span class="workspace-badge"><?=e($portalLabels[$workspaceType] ?? 'Workspace')?></span><a href="<?=e(app_url('index.php'))?>">View shop</a><a class="workspace-signout" href="<?=e(app_url('customer/logout.php'))?>">Sign out</a></div>
<?php else: ?>
  <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav site-tools" aria-label="Open menu">
    <span></span><span></span><span></span>
  </button>
  <nav class="store-nav" id="primary-nav" aria-label="Shop categories">
    <a href="<?=e(app_url('shop.php?sort=new'))?>"<?=$navState('new')?>>New In</a>
    <a href="<?=e(app_url('shop.php'))?>"<?=$navState('shop')?>>Clothing</a>
    <a href="<?=e(app_url('shop.php?category=' . $shoesId))?>"<?=$navState('shoes')?>>Shoes</a>
    <a href="<?=e(app_url('shop.php?category=' . $accessoriesId))?>"<?=$navState('accessories')?>>Accessories</a>
  </nav>
  <div class="header-tools" id="site-tools">
    <form class="header-search" action="<?=e(app_url('shop.php'))?>" method="get" role="search">
      <label class="sr-only" for="site-search">Search products</label>
      <input id="site-search" type="search" name="q" value="<?=e($currentQuery)?>" placeholder="Search products" aria-label="Search products">
      <button class="sr-only" type="submit">Search</button>
    </form>
    <?php if ($showBag): ?><a class="header-bag" href="<?=e(app_url('cart.php'))?>" aria-label="Cart, <?=$bagCount?> items">Bag <span class="cart-count"><?=$bagCount?></span></a><?php endif; ?>
    <?php if (!$user): ?>
      <a class="header-account" href="<?=e(app_url('customer/login.php'))?>">Sign in</a>
      <a class="header-cta" href="<?=e(app_url('vendor/register.php'))?>">Become a vendor</a>
    <?php else: ?>
      <a class="header-account" href="<?=e($accountHref)?>"><?=e($accountLabel)?></a>
      <a class="header-signout" href="<?=e(app_url('customer/logout.php'))?>">Sign out</a>
    <?php endif; ?>
  </div>
<?php endif; ?>
</header>
<?php if ($workspace): ?><main class="dashboard-shell" id="main-content"><aside class="dashboard-sidebar" aria-label="<?=e(ucfirst($workspaceType))?> navigation"><p class="portal-label"><?=e($portalLabels[$workspaceType] ?? 'Workspace')?></p><nav><?php foreach ($workspaceLinks as $label => $href): ?><a href="<?=$href?>" class="<?=($workspaceActive ?? '') === $label ? 'is-active' : ''?>" <?=($workspaceActive ?? '') === $label ? 'aria-current="page"' : ''?>><?=e($label)?></a><?php endforeach; ?></nav><a class="portal-logout" href="<?=e(app_url('customer/logout.php'))?>">Logout</a></aside><div class="dashboard-content"><div class="dashboard-main">
<?php else: ?><main class="wrap" id="main-content"><?php endif; ?>
<?php if ($notice && empty($cartNoticePlacement)): ?><div class="notice <?=e(notice_class($notice))?>" role="status"><?=e($notice)?></div><?php endif; ?>

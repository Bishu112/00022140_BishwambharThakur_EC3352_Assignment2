<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['admin']);

$admin = signed_in();
$name = (string)($admin['full_name'] ?? 'Administrator');
$initials = strtoupper(substr(preg_replace('/\s+/', ' ', trim($name)), 0, 1));
$counts = [
    'customers' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
    'vendors'   => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='vendor'")->fetchColumn(),
    'products'  => (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'messages'  => (int)$pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn(),
];

$pageClass = 'admin-premium-page';
$pageTitle = 'Admin settings';
$workspaceType = 'admin';
$workspaceActive = 'Business Profile & Settings';
include __DIR__.'/../includes/header.php';
?>
<section class="admin-premium-hero admin-premium-hero--compact">
  <div>
    <p class="admin-premium-kicker">Redline Royale · Administration</p>
    <h1>Admin settings</h1>
    <p>Account tools and marketplace configuration for Redline Royale.</p>
  </div>
  <a class="admin-premium-back" href="<?= e(app_url('admin/dashboard.php')) ?>">← Back to dashboard</a>
</section>

<div class="portal">
  <header class="portal-head">
    <div>
      <p class="portal-kicker">Admin control panel / Settings</p>
      <h2>Signed in as <?=e($name)?></h2>
      <p class="portal-sub">Administrator access is required for every tool on this page.</p>
    </div>
    <div class="portal-head-actions">
      <span class="portal-pill portal-pill--ok">Administrator</span>
      <div class="portal-user"><span class="portal-avatar"><?=e($initials)?></span><span><strong><?=e($name)?></strong><small><?=e($admin['email'] ?? '')?></small></span></div>
    </div>
  </header>

  <section class="portal-stats" aria-label="Marketplace configuration summary">
    <article class="portal-stat portal-stat--feature"><div class="portal-stat-top"><span>Customers</span><span class="portal-pill">Accounts</span></div><strong><?=$counts['customers']?></strong><small>Registered shoppers</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Vendors</span><span class="portal-pill">Partners</span></div><strong><?=$counts['vendors']?></strong><small>Business accounts</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Catalogue</span><span class="portal-pill">Products</span></div><strong><?=$counts['products']?></strong><small>Listed items</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Inbox</span><span class="portal-pill">Messages</span></div><strong><?=$counts['messages']?></strong><small>Contact submissions</small></article>
  </section>

  <div class="portal-grid">
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Account tools</p><h2>Account recovery</h2></div></header>
      <p class="muted">An administrator can reset a customer or vendor password directly.</p>
      <div class="portal-action-links"><a class="button workspace-action" href="<?= e(app_url('admin/reset-password.php')) ?>">Reset an account password</a></div>
    </section>
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Marketplace</p><h2>Configuration</h2></div></header>
      <ul class="portal-mini-list">
        <li><span>Store status</span><span>Active</span></li>
        <li><span>Payment method</span><span>Cash on delivery / collection</span></li>
        <li><span>Access model</span><span>Customer · Vendor · Admin</span></li>
      </ul>
    </section>
  </div>

  <div class="portal-grid portal-grid--lower">
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Shortcuts</p><h2>Manage marketplace data</h2></div></header>
      <div class="portal-action-links">
        <a class="button button-secondary" href="<?= e(app_url('admin/categories.php')) ?>">Product categories</a>
        <a class="button button-secondary" href="<?= e(app_url('admin/vendors.php')) ?>">Vendor approvals</a>
        <a class="button button-secondary" href="<?= e(app_url('admin/messages.php')) ?>">Contact messages</a>
        <a class="button button-secondary" href="<?= e(app_url('admin/reports.php')) ?>">Reports &amp; analytics</a>
      </div>
    </section>
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Navigation</p><h2>Quick links</h2></div></header>
      <div class="portal-action-links">
        <a class="button button-secondary" href="<?= e(app_url('admin/dashboard.php')) ?>">Admin dashboard</a>
        <a class="button button-secondary" href="<?= e(app_url('admin/orders.php')) ?>">Order management</a>
        <a class="button button-secondary" href="<?= e(app_url('index.php')) ?>">View shop</a>
      </div>
    </section>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>

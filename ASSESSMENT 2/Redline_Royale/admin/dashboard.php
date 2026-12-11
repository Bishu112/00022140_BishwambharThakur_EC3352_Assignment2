<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['admin']);

/* ------------------------------------------------------------------
 * Safe query helpers: a failing query is logged and replaced with an
 * empty result, so the dashboard always renders instead of fataling.
 * ----------------------------------------------------------------*/
$dbRows = static function (string $sql, array $params = []) use ($pdo): array {
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    } catch (Throwable $error) {
        error_log('Admin dashboard query failed: '.$error->getMessage());
        return [];
    }
};
$dbValue = static function (string $sql, array $params = [], $default = 0) use ($pdo) {
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $value = $st->fetchColumn();
        return ($value === false || $value === null) ? $default : $value;
    } catch (Throwable $error) {
        error_log('Admin dashboard query failed: '.$error->getMessage());
        return $default;
    }
};
$fmtDate = static function ($value, string $format): string {
    $time = strtotime((string)$value);
    return $time ? date($format, $time) : '—';
};
$initial = static function ($value): string {
    $text = trim((string)$value);
    return $text === '' ? '?' : mb_strtoupper(mb_substr($text, 0, 1));
};
$compact = static function (float $n): string {
    if ($n >= 1000000) {
        return rtrim(rtrim(number_format($n / 1000000, 1), '0'), '.').'M';
    }
    if ($n >= 1000) {
        return rtrim(rtrim(number_format($n / 1000, 1), '0'), '.').'k';
    }
    return number_format($n);
};
$icons = [
    'revenue'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v10M9.5 9.6c0-1 1-1.7 2.5-1.7s2.5.7 2.5 1.7-1 1.5-2.5 1.7-2.5.7-2.5 1.8 1 1.7 2.5 1.7 2.5-.7 2.5-1.7"/>',
    'orders'    => '<path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/>',
    'vendors'   => '<path d="M4 9l1.5-5h13L20 9"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/>',
    'customers' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 5a3.5 3.5 0 0 1 0 6.5M18 14.3c2.2.7 3.5 2.6 3.5 5.7"/>',
    'products'  => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M12 12l8-4.5M12 12v9M12 12L4 7.5"/>',
    'reports'   => '<path d="M4 20V4M4 20h16"/><path d="M8 16v-5M13 16V8M18 16v-8"/>',
    'settings'  => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
    'messages'  => '<path d="M4 5h16v11H9l-5 4V5z"/>',
    'categories'=> '<rect x="4" y="4" width="6.5" height="6.5" rx="1.2"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.2"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.2"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.2"/>',
];
$icon = static function (string $name) use ($icons): string {
    return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.($icons[$name] ?? '').'</svg>';
};

/* ------------------------------------------------------------------
 * Account
 * ----------------------------------------------------------------*/
$account = signed_in() ?: [];
$name = trim((string)preg_replace('/\s+/', ' ', (string)($account['full_name'] ?? '')));
if ($name === '') {
    $name = 'Administrator';
}
$firstName = explode(' ', $name)[0];
$hour = (int)date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

/* ------------------------------------------------------------------
 * Headline numbers
 * ----------------------------------------------------------------*/
$customerCount   = (int)$dbValue("SELECT COUNT(*) FROM users WHERE role='customer'");
$vendorCount     = (int)$dbValue("SELECT COUNT(*) FROM users WHERE role='vendor'");
$vendorsPending  = (int)$dbValue("SELECT COUNT(*) FROM vendor_profiles WHERE status='pending'");
$activeProducts  = (int)$dbValue("SELECT COUNT(*) FROM products WHERE status='active'");
$inactiveProducts = (int)$dbValue("SELECT COUNT(*) FROM products WHERE status<>'active'");
$lowStock        = (int)$dbValue("SELECT COUNT(*) FROM products WHERE status='active' AND stock<=5");
$ordersTotal     = (int)$dbValue('SELECT COUNT(*) FROM orders');
$messagesWeek    = (int)$dbValue('SELECT COUNT(*) FROM contact_messages WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)');

$statusOrder = ['placed', 'vendor accepted', 'ready for delivery', 'shipped', 'delivered', 'discarded'];
$statusCounts = array_fill_keys($statusOrder, 0);
foreach ($dbRows('SELECT status, COUNT(*) c FROM orders GROUP BY status') as $row) {
    if (isset($statusCounts[$row['status']])) {
        $statusCounts[$row['status']] = (int)$row['c'];
    }
}
$statusTotal = array_sum($statusCounts);
$pendingOrders = $statusCounts['placed'] + $statusCounts['vendor accepted'] + $statusCounts['ready for delivery'] + $statusCounts['shipped'];
$deliveredOrders = $statusCounts['delivered'];

$revenueAll = 0.0;
$revenueThis = 0.0;
$revenuePrev = 0.0;
try {
    $thisStart = date('Y-m-01 00:00:00');
    $nextStart = date('Y-m-01 00:00:00', strtotime('first day of next month'));
    $prevStart = date('Y-m-01 00:00:00', strtotime('first day of last month'));
    $revenueAll  = revenue_total($pdo);
    $revenueThis = revenue_total($pdo, $thisStart, $nextStart);
    $revenuePrev = revenue_total($pdo, $prevStart, $thisStart);
} catch (Throwable $error) {
    error_log('Admin dashboard revenue failed: '.$error->getMessage());
}
$delta = $revenuePrev > 0 ? (($revenueThis - $revenuePrev) / $revenuePrev) * 100 : null;

/* ------------------------------------------------------------------
 * Six-month revenue chart
 * ----------------------------------------------------------------*/
$rawMonths = [];
$chartStart = date('Y-m-01 00:00:00', strtotime('first day of -5 months'));
foreach ($dbRows("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, SUM(total) total FROM orders WHERE status<>'discarded' AND created_at>=? AND NOT EXISTS (SELECT 1 FROM transactions t WHERE t.order_id=orders.order_id AND t.payment_status='void') GROUP BY ym", [$chartStart]) as $row) {
    $rawMonths[$row['ym']] = (float)$row['total'];
}
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $stamp = strtotime("first day of -$i months");
    $key = date('Y-m', $stamp);
    $months[] = ['label' => date('M', $stamp), 'full' => date('F Y', $stamp), 'value' => $rawMonths[$key] ?? 0.0];
}
$values = array_column($months, 'value');
$peak = (float)max($values);
$peakIndex = (int)array_search($peak, $values, true);
$sixTotal = (float)array_sum($values);
$sixAverage = $sixTotal / count($months);
if ($peak > 0) {
    $magnitude = 10 ** floor(log10($peak));
    $steps = (int)ceil($peak / $magnitude);
    if ($steps > 4 && $steps % 2 === 1) {
        $steps++;
    }
    $niceMax = $steps * $magnitude;
} else {
    $niceMax = 1000.0;
}
$plotL = 54; $plotR = 632; $plotT = 26; $plotB = 212;
$plotH = $plotB - $plotT;
$slot = ($plotR - $plotL) / count($months);
$barW = 46;
$chartSummary = [];
foreach ($months as $m) {
    $chartSummary[] = $m['full'].': Rs. '.number_format($m['value'], 2);
}

/* ------------------------------------------------------------------
 * Lists
 * ----------------------------------------------------------------*/
$recentTx = $dbRows('SELECT t.transaction_id,t.amount,t.payment_status,t.created_at,o.order_id,u.full_name FROM transactions t JOIN orders o ON o.order_id=t.order_id JOIN users u ON u.user_id=o.customer_id ORDER BY t.created_at DESC, t.transaction_id DESC LIMIT 6');
$orders = $dbRows('SELECT o.order_id,o.status,o.fulfillment,o.total,o.created_at,u.full_name customer FROM orders o JOIN users u ON u.user_id=o.customer_id ORDER BY o.created_at DESC, o.order_id DESC LIMIT 7');
$topProducts = $dbRows("SELECT p.product_id,p.title,p.image_url,COALESCE(SUM(CASE WHEN o.order_id IS NULL THEN 0 ELSE i.quantity END),0) units FROM products p LEFT JOIN order_items i ON i.product_id=p.product_id LEFT JOIN orders o ON o.order_id=i.order_id AND o.status<>'discarded' GROUP BY p.product_id,p.title,p.image_url ORDER BY units DESC, p.title ASC LIMIT 5");
$topUnits = 1;
foreach ($topProducts as $p) {
    $topUnits = max($topUnits, (int)$p['units']);
}
$newVendors = $dbRows("SELECT u.full_name,u.email,u.created_at,v.business_name,v.status vendor_status FROM users u LEFT JOIN vendor_profiles v ON v.user_id=u.user_id WHERE u.role='vendor' ORDER BY u.created_at DESC LIMIT 4");
$newCustomers = $dbRows("SELECT full_name,email,created_at FROM users WHERE role='customer' ORDER BY created_at DESC LIMIT 4");
$watchlist = $dbRows("SELECT product_id,title,status,stock FROM products WHERE status<>'active' OR stock<=5 ORDER BY (status<>'active') DESC, stock ASC, product_id DESC LIMIT 6");

/* ------------------------------------------------------------------
 * "Needs attention" items (only shown when there is something to do)
 * ----------------------------------------------------------------*/
$attention = [];
if ($statusCounts['placed'] > 0) {
    $attention[] = ['count' => $statusCounts['placed'], 'label' => 'New orders to process', 'hint' => 'Waiting for a status update', 'href' => app_url('admin/orders.php?status=placed'), 'tone' => 'warn'];
}
if ($vendorsPending > 0) {
    $attention[] = ['count' => $vendorsPending, 'label' => 'Vendors awaiting approval', 'hint' => 'Review business profiles', 'href' => app_url('admin/vendors.php'), 'tone' => 'warn'];
}
if ($lowStock > 0) {
    $attention[] = ['count' => $lowStock, 'label' => 'Products low on stock', 'hint' => '5 or fewer left', 'href' => app_url('admin/products.php'), 'tone' => 'danger'];
}
if ($inactiveProducts > 0) {
    $attention[] = ['count' => $inactiveProducts, 'label' => 'Inactive products', 'hint' => 'Hidden from the shop', 'href' => app_url('admin/products.php'), 'tone' => ''];
}
if ($messagesWeek > 0) {
    $attention[] = ['count' => $messagesWeek, 'label' => 'Messages this week', 'hint' => 'From the contact form', 'href' => app_url('admin/messages.php'), 'tone' => ''];
}

$quickActions = [
    ['Products',   'admin/products.php',   'products'],
    ['Categories', 'admin/categories.php', 'categories'],
    ['Orders',     'admin/orders.php',     'orders'],
    ['Vendors',    'admin/vendors.php',    'vendors'],
    ['Customers',  'admin/customers.php',  'customers'],
    ['Messages',   'admin/messages.php',   'messages'],
    ['Reports',    'admin/reports.php',    'reports'],
    ['Settings',   'admin/settings.php',   'settings'],
];

$pageClass = 'admin-dashboard-page';
$pageTitle = 'Admin dashboard';
$workspaceType = 'admin';
$workspaceActive = 'Dashboard';
include __DIR__.'/../includes/header.php';
?>
<div class="adm">

  <header class="adm-hero">
    <div>
      <p class="adm-kicker">Admin control panel</p>
      <h1><?=e($greeting)?>, <?=e($firstName)?></h1>
      <p class="adm-hero-sub">Here is how the marketplace is doing today. Manage products, orders, vendors, customers, reports and store settings from one place.</p>
      <div class="adm-hero-meta">
        <span class="adm-chip"><?=e(date('l, j F Y'))?></span>
        <span class="adm-chip"><?=e(number_format($pendingOrders))?> open <?=$pendingOrders === 1 ? 'order' : 'orders'?></span>
        <span class="adm-chip"><?=e(number_format($activeProducts))?> live <?=$activeProducts === 1 ? 'product' : 'products'?></span>
      </div>
    </div>
    <div class="adm-hero-actions">
      <a class="adm-btn adm-btn--light" href="<?=e(app_url('admin/orders.php'))?>">Review orders</a>
      <a class="adm-btn adm-btn--ghost" href="<?=e(app_url('admin/reports.php'))?>">Open reports</a>
    </div>
  </header>

  <section class="adm-attention" aria-labelledby="adm-attention-title">
    <div class="adm-attention-head"><h2 id="adm-attention-title">Needs your attention</h2></div>
    <?php if (!$attention): ?>
      <p class="adm-allclear">All clear — no pending orders, approvals or stock alerts right now.</p>
    <?php else: ?>
      <ul class="adm-attention-list">
        <?php foreach ($attention as $item): ?>
        <li class="adm-attention-item<?=$item['tone'] !== '' ? ' is-'.e($item['tone']) : ''?>">
          <a href="<?=e($item['href'])?>">
            <span class="adm-attention-count"><?=e(number_format((int)$item['count']))?></span>
            <span class="adm-attention-text"><strong><?=e($item['label'])?></strong><small><?=e($item['hint'])?></small></span>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="adm-kpis" aria-label="Marketplace summary">
    <article class="adm-kpi adm-kpi--feature">
      <div class="adm-kpi-top"><span>Total revenue</span><span class="adm-kpi-icon"><?=$icon('revenue')?></span></div>
      <strong class="adm-kpi-value">Rs. <?=e(number_format($revenueAll, 2))?></strong>
      <div class="adm-kpi-foot">
        <?php if ($delta !== null): ?>
          <span class="adm-delta<?=$delta < 0 ? ' is-down' : ($delta == 0 ? ' is-flat' : '')?>"><?=$delta < 0 ? '▼' : ($delta == 0 ? '■' : '▲')?> <?=e(number_format(abs($delta), 1))?>%</span>
          <span>vs last month</span>
        <?php elseif ($revenueThis > 0): ?>
          <span>Rs. <?=e(number_format($revenueThis, 2))?> so far this month</span>
        <?php else: ?>
          <span>No sales recorded this month yet</span>
        <?php endif; ?>
      </div>
    </article>
    <article class="adm-kpi">
      <div class="adm-kpi-top"><span>Total orders</span><span class="adm-kpi-icon"><?=$icon('orders')?></span></div>
      <strong class="adm-kpi-value"><?=e(number_format($ordersTotal))?></strong>
      <div class="adm-kpi-foot">
        <?php if ($pendingOrders > 0): ?><span class="adm-tag is-warn"><?=e(number_format($pendingOrders))?> pending</span><?php endif; ?>
        <span><?=e(number_format($deliveredOrders))?> delivered</span>
      </div>
    </article>
    <article class="adm-kpi">
      <div class="adm-kpi-top"><span>Registered vendors</span><span class="adm-kpi-icon"><?=$icon('vendors')?></span></div>
      <strong class="adm-kpi-value"><?=e(number_format($vendorCount))?></strong>
      <div class="adm-kpi-foot">
        <?php if ($vendorsPending > 0): ?><span class="adm-tag is-warn"><?=e(number_format($vendorsPending))?> awaiting approval</span><?php else: ?><span>All business accounts reviewed</span><?php endif; ?>
      </div>
    </article>
    <article class="adm-kpi">
      <div class="adm-kpi-top"><span>Total customers</span><span class="adm-kpi-icon"><?=$icon('customers')?></span></div>
      <strong class="adm-kpi-value"><?=e(number_format($customerCount))?></strong>
      <div class="adm-kpi-foot"><span class="adm-tag"><?=e(number_format($activeProducts))?> active products</span></div>
    </article>
  </section>

  <section class="adm-panel" aria-labelledby="adm-actions-title">
    <header class="adm-panel-head"><div><p class="adm-eyebrow">Shortcuts</p><h2 id="adm-actions-title">Marketplace control</h2></div></header>
    <div class="adm-actions">
      <?php foreach ($quickActions as $qa): ?>
      <a class="adm-action" href="<?=e(app_url($qa[1]))?>"><span class="adm-action-icon"><?=$icon($qa[2])?></span><?=e($qa[0])?></a>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="adm-grid">
    <section class="adm-panel" aria-labelledby="adm-rev-title">
      <header class="adm-panel-head">
        <div><p class="adm-eyebrow">Analytics</p><h2 id="adm-rev-title">Revenue analytics</h2></div>
        <span class="adm-tag">Last 6 months</span>
      </header>
      <div class="adm-chart" role="img" aria-label="Monthly revenue for the last six months. <?=e(implode('; ', $chartSummary))?>">
        <svg viewBox="0 0 640 240" preserveAspectRatio="xMidYMid meet" aria-hidden="true" focusable="false">
          <defs>
            <linearGradient id="adm-bar-grad" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8a3557"/><stop offset="1" stop-color="#5b2236"/></linearGradient>
          </defs>
          <?php for ($k = 0; $k <= 4; $k++): $gy = round($plotB - ($plotH * $k / 4), 1); ?>
          <line x1="<?=$plotL?>" y1="<?=$gy?>" x2="<?=$plotR?>" y2="<?=$gy?>" class="<?=$k === 0 ? 'base' : 'grid'?>"/>
          <text x="<?=$plotL - 8?>" y="<?=$gy + 4?>" text-anchor="end" class="tick"><?=e($compact($niceMax * $k / 4))?></text>
          <?php endfor; ?>
          <?php foreach ($months as $i => $m):
            $barH = $niceMax > 0 ? ($m['value'] / $niceMax) * $plotH : 0;
            if ($m['value'] > 0 && $barH < 3) { $barH = 3; }
            $bx = round($plotL + $i * $slot + ($slot - $barW) / 2, 1);
            $by = round($plotB - $barH, 1);
            $isCurrent = $i === count($months) - 1;
          ?>
          <g class="col">
            <title><?=e($m['full'])?>: Rs. <?=e(number_format($m['value'], 2))?></title>
            <?php if ($barH > 0): ?><rect x="<?=$bx?>" y="<?=$by?>" width="<?=$barW?>" height="<?=round($barH, 1)?>" rx="6" class="bar<?=$isCurrent ? ' is-current' : ''?>"/><?php endif; ?>
            <?php if ($m['value'] > 0): ?><text x="<?=round($bx + $barW / 2, 1)?>" y="<?=round($by - 7, 1)?>" text-anchor="middle" class="val"><?=e($compact($m['value']))?></text><?php endif; ?>
            <text x="<?=round($bx + $barW / 2, 1)?>" y="<?=$plotB + 20?>" text-anchor="middle" class="axis"><?=e($m['label'])?></text>
          </g>
          <?php endforeach; ?>
        </svg>
      </div>
      <?php if ($peak > 0): ?>
      <div class="adm-chart-foot">
        <span>Peak month: <strong><?=e($months[$peakIndex]['full'])?></strong> · Rs. <?=e(number_format($peak, 2))?></span>
        <span>6-month total: <strong>Rs. <?=e(number_format($sixTotal, 2))?></strong></span>
        <span>Monthly average: <strong>Rs. <?=e(number_format($sixAverage, 2))?></strong></span>
      </div>
      <?php else: ?>
      <div class="adm-chart-foot"><span>No revenue has been recorded in the last six months.</span></div>
      <?php endif; ?>
    </section>

    <section class="adm-panel" aria-labelledby="adm-status-title">
      <header class="adm-panel-head">
        <div><p class="adm-eyebrow">Operations</p><h2 id="adm-status-title">Orders by status</h2></div>
        <a class="adm-link" href="<?=e(app_url('admin/orders.php'))?>">Manage</a>
      </header>
      <?php if ($statusTotal === 0): ?>
        <p class="adm-empty">No orders have been placed yet.</p>
      <?php else: ?>
        <div class="adm-stack" role="img" aria-label="Order status split">
          <?php foreach ($statusCounts as $s => $count): if ($count < 1) { continue; } ?>
            <span class="c-<?=e(str_replace(' ', '-', $s))?>" style="width:<?=e(number_format($count / $statusTotal * 100, 2, '.', ''))?>%"></span>
          <?php endforeach; ?>
        </div>
        <ul class="adm-legend">
          <?php foreach ($statusCounts as $s => $count): ?>
          <li><a href="<?=e(app_url('admin/orders.php?status=').rawurlencode($s))?>">
            <span class="adm-dot c-<?=e(str_replace(' ', '-', $s))?>"></span>
            <span><?=e(ucfirst($s))?></span>
            <b><?=e(number_format($count))?></b>
            <small><?=e(number_format($count / $statusTotal * 100, 0))?>%</small>
          </a></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>

  <section class="adm-panel" aria-labelledby="adm-orders-title">
      <header class="adm-panel-head">
        <div><p class="adm-eyebrow">Operations</p><h2 id="adm-orders-title">Recent orders</h2></div>
        <a class="adm-link" href="<?=e(app_url('admin/orders.php'))?>">View all</a>
      </header>
      <?php if (!$orders): ?>
        <p class="adm-empty">Orders will appear here as soon as customers check out.</p>
      <?php else: ?>
      <div class="adm-table-wrap" role="region" aria-label="Recent orders" tabindex="0">
        <table class="adm-table">
          <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col" class="num">Total</th><th scope="col">Status</th><th scope="col">Update</th></tr></thead>
          <tbody>
          <?php foreach ($orders as $o): $statusKey = str_replace(' ', '-', (string)$o['status']); ?>
            <tr>
              <td><span class="adm-order-id"><?=e(format_order_number($o['order_id']))?></span><small><?=e($fmtDate($o['created_at'], 'd M, g:i A'))?></small></td>
              <td><?=e($o['customer'])?><small><?=e(ucfirst((string)$o['fulfillment']))?></small></td>
              <td class="num">Rs. <?=e(number_format((float)$o['total'], 2))?></td>
              <td><span class="adm-badge adm-badge--<?=e($statusKey)?>"><?=e(ucfirst((string)$o['status']))?></span></td>
              <td>
                <form method="post" action="<?=e(app_url('admin/orders.php'))?>" class="adm-status-form">
                  <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                  <input type="hidden" name="order_id" value="<?=(int)$o['order_id']?>">
                  <input type="hidden" name="return" value="dashboard">
                  <select name="status" data-current="<?=e($o['status'])?>" aria-label="Status for order <?=e(format_order_number($o['order_id']))?>">
                    <?php foreach ($statusOrder as $s): ?><option value="<?=e($s)?>"<?=$o['status'] === $s ? ' selected' : ''?>><?=e(ucfirst($s))?></option><?php endforeach; ?>
                  </select>
                  <button type="submit">Save</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
  </section>

  <div class="adm-grid adm-grid--thirds">
    <section class="adm-panel" aria-labelledby="adm-top-title">
      <header class="adm-panel-head">
        <div><p class="adm-eyebrow">Catalogue</p><h2 id="adm-top-title">Top products</h2></div>
        <a class="adm-link" href="<?=e(app_url('admin/products.php'))?>">Manage</a>
      </header>
      <?php if (!$topProducts): ?>
        <p class="adm-empty">No products in the catalogue yet.</p>
      <?php else: ?>
      <ol class="adm-rank">
        <?php foreach ($topProducts as $n => $p): $units = (int)$p['units']; ?>
        <li>
          <span class="adm-rank-n"><?=$n + 1?></span>
          <span class="adm-thumb"><img src="<?=e(asset_url(product_image_url($p)))?>" alt="" loading="lazy" width="48" height="48"></span>
          <span class="adm-rank-body">
            <a href="<?=e(app_url('admin/product-view.php?id=').(int)$p['product_id'])?>"><?=e($p['title'])?></a>
            <span class="adm-meter" aria-hidden="true"><span style="width:<?=e(number_format($units / $topUnits * 100, 1, '.', ''))?>%"></span></span>
            <small><?=e(number_format($units))?> <?=$units === 1 ? 'unit' : 'units'?> sold</small>
          </span>
        </li>
        <?php endforeach; ?>
      </ol>
      <?php endif; ?>
    </section>

    <section class="adm-panel" aria-labelledby="adm-vendors-title">
      <header class="adm-panel-head">
        <div><p class="adm-eyebrow">Activity</p><h2 id="adm-vendors-title">Latest vendors</h2></div>
        <a class="adm-link" href="<?=e(app_url('admin/vendors.php'))?>">View all</a>
      </header>
      <?php if (!$newVendors): ?>
        <p class="adm-empty">No vendors have registered yet.</p>
      <?php else: ?>
      <ul class="adm-list">
        <?php foreach ($newVendors as $v): $vendorName = (string)($v['business_name'] ?: $v['full_name']); $vs = (string)($v['vendor_status'] ?? ''); ?>
        <li>
          <span class="adm-avatar" aria-hidden="true"><?=e($initial($vendorName))?></span>
          <span class="adm-list-main"><strong><?=e($vendorName)?></strong><small><?=e($v['email'])?> · <?=e($fmtDate($v['created_at'], 'd M Y'))?></small></span>
          <?php if ($vs !== ''): ?><span class="adm-badge adm-badge--<?=e($vs)?>"><?=e(ucfirst($vs))?></span><?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>

    <section class="adm-panel" aria-labelledby="adm-customers-title">
      <header class="adm-panel-head">
        <div><p class="adm-eyebrow">Activity</p><h2 id="adm-customers-title">Latest customers</h2></div>
        <a class="adm-link" href="<?=e(app_url('admin/customers.php'))?>">View all</a>
      </header>
      <?php if (!$newCustomers): ?>
        <p class="adm-empty">No customers have registered yet.</p>
      <?php else: ?>
      <ul class="adm-list">
        <?php foreach ($newCustomers as $c): ?>
        <li>
          <span class="adm-avatar" aria-hidden="true"><?=e($initial($c['full_name']))?></span>
          <span class="adm-list-main"><strong><?=e($c['full_name'])?></strong><small><?=e($c['email'])?></small></span>
          <span class="adm-list-side"><?=e($fmtDate($c['created_at'], 'd M Y'))?></span>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
  </div>

  <div class="adm-grid adm-grid--even">
    <section class="adm-panel" aria-labelledby="adm-tx-title">
      <header class="adm-panel-head">
        <div><p class="adm-eyebrow">Reports</p><h2 id="adm-tx-title">Recent transactions</h2></div>
        <a class="adm-link" href="<?=e(app_url('admin/reports.php?section=transactions'))?>">View transactions</a>
      </header>
      <?php if (!$recentTx): ?>
        <p class="adm-empty">No transactions have been recorded yet.</p>
      <?php else: ?>
      <div class="adm-table-wrap" role="region" aria-label="Recent transactions" tabindex="0">
        <table class="adm-table">
          <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col" class="num">Amount</th><th scope="col">Payment</th></tr></thead>
          <tbody>
          <?php foreach ($recentTx as $tx): ?>
            <tr>
              <td><span class="adm-order-id"><?=e(format_order_number($tx['order_id']))?></span><small><?=e($fmtDate($tx['created_at'], 'd M, g:i A'))?></small></td>
              <td><?=e($tx['full_name'])?></td>
              <td class="num">Rs. <?=e(number_format((float)$tx['amount'], 2))?></td>
              <td><span class="adm-badge adm-badge--<?=e($tx['payment_status'])?>"><?=e(ucfirst((string)$tx['payment_status']))?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </section>

    <section class="adm-panel" aria-labelledby="adm-watch-title">
      <header class="adm-panel-head">
        <div><p class="adm-eyebrow">Catalogue</p><h2 id="adm-watch-title">Products needing review</h2></div>
        <a class="adm-link" href="<?=e(app_url('admin/products.php'))?>">Open catalogue</a>
      </header>
      <?php if (!$watchlist): ?>
        <p class="adm-empty">Every product is active and well stocked.</p>
      <?php else: ?>
      <ul class="adm-list">
        <?php foreach ($watchlist as $w): $isInactive = $w['status'] !== 'active'; $stock = (int)$w['stock']; ?>
        <li>
          <span class="adm-list-main"><strong><a href="<?=e(app_url('admin/product-view.php?id=').(int)$w['product_id'])?>"><?=e($w['title'])?></a></strong><small><?=$stock === 0 ? 'Out of stock' : e(number_format($stock)).' left in stock'?></small></span>
          <?php if ($isInactive): ?><span class="adm-badge adm-badge--inactive">Inactive</span><?php else: ?><span class="adm-badge adm-badge--placed">Low stock</span><?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
  </div>

</div>
<script src="<?=e(app_url('assets/js/admin.js'))?>" defer></script>
<?php include __DIR__.'/../includes/footer.php'; ?>

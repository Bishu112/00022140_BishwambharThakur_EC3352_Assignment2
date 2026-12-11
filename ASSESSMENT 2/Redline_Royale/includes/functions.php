<?php

function current_route(): string
{
    $root = str_replace('\\', '/', realpath(APP_ROOT) ?: APP_ROOT);
    $script = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $prefix = rtrim($root, '/') . '/';
    if ($script !== '' && str_starts_with($script, $prefix)) {
        return ltrim(substr($script, strlen($prefix)), '/');
    }
    return basename($script ?: ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
}

function app_base(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $relative = current_route();
    $directory = trim(dirname($relative), './');
    if ($directory === '' || $directory === '.') {
        $base = '';
    } else {
        $base = str_repeat('../', count(explode('/', $directory)));
    }
    return $base;
}

function app_url(string $path = ''): string
{
    return app_base() . ltrim($path, '/');
}

function format_order_number($id): string
{
    return 'AB-' . str_pad((string)(int)$id, 5, '0', STR_PAD_LEFT);
}

function pluralize(int|float $count, string $singular, ?string $plural = null): string
{
    return number_format($count) . ' ' . ($count == 1 ? $singular : ($plural ?? $singular . 's'));
}

function revenue_total(PDO $pdo, ?string $from = null, ?string $to = null, ?int $vendorId = null): float
{
    $sql = "SELECT COALESCE(SUM(o.total),0) FROM orders o WHERE o.status <> 'discarded' AND NOT EXISTS (SELECT 1 FROM transactions t WHERE t.order_id=o.order_id AND t.payment_status='void')";
    $params = [];
    if ($from !== null) { $sql .= ' AND o.created_at >= ?'; $params[] = $from; }
    if ($to !== null) { $sql .= ' AND o.created_at < ?'; $params[] = $to; }
    if ($vendorId !== null) { $sql .= ' AND EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id=o.order_id AND oi.vendor_id=?)'; $params[] = $vendorId; }
    $st = $pdo->prepare($sql); $st->execute($params);
    return (float)$st->fetchColumn();
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function product_gallery(PDO $pdo, int $productId): array
{
    try {
        $st = $pdo->prepare('SELECT image_id,image_path FROM product_images WHERE product_id=? ORDER BY is_primary DESC, sort_order, image_id');
        $st->execute([$productId]);
        return array_values(array_filter($st->fetchAll(), static fn($row) => !empty($row['image_path'])));
    } catch (Throwable $e) {
        return [];
    }
}

function asset_url($path): string
{
    $path = ltrim((string)$path, '/');
    if (str_starts_with($path, 'uploads/products/')) {
        $path = 'assets/images/uploads/' . substr($path, strlen('uploads/products/'));
    } elseif (str_starts_with($path, 'uploads/')) {
        $path = 'assets/images/' . substr($path, strlen('uploads/'));
    } elseif (str_starts_with($path, 'images/')) {
        $path = 'assets/' . $path;
    }
    return app_url($path);
}

function product_image_url(array $product): string
{
    $title = mb_strtolower(trim((string)($product['title'] ?? '')));
    $image = (string)($product['image_url'] ?? '');
    $catalogImages = [
        'handwoven pocket square' => 'assets/images/products/silk-blazer.png',
        'dhaka topi' => 'assets/images/products/dhaka-topi.png',
        'handcrafted leather belt' => 'assets/images/products/belt.png',
        'wool blend heritage jacket' => 'assets/images/products/heritage-jacket.png',
        'silk blend blazer' => 'assets/images/products/silk-blazer.png',
        'heritage cotton kurta' => 'assets/images/products/kurta.png',
        'cotton churidar pyjama' => 'assets/images/products/churidar.png',
        'linen summer shirt' => 'assets/images/products/linen-shirt.png',
        'nepali dhaka shirt' => 'assets/images/products/nepali-dhaka-shirt.png',
        'leather oxford shoes' => 'assets/images/products/leather-shoes.png',
        'canvas sneakers' => 'assets/images/products/sneakers.png',
        'hemp slip-on loafers' => 'assets/images/products/hemp-loafer.png',
        'embroidered waistcoat' => 'assets/images/products/waistcoat.png',
    ];
    if (isset($catalogImages[$title]) && ($image === '' || str_ends_with(mb_strtolower($image), '.svg'))) {
        return $catalogImages[$title];
    }
    return $image !== '' ? $image : 'assets/images/products/kurta.png';
}

function flash($message = null)
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return;
    }
    $value = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    return $value;
}

function notice_class($message): string
{
    $message = mb_strtolower((string)$message);
    if (preg_match('/\b(error|could not|couldn.t|cannot|can.t|no longer|failed|failure|invalid|incorrect|unavailable|too low|not found|no change|already|empty|deleted? cannot|not be saved|try again|choose a valid|complete the|required|smaller than|use a jpg|no vendor|linked to an order|not part of|no changes)\b/u', $message)) {
        return 'notice-error';
    }
    if (preg_match('/\b(successfully|added|updated|created|saved|cancelled|confirmed|placed|deleted|ready|thank you|account is ready|has been cancelled|status updated|signed in|password reset)\b/u', $message)) {
        return 'notice-success';
    }
    return 'notice-neutral';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function check_csrf(): void
{
    $stored = $_SESSION['csrf'] ?? '';
    $posted = $_POST['csrf'] ?? '';
    if ($stored === '' || !is_string($posted) || !hash_equals($stored, $posted)) {
        http_response_code(403);
        exit('Invalid form token. Refresh and try again.');
    }
}

function error_page($code, $heading, $message): void
{
    http_response_code($code);
    global $pdo, $notice, $route, $user, $showBag, $showSignIn, $showAccount, $showOrders, $bagCount, $accountHref, $accountLabel, $currentQuery, $accessoriesId, $shoesId, $workspaceType;
    $GLOBALS['pageTitle'] = $heading . ' | Redline Royale';
    $GLOBALS['pageClass'] = 'error-page';
    $pageTitle = $GLOBALS['pageTitle'];
    $pageClass = $GLOBALS['pageClass'];
    $notice = $notice ?? flash();
    $route = $route ?? current_route();
    $user = signed_in();
    $showBag = true;
    $showSignIn = !$user;
    $showAccount = (bool)$user;
    $showOrders = !$user;
    $bagCount = array_sum(array_map(static fn($item) => is_array($item) ? (int)($item['quantity'] ?? 0) : (int)$item, $_SESSION['cart'] ?? []));
    $accountHref = app_url('customer/login.php');
    $accountLabel = 'Sign in';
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
    $currentQuery = trim($_GET['q'] ?? '');
    $accessoriesId = 0;
    $shoesId = 0;
    if ($pdo !== null) {
        try {
            $accessoriesId = (int)($pdo->query("SELECT category_id FROM categories WHERE name='Accessories' LIMIT 1")->fetchColumn() ?: 0);
        } catch (Throwable $e) {
            $accessoriesId = 0;
        }
        try {
            $shoesId = (int)($pdo->query("SELECT category_id FROM categories WHERE name='Shoes' LIMIT 1")->fetchColumn() ?: 0);
        } catch (Throwable $e) {
            $shoesId = 0;
        }
    }
    include __DIR__ . '/header.php';
    echo '<div class="page-kicker">ERROR ' . e($code) . '</div>';
    echo '<h1 class="page-heading">' . e($heading) . '</h1>';
    echo '<section class="panel error-panel"><p>' . e($message) . '</p>';
    echo '<p class="error-actions"><a class="button" href="' . e(app_url('index.php')) . '">Back to home</a> <a class="button button-secondary" href="' . e(app_url('shop.php')) . '">Store homepage</a></p>';
    echo '<p class="error-help">If this keeps happening, sign out and sign in again, or contact the store administrator.</p></section>';
    include __DIR__ . '/footer.php';
    exit;
}


/** Checkout progress indicator. $current is 1 (Delivery), 2 (Payment), 3 (Review) or 4 (Confirmation). */
function checkout_steps(int $current): string
{
    $steps = [
        1 => ['Delivery', 'checkout.php'],
        2 => ['Payment', 'customer/payment.php'],
        3 => ['Review', 'customer/review.php'],
        4 => ['Confirmation', null],
    ];
    $html = '<ol class="checkout-stepper" aria-label="Checkout progress">';
    foreach ($steps as $n => [$label, $path]) {
        $state = $n < $current ? 'is-done' : ($n === $current ? 'is-current' : 'is-upcoming');
        $mark = $n < $current ? '&#10003;' : (string)$n;
        $inner = '<span class="checkout-step-dot" aria-hidden="true">' . $mark . '</span><span class="checkout-step-label">' . e($label) . '</span>';
        if ($n < $current && $path !== null && $current < 4) {
            $inner = '<a href="' . e(app_url($path)) . '">' . $inner . '</a>';
        }
        $html .= '<li class="checkout-step ' . $state . '"' . ($n === $current ? ' aria-current="step"' : '') . '>' . $inner . '</li>';
    }
    return $html . '</ol>';
}

/** Cart variant label such as "Olive / M". */
function cart_variant_label(int $productId): string
{
    $v = $_SESSION['cart_variants'][$productId] ?? null;
    if (!is_array($v)) return '';
    return trim(($v['color'] ?? '') . ' / ' . ($v['size'] ?? ''), ' /');
}

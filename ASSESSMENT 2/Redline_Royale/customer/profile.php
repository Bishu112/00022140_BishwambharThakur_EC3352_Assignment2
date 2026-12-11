<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['customer', 'vendor']);

$user = signed_in();
$userId = (int)$user['user_id'];
$isVendor = $user['role'] === 'vendor';

// Read the current record instead of relying only on the login session.
$st = $pdo->prepare('SELECT * FROM users WHERE user_id=?');
$st->execute([$userId]);
$account = $st->fetch() ?: $user;

$profile = [];
if ($isVendor) {
    $st = $pdo->prepare('SELECT business_name, owner_name, phone, address AS business_address FROM vendor_profiles WHERE user_id=?');
    $st->execute([$userId]);
    $profile = $st->fetch() ?: [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $postalCode = trim($_POST['postal_code'] ?? '');
    $preferredSize = trim($_POST['preferred_size'] ?? '');
    $preferredColour = trim($_POST['preferred_colour'] ?? '');
    $updatesOptIn = isset($_POST['updates_opt_in']) ? 1 : 0;
    $business = trim($_POST['business_name'] ?? '');
    $businessAddress = trim($_POST['business_address'] ?? '');

    $valid = $name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL);
    if ($phone !== '' && !preg_match('/^[0-9+\s()-]{7,30}$/', $phone)) $valid = false;
    if ($postalCode !== '' && !preg_match('/^[A-Za-z0-9][A-Za-z0-9\s-]{2,19}$/', $postalCode)) $valid = false;
    if ($isVendor && ($business === '' || $phone === '' || $businessAddress === '')) $valid = false;

    if (!$valid) {
        flash('Complete the required account details with a valid email, phone number and postal code.');
        header('Location: '.app_url('customer/profile.php'));
        exit;
    }

    // Keep optional text inside the column limits defined in redline_royale.sql.
    $address = mb_substr($address, 0, 255);
    $city = mb_substr($city, 0, 80);
    $district = mb_substr($district, 0, 80);
    $postalCode = mb_substr($postalCode, 0, 20);
    $preferredSize = mb_substr($preferredSize, 0, 40);
    $preferredColour = mb_substr($preferredColour, 0, 80);

    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('UPDATE users SET full_name=?,email=?,phone=?,address=?,city=?,district=?,postal_code=?,preferred_size=?,preferred_colour=?,updates_opt_in=? WHERE user_id=?');
        $st->execute([$name, $email, $phone, $address, $city, $district, $postalCode, $preferredSize, $preferredColour, $updatesOptIn, $userId]);

        if ($isVendor) {
            $st = $pdo->prepare('INSERT INTO vendor_profiles(user_id,business_name,owner_name,phone,address) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE business_name=VALUES(business_name),owner_name=VALUES(owner_name),phone=VALUES(phone),address=VALUES(address)');
            $st->execute([$userId, $business, $name, $phone, $businessAddress]);
        }
        $pdo->commit();

        $_SESSION['user']['full_name'] = $name;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['phone'] = $phone;
        $_SESSION['user']['address'] = $address;
        $_SESSION['user']['city'] = $city;
        $_SESSION['user']['district'] = $district;
        $_SESSION['user']['postal_code'] = $postalCode;
        $_SESSION['user']['preferred_size'] = $preferredSize;
        $_SESSION['user']['preferred_colour'] = $preferredColour;
        $_SESSION['user']['updates_opt_in'] = $updatesOptIn;

        flash($isVendor ? 'Business profile updated.' : 'Account settings updated.');
        header('Location: '.app_url('customer/profile.php'));
        exit;
    } catch (PDOException $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('That email is already in use. No changes were saved.');
        header('Location: '.app_url('customer/profile.php'));
        exit;
    }
}

// Activity figures make the settings page useful, not just editable.
if ($isVendor) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM products WHERE vendor_id=?');
    $st->execute([$userId]);
    $primaryCount = (int)$st->fetchColumn();
    $st = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE vendor_id=?');
    $st->execute([$userId]);
    $secondaryCount = (int)$st->fetchColumn();
    $st = $pdo->prepare('SELECT COUNT(*) FROM reviews r JOIN products p ON p.product_id=r.product_id WHERE p.vendor_id=?');
    $st->execute([$userId]);
    $reviewCount = (int)$st->fetchColumn();
} else {
    $st = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE customer_id=?');
    $st->execute([$userId]);
    $primaryCount = (int)$st->fetchColumn();
    $st = $pdo->prepare('SELECT COALESCE(SUM(total),0) FROM orders WHERE customer_id=?');
    $st->execute([$userId]);
    $orderValue = (float)$st->fetchColumn();
    $st = $pdo->prepare('SELECT COUNT(*) FROM reviews WHERE customer_id=?');
    $st->execute([$userId]);
    $reviewCount = (int)$st->fetchColumn();
}

$contactPhone = (string)($account['phone'] ?? '');
if ($isVendor && $contactPhone === '') $contactPhone = (string)($profile['phone'] ?? '');
$fullAddress = array_filter([$account['address'] ?? '', $account['city'] ?? '', $account['district'] ?? '', $account['postal_code'] ?? ''], static fn($value) => trim((string)$value) !== '');
$initials = '';
foreach (preg_split('/\s+/u', trim((string)$account['full_name'])) as $part) {
    if ($part !== '') $initials .= mb_strtoupper(mb_substr($part, 0, 1));
}
$initials = mb_substr($initials, 0, 2) ?: 'RR';

$pageClass = 'account-settings-page';
$pageTitle = $isVendor ? 'Business profile | Redline Royale' : 'Account settings | Redline Royale';
$workspaceType = $isVendor ? 'vendor' : 'customer';
$workspaceActive = $isVendor ? 'Business Profile' : 'Profile';
include __DIR__.'/../includes/header.php';
?>
<div class="portal">
  <header class="portal-head">
    <div>
      <p class="portal-kicker"><?= $isVendor ? 'Vendor portal / Business Profile' : 'Customer account / Profile' ?></p>
      <h1><?= $isVendor ? 'Business profile' : 'Customer profile' ?></h1>
      <p class="portal-sub">Keep your contact details, delivery defaults and style preferences current so every order feels personal.</p>
    </div>
    <div class="portal-head-actions">
      <span class="portal-pill portal-pill--ok">Active</span>
      <div class="portal-user"><span class="portal-avatar"><?=e($initials)?></span><span><strong><?=e($account['full_name'])?></strong><small>#<?=str_pad((string)$userId, 5, '0', STR_PAD_LEFT)?> &middot; <?= $isVendor ? 'Vendor' : 'Customer' ?></small></span></div>
    </div>
  </header>

  <section class="portal-stats" aria-label="Account summary">
    <article class="portal-stat portal-stat--feature">
      <div class="portal-stat-top"><span><?= $isVendor ? 'Business status' : 'Account status' ?></span><span class="portal-pill portal-pill--light">Active</span></div>
      <strong><?= $isVendor ? e(($profile['business_name'] ?? '') ?: 'Not set') : e($account['full_name']) ?></strong>
      <small><?= $isVendor ? 'Registered business name' : 'Account holder' ?></small>
    </article>
    <?php if ($isVendor): ?>
      <article class="portal-stat"><div class="portal-stat-top"><span>Catalogue</span><span class="portal-pill"><?=$primaryCount?> listed</span></div><strong><?=$primaryCount?></strong><small>Products in your store</small></article>
      <article class="portal-stat"><div class="portal-stat-top"><span>Order lines</span><span class="portal-pill">Sold</span></div><strong><?=$secondaryCount?></strong><small>Pieces sold to customers</small></article>
    <?php else: ?>
      <article class="portal-stat"><div class="portal-stat-top"><span>Orders</span><span class="portal-pill">Placed</span></div><strong><?=$primaryCount?></strong><small>Orders placed so far</small></article>
      <article class="portal-stat"><div class="portal-stat-top"><span>Order value</span><span class="portal-pill">Lifetime</span></div><strong>Rs. <?=number_format($orderValue, 0)?></strong><small>Lifetime total spend</small></article>
    <?php endif; ?>
    <article class="portal-stat"><div class="portal-stat-top"><span>Member since</span><span class="portal-pill"><?=$reviewCount?> reviews</span></div><strong><?=e(date('M Y', strtotime((string)($account['created_at'] ?? 'now'))))?></strong><small>With Redline Royale</small></article>
  </section>

  <div class="portal-grid">
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Account settings</p><h2>Edit profile</h2></div><span class="portal-pill">Required details</span></header>
      <form class="portal-form" method="post">
        <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">

        <h2>Personal details</h2>
        <div class="fields">
          <div><label for="full-name"><?= $isVendor ? 'Owner name' : 'Full name' ?></label><input id="full-name" name="full_name" value="<?=e($account['full_name'])?>" maxlength="120" required></div>
          <div><label for="email">Email address</label><input id="email" name="email" type="email" value="<?=e($account['email'])?>" maxlength="190" required></div>
          <div><label for="phone">Phone number</label><input id="phone" name="phone" value="<?=e($contactPhone)?>" maxlength="30" placeholder="98XXXXXXXX" <?= $isVendor ? 'required' : '' ?>><small>Used for delivery and order updates.</small></div>
        </div>

        <h2>Delivery defaults</h2>
        <div class="fields">
          <div><label for="address">Street address</label><textarea id="address" name="address" maxlength="255" placeholder="House / flat, street, neighbourhood"><?=e($account['address'] ?? '')?></textarea></div>
          <div><label for="city">City / municipality</label><input id="city" name="city" value="<?=e($account['city'] ?? '')?>" maxlength="80" placeholder="Kathmandu"></div>
          <div><label for="district">District</label><input id="district" name="district" value="<?=e($account['district'] ?? '')?>" maxlength="80" placeholder="Kathmandu"></div>
          <div><label for="postal-code">Postal code</label><input id="postal-code" name="postal_code" value="<?=e($account['postal_code'] ?? '')?>" maxlength="20" placeholder="44600"></div>
        </div>

        <h2>Style &amp; communication</h2>
        <div class="fields">
          <div>
            <label for="preferred-size">Preferred size</label>
            <input id="preferred-size" name="preferred_size" list="account-sizes" value="<?=e($account['preferred_size'] ?? '')?>" maxlength="40" placeholder="M">
            <datalist id="account-sizes"><option value="XS"><option value="S"><option value="M"><option value="L"><option value="XL"><option value="XXL"><option value="Custom"></datalist>
          </div>
          <div>
            <label for="preferred-colour">Preferred colour</label>
            <input id="preferred-colour" name="preferred_colour" list="account-colours" value="<?=e($account['preferred_colour'] ?? '')?>" maxlength="80" placeholder="Olive">
            <datalist id="account-colours"><option value="Natural"><option value="Olive"><option value="Black"><option value="Ivory"><option value="Navy"><option value="Maroon"></datalist>
          </div>
        </div>
        <label><input type="checkbox" name="updates_opt_in" value="1" <?= !empty($account['updates_opt_in']) ? 'checked' : '' ?>><span>Send me occasional collection updates and offers.</span></label>

        <?php if ($isVendor): ?>
        <h2>Business details</h2>
        <div class="fields">
          <div><label for="business-name">Business name</label><input id="business-name" name="business_name" value="<?=e($profile['business_name'] ?? '')?>" maxlength="160" required></div>
          <div><label for="business-address">Business address</label><textarea id="business-address" name="business_address" maxlength="500" required><?=e($profile['business_address'] ?? '')?></textarea></div>
        </div>
        <?php endif; ?>

        <p class="portal-action-links"><button type="submit">Save account settings</button><a class="button button-secondary" href="<?= $isVendor ? app_url('vendor/dashboard.php') : app_url('customer/dashboard.php') ?>">Back to dashboard</a></p>
      </form>
    </section>

    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Profile snapshot</p><h2><?=e($account['full_name'])?></h2></div><span class="portal-pill portal-pill--ok">Active</span></header>
      <div class="portal-user"><span class="portal-avatar"><?=e($initials)?></span><span><strong><?= $isVendor ? e(($profile['business_name'] ?? '') ?: $account['full_name']) : e($account['email']) ?></strong><small><?= $isVendor ? 'Vendor partner' : 'Customer account' ?> &middot; Member #<?=str_pad((string)$userId, 5, '0', STR_PAD_LEFT)?></small></span></div>
      <p class="portal-mini-title">Contact</p>
      <ul class="portal-mini-list">
        <li><span>Owner</span><strong><?=e($account['full_name'])?></strong></li>
        <li><span>Email</span><span><?=e($account['email'])?></span></li>
        <li><span>Phone</span><span><?=e($contactPhone !== '' ? $contactPhone : 'Not set')?></span></li>
      </ul>
      <p class="portal-mini-title">Neighbourhood</p>
      <ul class="portal-mini-list">
        <li><span>Address</span><span><?=e($fullAddress ? implode(', ', $fullAddress) : 'Not set')?></span></li>
      </ul>
      <p class="portal-mini-title">Account</p>
      <ul class="portal-mini-list">
        <li><span>Role</span><span><?= $isVendor ? 'Vendor partner' : 'Customer account' ?></span></li>
        <li><span>Member since</span><span><?=e(date('M Y', strtotime((string)($account['created_at'] ?? 'now'))))?></span></li>
        <li><span>Reviews</span><span><?=$reviewCount?></span></li>
      </ul>
    </section>
  </div>

  <div class="portal-grid portal-grid--lower">
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Preferences</p><h2>Saved preferences</h2></div></header>
      <ul class="portal-mini-list">
        <li><span>Preferred size</span><span><?=e(($account['preferred_size'] ?? '') ?: 'Not set')?></span></li>
        <li><span>Preferred colour</span><span><?=e(($account['preferred_colour'] ?? '') ?: 'Not set')?></span></li>
        <li><span>Store updates</span><span><?= !empty($account['updates_opt_in']) ? 'Subscribed' : 'Not subscribed' ?></span></li>
      </ul>
    </section>
    <section class="portal-panel">
      <header class="portal-panel-head"><div><p class="portal-kicker">Navigation</p><h2>Quick links</h2></div></header>
      <div class="portal-action-links">
        <a class="button button-secondary" href="<?= $isVendor ? app_url('vendor/dashboard.php') : app_url('customer/dashboard.php') ?>"><?= $isVendor ? 'Vendor dashboard' : 'My orders and dashboard' ?></a>
        <?php if ($isVendor): ?>
        <a class="button button-secondary" href="<?= e(app_url('vendor/orders.php')) ?>">Review orders</a>
        <?php else: ?>
        <a class="button button-secondary" href="<?= e(app_url('customer/order-tracking.php')) ?>">Track an order</a>
        <?php endif; ?>
        <a class="button button-secondary" href="<?= e(app_url('index.php')) ?>">Browse the collection</a>
      </div>
    </section>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>

<?php
require_once __DIR__.'/../includes/bootstrap.php';
$pageTitle = 'Sign in | Redline Royale';
$pageClass = 'auth-page';
$formError = '';
$formEmail = '';
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '', '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $formEmail = strtolower(trim($_POST['email'] ?? ''));
    $st = $pdo->prepare("SELECT u.user_id,u.full_name,u.email,u.password_hash,u.role FROM users u LEFT JOIN vendor_profiles v ON v.user_id=u.user_id WHERE u.email=? AND u.status='active' AND (u.role<>'vendor' OR v.status='active')");
    $st->execute([$formEmail]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        unset($u['password_hash']);
        $_SESSION['user'] = $u;
        flash('Signed in successfully.');
        if ($next !== '') {
            $destination = $next;
        } else {
            $destination = match ($u['role'] ?? 'customer') {
                'vendor' => 'vendor/dashboard.php',
                'admin' => 'admin/dashboard.php',
                default => 'customer/dashboard.php',
            };
        }
        header('Location: '.app_url($destination)); exit;
    }
    $formError = 'That email and password combination does not match our records. Check both fields and try again.';
}
include __DIR__.'/../includes/header.php';
?>
<section class="auth-card auth-card--login" aria-labelledby="login-heading">
  <div class="auth-tabs" role="tablist" aria-label="Account type">
    <a class="is-active" href="<?= e(app_url('customer/login.php')) ?>" aria-current="page">Customer</a>
    <a href="<?= e(app_url('vendor/login.php')) ?>">Vendor</a>
  </div>
  <header class="auth-head">
    <span class="auth-mark" aria-hidden="true">R</span>
    <p class="auth-brand">Redline Royale</p>
    <h1 id="login-heading">Welcome back</h1>
    <p class="auth-sub">Sign in to track orders, save your details and check out faster.</p>
  </header>
  <?php if($formError!==''):?><p class="notice notice-error" role="alert"><?=e($formError)?></p><?php endif;?>
  <form class="auth-form" method="post">
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <input type="hidden" name="next" value="<?=e($next)?>">
    <label for="email">Email address</label>
    <input id="email" type="email" name="email" placeholder="you@example.com" autocomplete="email" value="<?=e($formEmail)?>" required autofocus>
    <div class="auth-label-row"><label for="password">Password</label><a href="<?= e(app_url('customer/forgot-password.php')) ?>">Forgot password?</a></div>
    <div class="password-control"><input id="password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required><button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-pressed="false">Show</button></div>
    <button type="submit">Sign in</button>
  </form>
  <div class="auth-divider"><span>New to Redline Royale?</span></div>
  <a class="auth-secondary" href="<?= e(app_url('customer/register.php')) ?>">Create a customer account</a>
  <p class="auth-foot">Need help? <a href="<?= e(app_url('customer/contact.php')) ?>">Contact the store</a> &middot; Selling with us? <a href="<?= e(app_url('vendor/register.php')) ?>">Become a vendor</a></p>
</section>
<?php include __DIR__.'/../includes/footer.php'; ?>

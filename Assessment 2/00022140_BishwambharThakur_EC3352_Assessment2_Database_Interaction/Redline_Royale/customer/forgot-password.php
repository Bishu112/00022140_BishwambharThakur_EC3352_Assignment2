<?php
require_once __DIR__.'/../includes/bootstrap.php';
$pageTitle = 'Reset password | Redline Royale';
$pageClass = 'auth-page';
$resetLink = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Enter a valid email address.';
    } else {
        $st = $pdo->prepare("SELECT user_id FROM users WHERE email=? AND role='customer' AND status='active'");
        $st->execute([$email]);
        if ($st->fetchColumn()) {
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            $pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE email=? AND used_at IS NULL')->execute([$email]);
            $pdo->prepare('INSERT INTO password_resets (email, token_hash, expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 30 MINUTE))')
                ->execute([$email, $hash]);
            $resetLink = app_url('customer/reset-password.php?token=' . $token);
        }
        $message = 'If the account exists, a reset link has been generated. Use it within 30 minutes.';
    }
}
include __DIR__.'/../includes/header.php';
?>
<div class="page-kicker">PASSWORD RESET</div>
<h1 class="page-heading">Reset your password</h1>
<section class="auth-card">
  <?php if ($message !== ''): ?><p class="notice <?=e(notice_class($message))?>" role="status"><?=e($message)?></p><?php endif; ?>
  <?php if ($resetLink !== ''): ?>
    <p class="muted">Demo link (no email service is configured locally):</p>
    <p><a class="button" href="<?=e($resetLink)?>">Reset password</a></p>
    <p class="muted"><small><?=e($resetLink)?></small></p>
  <?php endif; ?>
  <form class="auth-form" method="post">
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <label for="email">Email address</label>
    <input id="email" type="email" name="email" placeholder="customer@redlineroyale.test" autocomplete="username" required>
    <button type="submit">Generate reset link</button>
  </form>
  <p class="auth-link"><a href="<?=e(app_url('customer/login.php'))?>">Back to sign in</a></p>
</section>
<?php include __DIR__.'/../includes/footer.php'; ?>
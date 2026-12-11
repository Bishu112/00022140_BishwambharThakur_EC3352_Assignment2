<?php
require_once __DIR__.'/../includes/bootstrap.php';
$pageTitle = 'Choose a new password | Redline Royale';
$pageClass = 'auth-page';
$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$tokenHash = $token !== '' ? hash('sha256', $token) : '';
$error = '';
$success = false;

$st = $pdo->prepare('SELECT reset_id, email FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at > NOW()');
$st->execute([$tokenHash]);
$reset = $st->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (!$reset) {
        $error = 'This reset link is invalid or has expired.';
    } else {
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if (strlen($password) < 8) {
            $error = 'Use a password with at least 8 characters.';
        } elseif ($password !== $confirm) {
            $error = 'The two passwords do not match.';
        } else {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE users SET password_hash=? WHERE email=? AND role=? AND status=?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $reset['email'], 'customer', 'active']);
            $pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE reset_id=?')->execute([$reset['reset_id']]);
            $pdo->commit();
            $success = true;
        }
    }
}

include __DIR__.'/../includes/header.php';
?>
<div class="page-kicker">PASSWORD RESET</div>
<h1 class="page-heading">Choose a new password</h1>
<section class="auth-card">
  <?php if ($success): ?>
    <p class="notice notice-success" role="status">Your password has been updated.</p>
    <p class="auth-link"><a href="<?=e(app_url('customer/login.php'))?>">Sign in</a></p>
  <?php elseif ($error !== ''): ?>
    <p class="notice notice-error" role="alert"><?=e($error)?></p>
  <?php elseif (!$reset): ?>
    <p class="notice notice-error" role="alert">This reset link is invalid or has expired.</p>
  <?php else: ?>
    <form class="auth-form" method="post">
      <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
      <input type="hidden" name="token" value="<?=e($token)?>">
      <label for="password">New password</label>
      <input id="password" type="password" name="password" minlength="8" required>
      <label for="confirm_password">Confirm new password</label>
      <input id="confirm_password" type="password" name="confirm_password" minlength="8" required>
      <button type="submit">Save new password</button>
    </form>
  <?php endif; ?>
</section>
<?php include __DIR__.'/../includes/footer.php'; ?>
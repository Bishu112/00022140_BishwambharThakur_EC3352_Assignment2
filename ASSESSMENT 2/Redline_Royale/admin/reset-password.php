<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['admin']);
$pageTitle='Reset an account password | Redline Royale';
$pageDescription='Administrator-only password reset for the Redline Royale EC3352 coursework store.';
$pageClass='auth-page';
$workspaceType='admin';
$workspaceActive='Settings';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $email=strtolower(trim($_POST['email']??''));
    $password=$_POST['new_password']??'';
    $confirm=$_POST['confirm_password']??'';
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<8||$password!==$confirm){
        $error='Enter the account email and matching new passwords of at least 8 characters.';
    }else{
        $st=$pdo->prepare("UPDATE users SET password_hash=? WHERE email=? AND role IN ('customer','vendor')");
        $st->execute([password_hash($password,PASSWORD_DEFAULT),$email]);
        if($st->rowCount()){
            flash('Password reset. The account can now sign in with the new password.');
            header('Location: '.app_url('admin/dashboard.php'));exit;
        }
        $error='No customer or vendor account was found for that email address.';
    }
}
include __DIR__.'/../includes/header.php';
?>
<div class="page-kicker">ADMIN CONTROL PANEL / SETTINGS</div>
<h1 class="page-heading">Reset an account password</h1>
<section class="auth-card recovery-card" aria-labelledby="recovery-heading">
  <p class="auth-brand">REDLINE ROYALE</p>
  <h2 id="recovery-heading">Administrator password reset</h2>
  <p class="muted">This coursework demo does not send email. Only a signed-in administrator can reset a customer or vendor password.</p>
  <?php if($error!==''):?><p class="notice" role="alert"><?=e($error)?></p><?php endif;?>
  <form class="auth-form recovery-form" method="post">
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <label for="account-email">Account email to reset</label><input id="account-email" type="email" name="email" autocomplete="email" required>
    <label for="new-password">New password</label><div class="password-control"><input id="new-password" type="password" name="new_password" minlength="8" autocomplete="new-password" required><button class="password-toggle" type="button" data-password-toggle aria-controls="new-password" aria-pressed="false">Show</button></div>
    <label for="confirm-password">Confirm new password</label><div class="password-control"><input id="confirm-password" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required><button class="password-toggle" type="button" data-password-toggle aria-controls="confirm-password" aria-pressed="false">Show</button></div>
    <button type="submit">Reset password</button>
    <p class="auth-link"><a href="<?= e(app_url('admin/settings.php')) ?>">Back to admin settings</a></p>
  </form>
</section>
<?php include __DIR__.'/../includes/footer.php';?>

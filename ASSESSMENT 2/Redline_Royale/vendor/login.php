<?php
require_once __DIR__.'/../includes/bootstrap.php';$pageTitle='Vendor sign in | Redline Royale';$pageClass='auth-page';
if($_SERVER['REQUEST_METHOD']==='POST'){check_csrf();$st=$pdo->prepare("SELECT u.user_id,u.full_name,u.email,u.password_hash,u.role FROM users u JOIN vendor_profiles v ON v.user_id=u.user_id WHERE u.email=? AND u.role='vendor' AND u.status='active' AND v.status='active'");$st->execute([strtolower(trim($_POST['email']??''))]);$vendor=$st->fetch();if($vendor&&password_verify($_POST['password']??'',$vendor['password_hash'])){session_regenerate_id(true);unset($vendor['password_hash']);$_SESSION['user']=$vendor;flash('Signed in to your vendor account.');header('Location: '.app_url('vendor/dashboard.php'));exit;}flash('Vendor email or password was incorrect.');header('Location: '.app_url('vendor/login.php'));exit;}
include __DIR__.'/../includes/header.php';?><section class="auth-card auth-card--login" aria-labelledby="login-heading">
  <div class="auth-tabs" role="tablist" aria-label="Account type">
    <a href="<?= e(app_url('customer/login.php')) ?>">Customer</a>
    <a class="is-active" href="<?= e(app_url('vendor/login.php')) ?>" aria-current="page">Vendor</a>
  </div>
  <header class="auth-head">
    <span class="auth-mark" aria-hidden="true">R</span>
    <p class="auth-brand">Redline Royale Partner</p>
    <h1 id="login-heading">Vendor sign in</h1>
    <p class="auth-sub">Manage your products, orders and sales from your vendor dashboard.</p>
  </header>
  <form class="auth-form" method="post">
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <label for="email">Email address</label>
    <input id="email" type="email" name="email" placeholder="you@yourbusiness.com" autocomplete="username" required autofocus>
    <div class="auth-label-row"><label for="password">Password</label><a href="<?= e(app_url('customer/forgot-password.php')) ?>">Forgot password?</a></div>
    <div class="password-control"><input id="password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required><button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-pressed="false">Show</button></div>
    <button type="submit">Sign in to vendor account</button>
  </form>
  <div class="auth-divider"><span>New seller?</span></div>
  <a class="auth-secondary" href="<?= e(app_url('vendor/register.php')) ?>">Register your business</a>
  <p class="auth-foot">Vendor accounts are activated after approval. <a href="<?= e(app_url('customer/contact.php')) ?>">Contact the store</a></p>
</section>
<?php include __DIR__.'/../includes/footer.php';?>

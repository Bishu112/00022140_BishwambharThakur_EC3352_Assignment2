<?php
require_once __DIR__.'/../includes/bootstrap.php';
$pageTitle = 'Contact us | Redline Royale';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || mb_strlen($message) < 10) {
        flash('Complete every field with a valid email and a message of at least 10 characters.');
    } else {
        $pdo->prepare('INSERT INTO contact_messages(full_name,email,subject,message) VALUES(?,?,?,?)')
            ->execute([mb_substr($name, 0, 120), mb_substr($email, 0, 190), mb_substr($subject, 0, 180), mb_substr($message, 0, 2000)]);
        flash('Your message has been saved. The store will reply using the email you provided.');
    }
    header('Location: '.app_url('customer/contact.php')); exit;
}
include __DIR__.'/../includes/header.php';
?>
<div class="page-kicker">CONTACT</div>
<h1 class="page-heading">Contact us</h1>
<p class="muted">Questions about a piece, an order or becoming a vendor?</p>
<div class="grid">
  <section class="panel">
    <h2>Get in touch</h2>
    <p><strong>Email</strong> — hello@redlineroyale.test</p>
    <p><strong>Phone</strong> — 01-4000000</p>
    <p><strong>Studio</strong> — Thamel, Kathmandu, Nepal</p>
    <p><strong>Hours</strong> — Sun–Fri, 10:00–18:00</p>
    <p><a class="button" href="mailto:hello@redlineroyale.test">Email the store</a> <a class="button button-secondary" href="<?= e(app_url('customer/order-tracking.php')) ?>">Track an order</a></p>
    <form method="post" class="contact-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <label for="c-name">Your name</label><input id="c-name" name="full_name" required>
      <label for="c-email">Email address</label><input id="c-email" type="email" name="email" required>
      <label for="c-subject">Subject</label><input id="c-subject" name="subject" required>
      <label for="c-message">Message</label><textarea id="c-message" name="message" rows="4" minlength="10" required></textarea>
      <p><button type="submit">Send message</button></p>
    </form>
  </section>
  <section class="panel">
    <h2>Selling with us?</h2>
    <p class="muted">Independent labels can open a vendor studio, manage their catalogue and receive orders through the same platform.</p>
    <p><a class="button" href="<?= e(app_url('vendor/register.php')) ?>">Register as a vendor</a></p>
    <p class="muted">Platform owners can access the <a href="<?= e(app_url('admin/dashboard.php')) ?>">administration console</a>.</p>
  </section>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>

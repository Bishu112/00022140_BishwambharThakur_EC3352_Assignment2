<?php
require_once __DIR__.'/includes/bootstrap.php';
$pageTitle='Delivery & returns';
$pageClass='information-page';
include __DIR__.'/includes/header.php';
?>
<div class="page-kicker">ORDER INFORMATION</div>
<h1 class="page-heading">Delivery &amp; returns</h1>
<section class="panel information-panel">
  <h2>Delivery or collection</h2>
  <p>Choose delivery or collection during checkout. Delivery is Rs. 150; collection has no delivery fee. Payment is cash on delivery or cash at collection.</p>
  <h2>Need help with an order?</h2>
  <p>Contact the store with your order number for assistance with delivery, collection or a return enquiry.</p>
  <a class="button" href="<?=e(app_url('customer/contact.php'))?>">Contact the store</a>
</section>
<?php include __DIR__.'/includes/footer.php'; ?>

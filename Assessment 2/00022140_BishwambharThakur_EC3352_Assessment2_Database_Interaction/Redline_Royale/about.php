<?php
require_once __DIR__.'/includes/bootstrap.php';
$pageTitle='About Redline Royale';
$pageClass='information-page';
include __DIR__.'/includes/header.php';
?>
<div class="page-kicker">OUR APPROACH</div>
<h1 class="page-heading">About Redline Royale</h1>
<section class="panel information-panel">
  <h2>Considered pieces, made to last.</h2>
  <p>Redline Royale brings together everyday clothing, shoes and accessories from independent labels, with a focus on thoughtful design and heritage inspired style.</p>
  <a class="button" href="<?=e(app_url('shop.php'))?>">Explore the collection</a>
</section>
<?php include __DIR__.'/includes/footer.php'; ?>

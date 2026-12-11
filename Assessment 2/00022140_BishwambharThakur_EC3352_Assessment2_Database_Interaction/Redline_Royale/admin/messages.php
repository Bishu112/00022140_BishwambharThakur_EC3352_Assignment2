<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['admin']);

$messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 100')->fetchAll();
$pageClass = 'admin-premium-page';
$pageTitle = 'Contact messages | Admin';
include __DIR__.'/../includes/header.php';
?>
<section class="admin-premium-hero admin-premium-hero--compact">
  <div><p class="admin-premium-kicker">Redline Royale · Administration</p><h1>Contact messages</h1><p>Messages saved from the storefront contact form.</p></div>
  <a class="admin-premium-back" href="<?= e(app_url('admin/dashboard.php')) ?>">← Back to dashboard</a>
</section>
<section class="admin-premium-collection">
  <?php if (!$messages): ?><p class="notice" role="status">No contact messages have been received yet.</p><?php else: ?>
  <div class="table-scroll" role="region" aria-label="Contact messages" tabindex="0">
    <table><thead><tr><th>From</th><th>Subject</th><th>Message</th><th>Date</th></tr></thead><tbody>
      <?php foreach ($messages as $m): ?><tr>
        <td><strong><?=e($m['full_name'])?></strong><br><small><?=e($m['email'])?></small></td>
        <td><?=e($m['subject'])?></td>
        <td><?=nl2br(e($m['message']))?></td>
        <td><?=e(date('d M Y, g:i A', strtotime($m['created_at'])))?></td>
      </tr><?php endforeach; ?>
    </tbody></table>
  </div>
  <?php endif; ?>
</section>
<?php include __DIR__.'/../includes/footer.php'; ?>

<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $statusQuery = (isset($_GET['status']) && is_string($_GET['status'])) ? '?status='.rawurlencode($_GET['status']) : '';
    $returnTo = (($_POST['return'] ?? '') === 'dashboard') ? app_url('admin/dashboard.php') : app_url('admin/orders.php').$statusQuery;
    $allowed = ['placed', 'vendor accepted', 'ready for delivery', 'shipped', 'delivered', 'discarded'];
    $status = $_POST['status'] ?? '';
    $orderId = (int) ($_POST['order_id'] ?? 0);
    if (!in_array($status, $allowed, true) || $orderId < 1) {
        flash('Choose a valid order status.');
    } else {
        try {
            $pdo->beginTransaction();
            $currentStmt = $pdo->prepare('SELECT status FROM orders WHERE order_id=?');
            $currentStmt->execute([$orderId]);
            $currentStatus = (string)$currentStmt->fetchColumn();
            if ($currentStatus === 'discarded' && $status !== 'discarded') {
                $pdo->rollBack();
                flash('A cancelled order cannot be reopened; place a new order instead.');
                header('Location: '.$returnTo); exit;
            }
            $st = $pdo->prepare('UPDATE orders SET status=? WHERE order_id=?');
            $st->execute([$status, $orderId]);
            if ($st->rowCount() === 0) {
                $pdo->rollBack();
                flash('No change made.');
            } else {
                if ($status === 'discarded' && $currentStatus !== 'discarded') {
                    $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id=?');
                    $itemsStmt->execute([$orderId]);
                    foreach ($itemsStmt->fetchAll() as $item) {
                        if (!empty($item['product_id'])) {
                            $pdo->prepare('UPDATE products SET stock = stock + ? WHERE product_id = ?')->execute([(int)$item['quantity'], (int)$item['product_id']]);
                        }
                    }
                }
                $pdo->prepare('INSERT INTO order_status_history(order_id,changed_by,status,note) VALUES(?,?,?,?)')
                    ->execute([$orderId, signed_in()['user_id'], $status, 'Updated by admin']);
                $pdo->prepare("UPDATE transactions SET payment_status=IF(?='delivered','paid',IF(?='discarded','void',payment_status)) WHERE order_id=?")
                    ->execute([$status, $status, $orderId]);
                $pdo->commit();
                flash(format_order_number($orderId).' updated to “'.$status.'”.');
            }
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Admin order update failed: '.$error->getMessage());
            flash('Order status could not be updated. Please try again.');
        }
    }
    header('Location: '.$returnTo);
    exit;
}
$statuses = ['placed', 'vendor accepted', 'ready for delivery', 'shipped', 'delivered', 'discarded'];
$filter = (string) ($_GET['status'] ?? '');
if (!in_array($filter, $statuses, true)) $filter = '';
$where = $filter === '' ? '' : 'WHERE o.status=?';
$params = $filter === '' ? [] : [$filter];
$st = $pdo->prepare("SELECT o.order_id,o.status,o.fulfillment,o.total,o.created_at,o.recipient_name,u.full_name customer,
                    (SELECT COUNT(*) FROM order_items i WHERE i.order_id=o.order_id) item_count
                    FROM orders o JOIN users u ON u.user_id=o.customer_id $where
                    ORDER BY o.created_at DESC");
$st->execute($params);
$orders = $st->fetchAll();
$transactions = $pdo->query('SELECT t.transaction_id,t.amount,t.payment_method,t.payment_status,t.created_at,o.order_id,u.full_name FROM transactions t JOIN orders o ON o.order_id=t.order_id JOIN users u ON u.user_id=o.customer_id ORDER BY t.created_at DESC LIMIT 50')->fetchAll();

$pageTitle = 'Order management | Admin';
include __DIR__.'/../includes/header.php';
?>
<div class="page-kicker">ADMIN · ORDER MANAGEMENT</div>
<h1 class="page-heading">All platform orders</h1>
<p><a href="<?= e(app_url('admin/dashboard.php')) ?>">← Back to admin dashboard</a></p>
<div class="grid">
  <section class="panel">
    <h2>Filter by status</h2>
    <p><a class="button<?= $filter==='' ? '' : ' button-secondary' ?>" href="<?= e(app_url('admin/orders.php')) ?>">All</a>
    <?php foreach ($statuses as $s): ?>
      <a class="button<?= $filter===$s ? '' : ' button-secondary' ?>" href="<?= e(app_url('admin/orders.php?status=')) ?><?= e(rawurlencode($s)) ?>"><?= e(ucfirst($s)) ?></a>
    <?php endforeach; ?></p>
  </section>
</div>
<section class="panel">
  <h2>Orders</h2>
  <?php if (!$orders): ?><p class="muted">No orders match this filter.</p><?php else: ?>
  <div class="table-scroll" role="region" aria-label="Platform orders" tabindex="0">
    <table><thead><tr><th>Order / customer</th><th>Date</th><th>Items</th><th>Fulfilment</th><th>Total</th><th>Status</th><th>Update</th></tr></thead><tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><?=e(format_order_number($o['order_id']))?> &middot; <?= e($o['customer']) ?><br><small><?= e($o['recipient_name']) ?></small></td>
          <td><?= e(date('d M Y', strtotime($o['created_at']))) ?></td>
          <td><?= (int)$o['item_count'] ?></td>
          <td><?= e(ucfirst($o['fulfillment'])) ?></td>
          <td>Rs. <?= number_format((float)$o['total'], 2) ?></td>
          <td><?= e(ucfirst($o['status'])) ?></td>
          <td><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>"><select name="status" aria-label="Status for order #<?= (int)$o['order_id'] ?>"><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>" <?= $o['status']===$s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option><?php endforeach; ?></select><button>Save</button></form></td>
        </tr>
      <?php endforeach; ?>
    </tbody></table>
  </div>
  <?php endif; ?>
</section>
<section class="panel">
  <h2>Transaction records</h2>
  <div class="table-scroll" role="region" aria-label="Transaction records" tabindex="0">
    <table><thead><tr><th>Transaction</th><th>Order</th><th>Customer</th><th>Method</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody>
      <?php if (!$transactions): ?><tr><td colspan="7" class="muted">No transactions recorded yet.</td></tr><?php endif; ?>
      <?php foreach ($transactions as $tx): ?><tr><td>#<?=(int)$tx['transaction_id']?></td><td>#<?=(int)$tx['order_id']?></td><td><?=e($tx['full_name'])?></td><td><?=e(str_replace('_',' ',$tx['payment_method']))?></td><td>Rs. <?=number_format((float)$tx['amount'],2)?></td><td><?=e(ucfirst($tx['payment_status']))?></td><td><?=e(date('d M Y',strtotime($tx['created_at'])))?></td></tr><?php endforeach; ?>
    </tbody></table>
  </div>
</section>
<?php include __DIR__.'/../includes/footer.php'; ?>

<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['admin']);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $id = (int)($_POST['category_id'] ?? 0);

    if (($_POST['action'] ?? 'save') === 'save') {
        if ($name === '') {
            $error = 'Enter a category name.';
        } else {
            $st = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE name=? AND category_id<>?');
            $st->execute([$name, $id]);
            if ((int)$st->fetchColumn() > 0) {
                $error = 'A category with that name already exists.';
            } elseif ($id > 0) {
                $pdo->prepare('UPDATE categories SET name=? WHERE category_id=?')->execute([$name, $id]);
                flash('Category updated.');
                header('Location: '.app_url('admin/categories.php'));
                exit;
            } else {
                $pdo->prepare('INSERT INTO categories(name) VALUES(?)')->execute([$name]);
                flash('Category added.');
                header('Location: '.app_url('admin/categories.php'));
                exit;
            }
        }
    }
}

$editId = (int)($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT category_id,name FROM categories WHERE category_id=?');
    $st->execute([$editId]);
    $editing = $st->fetch() ?: null;
}

$categories = $pdo->query("SELECT c.category_id,c.name,(SELECT COUNT(*) FROM products p WHERE p.category_id=c.category_id) products FROM categories c ORDER BY c.name")->fetchAll();

$pageClass = 'admin-premium-page';
$pageTitle = 'Admin categories';
include __DIR__.'/../includes/header.php';
?>
<section class="admin-premium-hero">
  <div>
    <p class="admin-premium-kicker">Redline Royale · Administration</p>
    <h1>Product categories</h1>
    <p>Manage the collections used by the storefront catalogue.</p>
  </div>
  <div class="admin-premium-monogram" aria-hidden="true"><span>RR</span><small>Atelier</small></div>
</section>

<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?=e($error)?></div><?php endif; ?>

<div class="workspace-panels">
  <article class="workspace-panel">
    <h2><?=$editing?'Edit category':'Add category'?></h2>
    <form method="post" action="<?= e(app_url('admin/categories.php')) ?>">
      <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
      <input type="hidden" name="category_id" value="<?=$editing?(int)$editing['category_id']:0?>">
      <div class="fields">
        <div><label for="category-name">Category name</label><input id="category-name" name="name" required value="<?=e($editing['name'] ?? '')?>"></div>
      </div>
      <p><button type="submit"><?=$editing?'Save changes':'Add category'?></button>
      <?php if ($editing): ?><a class="button button-secondary" href="<?= e(app_url('admin/categories.php')) ?>">Cancel</a><?php endif; ?></p>
    </form>
  </article>
  <article class="workspace-panel">
    <h2>Existing categories</h2>
    <?php if (!$categories): ?><p class="muted">No categories yet.</p><?php else: ?>
    <div class="table-scroll" role="region" aria-label="Categories" tabindex="0">
      <table><thead><tr><th>Name</th><th>Products</th><th>Actions</th></tr></thead><tbody>
      <?php foreach ($categories as $c): ?>
        <tr>
          <td><?=e($c['name'])?></td>
          <td><?=(int)$c['products']?></td>
          <td class="order-actions">
            <a href="<?= e(app_url('admin/categories.php?edit=')) ?><?=(int)$c['category_id']?>">Edit</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody></table>
    </div>
    <?php endif; ?>
  </article>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>

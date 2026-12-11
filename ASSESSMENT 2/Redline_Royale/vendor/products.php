<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['vendor']);
$vendorId = (int)signed_in()['user_id'];
$uploadDirectory = __DIR__.'/../assets/images/uploads';

function remove_uploaded_product_image($imagePath, $uploadDirectory) {
    if (!is_string($imagePath) || !str_starts_with($imagePath, 'uploads/products/')) return;
    $fileName = basename($imagePath);
    $fullPath = $uploadDirectory.DIRECTORY_SEPARATOR.$fileName;
    if (is_file($fullPath)) @unlink($fullPath);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    /* Optional gallery management: add/remove extra product images. */
    if ($action === 'images') {
        $id = (int)($_POST['product_id'] ?? 0);
        $own = $pdo->prepare('SELECT product_id FROM products WHERE product_id=? AND vendor_id=?');
        $own->execute([$id, $vendorId]);
        if (!$own->fetchColumn()) { flash('Product not found.'); header('Location: '.app_url('vendor/products.php')); exit; }
        $back = app_url('vendor/product-edit.php?id='.$id);
        $added = 0;
        if (!empty($_FILES['product_images']) && is_array($_FILES['product_images']['name'])) {
            $count = min(5, count($_FILES['product_images']['name']));
            $extensions = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
            for ($i = 0; $i < $count; $i++) {
                if (($_FILES['product_images']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                $error = $_FILES['product_images']['error'][$i];
                $size = (int)($_FILES['product_images']['size'][$i] ?? 0);
                $tmp = (string)($_FILES['product_images']['tmp_name'][$i] ?? '');
                $info = $error === UPLOAD_ERR_OK ? @getimagesize($tmp) : false;
                $mime = $info['mime'] ?? '';
                if ($error !== UPLOAD_ERR_OK || $size > 5*1024*1024 || !isset($extensions[$mime])) continue;
                if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) break;
                $fileName = bin2hex(random_bytes(16)).'.'.$extensions[$mime];
                if (!move_uploaded_file($tmp, $uploadDirectory.DIRECTORY_SEPARATOR.$fileName)) continue;
                $pdo->prepare('INSERT INTO product_images(product_id,image_path,is_primary,sort_order) VALUES(?,?,0,?)')->execute([$id, 'uploads/products/'.$fileName, $i]);
                $added++;
            }
        }
        flash('Gallery updated'.($added ? ' · '.$added.' image(s) added' : '').'.');
        header('Location: '.$back); exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['product_id'] ?? 0);
        $own = $pdo->prepare('SELECT product_id, image_url FROM products WHERE product_id=? AND vendor_id=?');
        $own->execute([$id, $vendorId]);
        $product = $own->fetch();
        if (!$product) {
            flash('Product not found.');
        } else {
            $gallery = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id=?');
            $gallery->execute([$id]);
            foreach ($gallery->fetchAll() as $image) {
                remove_uploaded_product_image($image['image_path'], $uploadDirectory);
            }
            remove_uploaded_product_image($product['image_url'], $uploadDirectory);
            $pdo->prepare('DELETE FROM products WHERE product_id=? AND vendor_id=?')->execute([$id, $vendorId]);
            flash('Product deleted. Historical order records were kept.');
        }
        header('Location: '.app_url('vendor/products.php')); exit;
    }

    if ($action === 'save') {
        $id = (int)($_POST['product_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $category = (int)($_POST['category_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $sizes = implode(',', array_slice(array_filter(array_map('trim', explode(',', trim($_POST['sizes'] ?? 'S,M,L,XL')))), 0, 12));
        $colours = implode(',', array_slice(array_filter(array_map('trim', explode(',', trim($_POST['colours'] ?? 'Natural,Olive,Black')))), 0, 12));
        $description = trim($_POST['description'] ?? '');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($title === '' || $category < 1 || $price < 0 || $stock < 0 || $description === '' || $sizes === '' || $colours === '') {
            flash('Complete the product fields with valid values.');
            header('Location: '.app_url('vendor/products.php')); exit;
        }

        $newImagePath = null;
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = $_FILES['product_image'];
            if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 5 * 1024 * 1024) {
                flash('Choose an image smaller than 5 MB and try again.');
                header('Location: '.app_url('vendor/products.php')); exit;
            }

            $imageInfo = @getimagesize($upload['tmp_name']);
            $mime = $imageInfo['mime'] ?? '';
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
            if (!isset($extensions[$mime])) {
                flash('Use a JPG, PNG, WEBP, or GIF product image.');
                header('Location: '.app_url('vendor/products.php')); exit;
            }

            if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                flash('The product image folder could not be created.');
                header('Location: '.app_url('vendor/products.php')); exit;
            }
            $fileName = bin2hex(random_bytes(16)).'.'.$extensions[$mime];
            if (!move_uploaded_file($upload['tmp_name'], $uploadDirectory.DIRECTORY_SEPARATOR.$fileName)) {
                flash('The image could not be saved. Check the uploads folder permissions.');
                header('Location: '.app_url('vendor/products.php')); exit;
            }
            $newImagePath = 'uploads/products/'.$fileName;
        }

        try {
            if ($id) {
                $find = $pdo->prepare('SELECT image_url FROM products WHERE product_id=? AND vendor_id=?');
                $find->execute([$id, $vendorId]);
                $existing = $find->fetch();
                if (!$existing) {
                    if ($newImagePath) remove_uploaded_product_image($newImagePath, $uploadDirectory);
                    flash('Product not found.');
                    header('Location: '.app_url('vendor/products.php')); exit;
                }
                if ($newImagePath) {
                    $save = $pdo->prepare('UPDATE products SET category_id=?,title=?,description=?,price=?,stock=?,sizes=?,colours=?,status=?,image_url=? WHERE product_id=? AND vendor_id=?');
                    $save->execute([$category, $title, $description, $price, $stock, $sizes, $colours, $status, $newImagePath, $id, $vendorId]);
                    remove_uploaded_product_image($existing['image_url'], $uploadDirectory);
                } else {
                    $save = $pdo->prepare('UPDATE products SET category_id=?,title=?,description=?,price=?,stock=?,sizes=?,colours=?,status=? WHERE product_id=? AND vendor_id=?');
                    $save->execute([$category, $title, $description, $price, $stock, $sizes, $colours, $status, $id, $vendorId]);
                }
                flash('Product updated.');
            } else {
                $save = $pdo->prepare('INSERT INTO products(vendor_id,category_id,title,description,price,stock,sizes,colours,status,image_url) VALUES(?,?,?,?,?,?,?,?,?,?)');
                $save->execute([$vendorId, $category, $title, $description, $price, $stock, $sizes, $colours, $status, $newImagePath]);
                flash('Product added.');
            }
        } catch (Throwable $error) {
            if ($newImagePath) remove_uploaded_product_image($newImagePath, $uploadDirectory);
            flash('The product could not be saved. Please check the fields and try again.');
        }
        header('Location: '.app_url('vendor/products.php')); exit;
    }

}

$categories = $pdo->query('SELECT category_id,name FROM categories ORDER BY name')->fetchAll();
$st = $pdo->prepare('SELECT p.*,c.name category FROM products p JOIN categories c ON c.category_id=p.category_id WHERE p.vendor_id=? ORDER BY p.created_at DESC');
$st->execute([$vendorId]);
$products = $st->fetchAll();
$totalProducts = count($products);
$activeProducts = count(array_filter($products, static fn($p) => $p['status'] === 'active'));
$inactiveProducts = $totalProducts - $activeProducts;
$lowStockProducts = count(array_filter($products, static fn($p) => (int)$p['stock'] <= 5));
$statusFilter = $_GET['status'] ?? 'all';
$filteredProducts = array_values(array_filter($products, static function($p) use ($statusFilter) {
    return match ($statusFilter) {
        'active' => $p['status'] === 'active',
        'inactive' => $p['status'] === 'inactive',
        'low-stock' => (int)$p['stock'] <= 5,
        default => true,
    };
}));
$name = (string)signed_in()['full_name'];
$pageTitle = 'Vendor product management';$workspaceType='vendor';$workspaceActive='My Products';
include __DIR__.'/../includes/header.php';
?>
<div class="portal">
  <header class="portal-head">
    <div>
      <p class="portal-kicker">Vendor portal / My Products</p>
      <h1>Manage your catalogue</h1>
      <p class="portal-sub">Add new items, update prices and stock, and keep your Redline Royale storefront current.</p>
    </div>
    <div class="portal-head-actions">
      <span class="portal-pill"><?=$totalProducts?> products</span>
      <div class="portal-user"><span class="portal-avatar"><?=e(strtoupper(substr($name,0,1)))?></span><span><strong><?=e($name)?></strong><small>Vendor</small></span></div>
    </div>
  </header>

  <section class="portal-stats" aria-label="Catalogue summary">
    <article class="portal-stat portal-stat--feature"><div class="portal-stat-top"><span>Total products</span><span class="portal-pill portal-pill--light">Catalogue</span></div><strong><?=$totalProducts?></strong><small>Items in your store</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Active</span><span class="portal-pill portal-pill--ok">Live</span></div><strong><?=$activeProducts?></strong><small>Visible to customers</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Inactive</span></div><strong><?=$inactiveProducts?></strong><small>Hidden from the store</small></article>
    <article class="portal-stat"><div class="portal-stat-top"><span>Low stock</span><span class="portal-pill portal-pill--warn">Restock</span></div><strong><?=$lowStockProducts?></strong><small>5 items or fewer</small></article>
  </section>

  <?php if ($message = flash()): ?><div class="notice" role="status"><?=e($message)?></div><?php endif; ?>

  <details class="portal-panel portal-add" id="add-product" <?=isset($_GET['add'])?'open':''?>>
    <summary class="button">+ Add product</summary>
    <form class="portal-form" method="post" enctype="multipart/form-data">
      <h2>Add a product</h2>
      <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
      <input type="hidden" name="action" value="save">
      <div class="fields">
        <div><label for="new-title">Product title</label><input id="new-title" name="title" required></div>
        <div><label for="new-category">Category</label><select id="new-category" name="category_id" required><?php foreach($categories as $c):?><option value="<?=$c['category_id']?>"><?=e($c['name'])?></option><?php endforeach;?></select></div>
        <div><label for="new-price">Price (Rs.)</label><input id="new-price" type="number" min="0" step="0.01" name="price" required></div>
        <div><label for="new-stock">Stock</label><input id="new-stock" type="number" min="0" name="stock" required></div>
        <div><label for="new-sizes">Sizes (comma-separated)</label><input id="new-sizes" name="sizes" value="S,M,L,XL" required></div>
        <div><label for="new-colours">Colours (comma-separated)</label><input id="new-colours" name="colours" value="Natural,Olive,Black" required></div>
      </div>
      <label for="new-description">Description</label><textarea id="new-description" name="description" required></textarea>
      <div class="fields">
        <div><label for="new-product-image">Product image</label><input id="new-product-image" type="file" name="product_image" data-image-preview="new-product-preview" accept="image/jpeg,image/png,image/webp,image/gif"><img id="new-product-preview" class="image-preview" alt="Selected product image preview" hidden><small>Optional &middot; JPG, PNG, WEBP or GIF &middot; up to 5 MB</small></div>
        <div><label for="new-status">Status</label><select id="new-status" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
      </div>
      <p><button>Add product</button></p>
    </form>
  </details>

  <section class="portal-panel">
    <header class="portal-panel-head"><div><p class="portal-kicker">Catalogue</p><h2>Product list</h2></div><span class="portal-pill"><?=count($filteredProducts)?> shown</span></header>
    <div class="portal-toolbar">
      <label class="workspace-search-label" for="product-search">Search by title or SKU</label>
      <input id="product-search" class="workspace-search portal-search" type="search" placeholder="Search by title or SKU" data-product-search>
      <nav class="portal-tabs" aria-label="Filter products">
        <?php foreach(['all'=>'All','active'=>'Active','inactive'=>'Inactive','low-stock'=>'Low stock'] as $key=>$label): ?><a class="<?= $statusFilter===$key?'is-selected':'' ?>" href="?status=<?=$key?>#product-list"><?=$label?></a><?php endforeach; ?>
      </nav>
    </div>
    <?php if($filteredProducts): ?>
    <div class="portal-table-wrap"><table class="portal-table"><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead><tbody>
      <?php foreach($filteredProducts as $p): ?>
      <tr data-product-row>
        <td><div class="portal-product-cell"><span class="portal-thumb"><img src="<?=e(asset_url(product_image_url($p)))?>" alt="<?=e($p['title'])?>" loading="lazy"></span><span><strong><?=e($p['title'])?></strong><small>SKU RR-<?=str_pad((string)$p['product_id'],4,'0',STR_PAD_LEFT)?></small></span></div></td>
        <td><?=e($p['category'])?></td>
        <td>Rs. <?=number_format((float)$p['price'],2)?></td>
        <td><span class="<?=(int)$p['stock'] <= 5?'portal-stock-low':''?>"><?=(int)$p['stock']?></span></td>
        <td><span class="portal-status portal-status--<?=$p['status']==='active'?'delivered':'discarded'?>"><?=e(ucfirst($p['status']))?></span></td>
        <td><div class="portal-action-links"><a href="<?= e(app_url('vendor/product-view.php?id=')) ?><?=(int)$p['product_id']?>">View</a><a href="<?= e(app_url('vendor/product-edit.php?id=')) ?><?=(int)$p['product_id']?>">Edit</a><form method="post" class="portal-inline-form" onsubmit="return confirm('Delete this product? Historical orders will be kept.');"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="product_id" value="<?=(int)$p['product_id']?>"><button type="submit" class="text-button">Delete</button></form></div></td>
      </tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?><p class="muted">No products match this filter. <a href="?status=all">Show all products</a></p><?php endif; ?>
  </section>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>

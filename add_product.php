<?php
require_once __DIR__ . '/includes/auth.php';
requireAdmin();
require_once __DIR__ . '/config/db.php';

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$pageTitle = $editId ? 'Edit Product' : 'Add Product';
$csrf = generateCsrf();

$suppliers = $pdo->query('SELECT supplier_id, company_name FROM suppliers ORDER BY company_name')->fetchAll();

$product = ['name'=>'','category'=>'','quantity'=>0,'unit_price'=>0,'reorder_level'=>10,'supplier_id'=>''];
if ($editId) {
    $row = $pdo->prepare('SELECT * FROM products WHERE product_id=?');
    $row->execute([$editId]);
    $product = $row->fetch() ?: $product;
}

$errors = [];
$success = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) die('CSRF validation failed.');

    $name    = trim($_POST['name']    ?? '');
    $cat     = trim($_POST['category']?? '');
    $qty     = (int)($_POST['quantity']     ?? 0);
    $price   = (float)($_POST['unit_price'] ?? 0);
    $reorder = (int)($_POST['reorder_level']?? 0);
    $supId   = (int)($_POST['supplier_id']  ?? 0) ?: null;

    if ($name === '')  $errors[] = 'Product name is required.';
    if ($cat  === '')  $errors[] = 'Category is required.';
    if ($qty  < 0)     $errors[] = 'Quantity cannot be negative.';
    if ($price <= 0)   $errors[] = 'Unit price must be greater than zero.';
    if ($reorder < 0)  $errors[] = 'Reorder level cannot be negative.';

    if (empty($errors)) {
        if ($editId) {
            $pdo->prepare('UPDATE products SET name=?,category=?,quantity=?,unit_price=?,reorder_level=?,supplier_id=? WHERE product_id=?')
                ->execute([$name,$cat,$qty,$price,$reorder,$supId,$editId]);
            $success = 'Product updated successfully.';
            $product = compact('name','category','qty','price','reorder','supId');
        } else {
            $pdo->prepare('INSERT INTO products (name,category,quantity,unit_price,reorder_level,supplier_id) VALUES(?,?,?,?,?,?)')
                ->execute([$name,$cat,$qty,$price,$reorder,$supId]);
            header('Location: /stocksmart/products.php');
            exit;
        }
    }
    $product = ['name'=>$name,'category'=>$cat,'quantity'=>$qty,'unit_price'=>$price,'reorder_level'=>$reorder,'supplier_id'=>$supId];
}

include __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <h2><?= $pageTitle ?></h2>
    <a href="/stocksmart/products.php" class="btn btn-outline">← Back to Products</a>
</div>

<div class="card form-card">
<?php if ($errors): ?>
    <div class="alert alert-danger"><ul><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<form method="POST" id="productForm" novalidate>
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
    <div class="form-row">
        <div class="form-group">
            <label for="name">Product Name <span class="req">*</span></label>
            <input type="text" id="name" name="name" required
                   value="<?= htmlspecialchars($product['name']) ?>">
            <span class="field-error" id="name-error"></span>
        </div>
        <div class="form-group">
            <label for="category">Category <span class="req">*</span></label>
            <input type="text" id="category" name="category" required
                   list="cat-list" value="<?= htmlspecialchars($product['category']) ?>">
            <datalist id="cat-list">
                <option value="Electronics"><option value="Stationery">
                <option value="Office"><option value="Networking"><option value="Other">
            </datalist>
            <span class="field-error" id="category-error"></span>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label for="quantity">Quantity <span class="req">*</span></label>
            <input type="number" id="quantity" name="quantity" min="0" required
                   value="<?= (int)$product['quantity'] ?>">
        </div>
        <div class="form-group">
            <label for="unit_price">Unit Price ($) <span class="req">*</span></label>
            <input type="number" id="unit_price" name="unit_price" min="0.01" step="0.01" required
                   value="<?= number_format((float)$product['unit_price'],2,'.','') ?>">
        </div>
        <div class="form-group">
            <label for="reorder_level">Reorder Level <span class="req">*</span></label>
            <input type="number" id="reorder_level" name="reorder_level" min="0" required
                   value="<?= (int)$product['reorder_level'] ?>">
        </div>
    </div>
    <div class="form-group">
        <label for="supplier_id">Supplier</label>
        <select id="supplier_id" name="supplier_id">
            <option value="">— No Supplier —</option>
            <?php foreach ($suppliers as $s): ?>
            <option value="<?= $s['supplier_id'] ?>"
                <?= (string)($product['supplier_id'] ?? '')===(string)$s['supplier_id']?'selected':'' ?>>
                <?= htmlspecialchars($s['company_name']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">
            <?= $editId ? 'Update Product' : 'Save Product' ?>
        </button>
        <a href="/stocksmart/products.php" class="btn btn-outline">Cancel</a>
    </div>
</form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

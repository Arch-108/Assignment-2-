<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
require_once __DIR__ . '/config/db.php';
$pageTitle = 'Products';
$csrf = generateCsrf();

// Delete action (admin only)
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete_id'])) {
    if (!isAdmin()) { header('Location: /stocksmart/index.php?error=access_denied'); exit; }
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { die('CSRF validation failed.'); }
    $id = (int)$_POST['delete_id'];
    try {
        $pdo->prepare('DELETE FROM products WHERE product_id=?')->execute([$id]);
        $msg = 'Product deleted successfully.';
    } catch (PDOException $e) {
        $err = 'Cannot delete: this product is referenced by existing orders.';
    }
}

$search   = trim($_GET['search']   ?? '');
$category = trim($_GET['category'] ?? '');

$sql    = 'SELECT p.*, s.company_name AS supplier_name FROM products p LEFT JOIN suppliers s ON p.supplier_id=s.supplier_id WHERE 1=1';
$params = [];
if ($search)   { $sql .= ' AND p.name LIKE ?';     $params[] = "%$search%"; }
if ($category) { $sql .= ' AND p.category = ?';    $params[] = $category; }
$sql .= ' ORDER BY p.name';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query('SELECT DISTINCT category FROM products ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <h2>Products</h2>
    <?php if (isAdmin()): ?>
    <a href="/stocksmart/add_product.php" class="btn btn-primary">+ Add Product</a>
    <?php endif; ?>
</div>

<?php if (isset($msg)): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if (isset($err)): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="card">
<form method="GET" class="filter-bar">
    <input type="text" name="search" placeholder="Search products…" value="<?= htmlspecialchars($search) ?>">
    <select name="category">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
        <option value="<?= htmlspecialchars($cat) ?>" <?= $category===$cat?'selected':'' ?>>
            <?= htmlspecialchars($cat) ?>
        </option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-secondary">Filter</button>
    <a href="/stocksmart/products.php" class="btn btn-outline">Clear</a>
</form>

<table class="data-table">
<thead>
    <tr>
        <th>#</th><th>Name</th><th>Category</th><th>Qty</th>
        <th>Unit Price</th><th>Reorder At</th><th>Supplier</th><th>Status</th>
        <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
    </tr>
</thead>
<tbody>
<?php if (empty($products)): ?>
    <tr><td colspan="9" class="text-center text-muted">No products found.</td></tr>
<?php else: ?>
<?php foreach ($products as $p):
    if ($p['quantity'] == 0)                                    $cls='badge-red';
    elseif ($p['quantity'] <= $p['reorder_level'])              $cls='badge-amber';
    else                                                         $cls='badge-green';
    $label = $p['quantity']==0?'Out of Stock':($p['quantity']<=$p['reorder_level']?'Low Stock':'In Stock');
?>
<tr>
    <td><?= $p['product_id'] ?></td>
    <td><?= htmlspecialchars($p['name']) ?></td>
    <td><?= htmlspecialchars($p['category']) ?></td>
    <td><?= $p['quantity'] ?></td>
    <td>$<?= number_format($p['unit_price'],2) ?></td>
    <td><?= $p['reorder_level'] ?></td>
    <td><?= htmlspecialchars($p['supplier_name'] ?? '—') ?></td>
    <td><span class="badge <?= $cls ?>"><?= $label ?></span></td>
    <?php if (isAdmin()): ?>
    <td class="action-col">
        <a href="/stocksmart/add_product.php?edit=<?= $p['product_id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
        <form method="POST" style="display:inline"
              onsubmit="return confirm('Delete this product?')">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="delete_id"  value="<?= $p['product_id'] ?>">
            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
        </form>
    </td>
    <?php endif; ?>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

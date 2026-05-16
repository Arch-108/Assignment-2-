<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
require_once __DIR__ . '/config/db.php';
$pageTitle = 'Purchase Orders';
$csrf = generateCsrf();
$msg = $err = '';

// Update status (admin only)
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_status'])) {
    if (!isAdmin()) { header('Location: /stocksmart/index.php?error=access_denied'); exit; }
    if (!verifyCsrf($_POST['csrf_token']??'')) die('CSRF failed.');
    $allowed = ['Pending','Approved','Received'];
    $status  = in_array($_POST['status']??'', $allowed) ? $_POST['status'] : 'Pending';
    $pdo->prepare('UPDATE orders SET status=? WHERE order_id=?')
        ->execute([$status,(int)$_POST['order_id']]);
    // If received, increment product quantities
    if ($status==='Received') {
        $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id=?');
        $items->execute([(int)$_POST['order_id']]);
        foreach ($items->fetchAll() as $item) {
            $pdo->prepare('UPDATE products SET quantity=quantity+? WHERE product_id=?')
                ->execute([$item['quantity'],$item['product_id']]);
        }
    }
    $msg = 'Order status updated.';
}

// Create new order
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['create_order'])) {
    if (!verifyCsrf($_POST['csrf_token']??'')) die('CSRF failed.');
    $supId     = (int)($_POST['supplier_id']??0);
    $prodIds   = $_POST['product_id']  ?? [];
    $qtys      = $_POST['item_qty']    ?? [];

    if (!$supId || empty($prodIds)) {
        $err = 'Please select a supplier and at least one product.';
    } else {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO orders (supplier_id, status, total_cost) VALUES(?,?,0)')
                ->execute([$supId,'Pending']);
            $orderId = (int)$pdo->lastInsertId();
            $total = 0;
            foreach ($prodIds as $i => $pid) {
                $pid = (int)$pid;
                $qty = max(1,(int)($qtys[$i]??1));
                $price = (float)$pdo->prepare('SELECT unit_price FROM products WHERE product_id=?')
                              ->execute([$pid]) ? $pdo->query("SELECT unit_price FROM products WHERE product_id=$pid")->fetchColumn() : 0;
                $row = $pdo->prepare('SELECT unit_price FROM products WHERE product_id=?');
                $row->execute([$pid]);
                $price = (float)$row->fetchColumn();
                $pdo->prepare('INSERT INTO order_items (order_id,product_id,quantity,unit_price) VALUES(?,?,?,?)')
                    ->execute([$orderId,$pid,$qty,$price]);
                $total += $qty * $price;
            }
            $pdo->prepare('UPDATE orders SET total_cost=? WHERE order_id=?')->execute([$total,$orderId]);
            $pdo->commit();
            $msg = "Order #$orderId created successfully.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $err = 'Order creation failed: ' . htmlspecialchars($e->getMessage());
        }
    }
}

$orders = $pdo->query(
    'SELECT o.*, s.company_name FROM orders o
     JOIN suppliers s ON o.supplier_id=s.supplier_id
     ORDER BY o.created_at DESC'
)->fetchAll();

$suppliers = $pdo->query('SELECT * FROM suppliers ORDER BY company_name')->fetchAll();
$products  = $pdo->query('SELECT p.*, s.company_name AS sup_name FROM products p LEFT JOIN suppliers s ON p.supplier_id=s.supplier_id ORDER BY p.name')->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <h2>Purchase Orders</h2>
    <button class="btn btn-primary" onclick="toggleForm()">+ New Order</button>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<!-- New Order Form -->
<div id="newOrderForm" class="card form-card" style="display:none">
<h3>Create New Order</h3>
<form method="POST" id="orderForm">
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
    <div class="form-group">
        <label>Supplier <span class="req">*</span></label>
        <select name="supplier_id" required>
            <option value="">— Select Supplier —</option>
            <?php foreach ($suppliers as $s): ?>
            <option value="<?= $s['supplier_id'] ?>"><?= htmlspecialchars($s['company_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div id="order-items">
        <div class="order-item-row form-row">
            <div class="form-group" style="flex:2">
                <label>Product <span class="req">*</span></label>
                <select name="product_id[]" required>
                    <option value="">— Select Product —</option>
                    <?php foreach ($products as $p): ?>
                    <option value="<?= $p['product_id'] ?>"><?= htmlspecialchars($p['name']) ?> ($<?= number_format($p['unit_price'],2) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="flex:1">
                <label>Quantity</label>
                <input type="number" name="item_qty[]" min="1" value="1">
            </div>
        </div>
    </div>
    <button type="button" class="btn btn-outline btn-sm" onclick="addItem()">+ Add Another Product</button>
    <div class="form-actions">
        <button type="submit" name="create_order" class="btn btn-primary">Submit Order</button>
        <button type="button" class="btn btn-outline" onclick="toggleForm()">Cancel</button>
    </div>
</form>
</div>

<!-- Orders Table -->
<div class="card">
<table class="data-table">
<thead><tr><th>#</th><th>Supplier</th><th>Total</th><th>Status</th><th>Date</th><?php if(isAdmin()):?><th>Actions</th><?php endif;?></tr></thead>
<tbody>
<?php if (empty($orders)): ?>
    <tr><td colspan="6" class="text-center text-muted">No orders found.</td></tr>
<?php else: foreach ($orders as $o): ?>
<tr>
    <td><a href="/stocksmart/orders.php?view=<?= $o['order_id'] ?>" class="link">#<?= $o['order_id'] ?></a></td>
    <td><?= htmlspecialchars($o['company_name']) ?></td>
    <td>$<?= number_format($o['total_cost'],2) ?></td>
    <td><span class="badge badge-<?= strtolower($o['status']) ?>"><?= $o['status'] ?></span></td>
    <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
    <?php if (isAdmin()): ?>
    <td>
        <form method="POST" style="display:flex;gap:.5rem;align-items:center">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="order_id"   value="<?= $o['order_id'] ?>">
            <select name="status" class="select-sm">
                <?php foreach (['Pending','Approved','Received'] as $st): ?>
                <option value="<?= $st ?>" <?= $o['status']===$st?'selected':'' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" name="update_status" class="btn btn-sm btn-secondary">Update</button>
        </form>
    </td>
    <?php endif; ?>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div>

<script>
function toggleForm() {
    var f = document.getElementById('newOrderForm');
    f.style.display = f.style.display === 'none' ? 'block' : 'none';
}
function addItem() {
    var container = document.getElementById('order-items');
    var row = container.querySelector('.order-item-row').cloneNode(true);
    row.querySelectorAll('select,input').forEach(el => el.value = '');
    container.appendChild(row);
}
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>

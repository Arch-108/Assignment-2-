<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
require_once __DIR__ . '/config/db.php';
$pageTitle = 'Dashboard';

// Summary stats
$totalProducts  = $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalValue     = $pdo->query('SELECT COALESCE(SUM(quantity * unit_price),0) FROM products')->fetchColumn();
$totalSuppliers = $pdo->query('SELECT COUNT(*) FROM suppliers')->fetchColumn();
$pendingOrders  = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='Pending'")->fetchColumn();

// Low-stock products
$lowStock = $pdo->query(
    'SELECT p.*, s.company_name AS supplier_name
     FROM products p LEFT JOIN suppliers s ON p.supplier_id=s.supplier_id
     WHERE p.quantity <= p.reorder_level ORDER BY p.quantity ASC LIMIT 10'
)->fetchAll();

// Recent orders
$recentOrders = $pdo->query(
    'SELECT o.*, s.company_name FROM orders o
     JOIN suppliers s ON o.supplier_id=s.supplier_id
     ORDER BY o.created_at DESC LIMIT 5'
)->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <h2>Dashboard</h2>
    <span class="page-sub">Welcome back, <?= htmlspecialchars($_SESSION['full_name']) ?>!</span>
</div>

<?php if (isset($_GET['error']) && $_GET['error']==='access_denied'): ?>
    <div class="alert alert-danger">Access Denied: You do not have permission to perform that action.</div>
<?php endif; ?>

<!-- Summary Cards -->
<div class="stat-grid">
    <div class="stat-card blue">
        <div class="stat-icon">📦</div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalProducts ?></div>
            <div class="stat-label">Total Products</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon">💵</div>
        <div class="stat-info">
            <div class="stat-value">$<?= number_format($totalValue, 2) ?></div>
            <div class="stat-label">Inventory Value</div>
        </div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon">🏢</div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalSuppliers ?></div>
            <div class="stat-label">Suppliers</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon">🛒</div>
        <div class="stat-info">
            <div class="stat-value"><?= $pendingOrders ?></div>
            <div class="stat-label">Pending Orders</div>
        </div>
    </div>
</div>

<div class="two-col">
<!-- Low-Stock Alerts -->
<section class="card">
    <h3 class="card-title">⚠️ Low-Stock Alerts</h3>
    <?php if (empty($lowStock)): ?>
        <p class="text-muted">All stock levels are healthy.</p>
    <?php else: ?>
    <table class="data-table">
        <thead><tr><th>Product</th><th>Qty</th><th>Reorder At</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($lowStock as $p):
            $ratio = $p['reorder_level'] > 0 ? $p['quantity'] / $p['reorder_level'] : 1;
            if ($p['quantity'] == 0)          $cls = 'badge-red';
            elseif ($ratio <= 0.5)            $cls = 'badge-red';
            elseif ($ratio <= 1)              $cls = 'badge-amber';
            else                              $cls = 'badge-green';
        ?>
        <tr>
            <td><?= htmlspecialchars($p['name']) ?></td>
            <td><?= $p['quantity'] ?></td>
            <td><?= $p['reorder_level'] ?></td>
            <td><span class="badge <?= $cls ?>"><?= $p['quantity']==0?'Out of Stock':($ratio<=0.5?'Critical':'Low') ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<!-- Recent Orders -->
<section class="card">
    <h3 class="card-title">🛒 Recent Orders</h3>
    <?php if (empty($recentOrders)): ?>
        <p class="text-muted">No orders found.</p>
    <?php else: ?>
    <table class="data-table">
        <thead><tr><th>#</th><th>Supplier</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($recentOrders as $o): ?>
        <tr>
            <td><?= $o['order_id'] ?></td>
            <td><?= htmlspecialchars($o['company_name']) ?></td>
            <td>$<?= number_format($o['total_cost'],2) ?></td>
            <td><span class="badge badge-<?= strtolower($o['status']) ?>"><?= $o['status'] ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

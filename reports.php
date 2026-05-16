<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
require_once __DIR__ . '/config/db.php';
$pageTitle = 'Reports';

// Stock valuation
$valuation = $pdo->query(
    'SELECT p.name, p.category, p.quantity, p.unit_price,
            (p.quantity * p.unit_price) AS total_value,
            s.company_name AS supplier_name
     FROM products p LEFT JOIN suppliers s ON p.supplier_id=s.supplier_id
     ORDER BY total_value DESC'
)->fetchAll();
$grandTotal = array_sum(array_column($valuation,'total_value'));

// Low-stock
$lowStock = $pdo->query(
    'SELECT p.*, s.company_name AS supplier_name
     FROM products p LEFT JOIN suppliers s ON p.supplier_id=s.supplier_id
     WHERE p.quantity <= p.reorder_level ORDER BY p.quantity ASC'
)->fetchAll();

// Movement history (order receipts)
$history = $pdo->query(
    'SELECT oi.*, p.name AS product_name, o.created_at, o.status, s.company_name
     FROM order_items oi
     JOIN products p ON oi.product_id=p.product_id
     JOIN orders   o ON oi.order_id=o.order_id
     JOIN suppliers s ON o.supplier_id=s.supplier_id
     ORDER BY o.created_at DESC LIMIT 50'
)->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <h2>Reports</h2>
    <button class="btn btn-outline" onclick="window.print()">🖨️ Print</button>
</div>

<!-- 1. Stock Valuation -->
<section class="card">
    <h3 class="card-title">📊 Stock Valuation Report</h3>
    <table class="data-table">
        <thead><tr><th>Product</th><th>Category</th><th>Supplier</th><th>Qty</th><th>Unit Price</th><th>Total Value</th></tr></thead>
        <tbody>
        <?php foreach ($valuation as $r): ?>
        <tr>
            <td><?= htmlspecialchars($r['name']) ?></td>
            <td><?= htmlspecialchars($r['category']) ?></td>
            <td><?= htmlspecialchars($r['supplier_name']??'—') ?></td>
            <td><?= $r['quantity'] ?></td>
            <td>$<?= number_format($r['unit_price'],2) ?></td>
            <td>$<?= number_format($r['total_value'],2) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr class="tfoot-total">
                <td colspan="5"><strong>Grand Total</strong></td>
                <td><strong>$<?= number_format($grandTotal,2) ?></strong></td>
            </tr>
        </tfoot>
    </table>
</section>

<!-- 2. Low-Stock Report -->
<section class="card">
    <h3 class="card-title">⚠️ Low-Stock Report</h3>
    <?php if (empty($lowStock)): ?>
        <p class="text-muted">All products are above their reorder levels. No action required.</p>
    <?php else: ?>
    <table class="data-table">
        <thead><tr><th>Product</th><th>Category</th><th>Current Qty</th><th>Reorder Level</th><th>Supplier</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($lowStock as $p):
            $cls = $p['quantity']==0?'badge-red':'badge-amber';
            $label = $p['quantity']==0?'Out of Stock':'Low Stock';
        ?>
        <tr>
            <td><?= htmlspecialchars($p['name']) ?></td>
            <td><?= htmlspecialchars($p['category']) ?></td>
            <td><?= $p['quantity'] ?></td>
            <td><?= $p['reorder_level'] ?></td>
            <td><?= htmlspecialchars($p['supplier_name']??'—') ?></td>
            <td><span class="badge <?= $cls ?>"><?= $label ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<!-- 3. Stock Movement History -->
<section class="card">
    <h3 class="card-title">📋 Stock Movement History</h3>
    <?php if (empty($history)): ?>
        <p class="text-muted">No order history available.</p>
    <?php else: ?>
    <table class="data-table">
        <thead><tr><th>Order #</th><th>Product</th><th>Supplier</th><th>Qty Ordered</th><th>Unit Price</th><th>Date</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($history as $h): ?>
        <tr>
            <td>#<?= $h['order_id'] ?></td>
            <td><?= htmlspecialchars($h['product_name']) ?></td>
            <td><?= htmlspecialchars($h['company_name']) ?></td>
            <td><?= $h['quantity'] ?></td>
            <td>$<?= number_format($h['unit_price'],2) ?></td>
            <td><?= date('d M Y', strtotime($h['created_at'])) ?></td>
            <td><span class="badge badge-<?= strtolower($h['status']) ?>"><?= $h['status'] ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

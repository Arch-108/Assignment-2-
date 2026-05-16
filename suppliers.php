<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
require_once __DIR__ . '/config/db.php';
$pageTitle = 'Suppliers';
$csrf = generateCsrf();

$msg = $err = '';
// Handle Add / Edit
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save'])) {
    if (!verifyCsrf($_POST['csrf_token']??'')) die('CSRF failed.');
    $id      = (int)($_POST['supplier_id'] ?? 0);
    $company = trim($_POST['company_name'] ?? '');
    $contact = trim($_POST['contact_name'] ?? '');
    $phone   = trim($_POST['phone']        ?? '');
    $email   = trim($_POST['email']        ?? '');
    $address = trim($_POST['address']      ?? '');

    if (!isAdmin()) { header('Location: /stocksmart/index.php?error=access_denied'); exit; }
    if ($company === '') { $err = 'Company name is required.'; }
    else {
        if ($id) {
            $pdo->prepare('UPDATE suppliers SET company_name=?,contact_name=?,phone=?,email=?,address=? WHERE supplier_id=?')
                ->execute([$company,$contact,$phone,$email,$address,$id]);
            $msg = 'Supplier updated successfully.';
        } else {
            $pdo->prepare('INSERT INTO suppliers (company_name,contact_name,phone,email,address) VALUES(?,?,?,?,?)')
                ->execute([$company,$contact,$phone,$email,$address]);
            $msg = 'Supplier added successfully.';
        }
    }
}
// Handle Delete
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete_id'])) {
    if (!isAdmin()) { header('Location: /stocksmart/index.php?error=access_denied'); exit; }
    if (!verifyCsrf($_POST['csrf_token']??'')) die('CSRF failed.');
    try {
        $pdo->prepare('DELETE FROM suppliers WHERE supplier_id=?')->execute([(int)$_POST['delete_id']]);
        $msg = 'Supplier deleted.';
    } catch (PDOException $e) {
        $err = 'Cannot delete: this supplier is referenced by products or orders.';
    }
}

$editRow = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM suppliers WHERE supplier_id=?');
    $s->execute([(int)$_GET['edit']]);
    $editRow = $s->fetch();
}

$suppliers = $pdo->query('SELECT * FROM suppliers ORDER BY company_name')->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <h2>Suppliers</h2>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<?php if (isAdmin()): ?>
<div class="card form-card">
<h3><?= $editRow ? 'Edit Supplier' : 'Add New Supplier' ?></h3>
<form method="POST" novalidate>
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
    <input type="hidden" name="supplier_id" value="<?= $editRow['supplier_id'] ?? 0 ?>">
    <div class="form-row">
        <div class="form-group">
            <label>Company Name <span class="req">*</span></label>
            <input type="text" name="company_name" required value="<?= htmlspecialchars($editRow['company_name']??'') ?>">
        </div>
        <div class="form-group">
            <label>Contact Name</label>
            <input type="text" name="contact_name" value="<?= htmlspecialchars($editRow['contact_name']??'') ?>">
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($editRow['phone']??'') ?>">
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($editRow['email']??'') ?>">
        </div>
    </div>
    <div class="form-group">
        <label>Address</label>
        <textarea name="address" rows="2"><?= htmlspecialchars($editRow['address']??'') ?></textarea>
    </div>
    <div class="form-actions">
        <button type="submit" name="save" class="btn btn-primary">
            <?= $editRow ? 'Update Supplier' : 'Save Supplier' ?>
        </button>
        <?php if ($editRow): ?>
        <a href="/stocksmart/suppliers.php" class="btn btn-outline">Cancel</a>
        <?php endif; ?>
    </div>
</form>
</div>
<?php endif; ?>

<div class="card">
<table class="data-table">
<thead><tr><th>#</th><th>Company</th><th>Contact</th><th>Phone</th><th>Email</th><th>Address</th><?php if(isAdmin()):?><th>Actions</th><?php endif;?></tr></thead>
<tbody>
<?php if (empty($suppliers)): ?>
    <tr><td colspan="7" class="text-center text-muted">No suppliers found.</td></tr>
<?php else: foreach ($suppliers as $s): ?>
<tr>
    <td><?= $s['supplier_id'] ?></td>
    <td><?= htmlspecialchars($s['company_name']) ?></td>
    <td><?= htmlspecialchars($s['contact_name']??'—') ?></td>
    <td><?= htmlspecialchars($s['phone']??'—') ?></td>
    <td><?= htmlspecialchars($s['email']??'—') ?></td>
    <td><?= htmlspecialchars($s['address']??'—') ?></td>
    <?php if (isAdmin()): ?>
    <td class="action-col">
        <a href="/stocksmart/suppliers.php?edit=<?= $s['supplier_id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
        <form method="POST" style="display:inline" onsubmit="return confirm('Delete this supplier?')">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="delete_id"  value="<?= $s['supplier_id'] ?>">
            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
        </form>
    </td>
    <?php endif; ?>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

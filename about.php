<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$pageTitle = 'About';
include __DIR__ . '/includes/header.php';
?>
<div class="page-header"><h2>About StockSmart</h2></div>
<div class="card about-card">
    <div class="about-logo">📦</div>
    <h3>StockSmart – Small Business Inventory Tracker</h3>
    <p>StockSmart is a web-based inventory management system designed for small businesses.
       It provides real-time stock visibility, supplier management, purchase order tracking,
       and inventory reporting in one easy-to-use interface.</p>

    <h4>Technology Stack</h4>
    <ul>
        <li><strong>Frontend:</strong> HTML5, CSS3 (Flexbox &amp; Grid), JavaScript (ES6)</li>
        <li><strong>Backend:</strong> PHP 8.x with PDO (prepared statements)</li>
        <li><strong>Database:</strong> MySQL 8.x with InnoDB, enforced foreign keys</li>
        <li><strong>Server:</strong> Apache 2.4 via XAMPP</li>
        <li><strong>Version Control:</strong> Git / GitHub</li>
    </ul>

    <h4>Security Features</h4>
    <ul>
        <li>bcrypt password hashing (PHP <code>password_hash()</code> / <code>password_verify()</code>)</li>
        <li>PDO prepared statements — SQL injection prevention</li>
        <li>CSRF token validation on all state-changing forms</li>
        <li>Output escaping with <code>htmlspecialchars()</code> — XSS prevention</li>
        <li>Role-Based Access Control (Admin / Staff)</li>
        <li>Session timeout after 30 minutes of inactivity</li>
        <li>HttpOnly session cookies</li>
    </ul>

    <h4>User Roles</h4>
    <table class="data-table">
        <thead><tr><th>Function</th><th>Admin</th><th>Staff</th></tr></thead>
        <tbody>
            <tr><td>View products, suppliers, orders, reports</td><td>✅</td><td>✅</td></tr>
            <tr><td>Add products and suppliers</td><td>✅</td><td>✅</td></tr>
            <tr><td>Edit existing records</td><td>✅</td><td>❌</td></tr>
            <tr><td>Delete records</td><td>✅</td><td>❌</td></tr>
            <tr><td>Create purchase orders</td><td>✅</td><td>✅</td></tr>
            <tr><td>Update order status</td><td>✅</td><td>❌</td></tr>
            <tr><td>Access reports</td><td>✅</td><td>✅</td></tr>
        </tbody>
    </table>

    <h4>Project Information</h4>
    <table class="data-table">
        <tbody>
            <tr><td><strong>Subject</strong></td><td>ICT312 – Advanced Web Information Systems</td></tr>
            <tr><td><strong>Assessment</strong></td><td>Assignment 2, Part B</td></tr>
            <tr><td><strong>Student</strong></td><td>Sonam Gyeltshen</td></tr>
            <tr><td><strong>Student ID</strong></td><td>987903</td></tr>
            <tr><td><strong>Institution</strong></td><td>Wentworth Institute of Higher Education</td></tr>
        </tbody>
    </table>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

<?php
session_start();
if (!empty($_SESSION['user_id'])) {
    header('Location: /stocksmart/index.php');
    exit;
}
require_once __DIR__ . '/config/db.php';

$error = '';
$timeout = isset($_GET['timeout']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uname = trim($_POST['username'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($uname === '' || $pass === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$uname]);
        $user = $stmt->fetch();

        if ($user && password_verify($pass, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['user_id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['last_active'] = time();
            header('Location: /stocksmart/index.php');
            exit;
        } else {
            $error = 'Invalid credentials. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StockSmart – Login</title>
    <link rel="stylesheet" href="/stocksmart/assets/css/style.css">
</head>
<body class="login-body">
<div class="login-card">
    <div class="login-brand">
        <span class="brand-icon-lg">📦</span>
        <h1>StockSmart</h1>
        <p>Small Business Inventory Tracker</p>
    </div>

    <?php if ($timeout): ?>
        <div class="alert alert-warning">Your session has expired. Please log in again.</div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="" novalidate>
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autocomplete="username"
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary btn-full">Login</button>
    </form>
    <p class="login-hint">Default credentials: <strong>admin</strong> / <strong>Admin@1234</strong></p>
</div>
<script src="/stocksmart/assets/js/validate.js"></script>
</body>
</html>

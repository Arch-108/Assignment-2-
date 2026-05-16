<?php
/**
 * reset_password.php – One-time password reset helper
 * DELETE THIS FILE after use. Do NOT leave on production.
 */
require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user  = trim($_POST['username'] ?? '');
    $pass  = $_POST['new_password'] ?? '';
    if ($user && strlen($pass) >= 8) {
        $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost'=>12]);
        $stmt = $pdo->prepare('UPDATE users SET password=? WHERE username=?');
        $stmt->execute([$hash, $user]);
        echo '<p style="color:green">Password updated. <strong>Delete this file now.</strong></p>';
    } else {
        echo '<p style="color:red">Username required and password must be at least 8 characters.</p>';
    }
}
?>
<!DOCTYPE html><html><head><title>Reset Password</title>
<style>body{font-family:sans-serif;max-width:400px;margin:2rem auto}input{display:block;width:100%;margin:.5rem 0;padding:.5rem;border:1px solid #ccc;border-radius:4px}button{background:#2563eb;color:#fff;border:none;padding:.5rem 1rem;border-radius:4px;cursor:pointer}</style>
</head><body>
<h2>⚠️ Password Reset Helper</h2>
<p style="color:red"><strong>Delete this file after use!</strong></p>
<form method="POST">
    <label>Username</label><input name="username" required>
    <label>New Password (min 8 chars)</label><input type="password" name="new_password" required>
    <button type="submit">Reset Password</button>
</form>
</body></html>

<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

$error = '';
$debug = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);  // ← Added trim() to remove spaces
    
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // DEBUG OUTPUT
    $debug = "<strong>🔍 Debug Output:</strong><br>";
    $debug .= "Username entered: '" . htmlspecialchars($username) . "'<br>";
    $debug .= "Password entered: '" . htmlspecialchars($password) . "'<br>";
    $debug .= "Password length: " . strlen($password) . " characters<br>";
    $debug .= "Found in DB: " . ($admin ? '✅ Yes' : '❌ No') . "<br>";
    
    if ($admin) {
        $debug .= "Stored hash: " . $admin['password'] . "<br>";
        
        // Try password_verify
        $verify_result = password_verify($password, $admin['password']);
        $debug .= "Password verify: " . ($verify_result ? '✅ Yes' : '❌ No') . "<br>";
        
        // Try direct hash comparison (for debugging)
        $debug .= "<br><strong>Alternative check:</strong><br>";
        $debug .= "Hash of 'admin123': " . password_hash('admin123', PASSWORD_DEFAULT) . "<br>";
        
        if ($verify_result) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['user_type'] = 'admin';
            $debug .= "<br>✅ Login successful! Redirecting...<br>";
            header('Refresh: 2; URL=admin_dashboard.php');
            exit;
        }
    }
    
    if (!$admin || !$verify_result) {
        $error = '❌ Invalid admin credentials.';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Login Debug</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5" style="max-width:600px;">
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h4>🔒 Admin Login (Debug Mode)</h4>
        </div>
        <div class="card-body">
            <?php if ($debug): ?>
            <div class="alert alert-info">
                <?= $debug ?>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" value="admin" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="text" name="password" class="form-control" value="admin123" required>
                </div>
                <button type="submit" class="btn btn-dark w-100">Login</button>
            </form>
            
            <hr>
            <p class="text-muted small text-center">
                Default credentials: <strong>admin</strong> / <strong>admin123</strong>
            </p>
        </div>
    </div>
</div>
</body>
</html>
<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$host = 'localhost';
$dbname = 'agritech_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("❌ Database Connection Failed: " . $e->getMessage());
}

// Check if already logged in
if (isset($_SESSION['admin_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') {
    header('Location: admin_dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter username and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['user_type'] = 'admin';
            header('Location: admin_dashboard.php');
            exit;
        } else {
            $error = '❌ Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - AGRITECH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, sans-serif;
        }
        .admin-login-card {
            background: white;
            border-radius: 20px;
            padding: 40px 35px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
            max-width: 420px;
            width: 100%;
        }
        .admin-login-card h2 {
            color: #0f3460;
            font-weight: 700;
        }
        .admin-login-card .btn-dark {
            background: #0f3460;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
        }
        .admin-login-card .btn-dark:hover {
            background: #1a1a2e;
            transform: scale(1.02);
        }
        .admin-login-card .form-control {
            border-radius: 12px;
            padding: 12px 16px;
        }
        .lock-icon {
            font-size: 48px;
            display: block;
            text-align: center;
            margin-bottom: 10px;
        }
        .admin-badge {
            display: inline-block;
            background: #0f3460;
            color: white;
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .back-link {
            color: #0f3460;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="admin-login-card">
    <span class="lock-icon">🔒</span>
    <h2 class="text-center">Admin Panel</h2>
    <p class="text-center text-muted">System Creator Access Only</p>
    <div class="text-center mb-3">
        <span class="admin-badge">⚠️ SECURED</span>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label fw-semibold">Admin Username</label>
            <input type="text" name="username" class="form-control" placeholder="Enter admin username" value="admin" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold">Admin Password</label>
            <input type="password" name="password" class="form-control" placeholder="Enter admin password" value="admin123" required>
        </div>
        <button type="submit" class="btn btn-dark">
            <i class="bi bi-shield-lock"></i> Access Admin Panel
        </button>
    </form>

    <div class="text-center mt-3">
        <small><a href="login.php" class="back-link"><i class="bi bi-arrow-left"></i> Back to Farmer Login</a></small>
    </div>
</div>
</body>
</html>
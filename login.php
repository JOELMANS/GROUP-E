<?php
require_once 'config.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            // Check if user is approved
            if ($user['status'] === 'pending') {
                $error = '⚠️ Your account is pending admin approval.';
            } elseif ($user['status'] === 'rejected') {
                $error = '❌ Your account has been rejected. Contact admin.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_type'] = 'farmer';
                header('Location: index.php');
                exit;
            }
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #e8f5e9 0%, #a5d6a7 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, sans-serif;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            padding: 40px 35px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            max-width: 420px;
            width: 100%;
        }
        .login-card h2 { color: #2e7d32; font-weight: 700; }
        .login-card .btn-primary {
            background: #2e7d32;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
        }
        .login-card .btn-primary:hover { background: #1b5e20; }
        .login-card .form-control { border-radius: 12px; padding: 12px 16px; }
        .agri-icon { font-size: 48px; display: block; text-align: center; margin-bottom: 10px; }
        .admin-link {
            color: #0f3460;
            text-decoration: none;
            font-weight: 600;
        }
        .admin-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="login-card">
    <span class="agri-icon">🌾</span>
    <h2 class="text-center"><?= SITE_NAME ?></h2>
    <p class="text-center text-muted">Farmer Login</p>

    <?php if ($error): ?>
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label fw-semibold">Username</label>
            <input type="text" name="username" class="form-control" placeholder="Enter your username" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-box-arrow-in-right"></i> Login
        </button>
    </form>

    <div class="text-center mt-3">
        <small>Don't have an account? <a href="register.php">Sign up</a></small>
        <br>
        <small><a href="admin_login.php" class="admin-link"><i class="bi bi-shield-lock"></i> Admin Login</a></small>
    </div>
</div>
</body>
</html>
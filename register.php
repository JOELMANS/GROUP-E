<?php
require_once 'config.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $district = trim($_POST['district']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $national_id = trim($_POST['national_id']);
    $primary_crop = trim($_POST['primary_crop']);
    $farm_size = floatval($_POST['farm_size']);
    
    if (empty($username) || empty($password) || empty($confirm_password) || empty($full_name) || empty($first_name) || empty($last_name)) {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($username) < 3) {
        $error = 'Username must be at least 3 characters.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Check if username exists
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'Username already taken.';
            } else {
                // Insert user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, email, full_name, phone, district, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->execute([$username, $hashed_password, $email, $full_name, $phone, $district]);
                $user_id = $pdo->lastInsertId();
                
                // Insert farmer profile
                $stmt = $pdo->prepare("INSERT INTO farmers (user_id, first_name, last_name, national_id, district, primary_crop, farm_size, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->execute([$user_id, $first_name, $last_name, $national_id, $district, $primary_crop, $farm_size]);
                
                $pdo->commit();
                $success = '✅ Registration successful! Your account is pending admin approval. You will be notified once approved.';
            }
        } catch(PDOException $e) {
            $pdo->rollBack();
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $error = 'National ID or username already exists.';
            } else {
                $error = 'Registration failed: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #e8f5e9 0%, #a5d6a7 100%);
            min-height: 100vh;
            padding: 40px 0;
            font-family: 'Segoe UI', Tahoma, sans-serif;
        }
        .register-card {
            background: white;
            border-radius: 20px;
            padding: 40px 35px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            max-width: 600px;
            margin: 0 auto;
        }
        .register-card h2 { color: #2e7d32; font-weight: 700; }
        .register-card .btn-success {
            background: #2e7d32;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
        }
        .register-card .btn-success:hover { background: #1b5e20; }
        .register-card .form-control, .register-card .form-select {
            border-radius: 12px;
            padding: 12px 16px;
        }
        .agri-icon { font-size: 48px; display: block; text-align: center; margin-bottom: 10px; }
        .login-link {
            color: #2e7d32;
            text-decoration: none;
            font-weight: 600;
        }
        .login-link:hover { text-decoration: underline; }
        .password-hint { font-size: 12px; color: #999; margin-top: 4px; }
    </style>
</head>
<body>
<div class="register-card">
    <span class="agri-icon">🌾</span>
    <h2 class="text-center">Create Farmer Account</h2>
    <p class="text-center text-muted">Join <?= SITE_NAME ?> to manage your farm</p>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php else: ?>
    <form method="POST">
        <h6 class="fw-bold text-success">Login Credentials</h6>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
                <div class="password-hint">Min 6 characters</div>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control">
            </div>
        </div>
        
        <hr>
        <h6 class="fw-bold text-success">Farmer Profile</h6>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">First Name</label>
                <input type="text" name="first_name" class="form-control" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Last Name</label>
                <input type="text" name="last_name" class="form-control" required>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">National ID (e.g., SL-1234567)</label>
            <input type="text" name="national_id" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">District</label>
            <select name="district" class="form-select" required>
                <option value="">Select District</option>
                <option value="Bo">Bo</option>
                <option value="Kenema">Kenema</option>
                <option value="Makeni">Makeni</option>
                <option value="Kailahun">Kailahun</option>
                <option value="Kono">Kono</option>
                <option value="Port Loko">Port Loko</option>
                <option value="Freetown">Freetown</option>
                <option value="Other">Other</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Primary Crop</label>
            <select name="primary_crop" class="form-select" required>
                <option value="">Select Primary Crop</option>
                <option value="Rice">Rice</option>
                <option value="Cassava">Cassava</option>
                <option value="Maize">Maize</option>
                <option value="Groundnut">Groundnut</option>
                <option value="Cocoa">Cocoa</option>
                <option value="Coffee">Coffee</option>
                <option value="Palm Oil">Palm Oil</option>
                <option value="Other">Other</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Farm Size (hectares)</label>
            <input type="number" step="0.1" name="farm_size" class="form-control" placeholder="e.g., 2.5">
        </div>
        
        <button type="submit" class="btn btn-success">
            <i class="bi bi-person-plus"></i> Register
        </button>
    </form>
    <?php endif; ?>

    <div class="text-center mt-3">
        <small>Already have an account? <a href="login.php" class="login-link">Login</a></small>
        <br>
        <small><a href="admin_login.php" class="text-muted">🔒 Admin Login</a></small>
    </div>
</div>
</body>
</html>
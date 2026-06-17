<?php
require_once 'config.php';
requireAdminLogin();

$admin_id = $_SESSION['admin_id'];
$admin_username = $_SESSION['admin_username'];

// ===== STATISTICS =====
$stmt = $pdo->query("SELECT COUNT(*) as total FROM farmers");
$total_farmers = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM farmers WHERE status = 'pending'");
$pending_farmers = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM farmers WHERE status = 'approved'");
$approved_farmers = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM farmers WHERE status = 'rejected'");
$rejected_farmers = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE status = 'pending'");
$pending_users = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT SUM(total_amount) as total FROM sales");
$total_revenue = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM crop_verification_logs WHERE verification_result = 'verified'");
$verified_crops = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .admin-nav {
            background: linear-gradient(135deg, #1a1a2e, #0f3460);
        }
        .stat-card {
            border-radius: 15px;
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .pending-badge {
            background: #ffc107;
            color: #000;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .approved-badge {
            background: #28a745;
            color: #fff;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .rejected-badge {
            background: #dc3545;
            color: #fff;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
    </style>
</head>
<body>

<!-- ===== ADMIN NAVBAR ===== -->
<nav class="navbar navbar-expand-lg navbar-dark admin-nav">
    <div class="container">
        <a class="navbar-brand fw-bold" href="admin_dashboard.php">🔒 <?= SITE_NAME ?> Admin</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link active" href="admin_dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="admin_approve.php"><i class="bi bi-person-check"></i> Approve Farmers</a></li>
                <li class="nav-item"><a class="nav-link" href="verify_crop.php"><i class="bi bi-robot"></i> AI Verification</a></li>
                <li class="nav-item"><a class="nav-link" href="export.php" target="_blank"><i class="bi bi-download"></i> Export JSON</a></li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item"><span class="navbar-text text-light me-3">👑 <?= htmlspecialchars($admin_username) ?></span></li>
                <li class="nav-item"><a class="nav-link btn btn-outline-light btn-sm px-3" href="admin_logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== MAIN CONTENT ===== -->
<div class="container mt-4">

    <!-- Welcome Card -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card border-dark">
                <div class="card-body">
                    <h4 class="card-title text-dark">👑 Welcome, Administrator!</h4>
                    <p class="card-text">You have full control over the system. Approve farmers, verify crops, and manage the platform.</p>
                    <span class="badge bg-dark">System Creator Access</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stat-card text-white bg-primary">
                <div class="card-body text-center">
                    <h1 class="display-4"><?= $total_farmers ?></h1>
                    <h6>Total Farmers</h6>
                    <i class="bi bi-people fs-3"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card text-white bg-warning text-dark">
                <div class="card-body text-center">
                    <h1 class="display-4"><?= $pending_farmers ?></h1>
                    <h6>Pending Approval</h6>
                    <i class="bi bi-clock-history fs-3"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card text-white bg-success">
                <div class="card-body text-center">
                    <h1 class="display-4"><?= $verified_crops ?></h1>
                    <h6>Verified Crops</h6>
                    <i class="bi bi-check-circle fs-3"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card text-white bg-danger">
                <div class="card-body text-center">
                    <h1 class="display-4">$<?= number_format($total_revenue, 0) ?></h1>
                    <h6>Total Revenue</h6>
                    <i class="bi bi-coin fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Approvals & Recent Activity -->
    <div class="row">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5><i class="bi bi-clock-history"></i> Pending Approvals</h5>
                </div>
                <div class="card-body">
                    <?php
                    $stmt = $pdo->query("SELECT * FROM farmers WHERE status = 'pending' ORDER BY registration_date DESC LIMIT 10");
                    $pending = $stmt->fetchAll();
                    ?>
                    <?php if (count($pending) > 0): ?>
                    <ul class="list-group">
                        <?php foreach ($pending as $farmer): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?= htmlspecialchars($farmer['first_name']) ?> <?= htmlspecialchars($farmer['last_name']) ?>
                            <span class="pending-badge">Pending</span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="mt-3">
                        <a href="admin_approve.php" class="btn btn-dark btn-sm w-100">
                            <i class="bi bi-person-check"></i> Manage Approvals
                        </a>
                    </div>
                    <?php else: ?>
                    <p class="text-muted text-center">✅ No pending approvals.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5><i class="bi bi-robot"></i> AI Verification Summary</h5>
                </div>
                <div class="card-body">
                    <?php
                    $stmt = $pdo->query("SELECT COUNT(*) as total, verification_result FROM crop_verification_logs GROUP BY verification_result");
                    $verification_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>
                    <?php if (count($verification_stats) > 0): ?>
                    <ul class="list-group">
                        <?php foreach ($verification_stats as $stat): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?= htmlspecialchars($stat['verification_result']) ?>
                            <span class="badge bg-secondary"><?= $stat['total'] ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else: ?>
                    <p class="text-muted text-center">No verification logs yet.</p>
                    <?php endif; ?>
                    <div class="mt-3">
                        <a href="verify_crop.php" class="btn btn-dark btn-sm w-100">
                            <i class="bi bi-robot"></i> Run AI Verification
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ===== FOOTER ===== -->
<footer class="bg-dark text-white text-center py-3 mt-5">
    <div class="container">
        <small>© 2026 <?= SITE_NAME ?> Admin Panel - System Creator Access Only</small>
    </div>
</footer>

</body>
</html>
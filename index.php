<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get farmer profile
$stmt = $pdo->prepare("SELECT * FROM farmers WHERE user_id = ?");
$stmt->execute([$user_id]);
$farmer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$farmer) {
    // Redirect to complete profile
    header('Location: farmers.php');
    exit;
}

// ===== STATISTICS =====
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM records WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_records = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT crop_name) as total FROM records WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_crops = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM records WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_quantity = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM sales WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_revenue = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM sales WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_sales = $stmt->fetch()['total'];

$page = isset($_GET['page']) ? $_GET['page'] : 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>

<!-- ===== NAVBAR ===== -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">🌾 <?= SITE_NAME ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link active" href="index.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="farmers.php"><i class="bi bi-person"></i> My Profile</a></li>
                <li class="nav-item"><a class="nav-link" href="records.php"><i class="bi bi-pencil-square"></i> Records</a></li>
                <li class="nav-item"><a class="nav-link" href="inventory.php"><i class="bi bi-box-seam"></i> Inventory</a></li>
                <li class="nav-item"><a class="nav-link" href="sales.php"><i class="bi bi-cash-stack"></i> Sales</a></li>
                <li class="nav-item"><a class="nav-link" href="export.php" target="_blank"><i class="bi bi-download"></i> Export JSON</a></li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item"><span class="navbar-text text-light me-3">👋 <?= htmlspecialchars($username) ?></span></li>
                <li class="nav-item"><a class="nav-link btn btn-outline-light btn-sm px-3" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== MAIN CONTENT ===== -->
<div class="container mt-4">

    <?php if ($page === 'home'): ?>
    
    <!-- Farmer Status -->
    <?php if ($farmer['status'] === 'pending'): ?>
    <div class="alert alert-warning">
        <i class="bi bi-clock-history"></i> ⏳ Your account is pending admin approval. You can still add records, but you won't be able to access all features until approved.
    </div>
    <?php elseif ($farmer['status'] === 'rejected'): ?>
    <div class="alert alert-danger">
        <i class="bi bi-x-circle"></i> ❌ Your account has been rejected. Please contact the administrator.
    </div>
    <?php endif; ?>

    <!-- SDG Card -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card border-success">
                <div class="card-body">
                    <h4 class="card-title text-success">🌍 Welcome to <?= SITE_NAME ?>, <?= htmlspecialchars($farmer['first_name']) ?>!</h4>
                    <p class="card-text">
                        <strong>Problem:</strong> Over 60% of smallholder farmers in Sierra Leone lack access to timely agricultural information.
                        <br>
                        <strong>Solution:</strong> <?= SITE_NAME ?> helps you track production, manage inventory, and record sales.
                        <br>
                        <strong>SDGs:</strong> 
                        <span class="badge bg-success">SDG 2: Zero Hunger</span>
                        <span class="badge bg-primary">SDG 1: No Poverty</span>
                        <span class="badge bg-warning text-dark">SDG 8: Decent Work</span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body text-center">
                    <h1 class="display-4"><?= $total_records ?></h1>
                    <h6>Production Records</h6>
                    <i class="bi bi-file-text fs-3"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body text-center">
                    <h1 class="display-4"><?= $total_crops ?></h1>
                    <h6>Crop Varieties</h6>
                    <i class="bi bi-tree fs-3"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning text-dark">
                <div class="card-body text-center">
                    <h1 class="display-4"><?= $total_sales ?></h1>
                    <h6>Sales Transactions</h6>
                    <i class="bi bi-cash-stack fs-3"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-danger">
                <div class="card-body text-center">
                    <h1 class="display-4">$<?= number_format($total_revenue, 0) ?></h1>
                    <h6>Total Revenue</h6>
                    <i class="bi bi-coin fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="row">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white">
                    <h5><i class="bi bi-clock-history"></i> Recent Records</h5>
                </div>
                <div class="card-body">
                    <?php
                    $stmt = $pdo->prepare("SELECT * FROM records WHERE user_id = ? ORDER BY record_date DESC LIMIT 5");
                    $stmt->execute([$user_id]);
                    $recent = $stmt->fetchAll();
                    ?>
                    <?php if (count($recent) > 0): ?>
                    <ul class="list-group">
                        <?php foreach ($recent as $record): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?= htmlspecialchars($record['crop_name']) ?> - <?= $record['quantity'] ?> <?= $record['unit'] ?>
                            <span class="badge bg-success"><?= date('Y-m-d', strtotime($record['record_date'])) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else: ?>
                    <p class="text-muted text-center">No records yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white">
                    <h5><i class="bi bi-clock-history"></i> Recent Sales</h5>
                </div>
                <div class="card-body">
                    <?php
                    $stmt = $pdo->prepare("SELECT * FROM sales WHERE user_id = ? ORDER BY sale_date DESC LIMIT 5");
                    $stmt->execute([$user_id]);
                    $recent_sales = $stmt->fetchAll();
                    ?>
                    <?php if (count($recent_sales) > 0): ?>
                    <ul class="list-group">
                        <?php foreach ($recent_sales as $sale): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?= htmlspecialchars($sale['crop_name']) ?> - $<?= number_format($sale['total_amount'], 2) ?>
                            <span class="badge bg-success"><?= date('Y-m-d', strtotime($sale['sale_date'])) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else: ?>
                    <p class="text-muted text-center">No sales yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php elseif ($page === 'privacy'): ?>
        <!-- Privacy Page -->
        <div class="card">
            <div class="card-header bg-info text-white"><h3><i class="bi bi-lock"></i> Privacy Policy</h3></div>
            <div class="card-body">
                <h5>Effective Date: June 2026</h5>
                <hr>
                <h6>1. Information We Collect</h6>
                <ul>
                    <li>Farmer details: First Name, Last Name, National ID, District, Primary Crop.</li>
                    <li>Production records: Crop name, quantity, unit, date.</li>
                    <li>Sales records: Crop name, quantity sold, price, buyer name.</li>
                    <li>We do <strong>NOT</strong> share your data with third parties.</li>
                </ul>
                <h6>2. AI Verification</h6>
                <p>Our AI system analyzes crop data to detect stolen produce, illegal crops, and verify ownership.</p>
                <h6>3. Security</h6>
                <p>Passwords are securely hashed. Data is stored locally.</p>
            </div>
        </div>

    <?php elseif ($page === 'license'): ?>
        <!-- License Page -->
        <div class="card">
            <div class="card-header bg-dark text-white"><h3><i class="bi bi-file-text"></i> MIT License</h3></div>
            <div class="card-body">
                <p><strong>Copyright (c) 2026 [Your Group Name]</strong></p>
                <hr>
                <pre style="background:#f8f9fa; padding:15px; border-radius:5px;">Permission is hereby granted, free of charge... (MIT License text)</pre>
            </div>
        </div>
    <?php endif; ?>

</div>

<footer class="bg-dark text-white text-center py-3 mt-5">
    <div class="container">
        <small>© 2026 <?= SITE_NAME ?> - MIT License | Built for Sierra Leone</small>
    </div>
</footer>

</body>
</html>
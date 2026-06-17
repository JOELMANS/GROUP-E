<?php
require_once 'config.php';
requireAdminLogin();

$message = '';

// ===== APPROVE FARMER =====
if (isset($_GET['approve'])) {
    $id = $_GET['approve'];
    $admin_id = $_SESSION['admin_id'];
    
    // Update farmer status
    $stmt = $pdo->prepare("UPDATE farmers SET status = 'approved', approved_by = ?, approved_date = NOW() WHERE id = ?");
    $stmt->execute([$admin_id, $id]);
    
    // Get the user_id from the farmer
    $stmt = $pdo->prepare("SELECT user_id FROM farmers WHERE id = ?");
    $stmt->execute([$id]);
    $farmer = $stmt->fetch(PDO::FETCH_ASSOC);
    $user_id = $farmer['user_id'];
    
    // Update user status - THIS IS THE FIX!
    $stmt = $pdo->prepare("UPDATE users SET status = 'approved' WHERE id = ?");
    $stmt->execute([$user_id]);
    
    $message = '<div class="alert alert-success"><i class="bi bi-check-circle"></i> Farmer approved successfully!</div>';
}

// ===== REJECT FARMER =====
if (isset($_GET['reject'])) {
    $id = $_GET['reject'];
    $stmt = $pdo->prepare("UPDATE farmers SET status = 'rejected' WHERE id = ?");
    $stmt->execute([$id]);
    $message = '<div class="alert alert-danger"><i class="bi bi-x-circle"></i> Farmer rejected.</div>';
}

// ===== GET ALL FARMERS =====
$stmt = $pdo->query("SELECT * FROM farmers ORDER BY registration_date DESC");
$farmers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Farmers - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .admin-nav { background: linear-gradient(135deg, #1a1a2e, #0f3460); }
        .pending-badge { background: #ffc107; color: #000; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .approved-badge { background: #28a745; color: #fff; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .rejected-badge { background: #dc3545; color: #fff; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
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
                <li class="nav-item"><a class="nav-link" href="admin_dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="admin_approve.php"><i class="bi bi-person-check"></i> Approve Farmers</a></li>
                <li class="nav-item"><a class="nav-link" href="verify_crop.php"><i class="bi bi-robot"></i> AI Verification</a></li>
                <li class="nav-item"><a class="nav-link" href="export.php" target="_blank"><i class="bi bi-download"></i> Export JSON</a></li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item"><span class="navbar-text text-light me-3">👑 <?= htmlspecialchars($_SESSION['admin_username']) ?></span></li>
                <li class="nav-item"><a class="nav-link btn btn-outline-light btn-sm px-3" href="admin_logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== MAIN CONTENT ===== -->
<div class="container mt-4">

    <?= $message ?>

    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white d-flex justify-content-between">
            <h5><i class="bi bi-people"></i> All Farmers</h5>
            <span class="badge bg-light text-dark"><?= count($farmers) ?></span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>National ID</th>
                            <th>District</th>
                            <th>Crop</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; foreach ($farmers as $farmer): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= htmlspecialchars($farmer['first_name']) ?> <?= htmlspecialchars($farmer['last_name']) ?></td>
                            <td><?= htmlspecialchars($farmer['national_id']) ?></td>
                            <td><?= htmlspecialchars($farmer['district']) ?></td>
                            <td><?= htmlspecialchars($farmer['primary_crop']) ?></td>
                            <td>
                                <?php if ($farmer['status'] === 'pending'): ?>
                                    <span class="pending-badge">Pending</span>
                                <?php elseif ($farmer['status'] === 'approved'): ?>
                                    <span class="approved-badge">Approved</span>
                                <?php else: ?>
                                    <span class="rejected-badge">Rejected</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($farmer['status'] === 'pending'): ?>
                                    <a href="admin_approve.php?approve=<?= $farmer['id'] ?>" class="btn btn-success btn-sm">
                                        <i class="bi bi-check"></i> Approve
                                    </a>
                                    <a href="admin_approve.php?reject=<?= $farmer['id'] ?>" class="btn btn-danger btn-sm">
                                        <i class="bi bi-x"></i> Reject
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<footer class="bg-dark text-white text-center py-3 mt-5">
    <div class="container">
        <small>© 2026 <?= SITE_NAME ?> Admin Panel</small>
    </div>
</footer>

</body>
</html>
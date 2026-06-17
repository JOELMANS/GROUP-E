<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT 
        r.crop_name,
        COALESCE(SUM(r.quantity), 0) as total_produced,
        COALESCE(SUM(s.quantity_sold), 0) as total_sold,
        (COALESCE(SUM(r.quantity), 0) - COALESCE(SUM(s.quantity_sold), 0)) as available_quantity,
        r.unit
    FROM records r
    LEFT JOIN sales s ON r.crop_name = s.crop_name AND r.unit = s.unit AND r.user_id = s.user_id
    WHERE r.user_id = ?
    GROUP BY r.crop_name, r.unit
    ORDER BY r.crop_name
");
$stmt->execute([$user_id]);
$inventory = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - <?= SITE_NAME ?></title>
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
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="farmers.php"><i class="bi bi-person"></i> My Profile</a></li>
                <li class="nav-item"><a class="nav-link" href="records.php"><i class="bi bi-pencil-square"></i> Records</a></li>
                <li class="nav-item"><a class="nav-link active" href="inventory.php"><i class="bi bi-box-seam"></i> Inventory</a></li>
                <li class="nav-item"><a class="nav-link" href="sales.php"><i class="bi bi-cash-stack"></i> Sales</a></li>
                <li class="nav-item"><a class="nav-link" href="export.php" target="_blank"><i class="bi bi-download"></i> Export JSON</a></li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item"><span class="navbar-text text-light me-3">👋 <?= htmlspecialchars($_SESSION['username']) ?></span></li>
                <li class="nav-item"><a class="nav-link btn btn-outline-light btn-sm px-3" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== MAIN CONTENT ===== -->
<div class="container mt-4">

    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-warning text-dark d-flex justify-content-between">
                    <h5><i class="bi bi-box-seam"></i> My Inventory</h5>
                    <span class="badge bg-dark text-light"><?= count($inventory) ?> crop types</span>
                </div>
                <div class="card-body">
                    <?php if (count($inventory) > 0): ?>
                    <table class="table table-bordered table-hover">
                        <thead class="table-success">
                            <tr>
                                <th>Crop</th>
                                <th>Produced</th>
                                <th>Sold</th>
                                <th>Available</th>
                                <th>Unit</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inventory as $item): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($item['crop_name']) ?></strong></td>
                                <td><?= number_format($item['total_produced'], 2) ?></td>
                                <td><?= number_format($item['total_sold'], 2) ?></td>
                                <td><strong class="<?= $item['available_quantity'] < 100 ? 'text-danger' : '' ?>"><?= number_format($item['available_quantity'], 2) ?></strong></td>
                                <td><?= htmlspecialchars($item['unit']) ?></td>
                                <td>
                                    <?php if ($item['available_quantity'] > 1000): ?>
                                        <span class="badge bg-success">High</span>
                                    <?php elseif ($item['available_quantity'] > 500): ?>
                                        <span class="badge bg-warning text-dark">Medium</span>
                                    <?php elseif ($item['available_quantity'] > 0): ?>
                                        <span class="badge bg-danger">Low</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Out of Stock</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p class="text-muted text-center">No inventory data yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<footer class="bg-dark text-white text-center py-3 mt-5">
    <div class="container">
        <small>© 2026 <?= SITE_NAME ?></small>
    </div>
</footer>

</body>
</html>
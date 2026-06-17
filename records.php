<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$message = '';

// Get farmer ID
$stmt = $pdo->prepare("SELECT id FROM farmers WHERE user_id = ?");
$stmt->execute([$user_id]);
$farmer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$farmer) {
    header('Location: farmers.php');
    exit;
}

$farmer_id = $farmer['id'];

// ===== ADD RECORD =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_record'])) {
    $crop_name = trim($_POST['crop_name']);
    $quantity = floatval($_POST['quantity']);
    $unit = trim($_POST['unit']);
    $record_date = date('Y-m-d H:i:s');
    
    $stmt = $pdo->prepare("INSERT INTO records (farmer_id, crop_name, quantity, unit, record_date, user_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$farmer_id, $crop_name, $quantity, $unit, $record_date, $user_id]);
    $message = '<div class="alert alert-success"><i class="bi bi-check-circle"></i> Record added successfully!</div>';
}

// ===== DELETE RECORD =====
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM records WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    header('Location: records.php');
    exit;
}

// ===== GET RECORDS =====
$stmt = $pdo->prepare("SELECT * FROM records WHERE user_id = ? ORDER BY record_date DESC");
$stmt->execute([$user_id]);
$records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Records - <?= SITE_NAME ?></title>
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
                <li class="nav-item"><a class="nav-link active" href="records.php"><i class="bi bi-pencil-square"></i> Records</a></li>
                <li class="nav-item"><a class="nav-link" href="inventory.php"><i class="bi bi-box-seam"></i> Inventory</a></li>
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
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5><i class="bi bi-pencil-square"></i> Add Production Record</h5>
                </div>
                <div class="card-body">
                    <?= $message ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Crop Name</label>
                            <input type="text" name="crop_name" class="form-control" placeholder="e.g., Rice" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Quantity</label>
                            <input type="number" step="0.01" name="quantity" class="form-control" placeholder="e.g., 100" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Unit</label>
                            <select name="unit" class="form-select" required>
                                <option value="kg">kg</option>
                                <option value="tons">tons</option>
                                <option value="bags">bags</option>
                                <option value="liters">liters</option>
                            </select>
                        </div>
                        <button type="submit" name="add_record" class="btn btn-primary w-100">
                            <i class="bi bi-check-circle"></i> Submit Record
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white d-flex justify-content-between">
                    <h5><i class="bi bi-file-text"></i> My Records</h5>
                    <span class="badge bg-light text-dark"><?= count($records) ?></span>
                </div>
                <div class="card-body" style="max-height:500px; overflow-y:auto;">
                    <?php if (count($records) > 0): ?>
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr><th>Crop</th><th>Quantity</th><th>Unit</th><th>Date</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $record): ?>
                            <tr>
                                <td><?= htmlspecialchars($record['crop_name']) ?></td>
                                <td><?= number_format($record['quantity'], 2) ?></td>
                                <td><?= htmlspecialchars($record['unit']) ?></td>
                                <td><?= date('Y-m-d', strtotime($record['record_date'])) ?></td>
                                <td>
                                    <a href="records.php?delete=<?= $record['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this record?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-file-text fs-1 text-muted"></i>
                        <p class="text-muted mt-2">No records yet.</p>
                    </div>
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
<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$message = '';

// Get farmer profile
$stmt = $pdo->prepare("SELECT * FROM farmers WHERE user_id = ?");
$stmt->execute([$user_id]);
$farmer = $stmt->fetch(PDO::FETCH_ASSOC);

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $district = trim($_POST['district']);
    $primary_crop = trim($_POST['primary_crop']);
    $farm_size = floatval($_POST['farm_size']);
    
    $stmt = $pdo->prepare("UPDATE farmers SET first_name = ?, last_name = ?, district = ?, primary_crop = ?, farm_size = ? WHERE user_id = ?");
    $stmt->execute([$first_name, $last_name, $district, $primary_crop, $farm_size, $user_id]);
    $message = '<div class="alert alert-success"><i class="bi bi-check-circle"></i> Profile updated successfully!</div>';
    
    // Refresh data
    $stmt = $pdo->prepare("SELECT * FROM farmers WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $farmer = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?= SITE_NAME ?></title>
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
                <li class="nav-item"><a class="nav-link active" href="farmers.php"><i class="bi bi-person"></i> My Profile</a></li>
                <li class="nav-item"><a class="nav-link" href="records.php"><i class="bi bi-pencil-square"></i> Records</a></li>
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

    <?= $message ?>

    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5><i class="bi bi-person"></i> My Profile</h5>
                </div>
                <div class="card-body">
                    <?php if ($farmer): ?>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="fw-bold">Status:</label>
                            <?php if ($farmer['status'] === 'approved'): ?>
                                <span class="badge bg-success">✅ Approved</span>
                            <?php elseif ($farmer['status'] === 'pending'): ?>
                                <span class="badge bg-warning text-dark">⏳ Pending</span>
                            <?php else: ?>
                                <span class="badge bg-danger">❌ Rejected</span>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 text-end">
                            <small class="text-muted">Registered: <?= date('Y-m-d', strtotime($farmer['registration_date'])) ?></small>
                        </div>
                    </div>
                    
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">First Name</label>
                                <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($farmer['first_name']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Last Name</label>
                                <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($farmer['last_name']) ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">National ID</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($farmer['national_id']) ?>" disabled>
                            <small class="text-muted">National ID cannot be changed.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">District</label>
                            <select name="district" class="form-select" required>
                                <option value="Bo" <?= $farmer['district'] == 'Bo' ? 'selected' : '' ?>>Bo</option>
                                <option value="Kenema" <?= $farmer['district'] == 'Kenema' ? 'selected' : '' ?>>Kenema</option>
                                <option value="Makeni" <?= $farmer['district'] == 'Makeni' ? 'selected' : '' ?>>Makeni</option>
                                <option value="Kailahun" <?= $farmer['district'] == 'Kailahun' ? 'selected' : '' ?>>Kailahun</option>
                                <option value="Kono" <?= $farmer['district'] == 'Kono' ? 'selected' : '' ?>>Kono</option>
                                <option value="Port Loko" <?= $farmer['district'] == 'Port Loko' ? 'selected' : '' ?>>Port Loko</option>
                                <option value="Freetown" <?= $farmer['district'] == 'Freetown' ? 'selected' : '' ?>>Freetown</option>
                                <option value="Other" <?= $farmer['district'] == 'Other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Primary Crop</label>
                            <select name="primary_crop" class="form-select" required>
                                <option value="Rice" <?= $farmer['primary_crop'] == 'Rice' ? 'selected' : '' ?>>Rice</option>
                                <option value="Cassava" <?= $farmer['primary_crop'] == 'Cassava' ? 'selected' : '' ?>>Cassava</option>
                                <option value="Maize" <?= $farmer['primary_crop'] == 'Maize' ? 'selected' : '' ?>>Maize</option>
                                <option value="Groundnut" <?= $farmer['primary_crop'] == 'Groundnut' ? 'selected' : '' ?>>Groundnut</option>
                                <option value="Cocoa" <?= $farmer['primary_crop'] == 'Cocoa' ? 'selected' : '' ?>>Cocoa</option>
                                <option value="Coffee" <?= $farmer['primary_crop'] == 'Coffee' ? 'selected' : '' ?>>Coffee</option>
                                <option value="Palm Oil" <?= $farmer['primary_crop'] == 'Palm Oil' ? 'selected' : '' ?>>Palm Oil</option>
                                <option value="Other" <?= $farmer['primary_crop'] == 'Other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Farm Size (hectares)</label>
                            <input type="number" step="0.1" name="farm_size" class="form-control" value="<?= $farmer['farm_size'] ?>">
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-success w-100">
                            <i class="bi bi-save"></i> Update Profile
                        </button>
                    </form>
                    <?php else: ?>
                    <p class="text-danger">No farmer profile found. Please contact admin.</p>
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
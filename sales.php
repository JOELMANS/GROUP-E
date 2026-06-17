<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$message = '';

// ===== GET FARMER ID (SIMPLIFIED) =====
$stmt = $pdo->prepare("SELECT id FROM farmers WHERE user_id = ?");
$stmt->execute([$user_id]);
$farmer = $stmt->fetch(PDO::FETCH_ASSOC);

if ($farmer) {
    $farmer_id = $farmer['id'];
} else {
    $farmer_id = null;
    $message = '<div class="alert alert-danger">❌ Farmer profile not found. Please contact admin.</div>';
}

// ===== ADD SALE =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_sale']) && $farmer_id) {
    $crop_name = trim($_POST['crop_name']);
    $quantity_sold = floatval($_POST['quantity_sold']);
    $unit = trim($_POST['unit']);
    $price_per_unit = floatval($_POST['price_per_unit']);
    $buyer_name = trim($_POST['buyer_name']);
    $total_amount = $quantity_sold * $price_per_unit;
    $sale_date = date('Y-m-d H:i:s');
    
    // Check stock
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(r.quantity), 0) as total_produced, 
               COALESCE(SUM(s.quantity_sold), 0) as total_sold 
        FROM records r 
        LEFT JOIN sales s ON r.crop_name = s.crop_name AND r.unit = s.unit AND r.user_id = s.user_id 
        WHERE r.user_id = ? AND r.crop_name = ? AND r.unit = ?
    ");
    $stmt->execute([$user_id, $crop_name, $unit]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $available_stock = $result['total_produced'] - $result['total_sold'];
    
    if ($quantity_sold > $available_stock) {
        $message = '<div class="alert alert-danger">❌ Insufficient stock! Available: ' . number_format($available_stock, 2) . ' ' . $unit . '</div>';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO sales (farmer_id, crop_name, quantity_sold, unit, price_per_unit, total_amount, buyer_name, sale_date, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$farmer_id, $crop_name, $quantity_sold, $unit, $price_per_unit, $total_amount, $buyer_name, $sale_date, $user_id]);
            $message = '<div class="alert alert-success">✅ Sale recorded! Total: $' . number_format($total_amount, 2) . '</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">❌ Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// ===== DELETE SALE =====
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM sales WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    header('Location: sales.php');
    exit;
}

// ===== GET CROPS =====
$stmt = $pdo->prepare("SELECT DISTINCT crop_name, unit FROM records WHERE user_id = ? ORDER BY crop_name");
$stmt->execute([$user_id]);
$crops = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===== GET SALES =====
$stmt = $pdo->prepare("SELECT * FROM sales WHERE user_id = ? ORDER BY sale_date DESC");
$stmt->execute([$user_id]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===== STATISTICS =====
$stmt = $pdo->prepare("SELECT SUM(total_amount) as total_revenue, SUM(quantity_sold) as total_quantity, COUNT(*) as total_sales FROM sales WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
$total_revenue = $stats['total_revenue'] ?? 0;
$total_quantity_sold = $stats['total_quantity'] ?? 0;
$total_sales = $stats['total_sales'] ?? 0;
$avg_sale = ($total_sales > 0) ? ($total_revenue / $total_sales) : 0;

// ===== DEBUG INFO =====
$debug = $farmer_id ? "✅ Farmer ID: " . $farmer_id : "❌ No farmer found for user: " . $username;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales - <?= SITE_NAME ?></title>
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
                <li class="nav-item"><a class="nav-link" href="inventory.php"><i class="bi bi-box-seam"></i> Inventory</a></li>
                <li class="nav-item"><a class="nav-link active" href="sales.php"><i class="bi bi-cash-stack"></i> Sales</a></li>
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

    <!-- DEBUG INFO -->
    <div class="alert alert-info small">
        <strong>🔍 Debug:</strong> <?= $debug ?>
    </div>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body text-center">
                    <h3>$<?= number_format($total_revenue, 2) ?></h3>
                    <h6>Revenue</h6>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body text-center">
                    <h3><?= number_format($total_quantity_sold, 0) ?></h3>
                    <h6>Quantity Sold</h6>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning text-dark">
                <div class="card-body text-center">
                    <h3><?= $total_sales ?></h3>
                    <h6>Transactions</h6>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-danger">
                <div class="card-body text-center">
                    <h3>$<?= number_format($avg_sale, 2) ?></h3>
                    <h6>Average Sale</h6>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5><i class="bi bi-cash-stack"></i> Record Sale</h5>
                </div>
                <div class="card-body">
                    <?= $message ?>
                    <?php if (!$farmer_id): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> 
                        <strong>Farmer profile not found!</strong><br>
                        <small>User: <?= $username ?> (ID: <?= $user_id ?>)</small>
                        <br><br>
                        <a href="farmers.php" class="btn btn-danger btn-sm">Update Profile</a>
                    </div>
                    <?php else: ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Crop</label>
                            <select name="crop_name" class="form-select" required>
                                <option value="">Select crop...</option>
                                <?php foreach ($crops as $crop): ?>
                                <option value="<?= htmlspecialchars($crop['crop_name']) ?>">
                                    <?= htmlspecialchars($crop['crop_name']) ?> (<?= htmlspecialchars($crop['unit']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (count($crops) == 0): ?>
                            <small class="text-danger">⚠️ No crops found. <a href="records.php">Add a record</a> first!</small>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Quantity</label>
                            <input type="number" step="0.01" name="quantity_sold" class="form-control" required>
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
                        <div class="mb-3">
                            <label class="form-label fw-bold">Price/Unit ($)</label>
                            <input type="number" step="0.01" name="price_per_unit" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Buyer (Optional)</label>
                            <input type="text" name="buyer_name" class="form-control">
                        </div>
                        <button type="submit" name="add_sale" class="btn btn-success w-100">
                            <i class="bi bi-check-circle"></i> Record Sale
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white d-flex justify-content-between">
                    <h5><i class="bi bi-clock-history"></i> Sales History</h5>
                    <span class="badge bg-light text-dark"><?= count($sales) ?></span>
                </div>
                <div class="card-body" style="max-height:500px; overflow-y:auto;">
                    <?php if (count($sales) > 0): ?>
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr><th>Crop</th><th>Qty</th><th>Unit</th><th>Price</th><th>Total</th><th>Buyer</th><th>Date</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sales as $sale): ?>
                            <tr>
                                <td><?= htmlspecialchars($sale['crop_name']) ?></td>
                                <td><?= number_format($sale['quantity_sold'], 2) ?></td>
                                <td><?= htmlspecialchars($sale['unit']) ?></td>
                                <td>$<?= number_format($sale['price_per_unit'], 2) ?></td>
                                <td><span class="badge bg-success">$<?= number_format($sale['total_amount'], 2) ?></span></td>
                                <td><?= htmlspecialchars($sale['buyer_name'] ?: '—') ?></td>
                                <td><?= date('Y-m-d', strtotime($sale['sale_date'])) ?></td>
                                <td><a href="sales.php?delete=<?= $sale['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p class="text-muted text-center">No sales yet.</p>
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
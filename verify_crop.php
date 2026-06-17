<?php
require_once 'config.php';
requireAdminLogin();

$message = '';
$verification_result = null;

// ===== GET FARMERS FOR DROPDOWN =====
$stmt = $pdo->query("SELECT id, first_name, last_name FROM farmers WHERE status = 'approved' ORDER BY first_name");
$farmers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===== GET CROPS FOR DROPDOWN =====
$stmt = $pdo->query("SELECT DISTINCT crop_name FROM records ORDER BY crop_name");
$crops = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===== RUN VERIFICATION =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_crop'])) {
    $farmer_id = $_POST['farmer_id'];
    $crop_name = trim($_POST['crop_name']);
    $quantity = floatval($_POST['quantity']);
    $user_id = $_SESSION['admin_id'];
    
    // Run AI verification
    $result = verifyCrop($farmer_id, $crop_name, $quantity, $pdo);
    $verification_result = $result;
    
    // Log the verification
    $stmt = $pdo->prepare("INSERT INTO crop_verification_logs (farmer_id, crop_name, quantity, verification_result, confidence_score, ai_analysis, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $ai_analysis_json = json_encode($result['analysis'] ?? []);
    $stmt->execute([
        $farmer_id,
        $crop_name,
        $quantity,
        $result['status'],
        $result['confidence'] ?? 0,
        $ai_analysis_json,
        $user_id
    ]);
    
    if ($result['verified']) {
        $message = '<div class="alert alert-success"><i class="bi bi-check-circle"></i> ✅ Crop verified successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> ❌ Verification failed: ' . $result['message'] . '</div>';
    }
}

// ===== GET VERIFICATION LOGS =====
$stmt = $pdo->query("SELECT v.*, f.first_name, f.last_name FROM crop_verification_logs v JOIN farmers f ON v.farmer_id = f.id ORDER BY v.created_at DESC LIMIT 20");
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Verification - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .admin-nav { background: linear-gradient(135deg, #1a1a2e, #0f3460); }
        .verified { background: #d4edda; }
        .unverified { background: #f8d7da; }
        .ai-card {
            border-left: 4px solid #0f3460;
        }
        .ai-result-card {
            border-radius: 15px;
            padding: 20px;
            margin-top: 20px;
        }
        .ai-result-card.success { background: #d4edda; border: 2px solid #28a745; }
        .ai-result-card.fail { background: #f8d7da; border: 2px solid #dc3545; }
        .ai-result-card.warning { background: #fff3cd; border: 2px solid #ffc107; }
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
                <li class="nav-item"><a class="nav-link" href="admin_approve.php"><i class="bi bi-person-check"></i> Approve Farmers</a></li>
                <li class="nav-item"><a class="nav-link active" href="verify_crop.php"><i class="bi bi-robot"></i> AI Verification</a></li>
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

    <div class="row">
        <!-- LEFT: Verify Form -->
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5><i class="bi bi-robot"></i> AI Crop Verification</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small">The AI system will verify if the crop belongs to the farmer, check for stolen produce, and detect illegal crops.</p>
                    
                    <?= $message ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Select Farmer</label>
                            <select name="farmer_id" class="form-select" required>
                                <option value="">Choose a farmer...</option>
                                <?php foreach ($farmers as $farmer): ?>
                                <option value="<?= $farmer['id'] ?>"><?= htmlspecialchars($farmer['first_name']) ?> <?= htmlspecialchars($farmer['last_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Crop Name</label>
                            <input type="text" name="crop_name" class="form-control" list="cropList" placeholder="e.g., Rice" required>
                            <datalist id="cropList">
                                <?php foreach ($crops as $crop): ?>
                                <option value="<?= htmlspecialchars($crop['crop_name']) ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Quantity to Verify</label>
                            <input type="number" step="0.01" name="quantity" class="form-control" placeholder="e.g., 100" required>
                        </div>
                        <button type="submit" name="verify_crop" class="btn btn-dark w-100">
                            <i class="bi bi-robot"></i> Run AI Verification
                        </button>
                    </form>

                    <?php if ($verification_result): ?>
                    <!-- AI Result Display -->
                    <div class="ai-result-card <?= $verification_result['verified'] ? 'success' : 'fail' ?>">
                        <h5>
                            <?php if ($verification_result['verified']): ?>
                                <i class="bi bi-check-circle text-success"></i> Verified
                            <?php else: ?>
                                <i class="bi bi-x-circle text-danger"></i> Unverified
                            <?php endif; ?>
                        </h5>
                        <p><strong>Status:</strong> <?= htmlspecialchars($verification_result['status']) ?></p>
                        <p><strong>Confidence:</strong> <?= $verification_result['confidence'] ?? 0 ?>%</p>
                        <p><strong>Message:</strong> <?= htmlspecialchars($verification_result['message']) ?></p>
                        <?php if (isset($verification_result['available'])): ?>
                        <p><strong>Available Stock:</strong> <?= number_format($verification_result['available'], 2) ?></p>
                        <?php endif; ?>
                        <?php if (isset($verification_result['analysis']) && count($verification_result['analysis']) > 0): ?>
                        <hr>
                        <h6>AI Analysis:</h6>
                        <ul>
                            <?php foreach ($verification_result['analysis'] as $line): ?>
                            <li><?= htmlspecialchars($line) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- RIGHT: Verification Logs -->
        <div class="col-md-7">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white d-flex justify-content-between">
                    <h5><i class="bi bi-clock-history"></i> Verification Logs</h5>
                    <span class="badge bg-light text-dark"><?= count($logs) ?></span>
                </div>
                <div class="card-body" style="max-height:500px; overflow-y:auto;">
                    <?php if (count($logs) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Farmer</th>
                                    <th>Crop</th>
                                    <th>Qty</th>
                                    <th>Result</th>
                                    <th>Confidence</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                <tr class="<?= $log['verification_result'] === 'verified' ? 'verified' : 'unverified' ?>">
                                    <td><?= htmlspecialchars($log['first_name']) ?> <?= htmlspecialchars($log['last_name']) ?></td>
                                    <td><?= htmlspecialchars($log['crop_name']) ?></td>
                                    <td><?= number_format($log['quantity'], 0) ?></td>
                                    <td>
                                        <?php if ($log['verification_result'] === 'verified'): ?>
                                            <span class="badge bg-success">✅ Verified</span>
                                        <?php elseif ($log['verification_result'] === 'illegal_crop'): ?>
                                            <span class="badge bg-danger">🚫 Illegal</span>
                                        <?php elseif ($log['verification_result'] === 'insufficient_stock'): ?>
                                            <span class="badge bg-warning text-dark">⚠️ Low Stock</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><?= htmlspecialchars($log['verification_result']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $log['confidence_score'] ?>%</td>
                                    <td><?= date('Y-m-d', strtotime($log['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-robot fs-1 text-muted"></i>
                        <p class="text-muted mt-2">No verification logs yet.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<footer class="bg-dark text-white text-center py-3 mt-5">
    <div class="container">
        <small>© 2026 <?= SITE_NAME ?> AI Verification System</small>
    </div>
</footer>

</body>
</html>
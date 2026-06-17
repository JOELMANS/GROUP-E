<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];

$data = [];

// Farmers
$stmt = $pdo->prepare("SELECT * FROM farmers WHERE user_id = ?");
$stmt->execute([$user_id]);
$data['farmer'] = $stmt->fetch(PDO::FETCH_ASSOC);

// Records
$stmt = $pdo->prepare("SELECT * FROM records WHERE user_id = ?");
$stmt->execute([$user_id]);
$data['records'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Inventory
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
");
$stmt->execute([$user_id]);
$data['inventory'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Sales
$stmt = $pdo->prepare("SELECT * FROM sales WHERE user_id = ?");
$stmt->execute([$user_id]);
$data['sales'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="agritech_data.json"');
echo json_encode($data, JSON_PRETTY_PRINT);
exit;
?>
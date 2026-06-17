<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

$host = 'localhost';
$dbname = 'agritech_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("❌ Database Connection Failed: " . $e->getMessage());
}

// ===== USER FUNCTIONS =====
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'farmer';
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: admin_login.php');
        exit;
    }
}

// ===== AI VERIFICATION FUNCTION =====
function verifyCrop($farmer_id, $crop_name, $quantity, $pdo) {
    // Step 1: Check if farmer exists and is approved
    $stmt = $pdo->prepare("SELECT * FROM farmers WHERE id = ? AND status = 'approved'");
    $stmt->execute([$farmer_id]);
    $farmer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$farmer) {
        return [
            'verified' => false,
            'status' => 'farmer_not_found',
            'message' => 'Farmer not found or not approved.',
            'confidence' => 0
        ];
    }
    
    // Step 2: Check if crop exists in farmer's records
    $stmt = $pdo->prepare("SELECT SUM(quantity) as total_produced FROM records WHERE farmer_id = ? AND crop_name = ?");
    $stmt->execute([$farmer_id, $crop_name]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_produced = $result['total_produced'] ?? 0;
    
    if ($total_produced == 0) {
        return [
            'verified' => false,
            'status' => 'crop_not_found',
            'message' => 'This crop has not been recorded for this farmer.',
            'confidence' => 0
        ];
    }
    
    // Step 3: Check if the farmer has enough quantity
    $stmt = $pdo->prepare("SELECT SUM(quantity_sold) as total_sold FROM sales WHERE farmer_id = ? AND crop_name = ?");
    $stmt->execute([$farmer_id, $crop_name]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_sold = $result['total_sold'] ?? 0;
    $available = $total_produced - $total_sold;
    
    if ($quantity > $available) {
        return [
            'verified' => false,
            'status' => 'insufficient_stock',
            'message' => "Farmer only has " . number_format($available, 2) . " units available. Requested: " . $quantity,
            'confidence' => 60,
            'available' => $available,
            'total_produced' => $total_produced,
            'total_sold' => $total_sold
        ];
    }
    
    // Step 4: Check if crop is "stolen" or belongs to another farmer
    $stmt = $pdo->prepare("
        SELECT f.first_name, f.last_name, f.district 
        FROM farmers f 
        JOIN records r ON f.id = r.farmer_id 
        WHERE r.crop_name = ? AND f.id != ? AND f.status = 'approved'
        LIMIT 5
    ");
    $stmt->execute([$crop_name, $farmer_id]);
    $other_farmers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $analysis = [];
    $confidence = 0;
    
    if (count($other_farmers) > 0) {
        $analysis[] = "⚠️ Warning: " . count($other_farmers) . " other farmers also produce this crop.";
        foreach ($other_farmers as $of) {
            $analysis[] = "   - " . $of['first_name'] . " " . $of['last_name'] . " (" . $of['district'] . ")";
        }
        $confidence = 75;
    } else {
        $analysis[] = "✅ This crop appears to be unique to this farmer.";
        $confidence = 95;
    }
    
    // Step 5: Check if crop is "illegal"
    $illegal_crops = ['marijuana', 'cannabis', 'opium', 'poppy', 'coca', 'heroin'];
    $illegal_terms = ['weed', 'pot', 'ganja', 'hashish', 'kush', 'skunk'];
    
    $crop_lower = strtolower($crop_name);
    $is_illegal = false;
    foreach ($illegal_crops as $illegal) {
        if (strpos($crop_lower, $illegal) !== false) {
            $is_illegal = true;
            break;
        }
    }
    foreach ($illegal_terms as $term) {
        if (strpos($crop_lower, $term) !== false) {
            $is_illegal = true;
            break;
        }
    }
    
    if ($is_illegal) {
        return [
            'verified' => false,
            'status' => 'illegal_crop',
            'message' => "⚠️ ALERT: '{$crop_name}' appears to be an illegal or restricted crop.",
            'confidence' => 100,
            'analysis' => $analysis
        ];
    }
    
    // Step 6: All checks passed
    return [
        'verified' => true,
        'status' => 'verified',
        'message' => '✅ Crop verified successfully. All checks passed.',
        'confidence' => $confidence,
        'available' => $available,
        'total_produced' => $total_produced,
        'total_sold' => $total_sold,
        'analysis' => $analysis,
        'other_farmers' => $other_farmers
    ];
}

define('SITE_NAME', 'AGRITECH');
?>
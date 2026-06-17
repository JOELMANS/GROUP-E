<?php
require_once 'config.php';

// Create a new hash
$new_password = 'admin123';
$new_hash = password_hash($new_password, PASSWORD_DEFAULT);

echo "New hash for 'admin123':<br>";
echo "<code>" . $new_hash . "</code><br><br>";

// Update the admin user
$stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE username = 'admin'");
$stmt->execute([$new_hash]);

echo "✅ Admin password updated!<br>";
echo "Try logging in now with: <strong>admin</strong> / <strong>admin123</strong>";
?>
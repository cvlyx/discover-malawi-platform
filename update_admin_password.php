<?php
// Temporary script to fix admin login - adds missing column and updates password
// Run this once to fix the database structure and admin account

require_once 'config/config.php';

$new_password = 'password123';
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

try {
    $db = getDB();
    
    echo "<h3>Fixing database structure...</h3>";
    
    // Check if is_verified column exists in users table
    $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'is_verified'");
    $column_exists = $stmt->fetch();
    
    if (!$column_exists) {
        echo "Adding missing is_verified column to users table...<br>";
        $db->exec("ALTER TABLE users ADD COLUMN is_verified BOOLEAN DEFAULT FALSE");
        echo "✓ is_verified column added to users table!<br>";
    } else {
        echo "✓ is_verified column already exists in users table<br>";
    }
    
    // Check if is_verified column exists in artists table
    $stmt = $db->query("SHOW COLUMNS FROM artists LIKE 'is_verified'");
    $artist_column_exists = $stmt->fetch();
    
    if (!$artist_column_exists) {
        echo "Adding missing is_verified column to artists table...<br>";
        $db->exec("ALTER TABLE artists ADD COLUMN is_verified BOOLEAN DEFAULT FALSE");
        echo "✓ is_verified column added to artists table!<br>";
    } else {
        echo "✓ is_verified column already exists in artists table<br>";
    }
    
    echo "<hr>";
    
    // Update admin user password and set as verified
    $stmt = $db->prepare("UPDATE users SET password = ?, is_verified = 1 WHERE username = 'admin' AND role = 'admin'");
    $result = $stmt->execute([$hashed_password]);
    
    if ($result) {
        echo "✓ Admin account updated successfully!<br>";
        echo "Username: admin<br>";
        echo "Password: password123<br>";
        echo "Status: VERIFIED<br>";
        echo "<br><strong>You can now login! Delete this file after successful login.</strong>";
    } else {
        echo "❌ Failed to update admin account.";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

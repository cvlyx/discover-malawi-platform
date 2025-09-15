<?php
require_once 'config/config.php';

// Check if user is logged in and is an artist
if (!isLoggedIn() || $_SESSION['user_role'] !== 'artist') {
    echo "Please log in as an artist to run this script.<br>";
    exit();
}

$user_id = $_SESSION['user_id'];
echo "Fixing artist products for User ID: $user_id<br><br>";

try {
    $db = getDB();
    
    // Check current user info
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    echo "Current user: {$user['first_name']} {$user['last_name']} ({$user['email']})<br>";
    
    // Check if artist profile exists
    $stmt = $db->prepare("SELECT * FROM artists WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $artist = $stmt->fetch();
    
    if (!$artist) {
        echo "No artist profile found. Creating one...<br>";
        $stmt = $db->prepare("INSERT INTO artists (user_id, specialization, years_experience, is_verified) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, 'Artist', 5, 1]);
        echo "Artist profile created.<br>";
    } else {
        echo "Artist profile exists (ID: {$artist['id']})<br>";
        // Update verification status
        $stmt = $db->prepare("UPDATE artists SET is_verified = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
        echo "Artist verification updated.<br>";
    }
    
    // Update user verification status
    $stmt = $db->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");
    $stmt->execute([$user_id]);
    echo "User verification updated.<br>";
    
    // Check products for this artist
    $stmt = $db->prepare("SELECT * FROM products WHERE artist_id = ?");
    $stmt->execute([$user_id]);
    $products = $stmt->fetchAll();
    
    echo "<br>Products found for this artist: " . count($products) . "<br>";
    
    if (count($products) > 0) {
        echo "Products:<br>";
        foreach ($products as $product) {
            echo "- ID: {$product['id']}, Name: {$product['name']}, Price: ${$product['price']}<br>";
        }
    } else {
        echo "No products found. This might be why the dashboard is empty.<br>";
        echo "Try adding a product through the 'Add Product' page.<br>";
    }
    
    // Check if there are products with different artist_id values
    $stmt = $db->query("SELECT DISTINCT artist_id FROM products");
    $artist_ids = $stmt->fetchAll();
    
    echo "<br>All artist IDs in products table:<br>";
    foreach ($artist_ids as $id) {
        echo "- Artist ID: {$id['artist_id']}<br>";
    }
    
    echo "<br><strong>Fix completed!</strong><br>";
    echo "<a href='pages/artist_dashboard.php'>Go to Artist Dashboard</a>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

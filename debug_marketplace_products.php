<?php
require_once 'config/config.php';

try {
    $db = getDB();
    
    echo "<h2>Debugging Marketplace Product Issues</h2>";
    
    // Check current logged in user
    if (isLoggedIn()) {
        echo "Logged in as User ID: " . $_SESSION['user_id'] . "<br>";
        echo "Username: " . ($_SESSION['username'] ?? 'N/A') . "<br>";
        echo "Role: " . ($_SESSION['user_role'] ?? 'N/A') . "<br><br>";
    }
    
    // Get user info for calyx
    $stmt = $db->prepare("SELECT * FROM users WHERE email = 'calyx@proton.me' OR username = 'calyx'");
    $stmt->execute();
    $calyx_user = $stmt->fetch();
    
    if ($calyx_user) {
        echo "<h3>Calyx User Info:</h3>";
        echo "ID: {$calyx_user['id']}<br>";
        echo "Name: {$calyx_user['first_name']} {$calyx_user['last_name']}<br>";
        echo "Email: {$calyx_user['email']}<br>";
        echo "Username: {$calyx_user['username']}<br><br>";
        
        // Check artist profile for calyx
        $stmt = $db->prepare("SELECT * FROM artists WHERE user_id = ?");
        $stmt->execute([$calyx_user['id']]);
        $calyx_artist = $stmt->fetch();
        
        if ($calyx_artist) {
            echo "<h3>Calyx Artist Profile:</h3>";
            echo "Artist ID: {$calyx_artist['id']}<br>";
            echo "User ID: {$calyx_artist['user_id']}<br>";
            echo "Specialization: {$calyx_artist['specialization']}<br><br>";
        } else {
            echo "<h3>No artist profile found for calyx</h3><br>";
        }
        
        // Check products for calyx
        $stmt = $db->prepare("SELECT * FROM products WHERE artist_id = ?");
        $stmt->execute([$calyx_user['id']]);
        $calyx_products = $stmt->fetchAll();
        
        echo "<h3>Products by Calyx (artist_id = {$calyx_user['id']}):</h3>";
        echo "Count: " . count($calyx_products) . "<br>";
        foreach ($calyx_products as $product) {
            echo "- ID: {$product['id']}, Name: {$product['name']}, Artist ID: {$product['artist_id']}<br>";
        }
        echo "<br>";
    }
    
    // Check all products and their artist info
    echo "<h3>All Products with Artist Info:</h3>";
    $stmt = $db->query("SELECT p.*, u.first_name, u.last_name, u.email, u.username 
                       FROM products p 
                       LEFT JOIN users u ON p.artist_id = u.id 
                       ORDER BY p.id");
    $all_products = $stmt->fetchAll();
    
    foreach ($all_products as $product) {
        echo "Product ID: {$product['id']}<br>";
        echo "Name: {$product['name']}<br>";
        echo "Artist ID: {$product['artist_id']}<br>";
        echo "Artist Name: {$product['first_name']} {$product['last_name']}<br>";
        echo "Artist Email: {$product['email']}<br>";
        echo "Artist Username: {$product['username']}<br>";
        echo "---<br>";
    }
    
    // Check for duplicate products
    echo "<h3>Checking for Duplicate Products:</h3>";
    $stmt = $db->query("SELECT name, COUNT(*) as count FROM products GROUP BY name HAVING COUNT(*) > 1");
    $duplicates = $stmt->fetchAll();
    
    if (count($duplicates) > 0) {
        echo "Found duplicate products:<br>";
        foreach ($duplicates as $dup) {
            echo "- '{$dup['name']}' appears {$dup['count']} times<br>";
        }
    } else {
        echo "No duplicate product names found.<br>";
    }
    
    // Check the marketplace query
    echo "<h3>Marketplace Query Test:</h3>";
    $stmt = $db->query("SELECT p.*, c.name as category_name, c.slug as category_slug, 
                               u.first_name, u.last_name, u.profile_image, a.specialization
                        FROM products p
                        JOIN artists a ON p.artist_id = a.user_id
                        JOIN users u ON a.user_id = u.id
                        JOIN categories c ON p.category_id = c.id
                        WHERE p.is_available = 1
                        ORDER BY p.created_at DESC");
    $marketplace_products = $stmt->fetchAll();
    
    echo "Marketplace products count: " . count($marketplace_products) . "<br>";
    foreach ($marketplace_products as $product) {
        echo "- {$product['name']} by {$product['first_name']} {$product['last_name']}<br>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

<?php
require_once 'config/config.php';

try {
    $db = getDB();
    echo "Database connection successful!<br><br>";
    
    // Check if products table exists and has data
    $stmt = $db->query("SELECT COUNT(*) as count FROM products");
    $result = $stmt->fetch();
    echo "Products in database: " . $result['count'] . "<br><br>";
    
    if ($result['count'] > 0) {
        // Show first few products
        $stmt = $db->query("SELECT id, name, price FROM products LIMIT 5");
        $products = $stmt->fetchAll();
        echo "Sample products:<br>";
        foreach ($products as $product) {
            echo "ID: {$product['id']}, Name: {$product['name']}, Price: ${$product['price']}<br>";
        }
    } else {
        echo "No products found. Need to import sample data.<br>";
    }
    
    // Check artists table
    $stmt = $db->query("SELECT COUNT(*) as count FROM artists");
    $result = $stmt->fetch();
    echo "<br>Artists in database: " . $result['count'] . "<br>";
    
    // Check categories table
    $stmt = $db->query("SELECT COUNT(*) as count FROM categories");
    $result = $stmt->fetch();
    echo "Categories in database: " . $result['count'] . "<br>";
    
} catch (Exception $e) {
    echo "Database error: " . $e->getMessage();
}
?>

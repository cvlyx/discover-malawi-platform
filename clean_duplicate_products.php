<?php
require_once 'config/config.php';

try {
    $db = getDB();
    
    echo "<h2>Cleaning Duplicate Products</h2>";
    
    // Find and remove duplicate products (keep the latest one)
    $stmt = $db->query("
        SELECT name, COUNT(*) as count, GROUP_CONCAT(id ORDER BY id) as ids
        FROM products 
        GROUP BY name 
        HAVING COUNT(*) > 1
    ");
    $duplicates = $stmt->fetchAll();
    
    if (count($duplicates) > 0) {
        echo "Found duplicate products:<br>";
        foreach ($duplicates as $dup) {
            $ids = explode(',', $dup['ids']);
            $keep_id = array_pop($ids); // Keep the latest (highest ID)
            $delete_ids = $ids;
            
            echo "Product '{$dup['name']}' has {$dup['count']} copies<br>";
            echo "Keeping ID: $keep_id<br>";
            echo "Deleting IDs: " . implode(', ', $delete_ids) . "<br>";
            
            // Delete the duplicates
            if (!empty($delete_ids)) {
                $placeholders = str_repeat('?,', count($delete_ids) - 1) . '?';
                $stmt = $db->prepare("DELETE FROM products WHERE id IN ($placeholders)");
                $stmt->execute($delete_ids);
                echo "Deleted " . count($delete_ids) . " duplicate(s)<br>";
            }
            echo "---<br>";
        }
    } else {
        echo "No duplicate products found.<br>";
    }
    
    // Check products by calyx user
    $stmt = $db->prepare("SELECT * FROM users WHERE email LIKE '%calyx%' OR username LIKE '%calyx%'");
    $stmt->execute();
    $calyx_users = $stmt->fetchAll();
    
    echo "<h3>Calyx Users Found:</h3>";
    foreach ($calyx_users as $user) {
        echo "ID: {$user['id']}, Name: {$user['first_name']} {$user['last_name']}, Email: {$user['email']}<br>";
        
        // Check products for this user
        $stmt = $db->prepare("SELECT * FROM products WHERE artist_id = ?");
        $stmt->execute([$user['id']]);
        $products = $stmt->fetchAll();
        
        echo "Products: " . count($products) . "<br>";
        foreach ($products as $product) {
            echo "- {$product['name']} (ID: {$product['id']})<br>";
        }
        echo "<br>";
    }
    
    // Show final product count
    $stmt = $db->query("SELECT COUNT(*) as total FROM products");
    $total = $stmt->fetch();
    echo "<h3>Total products after cleanup: {$total['total']}</h3>";
    
    echo "<br><a href='pages/artisan_marketplace.php'>View Marketplace</a>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

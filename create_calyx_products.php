<?php
require_once 'config/config.php';

try {
    $db = getDB();
    
    echo "<h2>Creating Products for Calyx User</h2>";
    
    // Get calyx user info
    $calyx_user_id = 7; // From debug output
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$calyx_user_id]);
    $calyx_user = $stmt->fetch();
    
    if (!$calyx_user) {
        echo "Calyx user not found!<br>";
        exit();
    }
    
    echo "Creating products for: {$calyx_user['first_name']} {$calyx_user['last_name']} (ID: {$calyx_user['id']})<br><br>";
    
    // Check if artist profile exists for calyx
    $stmt = $db->prepare("SELECT * FROM artists WHERE user_id = ?");
    $stmt->execute([$calyx_user_id]);
    $artist = $stmt->fetch();
    
    if (!$artist) {
        echo "Creating artist profile for calyx...<br>";
        $stmt = $db->prepare("INSERT INTO artists (user_id, specialization, years_experience, is_verified) VALUES (?, ?, ?, ?)");
        $stmt->execute([$calyx_user_id, 'Digital Art & Crafts', 3, 1]);
        echo "Artist profile created.<br>";
    } else {
        echo "Artist profile exists.<br>";
    }
    
    // Create sample products for calyx
    $products = [
        [
            'name' => 'Digital Art Print - Malawi Sunset',
            'description' => 'Beautiful digital art print capturing the essence of a Malawi sunset over Lake Malawi.',
            'price' => 35.00,
            'category_id' => 2, // Art category
            'images' => '["https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=500"]',
            'materials' => 'High-quality paper print',
            'dimensions' => '30x40cm',
            'weight' => 0.2,
            'stock_quantity' => 10
        ],
        [
            'name' => 'Custom Portrait Commission',
            'description' => 'Personalized digital portrait created with attention to detail and artistic flair.',
            'price' => 75.00,
            'category_id' => 2, // Art category
            'images' => '["https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=500"]',
            'materials' => 'Digital artwork, printed on canvas',
            'dimensions' => '40x50cm',
            'weight' => 0.5,
            'stock_quantity' => 5
        ]
    ];
    
    foreach ($products as $product) {
        // Check if product already exists
        $stmt = $db->prepare("SELECT id FROM products WHERE name = ? AND artist_id = ?");
        $stmt->execute([$product['name'], $calyx_user_id]);
        $existing = $stmt->fetch();
        
        if (!$existing) {
            $stmt = $db->prepare("INSERT INTO products (artist_id, category_id, name, description, price, images, materials, dimensions, weight, stock_quantity, is_available, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0)");
            
            $result = $stmt->execute([
                $calyx_user_id,
                $product['category_id'],
                $product['name'],
                $product['description'],
                $product['price'],
                $product['images'],
                $product['materials'],
                $product['dimensions'],
                $product['weight'],
                $product['stock_quantity']
            ]);
            
            if ($result) {
                echo "Created product: {$product['name']}<br>";
            } else {
                echo "Failed to create product: {$product['name']}<br>";
            }
        } else {
            echo "Product already exists: {$product['name']}<br>";
        }
    }
    
    // Check final products for calyx
    $stmt = $db->prepare("SELECT * FROM products WHERE artist_id = ?");
    $stmt->execute([$calyx_user_id]);
    $calyx_products = $stmt->fetchAll();
    
    echo "<br><h3>Calyx's Products (Total: " . count($calyx_products) . "):</h3>";
    foreach ($calyx_products as $product) {
        echo "- {$product['name']} - ${$product['price']}<br>";
    }
    
    echo "<br><strong>Products created successfully!</strong><br>";
    echo "<a href='pages/artist_dashboard.php'>Go to Artist Dashboard</a> | ";
    echo "<a href='pages/artisan_marketplace.php'>View Marketplace</a>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

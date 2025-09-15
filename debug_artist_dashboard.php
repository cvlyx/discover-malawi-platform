<?php
require_once 'config/config.php';

// Check if user is logged in and is an artist
if (!isLoggedIn() || $_SESSION['user_role'] !== 'artist') {
    echo "Please log in as an artist to run this script.<br>";
    exit();
}

$user_id = $_SESSION['user_id'];
echo "Debugging Artist Dashboard for User ID: $user_id<br><br>";

try {
    $db = getDB();
    
    // Check user info
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    echo "<h3>User Info:</h3>";
    echo "ID: {$user['id']}<br>";
    echo "Name: {$user['first_name']} {$user['last_name']}<br>";
    echo "Email: {$user['email']}<br>";
    echo "Role: {$user['role']}<br>";
    echo "Verified: " . ($user['is_verified'] ? 'Yes' : 'No') . "<br><br>";
    
    // Check artist profile
    $stmt = $db->prepare("SELECT * FROM artists WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $artist = $stmt->fetch();
    
    if ($artist) {
        echo "<h3>Artist Profile:</h3>";
        echo "ID: {$artist['id']}<br>";
        echo "User ID: {$artist['user_id']}<br>";
        echo "Specialization: {$artist['specialization']}<br>";
        echo "Years Experience: {$artist['years_experience']}<br>";
        echo "Verified: " . ($artist['is_verified'] ? 'Yes' : 'No') . "<br><br>";
    } else {
        echo "<h3>No artist profile found</h3><br>";
    }
    
    // Check products for this user
    $stmt = $db->prepare("SELECT * FROM products WHERE artist_id = ?");
    $stmt->execute([$user_id]);
    $products = $stmt->fetchAll();
    
    echo "<h3>Products for User ID $user_id:</h3>";
    echo "Count: " . count($products) . "<br>";
    if (count($products) > 0) {
        foreach ($products as $product) {
            echo "- ID: {$product['id']}, Name: {$product['name']}, Price: ${$product['price']}, Artist ID: {$product['artist_id']}<br>";
        }
    } else {
        echo "No products found for this user.<br>";
        
        // Check if there are any products at all
        $stmt = $db->query("SELECT COUNT(*) as total FROM products");
        $total = $stmt->fetch();
        echo "Total products in database: {$total['total']}<br>";
        
        if ($total['total'] > 0) {
            echo "<br>All products in database:<br>";
            $stmt = $db->query("SELECT id, name, artist_id FROM products");
            $all_products = $stmt->fetchAll();
            foreach ($all_products as $product) {
                echo "- ID: {$product['id']}, Name: {$product['name']}, Artist ID: {$product['artist_id']}<br>";
            }
        }
    }
    
    // Test the exact query from artist dashboard
    echo "<br><h3>Testing Artist Dashboard Query:</h3>";
    $stmt = $db->prepare("SELECT a.*, u.first_name, u.last_name, u.email, u.profile_image, u.is_verified as user_verified
                         FROM artists a 
                         RIGHT JOIN users u ON a.user_id = u.id 
                         WHERE u.id = ?");
    $stmt->execute([$user_id]);
    $dashboard_artist = $stmt->fetch();
    
    if ($dashboard_artist) {
        echo "Dashboard query successful:<br>";
        echo "Name: {$dashboard_artist['first_name']} {$dashboard_artist['last_name']}<br>";
        echo "Artist verified: " . (isset($dashboard_artist['is_verified']) && $dashboard_artist['is_verified'] ? 'Yes' : 'No') . "<br>";
        echo "User verified: " . ($dashboard_artist['user_verified'] ? 'Yes' : 'No') . "<br>";
    } else {
        echo "Dashboard query failed!<br>";
    }
    
    // Check orders
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM orders o JOIN products p ON o.product_id = p.id WHERE p.artist_id = ?");
    $stmt->execute([$user_id]);
    $order_count = $stmt->fetch();
    
    echo "<br><h3>Orders:</h3>";
    echo "Total orders: {$order_count['count']}<br>";
    
    echo "<br><a href='pages/artist_dashboard.php'>Go to Artist Dashboard</a>";
    
} catch (Exception $e) {
    echo "Database error: " . $e->getMessage() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
}
?>

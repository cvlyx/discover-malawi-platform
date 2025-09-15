<?php
require_once 'config/config.php';

try {
    $db = getDB();
    echo "Setting up sample data...<br><br>";
    
    // Add color column to categories table if it doesn't exist
    try {
        $stmt = $db->prepare("ALTER TABLE categories ADD COLUMN color VARCHAR(7) DEFAULT '#8B5CF6'");
        $stmt->execute();
        echo "Added color column to categories table.<br>";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') === false) {
            throw $e; // Re-throw if it's not a duplicate column error
        }
    }
    
    // First, let's create some basic categories if they don't exist
    $categories = [
        ['name' => 'Crafts', 'slug' => 'crafts', 'color' => '#8B5CF6'],
        ['name' => 'Art', 'slug' => 'art', 'color' => '#06B6D4'],
        ['name' => 'Textiles', 'slug' => 'textiles', 'color' => '#10B981'],
        ['name' => 'Jewelry', 'slug' => 'jewelry', 'color' => '#F59E0B']
    ];
    
    foreach ($categories as $category) {
        $stmt = $db->prepare("INSERT IGNORE INTO categories (name, slug, color) VALUES (?, ?, ?)");
        $stmt->execute([$category['name'], $category['slug'], $category['color']]);
    }
    echo "Categories created.<br>";
    
    // Create some artist users if they don't exist
    $users = [
        ['username' => 'artist1', 'email' => 'artist1@test.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'first_name' => 'Grace', 'last_name' => 'Banda', 'role' => 'artist'],
        ['username' => 'artist2', 'email' => 'artist2@test.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'first_name' => 'James', 'last_name' => 'Phiri', 'role' => 'artist'],
        ['username' => 'artist3', 'email' => 'artist3@test.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'first_name' => 'Mary', 'last_name' => 'Mwale', 'role' => 'artist']
    ];
    
    foreach ($users as $user) {
        $stmt = $db->prepare("INSERT IGNORE INTO users (username, email, password, first_name, last_name, role) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user['username'], $user['email'], $user['password'], $user['first_name'], $user['last_name'], $user['role']]);
    }
    echo "Artist users created.<br>";
    
    // Create artist profiles
    $artists = [
        ['user_id' => 1, 'specialization' => 'Traditional Crafts', 'years_experience' => 15],
        ['user_id' => 2, 'specialization' => 'Wood Carving', 'years_experience' => 12],
        ['user_id' => 3, 'specialization' => 'Pottery & Ceramics', 'years_experience' => 8]
    ];
    
    foreach ($artists as $artist) {
        $stmt = $db->prepare("INSERT IGNORE INTO artists (user_id, specialization, years_experience) VALUES (?, ?, ?)");
        $stmt->execute([$artist['user_id'], $artist['specialization'], $artist['years_experience']]);
    }
    echo "Artist profiles created.<br>";
    
    // Create sample products
    $products = [
        [
            'artist_id' => 1, 'category_id' => 1, 'name' => 'Traditional Malawian Basket', 
            'description' => 'Handwoven basket made from local materials using traditional techniques passed down through generations.', 
            'price' => 45.00, 'stock_quantity' => 15, 
            'images' => '["https://images.unsplash.com/photo-1586075010923-2dd4570fb338?w=500", "https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=500"]',
            'is_featured' => 1, 'rating' => 4.8, 'total_reviews' => 12
        ],
        [
            'artist_id' => 2, 'category_id' => 2, 'name' => 'Carved Wooden Elephant', 
            'description' => 'Beautiful hand-carved wooden elephant sculpture made from sustainable local wood.', 
            'price' => 85.00, 'stock_quantity' => 8, 
            'images' => '["https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=500", "https://images.unsplash.com/photo-1586075010923-2dd4570fb338?w=500"]',
            'is_featured' => 1, 'rating' => 4.9, 'total_reviews' => 18
        ],
        [
            'artist_id' => 1, 'category_id' => 3, 'name' => 'Colorful Chitenje Fabric', 
            'description' => 'Traditional Malawian chitenje fabric with vibrant patterns, perfect for clothing or decoration.', 
            'price' => 25.00, 'stock_quantity' => 25, 
            'images' => '["https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=500", "https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=500"]',
            'is_featured' => 0, 'rating' => 4.6, 'total_reviews' => 9
        ],
        [
            'artist_id' => 3, 'category_id' => 1, 'name' => 'Handmade Clay Pottery', 
            'description' => 'Traditional clay pottery made using ancient techniques, perfect for home decoration.', 
            'price' => 35.00, 'stock_quantity' => 12, 
            'images' => '["https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=500", "https://images.unsplash.com/photo-1586075010923-2dd4570fb338?w=500"]',
            'is_featured' => 0, 'rating' => 4.7, 'total_reviews' => 15
        ],
        [
            'artist_id' => 2, 'category_id' => 4, 'name' => 'Beaded Jewelry Set', 
            'description' => 'Beautiful handmade beaded jewelry set featuring traditional Malawian patterns and colors.', 
            'price' => 55.00, 'stock_quantity' => 20, 
            'images' => '["https://images.unsplash.com/photo-1515562141207-7a88fb7ce338?w=500", "https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=500"]',
            'is_featured' => 1, 'rating' => 4.5, 'total_reviews' => 22
        ]
    ];
    
    foreach ($products as $product) {
        $stmt = $db->prepare("INSERT IGNORE INTO products (artist_id, category_id, name, description, price, stock_quantity, images, is_featured, rating, total_reviews) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $product['artist_id'], $product['category_id'], $product['name'], $product['description'], 
            $product['price'], $product['stock_quantity'], $product['images'], 
            $product['is_featured'], $product['rating'], $product['total_reviews']
        ]);
    }
    echo "Sample products created.<br>";
    
    // Check final counts
    $stmt = $db->query("SELECT COUNT(*) as count FROM products");
    $result = $stmt->fetch();
    echo "<br>Total products in database: " . $result['count'] . "<br>";
    
    $stmt = $db->query("SELECT id, name, price FROM products LIMIT 5");
    $products = $stmt->fetchAll();
    echo "<br>Sample products:<br>";
    foreach ($products as $product) {
        echo "ID: {$product['id']}, Name: {$product['name']}, Price: $" . number_format($product['price'], 2) . "<br>";
    }
    
    echo "<br><strong>Sample data setup complete!</strong><br>";
    echo "<a href='pages/artisan_marketplace.php'>View Marketplace</a> | ";
    echo "<a href='pages/cart.php'>View Cart</a>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

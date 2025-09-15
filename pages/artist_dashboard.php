<?php
require_once '../config/config.php';

// Check if user is logged in and is an artist
if (!isLoggedIn() || $_SESSION['user_role'] !== 'artist') {
    header('Location: ../auth/login.php');
    exit();
}

require_once '../includes/header.php';

$user_id = $_SESSION['user_id'];

try {
    $db = getDB();
    
    // Get artist profile with user data
    $stmt = $db->prepare("SELECT a.*, u.first_name, u.last_name, u.email, u.profile_image, u.is_verified as user_verified
                         FROM artists a 
                         RIGHT JOIN users u ON a.user_id = u.id 
                         WHERE u.id = ?");
    $stmt->execute([$user_id]);
    $artist = $stmt->fetch();
    
    // Initialize default values
    $products = [];
    $recent_orders = [];
    $total_products = 0;
    $total_sales = 0;
    $pending_orders = 0;
    
    // Always get products and orders regardless of artist profile
    $stmt = $db->prepare("SELECT * FROM products WHERE artist_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $products = $stmt->fetchAll();
    
    // Get recent orders
    $stmt = $db->prepare("SELECT o.*, p.name as product_name, u.first_name, u.last_name 
                         FROM orders o 
                         JOIN products p ON o.product_id = p.id 
                         JOIN users u ON o.user_id = u.id 
                         WHERE p.artist_id = ? 
                         ORDER BY o.created_at DESC LIMIT 10");
    $stmt->execute([$user_id]);
    $recent_orders = $stmt->fetchAll();
    
    // Calculate stats
    $total_products = count($products);
    $total_sales = array_sum(array_column($recent_orders, 'total_amount'));
    $pending_orders = count(array_filter($recent_orders, function($order) {
        return $order['status'] === 'pending';
    }));
    
    // Debug: Log the product count
    error_log("Artist Dashboard - User ID: $user_id, Products found: $total_products, Products array: " . print_r($products, true));
    
    if (!$artist) {
        // If no artist profile exists, get basic user info
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user_info = $stmt->fetch();
        
        // Create a basic artist array from user info
        $artist = [
            'first_name' => $user_info['first_name'] ?? 'Artist',
            'last_name' => $user_info['last_name'] ?? '',
            'profile_image' => $user_info['profile_image'] ?? '',
            'specialization' => 'Artist',
            'is_verified' => false
        ];
    }
    
} catch (Exception $e) {
    error_log("Artist Dashboard Error: " . $e->getMessage());
    // Don't show error to user, just use default values
    if (!isset($artist)) {
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user_info = $stmt->fetch();
        
        $artist = [
            'first_name' => $user_info['first_name'] ?? 'Artist',
            'last_name' => $user_info['last_name'] ?? '',
            'profile_image' => $user_info['profile_image'] ?? '',
            'specialization' => 'Artist',
            'is_verified' => $user_info['is_verified'] ?? false,
            'user_verified' => $user_info['is_verified'] ?? false
        ];
    }
    if (!isset($products)) $products = [];
    if (!isset($recent_orders)) $recent_orders = [];
    if (!isset($total_products)) $total_products = count($products);
    if (!isset($total_sales)) $total_sales = 0;
    if (!isset($pending_orders)) $pending_orders = 0;
}
?>

<div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Header -->
        <div class="bg-white rounded-lg shadow-sm p-6 mb-8">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <?php if (!empty($artist['profile_image'])): ?>
                        <img src="../<?php echo htmlspecialchars($artist['profile_image']); ?>" alt="Profile" class="w-20 h-20 rounded-full object-cover border-4 border-gray-200">
                    <?php else: ?>
                        <div class="w-20 h-20 rounded-full bg-gray-200 flex items-center justify-center border-4 border-gray-200">
                            <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                    <?php endif; ?>
                    <div>
                        <h1 class="text-3xl font-bold">Welcome, <?php echo htmlspecialchars($artist['first_name'] ?? 'Artist'); ?>!</h1>
                        <p class="text-gray-600"><?php echo htmlspecialchars($artist['specialization'] ?? 'Artist'); ?></p>
                        <?php if ((isset($artist['is_verified']) && $artist['is_verified']) || (isset($artist['user_verified']) && $artist['user_verified'])): ?>
                            <span class="inline-block px-2 py-1 bg-green-100 text-green-800 text-sm rounded-full mt-1">
                                ✓ Verified Artist
                            </span>
                        <?php else: ?>
                            <span class="inline-block px-2 py-1 bg-yellow-100 text-yellow-800 text-sm rounded-full mt-1">
                                ⏳ Pending Verification
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <a href="add_product.php" class="bg-primary text-white px-6 py-3 rounded-md hover:bg-primary-dark transition-colors">
                    Add New Product
                </a>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Products</p>
                        <p class="text-2xl font-bold"><?php echo count($products); ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Sales</p>
                        <p class="text-2xl font-bold">$<?php echo number_format($total_sales, 2); ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center mr-4">
                        <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Pending Orders</p>
                        <p class="text-2xl font-bold"><?php echo $pending_orders; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mr-4">
                        <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Rating</p>
                        <p class="text-2xl font-bold">0.0</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- My Products -->
            <div class="bg-white rounded-lg shadow-sm p-6 mb-8">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold">My Products</h2>
                    <a href="#" class="text-primary hover:text-primary-dark">View All</a>
                </div>
                
                <?php if (empty($products)): ?>
                    <div class="text-center py-8">
                        <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                        <p class="text-gray-500 mb-4">No products yet</p>
                        <a href="add_product.php" class="bg-primary text-white px-4 py-2 rounded-md hover:bg-primary-dark transition-colors">
                            Add Your First Product
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach (array_slice($products, 0, 5) as $product): ?>
                            <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg">
                                <div class="flex items-center">
                                    <?php
                                    $images = json_decode($product['images'], true) ?: [];
                                    $main_image = !empty($images) ? $images[0] : 'https://via.placeholder.com/60x60?text=Product';
                                    ?>
                                    <img src="<?php echo strpos($main_image, 'http') === 0 ? htmlspecialchars($main_image) : '../' . htmlspecialchars($main_image); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                         class="w-12 h-12 rounded-lg object-cover mr-4">
                                    <div>
                                        <h3 class="font-medium"><?php echo htmlspecialchars($product['name']); ?></h3>
                                        <p class="text-sm text-gray-600">$<?php echo number_format($product['price'], 2); ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="px-2 py-1 text-xs rounded-full <?php echo $product['is_available'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                        <?php echo $product['is_available'] ? 'Available' : 'Out of Stock'; ?>
                                    </span>
                                    <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="text-primary hover:text-primary-dark">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Orders -->
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold">Recent Orders</h2>
                    <a href="#" class="text-primary hover:text-primary-dark">View All</a>
                </div>
                
                <?php if (empty($recent_orders)): ?>
                    <div class="text-center py-8">
                        <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        <p class="text-gray-500">No orders yet</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach (array_slice($recent_orders, 0, 5) as $order): ?>
                            <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg">
                                <div>
                                    <h3 class="font-medium"><?php echo htmlspecialchars($order['product_name']); ?></h3>
                                    <p class="text-sm text-gray-600">
                                        <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="font-medium">$<?php echo number_format($order['total_amount'], 2); ?></p>
                                    <span class="px-2 py-1 text-xs rounded-full <?php 
                                        echo $order['status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                                            ($order['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800'); 
                                    ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

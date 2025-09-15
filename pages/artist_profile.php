<?php
require_once '../config/config.php';

// Get artist ID from URL parameter
$artist_id = intval($_GET['id'] ?? 0);

if ($artist_id <= 0) {
    header('Location: artisan_marketplace.php');
    exit();
}

try {
    $db = getDB();
    
    // Get artist information with user details
    $stmt = $db->prepare("
        SELECT a.*, u.first_name, u.last_name, u.email, u.phone, u.profile_picture 
        FROM artists a 
        JOIN users u ON a.user_id = u.id 
        WHERE a.id = ?
    ");
    $stmt->execute([$artist_id]);
    $artist = $stmt->fetch();
    
    if (!$artist) {
        header('Location: artisan_marketplace.php');
        exit();
    }
    
    // Get artist's products
    $stmt = $db->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.artist_id = ? AND p.is_available = 1 
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([$artist_id]);
    $products = $stmt->fetchAll();
    
    // Get artist statistics
    $stmt = $db->prepare("SELECT COUNT(*) as total_products FROM products WHERE artist_id = ? AND is_available = 1");
    $stmt->execute([$artist_id]);
    $total_products = $stmt->fetchColumn();
    
    $stmt = $db->prepare("
        SELECT COUNT(*) as total_reviews, AVG(rating) as avg_rating 
        FROM reviews 
        WHERE reviewable_type = 'product' 
        AND reviewable_id IN (SELECT id FROM products WHERE artist_id = ?)
    ");
    $stmt->execute([$artist_id]);
    $review_stats = $stmt->fetch();
    
    $total_reviews = $review_stats['total_reviews'] ?? 0;
    $avg_rating = $review_stats['avg_rating'] ?? 0;
    
} catch (Exception $e) {
    handleError($e->getMessage());
    header('Location: artisan_marketplace.php');
    exit();
}

require_once '../includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <!-- Artist Header -->
    <div class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="flex items-center space-x-4 mb-6">
                <a href="artisan_marketplace.php" class="text-primary hover:text-primary-dark">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                </a>
                <h1 class="text-2xl font-heading font-bold text-gray-900">Artist Profile</h1>
            </div>
            
            <div class="flex flex-col md:flex-row md:items-start space-y-6 md:space-y-0 md:space-x-8">
                <!-- Artist Avatar -->
                <div class="flex-shrink-0">
                    <?php if (!empty($artist['profile_picture'])): ?>
                        <img src="../<?php echo htmlspecialchars($artist['profile_picture']); ?>" 
                             alt="<?php echo htmlspecialchars($artist['first_name'] . ' ' . $artist['last_name']); ?>"
                             class="w-32 h-32 rounded-full object-cover border-4 border-white shadow-lg">
                    <?php else: ?>
                        <div class="w-32 h-32 rounded-full bg-primary text-white flex items-center justify-center text-3xl font-bold shadow-lg">
                            <?php echo strtoupper(substr($artist['first_name'], 0, 1) . substr($artist['last_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Artist Info -->
                <div class="flex-1">
                    <h2 class="text-3xl font-heading font-bold text-gray-900 mb-2">
                        <?php echo htmlspecialchars($artist['first_name'] . ' ' . $artist['last_name']); ?>
                    </h2>
                    
                    <?php if (!empty($artist['bio'])): ?>
                        <p class="text-gray-600 mb-4 leading-relaxed">
                            <?php echo nl2br(htmlspecialchars($artist['bio'])); ?>
                        </p>
                    <?php endif; ?>
                    
                    <!-- Artist Stats -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                        <div class="text-center">
                            <div class="text-2xl font-bold text-primary"><?php echo $total_products; ?></div>
                            <div class="text-sm text-gray-600">Products</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-primary"><?php echo number_format($avg_rating, 1); ?></div>
                            <div class="text-sm text-gray-600">Rating</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-primary"><?php echo $total_reviews; ?></div>
                            <div class="text-sm text-gray-600">Reviews</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-primary">
                                <?php echo !empty($artist['years_experience']) ? $artist['years_experience'] : '0'; ?>
                            </div>
                            <div class="text-sm text-gray-600">Years Exp.</div>
                        </div>
                    </div>
                    
                    <!-- Contact Info -->
                    <div class="flex flex-wrap gap-4">
                        <?php if (!empty($artist['location'])): ?>
                            <div class="flex items-center text-gray-600">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <?php echo htmlspecialchars($artist['location']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($artist['specialties'])): ?>
                            <div class="flex items-center text-gray-600">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                </svg>
                                <?php echo htmlspecialchars($artist['specialties']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Products Section -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex items-center justify-between mb-8">
            <h3 class="text-2xl font-heading font-bold text-gray-900">
                <?php echo htmlspecialchars($artist['first_name']); ?>'s Collection
            </h3>
            <div class="text-sm text-gray-600">
                <?php echo $total_products; ?> product<?php echo $total_products !== 1 ? 's' : ''; ?>
            </div>
        </div>
        
        <?php if (empty($products)): ?>
            <div class="text-center py-12">
                <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No Products Yet</h3>
                <p class="text-gray-600">This artist hasn't added any products to their collection yet.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($products as $product): ?>
                    <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-300">
                        <a href="product_details.php?id=<?php echo $product['id']; ?>" class="block">
                            <?php
                            $images = json_decode($product['images'], true);
                            $main_image = !empty($images) ? $images[0] : 'images/placeholder-product.jpg';
                            ?>
                            <div class="aspect-w-1 aspect-h-1 bg-gray-200">
                                <img src="../<?php echo htmlspecialchars($main_image); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     class="w-full h-48 object-cover">
                            </div>
                            
                            <div class="p-4">
                                <h4 class="font-semibold text-gray-900 mb-2 line-clamp-2">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </h4>
                                
                                <?php if (!empty($product['category_name'])): ?>
                                    <p class="text-sm text-gray-500 mb-2">
                                        <?php echo htmlspecialchars($product['category_name']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <p class="text-gray-600 text-sm mb-3 line-clamp-2">
                                    <?php echo htmlspecialchars($product['description']); ?>
                                </p>
                                
                                <div class="flex items-center justify-between">
                                    <span class="text-lg font-bold text-primary">
                                        $<?php echo number_format($product['price'], 2); ?>
                                    </span>
                                    
                                    <?php if ($product['stock_quantity'] > 0): ?>
                                        <span class="text-sm text-green-600 font-medium">In Stock</span>
                                    <?php else: ?>
                                        <span class="text-sm text-red-600 font-medium">Out of Stock</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>

<?php require_once '../includes/footer.php'; ?>

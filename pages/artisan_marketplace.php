<?php
$page_title = "Artisan Marketplace";
$page_description = "Discover authentic handcrafted products from verified Malawian artisans. Support local communities through fair trade marketplace featuring textiles, pottery, jewelry, and woodwork.";

require_once '../includes/header.php';

// Get filter parameters
$category_filter = isset($_GET['category']) ? sanitizeInput($_GET['category']) : 'all';
$price_min = isset($_GET['price_min']) ? (int)$_GET['price_min'] : 0;
$price_max = isset($_GET['price_max']) ? (int)$_GET['price_max'] : 10000;
$location_filter = isset($_GET['location']) ? sanitizeInput($_GET['location']) : '';
$material_filter = isset($_GET['material']) ? sanitizeInput($_GET['material']) : '';
$sort_by = isset($_GET['sort']) ? sanitizeInput($_GET['sort']) : 'newest';
$search_query = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Build query
$where_conditions = ["p.is_available = 1"];
$params = [];

if ($category_filter !== 'all') {
    $where_conditions[] = "c.slug = ?";
    $params[] = $category_filter;
}

if ($price_min > 0) {
    $where_conditions[] = "p.price >= ?";
    $params[] = $price_min;
}

if ($price_max < 10000) {
    $where_conditions[] = "p.price <= ?";
    $params[] = $price_max;
}

if (!empty($location_filter)) {
    $where_conditions[] = "u.location LIKE ?";
    $params[] = "%$location_filter%";
}

if (!empty($material_filter)) {
    $where_conditions[] = "p.materials LIKE ?";
    $params[] = "%$material_filter%";
}

if (!empty($search_query)) {
    $where_conditions[] = "(p.name LIKE ? OR p.description LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

// Sort options
$order_by = "p.created_at DESC";
switch ($sort_by) {
    case 'price-low':
        $order_by = "p.price ASC";
        break;
    case 'price-high':
        $order_by = "p.price DESC";
        break;
    case 'popularity':
        $order_by = "p.total_sales DESC";
        break;
    case 'rating':
        $order_by = "p.rating DESC";
        break;
}

try {
    $db = getDB();
    
    // Get products
    $where_clause = implode(' AND ', $where_conditions);
    $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug, 
                   u.first_name, u.last_name, u.profile_image, a.specialization
            FROM products p
            JOIN artists a ON p.artist_id = a.user_id
            JOIN users u ON a.user_id = u.id
            JOIN categories c ON p.category_id = c.id
            WHERE $where_clause
            ORDER BY $order_by
            LIMIT 24";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
    
    // Get total count
    $count_sql = "SELECT COUNT(*) as total
                  FROM products p
                  JOIN artists a ON p.artist_id = a.id
                  JOIN users u ON a.user_id = u.id
                  JOIN categories c ON p.category_id = c.id
                  WHERE $where_clause";
    $stmt = $db->prepare($count_sql);
    $stmt->execute($params);
    $total_count = $stmt->fetch()['total'];
    
    // Get categories
    $stmt = $db->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
    
    // Get featured artisan
    $stmt = $db->prepare("SELECT a.*, u.first_name, u.last_name, u.profile_image,
                         (SELECT COUNT(*) FROM products p WHERE p.artist_id = a.id AND p.is_available = 1) as product_count
                         FROM artists a 
                         JOIN users u ON a.user_id = u.id 
                         WHERE a.is_featured = 1 
                         ORDER BY a.rating DESC LIMIT 1");
    $stmt->execute();
    $featured_artisan = $stmt->fetch();
    
} catch (Exception $e) {
    handleError($e->getMessage());
    $products = [];
    $categories = [];
    $total_count = 0;
    $featured_artisan = null;
}
?>

<!-- Hero Section -->
<section class="relative py-16 bg-gradient-to-r from-primary to-primary-700 text-white overflow-hidden">
    <div class="absolute inset-0 opacity-20">
        <img src="https://images.unsplash.com/photo-1558618666-fcd25c85cd64?q=80&w=2940&auto=format&fit=crop&ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D" alt="Traditional Malawian crafts" class="w-full h-full object-cover" loading="eager" />
    </div>
    
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-fluid-3xl md:text-5xl font-heading font-bold mb-4 animate-fade-in-up">
            Artisan Marketplace
        </h1>
        <p class="text-fluid-lg md:text-xl text-white/90 mb-8 max-w-3xl mx-auto animate-fade-in-up" style="animation-delay: 0.2s;">
            Discover authentic handcrafted treasures from talented Malawian artisans. Every purchase supports local communities and preserves traditional craftsmanship.
        </p>
        
        <!-- Search Bar -->
        <div class="max-w-2xl mx-auto animate-fade-in-up" style="animation-delay: 0.4s;">
            <form method="GET" class="relative">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Search for products, artisans, or materials..." class="w-full px-6 py-4 pl-12 text-gray-900 rounded-lg border-0 focus:outline-none focus:ring-2 focus:ring-accent shadow-lg" />
                <svg class="absolute left-4 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <button type="submit" class="absolute right-2 top-1/2 transform -translate-y-1/2 btn-primary px-6 py-2">Search</button>
            </form>
        </div>
    </div>
</section>

<!-- Filter and Sort Section -->
<section class="py-8 bg-white border-b border-gray-100 sticky top-16 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Desktop Filters -->
        <div class="hidden md:block">
            <form method="GET" id="filter-form">
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <!-- Category Filters -->
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="filter-chip <?php echo $category_filter === 'all' ? 'active' : ''; ?>" onclick="setCategory('all')">All Products</button>
                        <?php foreach ($categories as $category): ?>
                            <button type="button" class="filter-chip <?php echo $category_filter === $category['slug'] ? 'active' : ''; ?>" onclick="setCategory('<?php echo $category['slug']; ?>')"><?php echo htmlspecialchars($category['name']); ?></button>
                        <?php endforeach; ?>
                    </div>

                    <!-- Sort Options -->
                    <div class="flex items-center space-x-4">
                        <span class="text-sm text-gray-600">Sort by:</span>
                        <select name="sort" onchange="document.getElementById('filter-form').submit()" class="border border-gray-200 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                            <option value="newest" <?php echo $sort_by === 'newest' ? 'selected' : ''; ?>>Newest</option>
                            <option value="price-low" <?php echo $sort_by === 'price-low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price-high" <?php echo $sort_by === 'price-high' ? 'selected' : ''; ?>>Price: High to Low</option>
                            <option value="popularity" <?php echo $sort_by === 'popularity' ? 'selected' : ''; ?>>Most Popular</option>
                            <option value="rating" <?php echo $sort_by === 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
                        </select>
                    </div>
                </div>

                <!-- Advanced Filters -->
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Price Range -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Price Range (USD)</label>
                            <div class="flex items-center space-x-2">
                                <input type="number" name="price_min" value="<?php echo $price_min > 0 ? $price_min : ''; ?>" placeholder="Min" class="w-20 px-2 py-1 border border-gray-200 rounded text-sm" />
                                <span class="text-gray-400">-</span>
                                <input type="number" name="price_max" value="<?php echo $price_max < 10000 ? $price_max : ''; ?>" placeholder="Max" class="w-20 px-2 py-1 border border-gray-200 rounded text-sm" />
                            </div>
                        </div>

                        <!-- Location Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Artisan Location</label>
                            <select name="location" class="w-full border border-gray-200 rounded-md px-3 py-2 text-sm">
                                <option value="">All Locations</option>
                                <option value="lilongwe" <?php echo $location_filter === 'lilongwe' ? 'selected' : ''; ?>>Lilongwe</option>
                                <option value="blantyre" <?php echo $location_filter === 'blantyre' ? 'selected' : ''; ?>>Blantyre</option>
                                <option value="mzuzu" <?php echo $location_filter === 'mzuzu' ? 'selected' : ''; ?>>Mzuzu</option>
                                <option value="zomba" <?php echo $location_filter === 'zomba' ? 'selected' : ''; ?>>Zomba</option>
                                <option value="mangochi" <?php echo $location_filter === 'mangochi' ? 'selected' : ''; ?>>Mangochi</option>
                            </select>
                        </div>

                        <!-- Material Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Material</label>
                            <select name="material" class="w-full border border-gray-200 rounded-md px-3 py-2 text-sm">
                                <option value="">All Materials</option>
                                <option value="cotton" <?php echo $material_filter === 'cotton' ? 'selected' : ''; ?>>Cotton</option>
                                <option value="clay" <?php echo $material_filter === 'clay' ? 'selected' : ''; ?>>Clay</option>
                                <option value="wood" <?php echo $material_filter === 'wood' ? 'selected' : ''; ?>>Wood</option>
                                <option value="beads" <?php echo $material_filter === 'beads' ? 'selected' : ''; ?>>Beads</option>
                                <option value="metal" <?php echo $material_filter === 'metal' ? 'selected' : ''; ?>>Metal</option>
                                <option value="bamboo" <?php echo $material_filter === 'bamboo' ? 'selected' : ''; ?>>Bamboo</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mt-4 flex gap-4">
                        <button type="submit" class="btn-primary">Apply Filters</button>
                        <a href="artisan_marketplace.php" class="btn-secondary">Clear Filters</a>
                    </div>
                </div>
                
                <input type="hidden" name="category" id="category-input" value="<?php echo htmlspecialchars($category_filter); ?>">
            </form>
        </div>

        <!-- Results Counter -->
        <div class="mt-4 flex items-center justify-between">
            <p class="text-sm text-gray-600">
                Showing <?php echo count($products); ?> of <?php echo $total_count; ?> products
            </p>
        </div>
    </div>
</section>

<?php if ($featured_artisan): ?>
<!-- Featured Artisan Section -->
<section class="py-12 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="md:flex">
                <div class="md:w-1/3">
                    <?php if (!empty($featured_artisan['profile_image'])): ?>
                        <img src="../<?php echo htmlspecialchars($featured_artisan['profile_image']); ?>" alt="Featured Artisan - <?php echo htmlspecialchars($featured_artisan['first_name'] . ' ' . $featured_artisan['last_name']); ?>" class="w-full h-64 md:h-full object-cover" loading="lazy" />
                    <?php else: ?>
                        <img src="https://images.pexels.com/photos/1222271/pexels-photo-1222271.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=2" alt="Featured Artisan - <?php echo htmlspecialchars($featured_artisan['first_name'] . ' ' . $featured_artisan['last_name']); ?>" class="w-full h-64 md:h-full object-cover" loading="lazy" />
                    <?php endif; ?>
                </div>
                <div class="md:w-2/3 p-8">
                    <div class="flex items-center mb-4">
                        <span class="bg-accent text-white px-3 py-1 rounded-full text-sm font-medium mr-3">Featured Artisan</span>
                        <div class="flex items-center">
                            <svg class="w-4 h-4 text-accent mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                            <span class="text-sm text-gray-600"><?php echo number_format($featured_artisan['rating'], 1); ?> (<?php echo $featured_artisan['total_reviews']; ?> reviews)</span>
                        </div>
                    </div>
                    <h3 class="text-2xl font-heading font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($featured_artisan['first_name'] . ' ' . $featured_artisan['last_name']); ?></h3>
                    <p class="text-gray-600 mb-4"><?php echo htmlspecialchars($featured_artisan['specialization'] ?: 'Master Artisan'); ?> from <?php echo htmlspecialchars($featured_artisan['workshop_location'] ?: 'Malawi'); ?></p>
                    <p class="text-gray-700 mb-6">
                        <?php echo htmlspecialchars($featured_artisan['community_impact_description'] ?: 'Dedicated to preserving traditional Malawian craftsmanship while creating sustainable income for the community.'); ?>
                    </p>
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-600">
                            <span class="font-medium"><?php echo $featured_artisan['product_count']; ?> products</span> • <span class="font-medium"><?php echo formatPrice($featured_artisan['total_sales']); ?></span> community impact
                        </div>
                        <a href="artist_profile.php?id=<?php echo $featured_artisan['user_id']; ?>" class="btn-secondary">
                            View Collection
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Products Grid -->
<section class="py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <?php if (empty($products)): ?>
            <div class="text-center py-12">
                <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                </svg>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No products found</h3>
                <p class="text-gray-600 mb-4">Try adjusting your filters or search terms.</p>
                <a href="artisan_marketplace.php" class="btn-primary">View All Products</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($products as $product): ?>
                    <?php 
                    $images = json_decode($product['images'], true);
                    $main_image = !empty($images) ? $images[0] : 'https://images.pixabay.com/photo/2017/06/15/11/51/fabric-2405126_1280.jpg';
                    ?>
                    <div class="card group cursor-pointer product-card" onclick="window.location.href='product_details.php?id=<?php echo $product['id']; ?>'">
                        <div class="relative overflow-hidden rounded-t-lg">
                            <img src="<?php echo strpos($main_image, 'http') === 0 ? htmlspecialchars($main_image) : '../' . htmlspecialchars($main_image); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-full h-48 object-cover group-hover:scale-110 transition-transform duration-300" loading="lazy" />
                            <div class="absolute top-3 left-3">
                                <span class="bg-primary text-white px-2 py-1 rounded-full text-xs font-medium">Fair Trade</span>
                            </div>
                            <?php if (isLoggedIn()): ?>
                                <div class="absolute top-3 right-3 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <button class="bg-white/90 text-gray-700 p-2 rounded-full hover:bg-white transition-colors" onclick="event.stopPropagation(); toggleWishlist(<?php echo $product['id']; ?>)">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                        </svg>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="p-4">
                            <div class="flex items-center mb-2">
                                <?php if (!empty($product['profile_image'])): ?>
                                    <img src="../<?php echo htmlspecialchars($product['profile_image']); ?>" alt="<?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?>" class="w-6 h-6 rounded-full object-cover mr-2" loading="lazy" />
                                <?php else: ?>
                                    <div class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center mr-2">
                                        <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                <span class="text-xs text-gray-600"><?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?></span>
                            </div>
                            <h3 class="font-heading font-semibold text-gray-900 mb-1"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="text-sm text-gray-600 mb-3"><?php echo htmlspecialchars(substr($product['description'], 0, 80)) . (strlen($product['description']) > 80 ? '...' : ''); ?></p>
                            <div class="flex items-center mb-3">
                                <div class="flex items-center">
                                    <svg class="w-4 h-4 text-accent mr-1" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                    </svg>
                                    <span class="text-sm text-gray-600"><?php echo number_format($product['rating'], 1); ?> (<?php echo $product['total_reviews']; ?>)</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between">
                                <div>
                                    <span class="text-lg font-bold text-gray-900"><?php echo formatPrice($product['price']); ?></span>
                                </div>
                                <?php if (isLoggedIn()): ?>
                                    <button class="btn-primary text-sm px-4 py-2" onclick="event.stopPropagation(); addToCart(<?php echo $product['id']; ?>)">
                                        Add to Cart
                                    </button>
                                <?php else: ?>
                                    <a href="../auth/login.php" class="btn-primary text-sm px-4 py-2" onclick="event.stopPropagation();">
                                        Login to Buy
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
function setCategory(category) {
    document.getElementById('category-input').value = category;
    document.getElementById('filter-form').submit();
}

function addToCart(productId) {
    // Add to cart functionality
    fetch('../api/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'add',
            product_id: productId,
            quantity: 1
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update cart counter
            updateCartCounter();
            // Show success message
            showNotification('Product added to cart!', 'success');
        } else {
            showNotification(data.message || 'Error adding to cart', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error adding to cart', 'error');
    });
}

function toggleWishlist(productId) {
    // Toggle wishlist functionality
    fetch('../api/wishlist.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'toggle',
            product_id: productId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
        } else {
            showNotification(data.message || 'Error updating wishlist', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error updating wishlist', 'error');
    });
}

function showNotification(message, type) {
    // Simple notification system
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg text-white z-50 ${type === 'success' ? 'bg-green-500' : 'bg-red-500'}`;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

function updateCartCounter() {
    fetch('../api/cart.php?action=count')
        .then(response => response.json())
        .then(data => {
            const counters = document.querySelectorAll('#cart-counter, #mobile-cart-counter');
            counters.forEach(counter => {
                if (data.count > 0) {
                    counter.textContent = data.count;
                    counter.classList.remove('hidden');
                } else {
                    counter.classList.add('hidden');
                }
            });
        });
}

// Update cart counter on page load
document.addEventListener('DOMContentLoaded', function() {
    <?php if (isLoggedIn()): ?>
        updateCartCounter();
    <?php endif; ?>
});
</script>

<?php require_once '../includes/footer.php'; ?>

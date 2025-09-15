<?php
require_once '../config/config.php';

$product_id = intval($_GET['id'] ?? 0);

if (!$product_id) {
    echo '<div class="min-h-screen bg-gray-50 flex items-center justify-center">
            <div class="text-center">
                <h1 class="text-2xl font-bold text-gray-900 mb-4">Product ID Required</h1>
                <p class="text-gray-600 mb-6">Please provide a valid product ID to view product details.</p>
                <a href="artisan_marketplace.php" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-primary-dark transition-colors">
                    Browse Products
                </a>
            </div>
          </div>';
    exit();
}

try {
    $db = getDB();
    
    // Get product details with artist info
    $stmt = $db->prepare("
        SELECT p.*, a.business_name, a.bio as artist_bio, a.specialization, a.location as artist_location,
               u.first_name, u.last_name, u.profile_image as artist_image,
               c.name as category_name, c.color as category_color
        FROM products p 
        JOIN artists a ON p.artist_id = a.user_id 
        JOIN users u ON a.user_id = u.id 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ? AND p.is_available = 1
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        redirect('artisan_marketplace.php');
    }
    
    $product['images'] = json_decode($product['images'], true) ?: [];
    
    // Get product reviews
    $stmt = $db->prepare("
        SELECT r.*, u.first_name, u.last_name, u.profile_image 
        FROM reviews r 
        JOIN users u ON r.user_id = u.id 
        WHERE r.product_id = ? 
        ORDER BY r.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$product_id]);
    $reviews = $stmt->fetchAll();
    
    // Get related products from same artist
    $stmt = $db->prepare("
        SELECT p.*, a.business_name 
        FROM products p 
        JOIN artists a ON p.artist_id = a.user_id 
        WHERE p.artist_id = ? AND p.id != ? AND p.is_available = 1 
        ORDER BY p.created_at DESC 
        LIMIT 4
    ");
    $stmt->execute([$product['artist_id'], $product_id]);
    $related_products = $stmt->fetchAll();
    
    foreach ($related_products as &$related) {
        $related['images'] = json_decode($related['images'], true) ?: [];
    }
    
    // Check if user has this in wishlist (if logged in)
    $in_wishlist = false;
    if (isLoggedIn()) {
        $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$_SESSION['user_id'], $product_id]);
        $in_wishlist = (bool)$stmt->fetch();
    }
    
    $page_title = $product['name'];
    
} catch (Exception $e) {
    handleError($e->getMessage());
    redirect('artisan_marketplace.php');
}

require_once '../includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Breadcrumb -->
    <nav class="mb-8">
        <ol class="flex items-center space-x-2 text-sm text-gray-500">
            <li><a href="../pages/homepage.php" class="hover:text-primary">Home</a></li>
            <li><span class="mx-2">/</span></li>
            <li><a href="artisan_marketplace.php" class="hover:text-primary">Marketplace</a></li>
            <li><span class="mx-2">/</span></li>
            <li class="text-gray-900"><?php echo htmlspecialchars($product['name']); ?></li>
        </ol>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
        <!-- Product Images -->
        <div>
            <div class="mb-4">
                <img id="mainImage" 
                     src="<?php echo !empty($product['images']) ? htmlspecialchars($product['images'][0]) : '../assets/images/product-placeholder.jpg'; ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                     class="w-full h-96 object-cover rounded-lg shadow-md">
            </div>
            
            <?php if (count($product['images']) > 1): ?>
                <div class="grid grid-cols-4 gap-2">
                    <?php foreach ($product['images'] as $index => $image): ?>
                        <img src="<?php echo htmlspecialchars($image); ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                             class="w-full h-20 object-cover rounded cursor-pointer hover:opacity-75 transition-opacity <?php echo $index === 0 ? 'ring-2 ring-primary' : ''; ?>"
                             onclick="changeMainImage('<?php echo htmlspecialchars($image); ?>', this)">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Product Details -->
        <div>
            <div class="mb-6">
                <?php if ($product['category_name']): ?>
                    <span class="inline-block px-3 py-1 rounded-full text-sm font-medium text-white mb-4"
                          style="background-color: <?php echo $product['category_color'] ?: '#6B7280'; ?>">
                        <?php echo htmlspecialchars($product['category_name']); ?>
                    </span>
                <?php endif; ?>
                
                <h1 class="text-3xl font-heading font-bold text-gray-900 mb-4">
                    <?php echo htmlspecialchars($product['name']); ?>
                </h1>
                
                <div class="flex items-center mb-4">
                    <div class="flex items-center mr-4">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <svg class="w-5 h-5 <?php echo $i <= $product['average_rating'] ? 'text-yellow-400' : 'text-gray-300'; ?>" 
                                 fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                        <?php endfor; ?>
                        <span class="ml-2 text-gray-600">
                            <?php echo number_format($product['average_rating'], 1); ?> (<?php echo $product['review_count']; ?> reviews)
                        </span>
                    </div>
                </div>
                
                <div class="text-3xl font-bold text-primary mb-6">
                    <?php echo formatPrice($product['price']); ?>
                </div>
                
                <p class="text-gray-700 mb-6 leading-relaxed">
                    <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                </p>
                
                <!-- Product Details -->
                <div class="bg-gray-50 rounded-lg p-4 mb-6">
                    <h3 class="font-semibold text-gray-900 mb-3">Product Details</h3>
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <?php if ($product['materials']): ?>
                            <div>
                                <span class="font-medium text-gray-700">Materials:</span>
                                <span class="text-gray-600"><?php echo htmlspecialchars($product['materials']); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($product['dimensions']): ?>
                            <div>
                                <span class="font-medium text-gray-700">Dimensions:</span>
                                <span class="text-gray-600"><?php echo htmlspecialchars($product['dimensions']); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <div>
                            <span class="font-medium text-gray-700">Stock:</span>
                            <span class="text-gray-600">
                                <?php echo $product['stock_quantity']; ?> available
                            </span>
                        </div>
                        
                        <div>
                            <span class="font-medium text-gray-700">SKU:</span>
                            <span class="text-gray-600"><?php echo htmlspecialchars($product['sku']); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Add to Cart Section -->
            <div class="border-t pt-6">
                <div class="flex items-center space-x-4 mb-6">
                    <div class="flex items-center">
                        <label for="quantity" class="text-sm font-medium text-gray-700 mr-3">Quantity:</label>
                        <select id="quantity" class="form-select w-20">
                            <?php for ($i = 1; $i <= min(10, $product['stock_quantity']); $i++): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                
                <div class="flex space-x-4">
                    <?php if (isLoggedIn()): ?>
                        <button onclick="addToCart(<?php echo $product_id; ?>)" 
                                class="btn-primary flex-1 <?php echo $product['stock_quantity'] <= 0 ? 'opacity-50 cursor-not-allowed' : ''; ?>"
                                <?php echo $product['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                            <?php echo $product['stock_quantity'] <= 0 ? 'Out of Stock' : 'Add to Cart'; ?>
                        </button>
                        
                        <button onclick="toggleWishlist(<?php echo $product_id; ?>)" 
                                class="btn-secondary px-4" id="wishlistBtn">
                            <svg class="w-5 h-5" fill="<?php echo $in_wishlist ? 'currentColor' : 'none'; ?>" 
                                 stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                      d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                            </svg>
                        </button>
                    <?php else: ?>
                        <a href="../auth/login.php" class="btn-primary flex-1 text-center">
                            Login to Purchase
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Artist Info -->
    <div class="mt-16 bg-white rounded-lg shadow-md p-8">
        <h2 class="text-2xl font-heading font-bold text-gray-900 mb-6">Meet the Artist</h2>
        
        <div class="flex flex-col md:flex-row items-start space-y-4 md:space-y-0 md:space-x-6">
            <img src="<?php echo $product['artist_image'] ?: '../assets/images/default-avatar.png'; ?>" 
                 alt="<?php echo htmlspecialchars($product['business_name']); ?>" 
                 class="w-24 h-24 rounded-full object-cover">
            
            <div class="flex-1">
                <h3 class="text-xl font-semibold text-gray-900 mb-2">
                    <?php echo htmlspecialchars($product['business_name']); ?>
                </h3>
                
                <p class="text-gray-600 mb-2">
                    by <?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?>
                </p>
                
                <?php if ($product['specialization']): ?>
                    <p class="text-primary font-medium mb-2">
                        Specializes in <?php echo htmlspecialchars($product['specialization']); ?>
                    </p>
                <?php endif; ?>
                
                <?php if ($product['artist_location']): ?>
                    <p class="text-gray-600 mb-4">
                        <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        </svg>
                        <?php echo htmlspecialchars($product['artist_location']); ?>
                    </p>
                <?php endif; ?>
                
                <?php if ($product['artist_bio']): ?>
                    <p class="text-gray-700">
                        <?php echo nl2br(htmlspecialchars($product['artist_bio'])); ?>
                    </p>
                <?php endif; ?>
            </div>
            
            <a href="artisan_marketplace.php?artist=<?php echo $product['artist_id']; ?>" 
               class="btn-secondary whitespace-nowrap">
                View More Products
            </a>
        </div>
    </div>

    <!-- Reviews Section -->
    <?php if (!empty($reviews)): ?>
        <div class="mt-16">
            <h2 class="text-2xl font-heading font-bold text-gray-900 mb-8">Customer Reviews</h2>
            
            <div class="space-y-6">
                <?php foreach ($reviews as $review): ?>
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <div class="flex items-start space-x-4">
                            <img src="<?php echo $review['profile_image'] ?: '../assets/images/default-avatar.png'; ?>" 
                                 alt="<?php echo htmlspecialchars($review['first_name']); ?>" 
                                 class="w-12 h-12 rounded-full object-cover">
                            
                            <div class="flex-1">
                                <div class="flex items-center justify-between mb-2">
                                    <h4 class="font-semibold text-gray-900">
                                        <?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?>
                                    </h4>
                                    <span class="text-sm text-gray-500">
                                        <?php echo formatDate($review['created_at']); ?>
                                    </span>
                                </div>
                                
                                <div class="flex items-center mb-3">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <svg class="w-4 h-4 <?php echo $i <= $review['rating'] ? 'text-yellow-400' : 'text-gray-300'; ?>" 
                                             fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                        </svg>
                                    <?php endfor; ?>
                                </div>
                                
                                <p class="text-gray-700">
                                    <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Related Products -->
    <?php if (!empty($related_products)): ?>
        <div class="mt-16">
            <h2 class="text-2xl font-heading font-bold text-gray-900 mb-8">More from this Artist</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach ($related_products as $related): ?>
                    <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow">
                        <img src="<?php echo !empty($related['images']) ? htmlspecialchars($related['images'][0]) : '../assets/images/product-placeholder.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($related['name']); ?>" 
                             class="w-full h-48 object-cover">
                        
                        <div class="p-4">
                            <h3 class="font-semibold text-gray-900 mb-2">
                                <?php echo htmlspecialchars($related['name']); ?>
                            </h3>
                            
                            <p class="text-primary font-bold mb-3">
                                <?php echo formatPrice($related['price']); ?>
                            </p>
                            
                            <a href="product_details.php?id=<?php echo $related['id']; ?>" 
                               class="btn-primary w-full text-center text-sm">
                                View Details
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function changeMainImage(src, element) {
    document.getElementById('mainImage').src = src;
    
    // Update active thumbnail
    document.querySelectorAll('.grid img').forEach(img => {
        img.classList.remove('ring-2', 'ring-primary');
    });
    element.classList.add('ring-2', 'ring-primary');
}

function addToCart(productId) {
    const quantity = document.getElementById('quantity').value;
    
    fetch('../api/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'add',
            product_id: productId,
            quantity: parseInt(quantity)
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            updateCartCount();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error adding to cart', 'error');
    });
}

function toggleWishlist(productId) {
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
            
            // Update wishlist button
            const btn = document.getElementById('wishlistBtn');
            const svg = btn.querySelector('svg');
            svg.setAttribute('fill', data.in_wishlist ? 'currentColor' : 'none');
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error updating wishlist', 'error');
    });
}

function showNotification(message, type) {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 ${type === 'success' ? 'bg-green-500' : 'bg-red-500'} text-white`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Remove after 3 seconds
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

function updateCartCount() {
    // Update cart count in header if it exists
    fetch('../api/cart.php')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const cartCount = document.getElementById('cartCount');
            if (cartCount) {
                cartCount.textContent = data.count;
            }
        }
    })
    .catch(error => console.error('Error updating cart count:', error));
}
</script>

<?php require_once '../includes/footer.php'; ?>

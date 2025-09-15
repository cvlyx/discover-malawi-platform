<?php
require_once '../config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

require_once '../includes/header.php';

$user_id = $_SESSION['user_id'];

try {
    $db = getDB();
    
    // Get user's wishlist items
    $stmt = $db->prepare("SELECT w.*, p.name, p.price, p.images, p.description,
                         a.specialization, u.first_name as artist_first_name, u.last_name as artist_last_name
                         FROM wishlist w
                         JOIN products p ON w.product_id = p.id
                         JOIN artists a ON p.artist_id = a.id
                         JOIN users u ON a.user_id = u.id
                         WHERE w.user_id = ?
                         ORDER BY w.created_at DESC");
    $stmt->execute([$user_id]);
    $wishlist_items = $stmt->fetchAll();
    
} catch (Exception $e) {
    handleError($e->getMessage());
    $wishlist_items = [];
}
?>

<div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">My Wishlist</h1>
            <p class="text-gray-600">Save your favorite artisan products for later</p>
        </div>

        <?php if (empty($wishlist_items)): ?>
            <!-- Empty Wishlist State -->
            <div class="bg-white rounded-lg shadow-sm p-12 text-center">
                <svg class="w-24 h-24 text-gray-300 mx-auto mb-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                </svg>
                <h2 class="text-2xl font-semibold text-gray-900 mb-4">Your Wishlist is Empty</h2>
                <p class="text-gray-600 mb-8">Start adding products you love to your wishlist!</p>
                <a href="artisan_marketplace.php" class="bg-primary text-white px-6 py-3 rounded-md hover:bg-primary-dark transition-colors">
                    Browse Products
                </a>
            </div>
        <?php else: ?>
            <!-- Wishlist Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($wishlist_items as $item): ?>
                    <div class="bg-white rounded-lg shadow-sm overflow-hidden hover:shadow-md transition-shadow group">
                        <div class="relative">
                            <?php 
                            $images = json_decode($item['images'], true) ?: [];
                            $main_image = !empty($images) ? $images[0] : 'https://via.placeholder.com/300x200?text=Product';
                            ?>
                            <img src="<?php echo strpos($main_image, 'http') === 0 ? htmlspecialchars($main_image) : '../' . htmlspecialchars($main_image); ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                 class="w-full h-48 object-cover group-hover:scale-105 transition-transform duration-300">
                            
                            <!-- Remove from Wishlist Button -->
                            <button onclick="removeFromWishlist(<?php echo $item['product_id']; ?>)" 
                                    class="absolute top-2 right-2 w-8 h-8 bg-white rounded-full shadow-md flex items-center justify-center hover:bg-red-50 transition-colors">
                                <svg class="w-4 h-4 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                </svg>
                            </button>
                        </div>
                        
                        <div class="p-4">
                            <h3 class="font-semibold text-lg mb-2">
                                <a href="product_details.php?id=<?php echo $item['product_id']; ?>" 
                                   class="hover:text-primary transition-colors">
                                    <?php echo htmlspecialchars($item['name']); ?>
                                </a>
                            </h3>
                            
                            <p class="text-gray-600 text-sm mb-2">
                                By <?php echo htmlspecialchars($item['artist_first_name'] . ' ' . $item['artist_last_name']); ?>
                            </p>
                            
                            <p class="text-gray-500 text-sm mb-3"><?php echo htmlspecialchars($item['specialization']); ?></p>
                            
                            <div class="flex items-center justify-between">
                                <span class="text-2xl font-bold text-primary">
                                    $<?php echo number_format($item['price'], 2); ?>
                                </span>
                                
                                <button onclick="addToCart(<?php echo $item['product_id']; ?>)" 
                                        class="bg-primary text-white px-4 py-2 rounded-md hover:bg-primary-dark transition-colors text-sm">
                                    Add to Cart
                                </button>
                            </div>
                            
                            <p class="text-gray-500 text-xs mt-2">
                                Added <?php echo date('M j, Y', strtotime($item['created_at'])); ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Wishlist Actions -->
            <div class="mt-8 text-center">
                <button onclick="clearWishlist()" 
                        class="text-red-600 hover:text-red-800 font-medium">
                    Clear All Wishlist Items
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function removeFromWishlist(productId) {
    fetch('../api/wishlist.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'remove',
            product_id: productId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Error removing item from wishlist');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred');
    });
}

function addToCart(productId) {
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
            alert('Added to cart!');
        } else {
            alert(data.message || 'Error adding to cart');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred');
    });
}

function clearWishlist() {
    if (confirm('Are you sure you want to remove all items from your wishlist?')) {
        fetch('../api/wishlist.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'clear'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Error clearing wishlist');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred');
        });
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

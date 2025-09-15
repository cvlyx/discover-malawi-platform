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
    
    // Get cart items with product and artist details
    $stmt = $db->prepare("
        SELECT c.*, p.id as product_id, p.name, p.price, p.images, p.stock_quantity,
               a.specialization, u.first_name, u.last_name
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        JOIN artists a ON p.artist_id = a.id 
        JOIN users u ON a.user_id = u.id
        WHERE c.user_id = ? AND p.is_available = 1
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll();
    
    // Process cart items and calculate totals
    $subtotal = 0;
    $total_items = 0;
    
    foreach ($cart_items as $item) {
        $subtotal += $item['price'] * $item['quantity'];
        $total_items += $item['quantity'];
    }
    
    $shipping = $subtotal > 100 ? 0 : 15; // Free shipping over $100
    $tax = $subtotal * 0.08; // 8% tax
    $total = $subtotal + $shipping + $tax;
    
} catch (Exception $e) {
    handleError($e->getMessage());
    $cart_items = [];
    $subtotal = 0;
    $total_items = 0;
    $shipping = 0;
    $tax = 0;
    $total = 0;
}
?>

<div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Shopping Cart</h1>
            <p class="text-gray-600">Review your selected artisan products</p>
        </div>

        <?php if (empty($cart_items)): ?>
            <!-- Empty Cart State -->
            <div class="bg-white rounded-lg shadow-sm p-12 text-center">
                <svg class="w-24 h-24 text-gray-300 mx-auto mb-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
                <h2 class="text-2xl font-semibold text-gray-900 mb-4">Your Cart is Empty</h2>
                <p class="text-gray-600 mb-8">Discover amazing handcrafted products from Malawian artisans!</p>
                <a href="artisan_marketplace.php" class="bg-primary text-white px-6 py-3 rounded-md hover:bg-primary-dark transition-colors">
                    Shop Artisan Products
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Cart Items -->
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                        <div class="p-6 border-b border-gray-200">
                            <h2 class="text-xl font-semibold">Cart Items (<?php echo $total_items; ?>)</h2>
                        </div>
                        
                        <div class="divide-y divide-gray-200">
                            <?php foreach ($cart_items as $item): ?>
                                <div class="p-6 flex items-center space-x-4">
                                    <!-- Product Image -->
                                    <?php
                                    $images = json_decode($item['images'], true);
                                    $main_image = !empty($images) ? $images[0] : 'https://via.placeholder.com/100x100?text=Product';
                                    ?>
                                    <img src="<?php echo strpos($main_image, 'http') === 0 ? htmlspecialchars($main_image) : '../' . htmlspecialchars($main_image); ?>" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                         class="w-20 h-20 rounded-lg object-cover">
                                    
                                    <!-- Product Details -->
                                    <div class="flex-1">
                                        <h3 class="font-semibold text-lg">
                                            <a href="product_details.php?id=<?php echo $item['product_id']; ?>" 
                                               class="hover:text-primary transition-colors">
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </a>
                                        </h3>
                                        <p class="text-gray-600 text-sm">
                                            By <?php echo htmlspecialchars($item['first_name'] . ' ' . $item['last_name']); ?>
                                        </p>
                                        <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($item['specialization']); ?></p>
                                        <p class="text-lg font-semibold text-primary mt-1">
                                            $<?php echo number_format($item['price'], 2); ?>
                                        </p>
                                    </div>
                                    
                                    <!-- Quantity Controls -->
                                    <div class="flex items-center space-x-2">
                                        <button onclick="updateQuantity(<?php echo $item['id']; ?>, <?php echo $item['quantity'] - 1; ?>)" 
                                                class="w-8 h-8 rounded-full border border-gray-300 flex items-center justify-center hover:bg-gray-50"
                                                <?php echo $item['quantity'] <= 1 ? 'disabled' : ''; ?>>
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/>
                                            </svg>
                                        </button>
                                        
                                        <span class="w-12 text-center font-medium"><?php echo $item['quantity']; ?></span>
                                        
                                        <button onclick="updateQuantity(<?php echo $item['id']; ?>, <?php echo $item['quantity'] + 1; ?>)" 
                                                class="w-8 h-8 rounded-full border border-gray-300 flex items-center justify-center hover:bg-gray-50"
                                                <?php echo $item['quantity'] >= $item['stock_quantity'] ? 'disabled' : ''; ?>>
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                            </svg>
                                        </button>
                                    </div>
                                    
                                    <!-- Item Total -->
                                    <div class="text-right">
                                        <p class="font-semibold text-lg">
                                            $<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                                        </p>
                                        <button onclick="removeFromCart(<?php echo $item['id']; ?>)" 
                                                class="text-red-600 hover:text-red-800 text-sm mt-1">
                                            Remove
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Order Summary -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-lg shadow-sm p-6 sticky top-4">
                        <h2 class="text-xl font-semibold mb-6">Order Summary</h2>
                        
                        <div class="space-y-4 mb-6">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Subtotal (<?php echo $total_items; ?> items)</span>
                                <span class="font-medium">$<?php echo number_format($subtotal, 2); ?></span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Shipping</span>
                                <span class="font-medium">
                                    <?php if ($shipping == 0): ?>
                                        <span class="text-green-600">Free</span>
                                    <?php else: ?>
                                        $<?php echo number_format($shipping, 2); ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Tax</span>
                                <span class="font-medium">$<?php echo number_format($tax, 2); ?></span>
                            </div>
                            
                            <hr class="border-gray-200">
                            
                            <div class="flex justify-between text-lg font-semibold">
                                <span>Total</span>
                                <span class="text-primary">$<?php echo number_format($total, 2); ?></span>
                            </div>
                        </div>
                        
                        <?php if ($subtotal < 100): ?>
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                                <p class="text-blue-800 text-sm">
                                    <svg class="w-4 h-4 inline mr-1" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                    </svg>
                                    Add $<?php echo number_format(100 - $subtotal, 2); ?> more for free shipping!
                                </p>
                            </div>
                        <?php endif; ?>
                        
                        <button onclick="proceedToCheckout()" 
                                class="w-full bg-primary text-white py-3 px-4 rounded-md hover:bg-primary-dark transition-colors font-medium mb-4">
                            Proceed to Checkout
                        </button>
                        
                        <a href="artisan_marketplace.php" 
                           class="block text-center text-primary hover:text-primary-dark font-medium">
                            Continue Shopping
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function updateQuantity(cartId, newQuantity) {
    if (newQuantity < 1) return;
    
    fetch('../api/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'update',
            cart_id: cartId,
            quantity: newQuantity
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Error updating quantity');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred');
    });
}

function removeFromCart(cartId) {
    if (confirm('Remove this item from your cart?')) {
        fetch('../api/cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'remove',
                cart_id: cartId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Error removing item');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred');
        });
    }
}

function proceedToCheckout() {
    window.location.href = 'checkout.php';
}
</script>

<?php require_once '../includes/footer.php'; ?>

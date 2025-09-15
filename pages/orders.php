<?php
require_once '../config/config.php';
require_once '../includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    $db = getDB();
    
    // Get user's orders with order items and product details
    $stmt = $db->prepare("SELECT o.*, oi.product_id, oi.quantity, oi.price as item_price,
                         p.name as product_name, p.images,
                         a.specialization, u.first_name as artist_first_name, u.last_name as artist_last_name
                         FROM orders o
                         JOIN order_items oi ON o.id = oi.order_id
                         JOIN products p ON oi.product_id = p.id
                         JOIN artists a ON p.artist_id = a.id
                         JOIN users u ON a.user_id = u.id
                         WHERE o.user_id = ?
                         ORDER BY o.created_at DESC");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll();
    
} catch (Exception $e) {
    handleError($e->getMessage());
    $orders = [];
}
?>

<div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">My Orders</h1>
            <p class="text-gray-600">Track your artisan product orders and purchase history</p>
        </div>

        <?php if (empty($orders)): ?>
            <!-- No Orders State -->
            <div class="bg-white rounded-lg shadow-sm p-12 text-center">
                <svg class="w-24 h-24 text-gray-300 mx-auto mb-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
                <h2 class="text-2xl font-semibold text-gray-900 mb-4">No Orders Yet</h2>
                <p class="text-gray-600 mb-8">You haven't made any purchases yet. Explore our artisan marketplace!</p>
                <a href="artisan_marketplace.php" class="bg-primary text-white px-6 py-3 rounded-md hover:bg-primary-dark transition-colors">
                    Shop Artisan Products
                </a>
            </div>
        <?php else: ?>
            <!-- Orders List -->
            <div class="space-y-6">
                <?php foreach ($orders as $order): ?>
                    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                        <div class="md:flex">
                            <!-- Product Image -->
                            <div class="md:w-1/4">
                                <?php
                                $images = json_decode($order['images'], true);
                                $main_image = !empty($images) ? $images[0] : 'https://via.placeholder.com/300x200?text=Product';
                                ?>
                                <img src="<?php echo strpos($main_image, 'http') === 0 ? htmlspecialchars($main_image) : '../' . htmlspecialchars($main_image); ?>" 
                                     alt="<?php echo htmlspecialchars($order['product_name']); ?>" 
                                     class="w-full h-48 md:h-full object-cover">
                            </div>
                            
                            <!-- Order Details -->
                            <div class="md:w-3/4 p-6">
                                <div class="flex justify-between items-start mb-4">
                                    <div>
                                        <h3 class="text-xl font-semibold text-gray-900 mb-2">
                                            <?php echo htmlspecialchars($order['product_name']); ?>
                                        </h3>
                                        <p class="text-gray-600 mb-2">
                                            By <?php echo htmlspecialchars($order['artist_first_name'] . ' ' . $order['artist_last_name']); ?>
                                        </p>
                                        <p class="text-sm text-gray-500"><?php echo htmlspecialchars($order['specialization']); ?></p>
                                    </div>
                                    
                                    <!-- Status Badge -->
                                    <span class="px-3 py-1 rounded-full text-sm font-medium <?php 
                                        echo $order['status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                                            ($order['status'] === 'shipped' ? 'bg-blue-100 text-blue-800' :
                                            ($order['status'] === 'processing' ? 'bg-yellow-100 text-yellow-800' : 
                                            ($order['status'] === 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800'))); 
                                    ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </div>
                                
                                <!-- Order Information -->
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4 text-sm">
                                    <div>
                                        <span class="text-gray-500">Order ID:</span>
                                        <p class="font-medium">#<?php echo $order['id']; ?></p>
                                    </div>
                                    <div>
                                        <span class="text-gray-500">Quantity:</span>
                                        <p class="font-medium"><?php echo $order['quantity']; ?></p>
                                    </div>
                                    <div>
                                        <span class="text-gray-500">Order Date:</span>
                                        <p class="font-medium"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></p>
                                    </div>
                                    <div>
                                        <span class="text-gray-500">Total:</span>
                                        <p class="font-medium text-lg">$<?php echo number_format($order['total_amount'], 2); ?></p>
                                    </div>
                                </div>
                                
                                <!-- Shipping Address -->
                                <?php if (!empty($order['shipping_address'])): ?>
                                    <div class="mb-4">
                                        <span class="text-gray-500 text-sm">Shipping Address:</span>
                                        <p class="text-sm"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Tracking Information -->
                                <?php if (!empty($order['tracking_number'])): ?>
                                    <div class="mb-4">
                                        <span class="text-gray-500 text-sm">Tracking Number:</span>
                                        <p class="font-medium"><?php echo htmlspecialchars($order['tracking_number']); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Actions -->
                                <div class="flex space-x-4">
                                    <a href="product_details.php?id=<?php echo $order['product_id']; ?>" 
                                       class="text-primary hover:text-primary-dark font-medium">
                                        View Product
                                    </a>
                                    
                                    <?php if ($order['status'] === 'completed'): ?>
                                        <a href="leave_product_review.php?order_id=<?php echo $order['id']; ?>" 
                                           class="text-primary hover:text-primary-dark font-medium">
                                            Leave Review
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if ($order['status'] === 'processing'): ?>
                                        <button onclick="cancelOrder(<?php echo $order['id']; ?>)" 
                                                class="text-red-600 hover:text-red-800 font-medium">
                                            Cancel Order
                                        </button>
                                    <?php endif; ?>
                                    
                                    <a href="order_details.php?id=<?php echo $order['id']; ?>" 
                                       class="text-gray-600 hover:text-gray-800 font-medium">
                                        Order Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function cancelOrder(orderId) {
    if (confirm('Are you sure you want to cancel this order?')) {
        fetch('../api/orders.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'cancel',
                order_id: orderId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Error cancelling order');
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

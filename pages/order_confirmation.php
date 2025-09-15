<?php
$page_title = "Order Confirmation";
require_once '../config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$order_number = $_GET['order'] ?? '';

if (empty($order_number)) {
    redirect('user_profile.php');
}

try {
    $db = getDB();
    
    // Get order details
    $stmt = $db->prepare("
        SELECT o.*, u.first_name, u.last_name, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.order_number = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_number, $_SESSION['user_id']]);
    $order = $stmt->fetch();
    
    if (!$order) {
        redirect('user_profile.php');
    }
    
    // Get order items
    $stmt = $db->prepare("
        SELECT oi.*, p.name, p.images, a.business_name 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        JOIN artists a ON p.artist_id = a.user_id 
        WHERE oi.order_id = ?
        ORDER BY oi.id
    ");
    $stmt->execute([$order['id']]);
    $order_items = $stmt->fetchAll();
    
    foreach ($order_items as &$item) {
        $item['images'] = json_decode($item['images'], true) ?: [];
    }
    
    $shipping_address = json_decode($order['shipping_address'], true);
    
} catch (Exception $e) {
    handleError($e->getMessage());
    redirect('user_profile.php');
}

require_once '../includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Success Message -->
        <div class="bg-green-50 border border-green-200 rounded-lg p-8 mb-8 text-center">
            <div class="flex justify-center mb-4">
                <svg class="w-16 h-16 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h1 class="text-3xl font-heading font-bold text-green-900 mb-2">Order Confirmed!</h1>
            <p class="text-lg text-green-700 mb-4">
                Thank you for your order. We've received your payment and will process your order shortly.
            </p>
            <p class="text-green-600">
                Order Number: <span class="font-semibold"><?php echo htmlspecialchars($order['order_number']); ?></span>
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Order Details -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-heading font-bold text-gray-900 mb-6">Order Details</h2>
                
                <div class="space-y-4">
                    <div>
                        <span class="text-sm font-medium text-gray-500">Order Number:</span>
                        <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($order['order_number']); ?></p>
                    </div>
                    
                    <div>
                        <span class="text-sm font-medium text-gray-500">Order Date:</span>
                        <p class="text-gray-900"><?php echo formatDate($order['created_at']); ?></p>
                    </div>
                    
                    <div>
                        <span class="text-sm font-medium text-gray-500">Status:</span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                    
                    <div>
                        <span class="text-sm font-medium text-gray-500">Payment Method:</span>
                        <p class="text-gray-900"><?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?></p>
                    </div>
                    
                    <div>
                        <span class="text-sm font-medium text-gray-500">Payment Status:</span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                            <?php echo ucfirst($order['payment_status']); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Shipping Address -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-heading font-bold text-gray-900 mb-6">Shipping Address</h2>
                
                <div class="text-gray-900">
                    <p class="font-medium"><?php echo htmlspecialchars($shipping_address['first_name'] . ' ' . $shipping_address['last_name']); ?></p>
                    <p><?php echo htmlspecialchars($shipping_address['address_line1']); ?></p>
                    <?php if (!empty($shipping_address['address_line2'])): ?>
                        <p><?php echo htmlspecialchars($shipping_address['address_line2']); ?></p>
                    <?php endif; ?>
                    <p>
                        <?php echo htmlspecialchars($shipping_address['city']); ?>, 
                        <?php echo htmlspecialchars($shipping_address['state']); ?> 
                        <?php echo htmlspecialchars($shipping_address['postal_code']); ?>
                    </p>
                    <p><?php echo htmlspecialchars($shipping_address['country']); ?></p>
                    <?php if (!empty($shipping_address['phone'])): ?>
                        <p class="mt-2 text-sm text-gray-600">Phone: <?php echo htmlspecialchars($shipping_address['phone']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Order Items -->
        <div class="bg-white rounded-lg shadow-md mt-8">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-heading font-bold text-gray-900">Order Items</h2>
            </div>
            
            <div class="divide-y divide-gray-200">
                <?php foreach ($order_items as $item): ?>
                    <div class="p-6">
                        <div class="flex items-center space-x-4">
                            <img src="<?php echo !empty($item['images']) ? htmlspecialchars($item['images'][0]) : '../assets/images/product-placeholder.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                 class="w-16 h-16 object-cover rounded-lg">
                            
                            <div class="flex-1">
                                <h3 class="text-lg font-medium text-gray-900">
                                    <?php echo htmlspecialchars($item['name']); ?>
                                </h3>
                                <p class="text-sm text-gray-600">
                                    by <?php echo htmlspecialchars($item['business_name']); ?>
                                </p>
                                <p class="text-sm text-gray-500 mt-1">
                                    Quantity: <?php echo $item['quantity']; ?>
                                </p>
                            </div>
                            
                            <div class="text-right">
                                <p class="text-lg font-semibold text-gray-900">
                                    <?php echo formatPrice($item['total']); ?>
                                </p>
                                <p class="text-sm text-gray-600">
                                    <?php echo formatPrice($item['price']); ?> each
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Order Summary -->
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Subtotal:</span>
                        <span class="font-medium"><?php echo formatPrice($order['subtotal']); ?></span>
                    </div>
                    
                    <div class="flex justify-between">
                        <span class="text-gray-600">Shipping:</span>
                        <span class="font-medium">
                            <?php echo $order['shipping_cost'] > 0 ? formatPrice($order['shipping_cost']) : 'Free'; ?>
                        </span>
                    </div>
                    
                    <div class="flex justify-between">
                        <span class="text-gray-600">Tax:</span>
                        <span class="font-medium"><?php echo formatPrice($order['tax_amount']); ?></span>
                    </div>
                    
                    <div class="border-t border-gray-300 pt-2">
                        <div class="flex justify-between items-center">
                            <span class="text-lg font-semibold text-gray-900">Total:</span>
                            <span class="text-2xl font-bold text-primary">
                                <?php echo formatPrice($order['total_amount']); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- What's Next -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mt-8">
            <h3 class="text-lg font-semibold text-blue-900 mb-4">What happens next?</h3>
            <div class="space-y-3 text-blue-800">
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0 w-6 h-6 bg-blue-600 text-white rounded-full flex items-center justify-center text-sm font-bold">1</div>
                    <p>We'll send you an email confirmation with your order details</p>
                </div>
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0 w-6 h-6 bg-blue-600 text-white rounded-full flex items-center justify-center text-sm font-bold">2</div>
                    <p>Our artisans will carefully prepare your items for shipping</p>
                </div>
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0 w-6 h-6 bg-blue-600 text-white rounded-full flex items-center justify-center text-sm font-bold">3</div>
                    <p>You'll receive tracking information once your order ships</p>
                </div>
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0 w-6 h-6 bg-blue-600 text-white rounded-full flex items-center justify-center text-sm font-bold">4</div>
                    <p>Your authentic Malawian treasures will arrive at your doorstep</p>
                </div>
            </div>
        </div>
        
        <!-- Actions -->
        <div class="flex flex-col sm:flex-row gap-4 justify-center mt-8">
            <a href="user_profile.php" class="btn-primary">
                View My Orders
            </a>
            <a href="artisan_marketplace.php" class="btn-secondary">
                Continue Shopping
            </a>
            <a href="../pages/contact.php" class="btn-outline">
                Contact Support
            </a>
        </div>
        
        <!-- Email Notice -->
        <div class="text-center mt-8 p-4 bg-gray-100 rounded-lg">
            <p class="text-sm text-gray-600">
                A confirmation email has been sent to <span class="font-medium"><?php echo htmlspecialchars($order['email']); ?></span>
            </p>
            <p class="text-xs text-gray-500 mt-1">
                Please check your spam folder if you don't see it in your inbox
            </p>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

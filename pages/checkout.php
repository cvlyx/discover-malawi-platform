<?php
$page_title = "Checkout";
require_once '../config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user_id = $_SESSION['user_id'];
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'place_order') {
        // Get form data
        $shipping_address = [
            'first_name' => trim($_POST['shipping_first_name'] ?? ''),
            'last_name' => trim($_POST['shipping_last_name'] ?? ''),
            'address_line1' => trim($_POST['shipping_address1'] ?? ''),
            'city' => trim($_POST['shipping_city'] ?? ''),
            'state' => trim($_POST['shipping_state'] ?? ''),
            'postal_code' => trim($_POST['shipping_postal_code'] ?? ''),
            'country' => trim($_POST['shipping_country'] ?? ''),
            'phone' => trim($_POST['shipping_phone'] ?? '')
        ];
        
        $payment_method = $_POST['payment_method'] ?? '';
        $special_instructions = trim($_POST['special_instructions'] ?? '');
        
        // Basic validation
        if (empty($shipping_address['first_name']) || empty($shipping_address['last_name']) || 
            empty($shipping_address['address_line1']) || empty($payment_method)) {
            $error_message = 'Please fill in all required fields.';
        } else {
            try {
                $db = getDB();
                $db->beginTransaction();
                
                // Get cart items
                $stmt = $db->prepare("
                    SELECT c.*, p.name, p.price, p.stock_quantity 
                    FROM cart c 
                    JOIN products p ON c.product_id = p.id 
                    WHERE c.user_id = ? AND p.is_available = 1
                ");
                $stmt->execute([$user_id]);
                $cart_items = $stmt->fetchAll();
                
                if (empty($cart_items)) {
                    throw new Exception('Your cart is empty');
                }
                
                // Calculate totals
                $subtotal = 0;
                foreach ($cart_items as $item) {
                    $subtotal += $item['price'] * $item['quantity'];
                    if ($item['quantity'] > $item['stock_quantity']) {
                        throw new Exception("Not enough stock for {$item['name']}");
                    }
                }
                
                $shipping_cost = $subtotal > 100 ? 0 : 15;
                $tax_amount = $subtotal * 0.16;
                $total_amount = $subtotal + $shipping_cost + $tax_amount;
                
                // Generate order number
                $order_number = 'DM' . date('Y') . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
                
                // Create order
                $stmt = $db->prepare("
                    INSERT INTO orders (
                        user_id, order_number, subtotal, shipping_cost, tax_amount, total_amount,
                        shipping_address, billing_address, payment_method, special_instructions,
                        status, payment_status, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', NOW())
                ");
                
                $stmt->execute([
                    $user_id, $order_number, $subtotal, $shipping_cost, $tax_amount, $total_amount,
                    json_encode($shipping_address), json_encode($shipping_address), $payment_method, $special_instructions
                ]);
                
                $order_id = $db->lastInsertId();
                
                // Create order items and update stock
                foreach ($cart_items as $item) {
                    $stmt = $db->prepare("
                        INSERT INTO order_items (order_id, product_id, quantity, price, total)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $order_id, $item['product_id'], $item['quantity'], 
                        $item['price'], $item['price'] * $item['quantity']
                    ]);
                    
                    // Update product stock
                    $stmt = $db->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
                    $stmt->execute([$item['quantity'], $item['product_id']]);
                }
                
                // Clear cart
                $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->execute([$user_id]);
                
                $db->commit();
                
                // Redirect to order confirmation
                redirect("order_confirmation.php?order=" . urlencode($order_number));
                
            } catch (Exception $e) {
                $db->rollback();
                handleError($e->getMessage());
                $error_message = $e->getMessage();
            }
        }
    }
}

try {
    $db = getDB();
    
    // Get user info
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    // Get cart items
    $stmt = $db->prepare("
        SELECT c.*, p.name, p.price, p.images, a.business_name
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        JOIN artists a ON p.artist_id = a.user_id 
        WHERE c.user_id = ? AND p.is_available = 1
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll();
    
    if (empty($cart_items)) {
        redirect('cart.php');
    }
    
    // Calculate totals
    $subtotal = 0;
    $total_items = 0;
    
    foreach ($cart_items as &$item) {
        $item['images'] = json_decode($item['images'], true) ?: [];
        $item['item_total'] = $item['price'] * $item['quantity'];
        $subtotal += $item['item_total'];
        $total_items += $item['quantity'];
    }
    
    $shipping_cost = $subtotal > 100 ? 0 : 15;
    $tax_amount = $subtotal * 0.16;
    $total = $subtotal + $shipping_cost + $tax_amount;
    
} catch (Exception $e) {
    handleError($e->getMessage());
    redirect('cart.php');
}

require_once '../includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8">
            <h1 class="text-3xl font-heading font-bold text-gray-900 mb-2">Checkout</h1>
            <div class="flex items-center space-x-2 text-sm text-gray-600">
                <a href="cart.php" class="hover:text-primary">Cart</a>
                <span>→</span>
                <span class="text-gray-900 font-medium">Checkout</span>
            </div>
        </div>

        <?php if ($error_message): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <input type="hidden" name="action" value="place_order">
            
            <div class="lg:col-span-2 space-y-8">
                <!-- Shipping Address -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-6">Shipping Address</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="shipping_first_name" class="block text-sm font-medium text-gray-700 mb-2">First Name *</label>
                            <input type="text" id="shipping_first_name" name="shipping_first_name" 
                                   value="<?php echo htmlspecialchars($user['first_name']); ?>" 
                                   required class="form-input w-full">
                        </div>
                        
                        <div>
                            <label for="shipping_last_name" class="block text-sm font-medium text-gray-700 mb-2">Last Name *</label>
                            <input type="text" id="shipping_last_name" name="shipping_last_name" 
                                   value="<?php echo htmlspecialchars($user['last_name']); ?>" 
                                   required class="form-input w-full">
                        </div>
                    </div>
                    
                    <div class="mt-6">
                        <label for="shipping_address1" class="block text-sm font-medium text-gray-700 mb-2">Address *</label>
                        <input type="text" id="shipping_address1" name="shipping_address1" 
                               required class="form-input w-full">
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
                        <div>
                            <label for="shipping_city" class="block text-sm font-medium text-gray-700 mb-2">City *</label>
                            <input type="text" id="shipping_city" name="shipping_city" 
                                   required class="form-input w-full">
                        </div>
                        
                        <div>
                            <label for="shipping_state" class="block text-sm font-medium text-gray-700 mb-2">State *</label>
                            <input type="text" id="shipping_state" name="shipping_state" 
                                   required class="form-input w-full">
                        </div>
                        
                        <div>
                            <label for="shipping_postal_code" class="block text-sm font-medium text-gray-700 mb-2">Postal Code *</label>
                            <input type="text" id="shipping_postal_code" name="shipping_postal_code" 
                                   required class="form-input w-full">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                        <div>
                            <label for="shipping_country" class="block text-sm font-medium text-gray-700 mb-2">Country *</label>
                            <select id="shipping_country" name="shipping_country" required class="form-select w-full">
                                <option value="">Select Country</option>
                                <option value="MW" selected>Malawi</option>
                                <option value="US">United States</option>
                                <option value="GB">United Kingdom</option>
                                <option value="CA">Canada</option>
                                <option value="AU">Australia</option>
                                <option value="ZA">South Africa</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="shipping_phone" class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                            <input type="tel" id="shipping_phone" name="shipping_phone" 
                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                   class="form-input w-full">
                        </div>
                    </div>
                </div>
                
                <!-- Payment Method -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-6">Payment Method</h2>
                    
                    <div class="space-y-4">
                        <label class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                            <input type="radio" name="payment_method" value="credit_card" class="form-radio" required>
                            <span class="ml-3 font-medium">Credit/Debit Card</span>
                        </label>
                        
                        <label class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                            <input type="radio" name="payment_method" value="paypal" class="form-radio" required>
                            <span class="ml-3 font-medium">PayPal</span>
                        </label>
                        
                        <label class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                            <input type="radio" name="payment_method" value="mobile_money" class="form-radio" required>
                            <span class="ml-3 font-medium">Mobile Money</span>
                        </label>
                    </div>
                </div>
                
                <!-- Special Instructions -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-6">Special Instructions</h2>
                    <textarea name="special_instructions" rows="4" 
                              class="form-textarea w-full" 
                              placeholder="Any special delivery instructions..."></textarea>
                </div>
            </div>
            
            <!-- Order Summary -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-md p-6 sticky top-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-6">Order Summary</h2>
                    
                    <div class="space-y-4 mb-6">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="flex items-center space-x-3">
                                <img src="<?php echo !empty($item['images']) ? htmlspecialchars($item['images'][0]) : '../assets/images/product-placeholder.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                     class="w-12 h-12 object-cover rounded">
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900 truncate">
                                        <?php echo htmlspecialchars($item['name']); ?>
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        Qty: <?php echo $item['quantity']; ?>
                                    </p>
                                </div>
                                <p class="text-sm font-medium text-gray-900">
                                    <?php echo formatPrice($item['item_total']); ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="border-t border-gray-200 pt-6 space-y-4">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Subtotal</span>
                            <span class="font-medium"><?php echo formatPrice($subtotal); ?></span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-600">Shipping</span>
                            <span class="font-medium">
                                <?php echo $shipping_cost > 0 ? formatPrice($shipping_cost) : 'Free'; ?>
                            </span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-600">Tax</span>
                            <span class="font-medium"><?php echo formatPrice($tax_amount); ?></span>
                        </div>
                        
                        <div class="border-t border-gray-200 pt-4">
                            <div class="flex justify-between items-center">
                                <span class="text-lg font-semibold text-gray-900">Total</span>
                                <span class="text-2xl font-bold text-primary">
                                    <?php echo formatPrice($total); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-primary w-full mt-6">
                        Place Order
                    </button>
                    
                    <div class="mt-4 text-center">
                        <a href="cart.php" class="text-sm text-gray-600 hover:text-primary">
                            ← Back to Cart
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<?php
require_once '../config/config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to manage your cart']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$user_id = $_SESSION['user_id'];

try {
    $db = getDB();
    
    switch ($method) {
        case 'GET':
            // Get cart items
            $stmt = $db->prepare("
                SELECT c.*, p.name, p.price, p.images, p.stock_quantity, a.business_name 
                FROM cart c 
                JOIN products p ON c.product_id = p.id 
                JOIN artists a ON p.artist_id = a.user_id 
                WHERE c.user_id = ? AND p.is_available = 1
                ORDER BY c.created_at DESC
            ");
            $stmt->execute([$user_id]);
            $items = $stmt->fetchAll();
            
            // Calculate totals
            $subtotal = 0;
            foreach ($items as &$item) {
                $item['images'] = json_decode($item['images'], true) ?: [];
                $item['total'] = $item['price'] * $item['quantity'];
                $subtotal += $item['total'];
            }
            
            echo json_encode([
                'success' => true,
                'items' => $items,
                'subtotal' => $subtotal,
                'count' => count($items)
            ]);
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            $action = $input['action'] ?? '';
            
            switch ($action) {
                case 'add':
                    $product_id = intval($input['product_id'] ?? 0);
                    $quantity = intval($input['quantity'] ?? 1);
                    
                    if (!$product_id || $quantity < 1) {
                        throw new Exception('Invalid product or quantity');
                    }
                    
                    // Check if product exists and is available
                    $stmt = $db->prepare("SELECT stock_quantity FROM products WHERE id = ? AND is_available = 1");
                    $stmt->execute([$product_id]);
                    $product = $stmt->fetch();
                    
                    if (!$product) {
                        throw new Exception('Product not found or unavailable');
                    }
                    
                    // Check if item already in cart
                    $stmt = $db->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
                    $stmt->execute([$user_id, $product_id]);
                    $existing = $stmt->fetch();
                    
                    if ($existing) {
                        $new_quantity = $existing['quantity'] + $quantity;
                        if ($new_quantity > $product['stock_quantity']) {
                            throw new Exception('Not enough stock available');
                        }
                        
                        $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
                        $stmt->execute([$new_quantity, $user_id, $product_id]);
                    } else {
                        if ($quantity > $product['stock_quantity']) {
                            throw new Exception('Not enough stock available');
                        }
                        
                        $stmt = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                        $stmt->execute([$user_id, $product_id, $quantity]);
                    }
                    
                    echo json_encode(['success' => true, 'message' => 'Item added to cart']);
                    break;
                    
                case 'update':
                    $cart_id = intval($input['cart_id'] ?? 0);
                    $product_id = intval($input['product_id'] ?? 0);
                    $quantity = intval($input['quantity'] ?? 0);
                    
                    if (!$cart_id && !$product_id) {
                        throw new Exception('Cart ID or Product ID required');
                    }
                    
                    // If using cart_id, get the product_id first
                    if ($cart_id && !$product_id) {
                        $stmt = $db->prepare("SELECT product_id FROM cart WHERE id = ? AND user_id = ?");
                        $stmt->execute([$cart_id, $user_id]);
                        $cart_item = $stmt->fetch();
                        if (!$cart_item) {
                            throw new Exception('Cart item not found');
                        }
                        $product_id = $cart_item['product_id'];
                    }
                    
                    if ($quantity <= 0) {
                        // Remove item
                        if ($cart_id) {
                            $stmt = $db->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
                            $stmt->execute([$cart_id, $user_id]);
                        } else {
                            $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
                            $stmt->execute([$user_id, $product_id]);
                        }
                        echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
                    } else {
                        // Check stock
                        $stmt = $db->prepare("SELECT stock_quantity FROM products WHERE id = ? AND is_available = 1");
                        $stmt->execute([$product_id]);
                        $product = $stmt->fetch();
                        
                        if (!$product) {
                            throw new Exception('Product not found');
                        }
                        
                        if ($quantity > $product['stock_quantity']) {
                            throw new Exception('Not enough stock available');
                        }
                        
                        // Update quantity
                        if ($cart_id) {
                            $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                            $stmt->execute([$quantity, $cart_id, $user_id]);
                        } else {
                            $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
                            $stmt->execute([$quantity, $user_id, $product_id]);
                        }
                        echo json_encode(['success' => true, 'message' => 'Cart updated']);
                    }
                    break;
                    
                case 'remove':
                    $product_id = intval($input['product_id'] ?? 0);
                    
                    if (!$product_id) {
                        throw new Exception('Product ID required');
                    }
                    
                    $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
                    $stmt->execute([$user_id, $product_id]);
                    
                    echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
                    break;
                    
                case 'clear':
                    $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
                    $stmt->execute([$user_id]);
                    
                    echo json_encode(['success' => true, 'message' => 'Cart cleared']);
                    break;
                    
                default:
                    throw new Exception('Invalid action');
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

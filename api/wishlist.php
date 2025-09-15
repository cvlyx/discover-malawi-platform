<?php
require_once '../config/config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to manage your wishlist']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$user_id = $_SESSION['user_id'];

try {
    $db = getDB();
    
    switch ($method) {
        case 'GET':
            // Get wishlist items
            $stmt = $db->prepare("
                SELECT w.*, p.name, p.price, p.images, p.stock_quantity, a.business_name 
                FROM wishlist w 
                JOIN products p ON w.product_id = p.id 
                JOIN artists a ON p.artist_id = a.user_id 
                WHERE w.user_id = ? AND p.is_available = 1
                ORDER BY w.created_at DESC
            ");
            $stmt->execute([$user_id]);
            $items = $stmt->fetchAll();
            
            foreach ($items as &$item) {
                $item['images'] = json_decode($item['images'], true) ?: [];
            }
            
            echo json_encode([
                'success' => true,
                'items' => $items,
                'count' => count($items)
            ]);
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            $action = $input['action'] ?? '';
            
            switch ($action) {
                case 'add':
                    $product_id = intval($input['product_id'] ?? 0);
                    
                    if (!$product_id) {
                        throw new Exception('Product ID required');
                    }
                    
                    // Check if product exists and is available
                    $stmt = $db->prepare("SELECT id FROM products WHERE id = ? AND is_available = 1");
                    $stmt->execute([$product_id]);
                    
                    if (!$stmt->fetch()) {
                        throw new Exception('Product not found or unavailable');
                    }
                    
                    // Check if already in wishlist
                    $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
                    $stmt->execute([$user_id, $product_id]);
                    
                    if ($stmt->fetch()) {
                        echo json_encode(['success' => true, 'message' => 'Item already in wishlist']);
                    } else {
                        $stmt = $db->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
                        $stmt->execute([$user_id, $product_id]);
                        echo json_encode(['success' => true, 'message' => 'Item added to wishlist']);
                    }
                    break;
                    
                case 'remove':
                    $product_id = intval($input['product_id'] ?? 0);
                    
                    if (!$product_id) {
                        throw new Exception('Product ID required');
                    }
                    
                    $stmt = $db->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
                    $stmt->execute([$user_id, $product_id]);
                    
                    echo json_encode(['success' => true, 'message' => 'Item removed from wishlist']);
                    break;
                    
                case 'toggle':
                    $product_id = intval($input['product_id'] ?? 0);
                    
                    if (!$product_id) {
                        throw new Exception('Product ID required');
                    }
                    
                    // Check if in wishlist
                    $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
                    $stmt->execute([$user_id, $product_id]);
                    
                    if ($stmt->fetch()) {
                        // Remove from wishlist
                        $stmt = $db->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
                        $stmt->execute([$user_id, $product_id]);
                        echo json_encode(['success' => true, 'message' => 'Item removed from wishlist', 'in_wishlist' => false]);
                    } else {
                        // Add to wishlist
                        $stmt = $db->prepare("SELECT id FROM products WHERE id = ? AND is_available = 1");
                        $stmt->execute([$product_id]);
                        
                        if (!$stmt->fetch()) {
                            throw new Exception('Product not found or unavailable');
                        }
                        
                        $stmt = $db->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
                        $stmt->execute([$user_id, $product_id]);
                        echo json_encode(['success' => true, 'message' => 'Item added to wishlist', 'in_wishlist' => true]);
                    }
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

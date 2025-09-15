<?php
require_once '../config/config.php';

header('Content-Type: application/json');

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

try {
    $db = getDB();
    
    switch ($action) {
        case 'approve_artist':
            $userId = $input['user_id'] ?? 0;
            
            if (!$userId) {
                throw new Exception('User ID is required');
            }
            
            // Update artist verification status
            $stmt = $db->prepare("UPDATE artists SET is_verified = 1, verified_at = NOW() WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Artist approved successfully']);
            } else {
                throw new Exception('Artist not found or already verified');
            }
            break;
            
        case 'reject_artist':
            $userId = $input['user_id'] ?? 0;
            
            if (!$userId) {
                throw new Exception('User ID is required');
            }
            
            // Delete artist record and update user role back to 'user'
            $db->beginTransaction();
            
            $stmt = $db->prepare("DELETE FROM artists WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            $stmt = $db->prepare("UPDATE users SET role = 'user' WHERE id = ?");
            $stmt->execute([$userId]);
            
            $db->commit();
            
            echo json_encode(['success' => true, 'message' => 'Artist application rejected']);
            break;
            
        case 'toggle_user_status':
            $userId = $input['user_id'] ?? 0;
            $status = $input['status'] ?? '';
            
            if (!$userId || !in_array($status, ['active', 'suspended'])) {
                throw new Exception('Invalid parameters');
            }
            
            $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ? AND role != 'admin'");
            $stmt->execute([$status, $userId]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'User status updated successfully']);
            } else {
                throw new Exception('User not found or cannot modify admin user');
            }
            break;
            
        case 'delete_user':
            $userId = $input['user_id'] ?? 0;
            
            if (!$userId) {
                throw new Exception('User ID is required');
            }
            
            // Check if user is admin
            $stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if (!$user) {
                throw new Exception('User not found');
            }
            
            if ($user['role'] === 'admin') {
                throw new Exception('Cannot delete admin user');
            }
            
            $db->beginTransaction();
            
            // Delete related records first
            $stmt = $db->prepare("DELETE FROM artists WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            $stmt = $db->prepare("DELETE FROM wishlist WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            $stmt = $db->prepare("DELETE FROM reviews WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // Delete user
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            
            $db->commit();
            
            echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
            break;
            
        case 'toggle_product_status':
            $productId = $input['product_id'] ?? 0;
            $status = $input['status'] ?? '';
            
            if (!$productId || !in_array($status, ['1', '0'])) {
                throw new Exception('Invalid parameters');
            }
            
            $stmt = $db->prepare("UPDATE products SET is_available = ? WHERE id = ?");
            $stmt->execute([$status, $productId]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Product status updated successfully']);
            } else {
                throw new Exception('Product not found');
            }
            break;
            
        case 'delete_product':
            $productId = $input['product_id'] ?? 0;
            
            if (!$productId) {
                throw new Exception('Product ID is required');
            }
            
            $db->beginTransaction();
            
            // Delete related records first
            $stmt = $db->prepare("DELETE FROM cart WHERE product_id = ?");
            $stmt->execute([$productId]);
            
            $stmt = $db->prepare("DELETE FROM wishlist WHERE product_id = ?");
            $stmt->execute([$productId]);
            
            $stmt = $db->prepare("DELETE FROM order_items WHERE product_id = ?");
            $stmt->execute([$productId]);
            
            $stmt = $db->prepare("DELETE FROM reviews WHERE product_id = ?");
            $stmt->execute([$productId]);
            
            // Delete product
            $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            
            $db->commit();
            
            echo json_encode(['success' => true, 'message' => 'Product deleted successfully']);
            break;
            
        case 'update_order_status':
            $orderId = $input['order_id'] ?? 0;
            $status = $input['status'] ?? '';
            
            if (!$orderId || !in_array($status, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'])) {
                throw new Exception('Invalid parameters');
            }
            
            $stmt = $db->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$status, $orderId]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Order status updated successfully']);
            } else {
                throw new Exception('Order not found');
            }
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    if ($db && $db->inTransaction()) {
        $db->rollback();
    }
    
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

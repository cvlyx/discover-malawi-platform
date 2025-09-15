<?php
$page_title = "My Profile";
require_once '../config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$success_message = '';
$error_message = '';
$user_id = $_SESSION['user_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        
        // Validation
        if (empty($first_name) || empty($last_name) || empty($email)) {
            $error_message = 'First name, last name, and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Please enter a valid email address.';
        } else {
            try {
                $db = getDB();
                
                // Check if email is already taken by another user
                $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $user_id]);
                
                if ($stmt->fetch()) {
                    $error_message = 'This email address is already in use.';
                } else {
                    $stmt = $db->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, bio = ? WHERE id = ?");
                    $stmt->execute([$first_name, $last_name, $email, $phone, $bio, $user_id]);
                    
                    // Update session data
                    $_SESSION['user_name'] = $first_name . ' ' . $last_name;
                    $_SESSION['user_email'] = $email;
                    
                    $success_message = 'Profile updated successfully!';
                }
            } catch (Exception $e) {
                handleError($e->getMessage());
                $error_message = 'Error updating profile. Please try again.';
            }
        }
    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error_message = 'All password fields are required.';
        } elseif ($new_password !== $confirm_password) {
            $error_message = 'New passwords do not match.';
        } elseif (strlen($new_password) < 6) {
            $error_message = 'New password must be at least 6 characters long.';
        } else {
            try {
                $db = getDB();
                
                // Verify current password
                $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                
                if (!password_verify($current_password, $user['password'])) {
                    $error_message = 'Current password is incorrect.';
                } else {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute([$hashed_password, $user_id]);
                    
                    $success_message = 'Password changed successfully!';
                }
            } catch (Exception $e) {
                handleError($e->getMessage());
                $error_message = 'Error changing password. Please try again.';
            }
        }
    }
}

try {
    $db = getDB();
    
    // Get user data
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        redirect('../auth/login.php');
    }
    
    // Get user statistics
    $stats = [];
    
    // Orders count
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM orders WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $stats['orders'] = $stmt->fetch()['count'];
    
    // Bookings count
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM bookings WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $stats['bookings'] = $stmt->fetch()['count'];
    
    // Reviews count
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM reviews WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $stats['reviews'] = $stmt->fetch()['count'];
    
    // Wishlist count
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM wishlist WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $stats['wishlist'] = $stmt->fetch()['count'];
    
    // Recent orders
    $stmt = $db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$user_id]);
    $recent_orders = $stmt->fetchAll();
    
    // Recent bookings
    $stmt = $db->prepare("
        SELECT b.*, e.title as experience_title 
        FROM bookings b 
        JOIN experiences e ON b.experience_id = e.id 
        WHERE b.user_id = ? 
        ORDER BY b.created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $recent_bookings = $stmt->fetchAll();
    
} catch (Exception $e) {
    handleError($e->getMessage());
    redirect('../auth/login.php');
}

require_once '../includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Profile Header -->
        <div class="bg-white rounded-lg shadow-md p-8 mb-8">
            <div class="flex flex-col md:flex-row items-start md:items-center space-y-4 md:space-y-0 md:space-x-6">
                <?php if ($user['profile_image']): ?>
                    <img src="../<?php echo htmlspecialchars($user['profile_image']); ?>" 
                         alt="Profile" class="w-32 h-32 rounded-full object-cover border-4 border-gray-200 shadow-lg">
                <?php else: ?>
                    <div class="w-32 h-32 rounded-full bg-gray-200 flex items-center justify-center border-4 border-gray-200 shadow-lg">
                        <svg class="w-16 h-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                <?php endif; ?>
                
                <div class="flex-1">
                    <h1 class="text-3xl font-heading font-bold text-gray-900 mb-2">
                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                    </h1>
                    <p class="text-gray-600 mb-2"><?php echo htmlspecialchars($user['email']); ?></p>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?php echo $user['role'] === 'artist' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'; ?>">
                        <?php echo ucfirst($user['role']); ?>
                    </span>
                    <p class="text-gray-500 text-sm mt-2">Member since <?php echo formatDate($user['created_at']); ?></p>
                </div>
                
                <div class="flex flex-col sm:flex-row gap-3">
                    <a href="profile_settings.php" class="btn-secondary">
                        Edit Profile
                    </a>
                    <?php if ($user['role'] === 'artist'): ?>
                        <a href="artist_dashboard.php" class="btn-primary">
                            Artist Dashboard
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-md p-6 text-center">
                <div class="text-3xl font-bold text-primary mb-2"><?php echo $stats['orders']; ?></div>
                <div class="text-gray-600">Orders</div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6 text-center">
                <div class="text-3xl font-bold text-secondary mb-2"><?php echo $stats['bookings']; ?></div>
                <div class="text-gray-600">Bookings</div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6 text-center">
                <div class="text-3xl font-bold text-green-600 mb-2"><?php echo $stats['reviews']; ?></div>
                <div class="text-gray-600">Reviews</div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6 text-center">
                <div class="text-3xl font-bold text-purple-600 mb-2"><?php echo $stats['wishlist']; ?></div>
                <div class="text-gray-600">Wishlist Items</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Profile Settings -->
            <div class="lg:col-span-2 space-y-8">
                <!-- Update Profile Form -->
                <div class="bg-white rounded-lg shadow-md p-8">
                    <h2 class="text-2xl font-heading font-bold text-gray-900 mb-6">Profile Information</h2>
                    
                    <?php if ($success_message): ?>
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                            <?php echo htmlspecialchars($success_message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error_message): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                            <?php echo htmlspecialchars($error_message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="space-y-6">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">First Name *</label>
                                <input type="text" id="first_name" name="first_name" 
                                       value="<?php echo htmlspecialchars($user['first_name']); ?>" 
                                       required class="form-input w-full">
                            </div>
                            
                            <div>
                                <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">Last Name *</label>
                                <input type="text" id="last_name" name="last_name" 
                                       value="<?php echo htmlspecialchars($user['last_name']); ?>" 
                                       required class="form-input w-full">
                            </div>
                        </div>
                        
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" 
                                   required class="form-input w-full">
                        </div>
                        
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                            <input type="tel" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                   class="form-input w-full">
                        </div>
                        
                        <div>
                            <label for="bio" class="block text-sm font-medium text-gray-700 mb-2">Bio</label>
                            <textarea id="bio" name="bio" rows="4" 
                                      class="form-textarea w-full" 
                                      placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn-primary">
                            Update Profile
                        </button>
                    </form>
                </div>
                
                <!-- Change Password Form -->
                <div class="bg-white rounded-lg shadow-md p-8">
                    <h2 class="text-2xl font-heading font-bold text-gray-900 mb-6">Change Password</h2>
                    
                    <form method="POST" class="space-y-6">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div>
                            <label for="current_password" class="block text-sm font-medium text-gray-700 mb-2">Current Password *</label>
                            <input type="password" id="current_password" name="current_password" 
                                   required class="form-input w-full">
                        </div>
                        
                        <div>
                            <label for="new_password" class="block text-sm font-medium text-gray-700 mb-2">New Password *</label>
                            <input type="password" id="new_password" name="new_password" 
                                   required class="form-input w-full" minlength="6">
                        </div>
                        
                        <div>
                            <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" 
                                   required class="form-input w-full" minlength="6">
                        </div>
                        
                        <button type="submit" class="btn-primary">
                            Change Password
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Activity Sidebar -->
            <div class="space-y-8">
                <!-- Recent Orders -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Orders</h3>
                    
                    <?php if (empty($recent_orders)): ?>
                        <p class="text-gray-500 text-center py-4">No orders yet</p>
                        <a href="../pages/artisan_marketplace.php" class="btn-primary w-full text-center">
                            Start Shopping
                        </a>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($recent_orders as $order): ?>
                                <div class="border-b border-gray-200 pb-3 last:border-b-0">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <p class="font-medium text-gray-900">
                                                Order #<?php echo htmlspecialchars($order['order_number']); ?>
                                            </p>
                                            <p class="text-sm text-gray-600">
                                                <?php echo formatPrice($order['total_amount']); ?>
                                            </p>
                                        </div>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium 
                                                   <?php 
                                                   switch($order['status']) {
                                                       case 'delivered': echo 'bg-green-100 text-green-800'; break;
                                                       case 'shipped': echo 'bg-blue-100 text-blue-800'; break;
                                                       case 'processing': echo 'bg-yellow-100 text-yellow-800'; break;
                                                       default: echo 'bg-gray-100 text-gray-800';
                                                   }
                                                   ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">
                                        <?php echo formatDate($order['created_at']); ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <a href="order_history.php" class="btn-secondary w-full text-center mt-4">
                            View All Orders
                        </a>
                    <?php endif; ?>
                </div>
                
                <!-- Recent Bookings -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Bookings</h3>
                    
                    <?php if (empty($recent_bookings)): ?>
                        <p class="text-gray-500 text-center py-4">No bookings yet</p>
                        <a href="../pages/experience_listings.php" class="btn-primary w-full text-center">
                            Book Experience
                        </a>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($recent_bookings as $booking): ?>
                                <div class="border-b border-gray-200 pb-3 last:border-b-0">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <p class="font-medium text-gray-900">
                                                <?php echo htmlspecialchars($booking['experience_title']); ?>
                                            </p>
                                            <p class="text-sm text-gray-600">
                                                <?php echo formatDate($booking['booking_date']); ?>
                                            </p>
                                        </div>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium 
                                                   <?php 
                                                   switch($booking['status']) {
                                                       case 'confirmed': echo 'bg-green-100 text-green-800'; break;
                                                       case 'completed': echo 'bg-blue-100 text-blue-800'; break;
                                                       case 'cancelled': echo 'bg-red-100 text-red-800'; break;
                                                       default: echo 'bg-yellow-100 text-yellow-800';
                                                   }
                                                   ?>">
                                            <?php echo ucfirst($booking['status']); ?>
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">
                                        <?php echo $booking['participants']; ?> participants
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <a href="booking_history.php" class="btn-secondary w-full text-center mt-4">
                            View All Bookings
                        </a>
                    <?php endif; ?>
                </div>
                
                <!-- Quick Actions -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
                    
                    <div class="space-y-3">
                        <a href="wishlist.php" class="btn-secondary w-full text-center">
                            View Wishlist (<?php echo $stats['wishlist']; ?>)
                        </a>
                        
                        <a href="reviews.php" class="btn-secondary w-full text-center">
                            My Reviews (<?php echo $stats['reviews']; ?>)
                        </a>
                        
                        <a href="../pages/contact.php" class="btn-secondary w-full text-center">
                            Contact Support
                        </a>
                        
                        <a href="../auth/logout.php" class="btn-outline-red w-full text-center">
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

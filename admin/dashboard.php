<?php
$page_title = "Admin Dashboard";
require_once '../config/config.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

try {
    $db = getDB();
    
    // Get dashboard statistics
    $stats = [];
    
    // Total users
    $stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE role != 'admin'");
    $stats['total_users'] = $stmt->fetch()['count'];
    
    // Total artists
    $stmt = $db->query("SELECT COUNT(*) as count FROM artists");
    $stats['total_artists'] = $stmt->fetch()['count'];
    
    // Total products
    $stmt = $db->query("SELECT COUNT(*) as count FROM products WHERE is_available = 1");
    $stats['total_products'] = $stmt->fetch()['count'];
    
    // Total experiences
    $stmt = $db->query("SELECT COUNT(*) as count FROM experiences WHERE is_available = 1");
    $stats['total_experiences'] = $stmt->fetch()['count'];
    
    // Total orders
    $stmt = $db->query("SELECT COUNT(*) as count FROM orders");
    $stats['total_orders'] = $stmt->fetch()['count'];
    
    // Total bookings
    $stmt = $db->query("SELECT COUNT(*) as count FROM bookings");
    $stats['total_bookings'] = $stmt->fetch()['count'];
    
    // Revenue this month
    $stmt = $db->query("SELECT COALESCE(SUM(total_amount), 0) as revenue FROM orders WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE()) AND payment_status = 'paid'");
    $stats['monthly_revenue'] = $stmt->fetch()['revenue'];
    
    // Recent orders
    $stmt = $db->query("SELECT o.*, u.first_name, u.last_name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5");
    $recent_orders = $stmt->fetchAll();
    
    // Recent users
    $stmt = $db->query("SELECT * FROM users WHERE role != 'admin' ORDER BY created_at DESC LIMIT 5");
    $recent_users = $stmt->fetchAll();
    
    // Pending artist applications
    $stmt = $db->query("SELECT a.*, u.first_name, u.last_name, u.email FROM artists a JOIN users u ON a.user_id = u.id WHERE a.is_verified = 0 ORDER BY a.created_at DESC LIMIT 5");
    $pending_artists = $stmt->fetchAll();
    
} catch (Exception $e) {
    handleError($e->getMessage());
    $stats = [];
    $recent_orders = [];
    $recent_users = [];
    $pending_artists = [];
}

require_once '../includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <!-- Admin Header -->
    <div class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-6">
                <div>
                    <h1 class="text-2xl font-heading font-bold text-gray-900">Admin Dashboard</h1>
                    <p class="text-gray-600">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                </div>
                <div class="flex space-x-4">
                    <a href="../pages/homepage.php" class="btn-secondary">View Site</a>
                    <a href="users.php" class="btn-primary">Manage Users</a>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="w-8 h-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Users</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo number_format($stats['total_users'] ?? 0); ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Products</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo number_format($stats['total_products'] ?? 0); ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="w-8 h-8 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Orders</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo number_format($stats['total_orders'] ?? 0); ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="w-8 h-8 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Monthly Revenue</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo formatPrice($stats['monthly_revenue'] ?? 0); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Recent Orders -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Recent Orders</h3>
                </div>
                <div class="divide-y divide-gray-200">
                    <?php if (empty($recent_orders)): ?>
                        <div class="px-6 py-4 text-center text-gray-500">
                            No orders yet
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_orders as $order): ?>
                            <div class="px-6 py-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">
                                            Order #<?php echo htmlspecialchars($order['order_number']); ?>
                                        </p>
                                        <p class="text-sm text-gray-600">
                                            <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm font-medium text-gray-900">
                                            <?php echo formatPrice($order['total_amount']); ?>
                                        </p>
                                        <p class="text-sm text-gray-600">
                                            <?php echo formatDate($order['created_at']); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="px-6 py-3 bg-gray-50 text-right">
                    <a href="orders.php" class="text-sm font-medium text-primary hover:text-primary-700">
                        View all orders →
                    </a>
                </div>
            </div>

            <!-- Recent Users -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Recent Users</h3>
                </div>
                <div class="divide-y divide-gray-200">
                    <?php if (empty($recent_users)): ?>
                        <div class="px-6 py-4 text-center text-gray-500">
                            No users yet
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_users as $user): ?>
                            <div class="px-6 py-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <img src="<?php echo $user['profile_image'] ?: '../assets/images/default-avatar.png'; ?>" alt="Profile" class="w-8 h-8 rounded-full object-cover mr-3">
                                        <div>
                                            <p class="text-sm font-medium text-gray-900">
                                                <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                            </p>
                                            <p class="text-sm text-gray-600">
                                                <?php echo htmlspecialchars($user['email']); ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $user['role'] === 'artist' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                        <p class="text-sm text-gray-600 mt-1">
                                            <?php echo formatDate($user['created_at']); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="px-6 py-3 bg-gray-50 text-right">
                    <a href="users.php" class="text-sm font-medium text-primary hover:text-primary-700">
                        View all users →
                    </a>
                </div>
            </div>
        </div>

        <?php if (!empty($pending_artists)): ?>
        <!-- Pending Artist Applications -->
        <div class="mt-8 bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Pending Artist Applications</h3>
            </div>
            <div class="divide-y divide-gray-200">
                <?php foreach ($pending_artists as $artist): ?>
                    <div class="px-6 py-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($artist['first_name'] . ' ' . $artist['last_name']); ?>
                                    </p>
                                    <p class="text-sm text-gray-600">
                                        <?php echo htmlspecialchars($artist['email']); ?>
                                    </p>
                                    <p class="text-sm text-gray-600">
                                        Specialization: <?php echo htmlspecialchars($artist['specialization'] ?: 'Not specified'); ?>
                                    </p>
                                </div>
                            </div>
                            <div class="flex space-x-2">
                                <button onclick="approveArtist(<?php echo $artist['user_id']; ?>)" class="btn-primary text-sm">
                                    Approve
                                </button>
                                <button onclick="rejectArtist(<?php echo $artist['user_id']; ?>)" class="btn-secondary text-sm">
                                    Reject
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="mt-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <a href="users.php" class="bg-white rounded-lg shadow p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center">
                    <svg class="w-8 h-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/>
                    </svg>
                    <div class="ml-4">
                        <h3 class="text-lg font-medium text-gray-900">Manage Users</h3>
                        <p class="text-sm text-gray-600">View and manage all users</p>
                    </div>
                </div>
            </a>

            <a href="products.php" class="bg-white rounded-lg shadow p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center">
                    <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                    <div class="ml-4">
                        <h3 class="text-lg font-medium text-gray-900">Manage Products</h3>
                        <p class="text-sm text-gray-600">View and manage all products</p>
                    </div>
                </div>
            </a>

            <a href="experiences.php" class="bg-white rounded-lg shadow p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center">
                    <svg class="w-8 h-8 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    </svg>
                    <div class="ml-4">
                        <h3 class="text-lg font-medium text-gray-900">Manage Experiences</h3>
                        <p class="text-sm text-gray-600">View and manage all experiences</p>
                    </div>
                </div>
            </a>

            <a href="orders.php" class="bg-white rounded-lg shadow p-6 hover:shadow-md transition-shadow">
                <div class="flex items-center">
                    <svg class="w-8 h-8 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    <div class="ml-4">
                        <h3 class="text-lg font-medium text-gray-900">Manage Orders</h3>
                        <p class="text-sm text-gray-600">View and manage all orders</p>
                    </div>
                </div>
            </a>
        </div>
    </div>
</div>

<script>
function approveArtist(userId) {
    if (confirm('Are you sure you want to approve this artist?')) {
        fetch('../api/admin.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'approve_artist',
                user_id: userId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Error approving artist');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error approving artist');
        });
    }
}

function rejectArtist(userId) {
    if (confirm('Are you sure you want to reject this artist application?')) {
        fetch('../api/admin.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'reject_artist',
                user_id: userId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Error rejecting artist');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error rejecting artist');
        });
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

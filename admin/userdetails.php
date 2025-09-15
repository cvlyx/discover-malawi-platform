<?php
$page_title = "User Details";
require_once '../config/config.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

// Get user ID from URL parameter
$user_id = intval($_GET['id'] ?? 0);

if ($user_id <= 0) {
    header('Location: users.php');
    exit();
}

try {
    $db = getDB();
    
    // Get user details with artist information if applicable
    $stmt = $db->prepare("
        SELECT u.*, a.specialization, a.years_experience, a.workshop_location, 
               a.certification, a.portfolio_images, a.social_media, 
               a.community_impact_description, a.total_sales, a.rating, 
               a.total_reviews, a.is_featured, a.is_verified as artist_verified,
               a.verified_at
        FROM users u 
        LEFT JOIN artists a ON u.id = a.user_id 
        WHERE u.id = ?
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        header('Location: users.php');
        exit();
    }
    
    // Get user's orders if they have any
    $stmt = $db->prepare("
        SELECT COUNT(*) as total_orders, 
               SUM(total_amount) as total_spent,
               MAX(created_at) as last_order_date
        FROM orders 
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $order_stats = $stmt->fetch();
    
    // Get user's products if they are an artist
    $products = [];
    if ($user['role'] === 'artist') {
        $stmt = $db->prepare("
            SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.artist_id = (SELECT id FROM artists WHERE user_id = ?) 
            ORDER BY p.created_at DESC 
            LIMIT 10
        ");
        $stmt->execute([$user_id]);
        $products = $stmt->fetchAll();
    }
    
    // Get user's bookings
    $stmt = $db->prepare("
        SELECT b.*, e.title as experience_title, e.location as experience_location
        FROM bookings b 
        LEFT JOIN experiences e ON b.experience_id = e.id 
        WHERE b.user_id = ? 
        ORDER BY b.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll();
    
} catch (Exception $e) {
    handleError($e->getMessage());
    header('Location: users.php');
    exit();
}

require_once '../includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex items-center space-x-4 mb-4">
                <a href="users.php" class="text-primary hover:text-primary-dark">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                </a>
                <h1 class="text-3xl font-heading font-bold text-gray-900">User Details</h1>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- User Profile Card -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <!-- Profile Picture -->
                    <div class="text-center mb-6">
                        <?php if (!empty($user['profile_image'])): ?>
                            <img src="../<?php echo htmlspecialchars($user['profile_image']); ?>" 
                                 alt="<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>"
                                 class="w-24 h-24 rounded-full mx-auto object-cover border-4 border-white shadow-lg">
                        <?php else: ?>
                            <div class="w-24 h-24 rounded-full bg-primary text-white flex items-center justify-center text-2xl font-bold mx-auto shadow-lg">
                                <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        
                        <h2 class="text-xl font-semibold text-gray-900 mt-4">
                            <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                        </h2>
                        
                        <div class="flex items-center justify-center space-x-2 mt-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                <?php 
                                switch($user['role']) {
                                    case 'admin': echo 'bg-purple-100 text-purple-800'; break;
                                    case 'artist': echo 'bg-blue-100 text-blue-800'; break;
                                    default: echo 'bg-gray-100 text-gray-800';
                                }
                                ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                            
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                <?php echo ($user['status'] ?? 'active') === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                <?php echo ucfirst($user['status'] ?? 'active'); ?>
                            </span>
                        </div>
                        
                        <?php if ($user['role'] === 'artist' && isset($user['artist_verified'])): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mt-2
                                <?php echo $user['artist_verified'] ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                <?php echo $user['artist_verified'] ? 'Verified Artist' : 'Pending Verification'; ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Contact Information -->
                    <div class="space-y-3">
                        <div class="flex items-center text-sm text-gray-600">
                            <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>" class="hover:text-primary">
                                <?php echo htmlspecialchars($user['email']); ?>
                            </a>
                        </div>
                        
                        <?php if (!empty($user['phone'])): ?>
                            <div class="flex items-center text-sm text-gray-600">
                                <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                                <a href="tel:<?php echo htmlspecialchars($user['phone']); ?>" class="hover:text-primary">
                                    <?php echo htmlspecialchars($user['phone']); ?>
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($user['location'])): ?>
                            <div class="flex items-center text-sm text-gray-600">
                                <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <?php echo htmlspecialchars($user['location']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="flex items-center text-sm text-gray-600">
                            <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a1 1 0 011-1h6a1 1 0 011 1v4M3 7h18M5 7v10a2 2 0 002 2h10a2 2 0 002-2V7"/>
                            </svg>
                            Joined <?php echo formatDate($user['created_at']); ?>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="mt-6 space-y-2">
                        <?php if (($user['status'] ?? 'active') === 'active'): ?>
                            <button onclick="toggleUserStatus(<?php echo $user['id']; ?>, 'suspended')" 
                                    class="w-full btn-outline text-red-600 border-red-300 hover:bg-red-50">
                                Suspend User
                            </button>
                        <?php else: ?>
                            <button onclick="toggleUserStatus(<?php echo $user['id']; ?>, 'active')" 
                                    class="w-full btn-outline text-green-600 border-green-300 hover:bg-green-50">
                                Activate User
                            </button>
                        <?php endif; ?>
                        
                        <?php if ($user['role'] === 'artist' && !$user['artist_verified']): ?>
                            <button onclick="verifyArtist(<?php echo $user['id']; ?>)" 
                                    class="w-full btn-primary">
                                Verify Artist
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-8">
                <!-- Statistics -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Total Orders</p>
                                <p class="text-2xl font-bold"><?php echo number_format($order_stats['total_orders'] ?? 0); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Total Spent</p>
                                <p class="text-2xl font-bold">$<?php echo number_format($order_stats['total_spent'] ?? 0, 2); ?></p>
                            </div>
                        </div>
                    </div>

                    <?php if ($user['role'] === 'artist'): ?>
                        <div class="bg-white rounded-lg shadow-sm p-6">
                            <div class="flex items-center">
                                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mr-4">
                                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Products</p>
                                    <p class="text-2xl font-bold"><?php echo count($products); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="bg-white rounded-lg shadow-sm p-6">
                            <div class="flex items-center">
                                <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center mr-4">
                                    <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a1 1 0 011-1h6a1 1 0 011 1v4M3 7h18M5 7v10a2 2 0 002 2h10a2 2 0 002-2V7"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Bookings</p>
                                    <p class="text-2xl font-bold"><?php echo count($bookings); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Bio -->
                <?php if (!empty($user['bio'])): ?>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Bio</h3>
                        <p class="text-gray-600 leading-relaxed"><?php echo nl2br(htmlspecialchars($user['bio'])); ?></p>
                    </div>
                <?php endif; ?>

                <!-- Artist Information -->
                <?php if ($user['role'] === 'artist'): ?>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Artist Information</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php if (!empty($user['specialization'])): ?>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Specialization</label>
                                    <p class="text-gray-900"><?php echo htmlspecialchars($user['specialization']); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($user['years_experience'])): ?>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Years of Experience</label>
                                    <p class="text-gray-900"><?php echo htmlspecialchars($user['years_experience']); ?> years</p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($user['workshop_location'])): ?>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Workshop Location</label>
                                    <p class="text-gray-900"><?php echo htmlspecialchars($user['workshop_location']); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($user['rating'])): ?>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Rating</label>
                                    <p class="text-gray-900"><?php echo number_format($user['rating'], 1); ?>/5 (<?php echo $user['total_reviews']; ?> reviews)</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Recent Products (for artists) -->
                <?php if ($user['role'] === 'artist' && !empty($products)): ?>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Recent Products</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php foreach (array_slice($products, 0, 4) as $product): ?>
                                <div class="border rounded-lg p-4">
                                    <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($product['name']); ?></h4>
                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></p>
                                    <p class="text-lg font-bold text-primary">$<?php echo number_format($product['price'], 2); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Recent Bookings -->
                <?php if (!empty($bookings)): ?>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Recent Bookings</h3>
                        <div class="space-y-4">
                            <?php foreach (array_slice($bookings, 0, 5) as $booking): ?>
                                <div class="border-l-4 border-primary pl-4">
                                    <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($booking['experience_title']); ?></h4>
                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($booking['experience_location']); ?></p>
                                    <p class="text-sm text-gray-500">Booked on <?php echo formatDate($booking['created_at']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function toggleUserStatus(userId, newStatus) {
    if (confirm('Are you sure you want to ' + newStatus + ' this user?')) {
        fetch('../api/admin.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'toggle_user_status',
                user_id: userId,
                status: newStatus
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Failed to update user status'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
        });
    }
}

function verifyArtist(userId) {
    if (confirm('Are you sure you want to verify this artist?')) {
        fetch('../api/admin.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'verify_artist',
                user_id: userId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Failed to verify artist'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
        });
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

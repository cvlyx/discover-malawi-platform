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
    
    // Get user's bookings with experience details
    $stmt = $db->prepare("SELECT b.*, e.title, e.location, e.price, e.duration, e.images, 
                         ec.name as category_name, ec.color as category_color,
                         u.first_name as guide_first_name, u.last_name as guide_last_name
                         FROM bookings b
                         JOIN experiences e ON b.experience_id = e.id
                         LEFT JOIN experience_categories ec ON e.category_id = ec.id
                         LEFT JOIN users u ON e.guide_id = u.id
                         WHERE b.user_id = ?
                         ORDER BY b.created_at DESC");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll();
    
} catch (Exception $e) {
    handleError($e->getMessage());
    $bookings = [];
}

// Handle booking cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $booking_id = (int)$_POST['booking_id'];
    
    try {
        // Check if booking belongs to user and can be cancelled
        $stmt = $db->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ? AND status = 'confirmed' AND booking_date > DATE_ADD(NOW(), INTERVAL 48 HOUR)");
        $stmt->execute([$booking_id, $user_id]);
        $booking = $stmt->fetch();
        
        if ($booking) {
            // Update booking status to cancelled
            $stmt = $db->prepare("UPDATE bookings SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$booking_id]);
            
            $success_message = "Booking cancelled successfully. Refund will be processed within 3-5 business days.";
            
            // Refresh bookings list
            $stmt = $db->prepare("SELECT b.*, e.title, e.location, e.price, e.duration, e.images, 
                                 ec.name as category_name, ec.color as category_color,
                                 u.first_name as guide_first_name, u.last_name as guide_last_name
                                 FROM bookings b
                                 JOIN experiences e ON b.experience_id = e.id
                                 LEFT JOIN experience_categories ec ON e.category_id = ec.id
                                 LEFT JOIN users u ON e.guide_id = u.id
                                 WHERE b.user_id = ?
                                 ORDER BY b.created_at DESC");
            $stmt->execute([$user_id]);
            $bookings = $stmt->fetchAll();
        } else {
            $error_message = "Cannot cancel this booking. Bookings can only be cancelled 48 hours before the experience date.";
        }
    } catch (Exception $e) {
        $error_message = "Error cancelling booking: " . $e->getMessage();
    }
}
?>

<div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">My Bookings</h1>
            <p class="text-gray-600">Manage your experience bookings and view booking history</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($success_message)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($bookings)): ?>
            <!-- No Bookings State -->
            <div class="bg-white rounded-lg shadow-sm p-12 text-center">
                <svg class="w-24 h-24 text-gray-300 mx-auto mb-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <h2 class="text-2xl font-semibold text-gray-900 mb-4">No Bookings Yet</h2>
                <p class="text-gray-600 mb-8">You haven't made any experience bookings yet. Discover amazing experiences in Malawi!</p>
                <a href="experience_listings.php" class="bg-primary text-white px-6 py-3 rounded-md hover:bg-primary-dark transition-colors">
                    Browse Experiences
                </a>
            </div>
        <?php else: ?>
            <!-- Bookings List -->
            <div class="space-y-6">
                <?php foreach ($bookings as $booking): 
                    $images = json_decode($booking['images'], true) ?: [];
                    $main_image = !empty($images) ? $images[0] : 'https://images.pixabay.com/photo/2019/07/25/18/58/lake-malawi-4362341_1280.jpg';
                    $can_cancel = $booking['status'] === 'confirmed' && strtotime($booking['booking_date']) > strtotime('+48 hours');
                ?>
                    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                        <div class="md:flex">
                            <!-- Image -->
                            <div class="md:w-1/3">
                                <img src="<?php echo strpos($main_image, 'http') === 0 ? htmlspecialchars($main_image) : '../' . htmlspecialchars($main_image); ?>" 
                                     alt="<?php echo htmlspecialchars($booking['title']); ?>" 
                                     class="w-full h-48 md:h-full object-cover">
                            </div>
                            
                            <!-- Content -->
                            <div class="md:w-2/3 p-6">
                                <div class="flex justify-between items-start mb-4">
                                    <div>
                                        <span class="inline-block px-3 py-1 rounded-full text-sm font-medium mb-2" 
                                              style="background-color: <?php echo htmlspecialchars($booking['category_color']); ?>; color: white;">
                                            <?php echo htmlspecialchars($booking['category_name']); ?>
                                        </span>
                                        <h3 class="text-xl font-semibold text-gray-900 mb-2">
                                            <?php echo htmlspecialchars($booking['title']); ?>
                                        </h3>
                                        <p class="text-gray-600 mb-2"><?php echo htmlspecialchars($booking['location']); ?></p>
                                    </div>
                                    
                                    <!-- Status Badge -->
                                    <span class="px-3 py-1 rounded-full text-sm font-medium <?php 
                                        echo $booking['status'] === 'confirmed' ? 'bg-green-100 text-green-800' : 
                                            ($booking['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 
                                            ($booking['status'] === 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800')); 
                                    ?>">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </span>
                                </div>
                                
                                <!-- Booking Details -->
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4 text-sm">
                                    <div>
                                        <span class="text-gray-500">Date:</span>
                                        <p class="font-medium"><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></p>
                                    </div>
                                    <div>
                                        <span class="text-gray-500">Participants:</span>
                                        <p class="font-medium"><?php echo $booking['participants']; ?> <?php echo $booking['participants'] == 1 ? 'person' : 'people'; ?></p>
                                    </div>
                                    <div>
                                        <span class="text-gray-500">Duration:</span>
                                        <p class="font-medium"><?php echo $booking['duration']; ?> hours</p>
                                    </div>
                                    <div>
                                        <span class="text-gray-500">Total:</span>
                                        <p class="font-medium text-lg">$<?php echo number_format($booking['total_amount'], 2); ?></p>
                                    </div>
                                </div>
                                
                                <?php if ($booking['guide_first_name']): ?>
                                    <div class="mb-4">
                                        <span class="text-gray-500 text-sm">Guide:</span>
                                        <p class="font-medium"><?php echo htmlspecialchars($booking['guide_first_name'] . ' ' . $booking['guide_last_name']); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Booking ID and Date -->
                                <div class="text-sm text-gray-500 mb-4">
                                    <p>Booking ID: #<?php echo $booking['id']; ?></p>
                                    <p>Booked on: <?php echo date('M j, Y g:i A', strtotime($booking['created_at'])); ?></p>
                                </div>
                                
                                <!-- Actions -->
                                <div class="flex space-x-4">
                                    <a href="experience_details.php?id=<?php echo $booking['experience_id']; ?>" 
                                       class="text-primary hover:text-primary-dark font-medium">
                                        View Experience
                                    </a>
                                    
                                    <?php if ($can_cancel): ?>
                                        <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                            <button type="submit" name="cancel_booking" 
                                                    class="text-red-600 hover:text-red-800 font-medium">
                                                Cancel Booking
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($booking['status'] === 'confirmed' && strtotime($booking['booking_date']) < time()): ?>
                                        <a href="leave_review.php?booking_id=<?php echo $booking['id']; ?>" 
                                           class="text-primary hover:text-primary-dark font-medium">
                                            Leave Review
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

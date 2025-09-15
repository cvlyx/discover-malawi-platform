<?php
require_once '../config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    $db = getDB();
    
    // Get user's experience bookings
    $stmt = $db->prepare("
        SELECT b.*, e.title, e.description, e.location, e.price, e.duration, e.images,
               u.first_name as guide_first_name, u.last_name as guide_last_name
        FROM bookings b
        JOIN experiences e ON b.experience_id = e.id
        JOIN users u ON e.guide_id = u.id
        WHERE b.user_id = ?
        ORDER BY b.booking_date DESC
    ");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll();
    
} catch (Exception $e) {
    handleError($e->getMessage());
    $error = 'Unable to load bookings. Please try again later.';
}

require_once '../includes/header.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-heading font-bold text-gray-900">My Bookings</h1>
            <p class="mt-2 text-gray-600">Manage your experience bookings and upcoming adventures</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                <div class="flex">
                    <svg class="w-5 h-5 text-red-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                    </svg>
                    <div class="ml-3">
                        <p class="text-red-800"><?php echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($bookings)): ?>
            <!-- Empty State -->
            <div class="text-center py-12">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a4 4 0 118 0v4m-4 8a4 4 0 11-8 0v-1h8v1z"/>
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900">No bookings yet</h3>
                <p class="mt-1 text-sm text-gray-500">Start exploring amazing experiences in Malawi!</p>
                <div class="mt-6">
                    <a href="experience_listings.php" class="btn-primary">
                        Browse Experiences
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Bookings Grid -->
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($bookings as $booking): ?>
                    <?php
                    $images = json_decode($booking['images'], true) ?: [];
                    $booking_date = new DateTime($booking['booking_date']);
                    $experience_date = new DateTime($booking['experience_date']);
                    $now = new DateTime();
                    
                    // Determine status color
                    $status_colors = [
                        'pending' => 'bg-yellow-100 text-yellow-800',
                        'confirmed' => 'bg-green-100 text-green-800',
                        'cancelled' => 'bg-red-100 text-red-800',
                        'completed' => 'bg-blue-100 text-blue-800'
                    ];
                    
                    $status_color = $status_colors[$booking['status']] ?? 'bg-gray-100 text-gray-800';
                    ?>
                    
                    <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow">
                        <!-- Experience Image -->
                        <div class="aspect-w-16 aspect-h-9">
                            <img src="<?php echo !empty($images) ? htmlspecialchars($images[0]) : '../assets/images/experience-placeholder.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($booking['title']); ?>"
                                 class="w-full h-48 object-cover">
                        </div>
                        
                        <div class="p-6">
                            <!-- Status Badge -->
                            <div class="flex justify-between items-start mb-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $status_color; ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                                <span class="text-sm text-gray-500">
                                    Booking #<?php echo $booking['id']; ?>
                                </span>
                            </div>
                            
                            <!-- Experience Title -->
                            <h3 class="text-lg font-semibold text-gray-900 mb-2">
                                <a href="experience_details.php?id=<?php echo $booking['experience_id']; ?>" 
                                   class="hover:text-primary">
                                    <?php echo htmlspecialchars($booking['title']); ?>
                                </a>
                            </h3>
                            
                            <!-- Guide Info -->
                            <p class="text-sm text-gray-600 mb-3">
                                Guide: <?php echo htmlspecialchars($booking['guide_first_name'] . ' ' . $booking['guide_last_name']); ?>
                            </p>
                            
                            <!-- Booking Details -->
                            <div class="space-y-2 text-sm text-gray-600">
                                <div class="flex items-center">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a4 4 0 118 0v4m-4 8a4 4 0 11-8 0v-1h8v1z"/>
                                    </svg>
                                    Experience Date: <?php echo $experience_date->format('M j, Y'); ?>
                                </div>
                                
                                <div class="flex items-center">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                    </svg>
                                    Participants: <?php echo $booking['participants']; ?>
                                </div>
                                
                                <div class="flex items-center">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/>
                                    </svg>
                                    Total: <?php echo formatPrice($booking['total_amount']); ?>
                                </div>
                                
                                <div class="flex items-center">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a4 4 0 118 0v4m-4 8a4 4 0 11-8 0v-1h8v1z"/>
                                    </svg>
                                    Booked: <?php echo $booking_date->format('M j, Y'); ?>
                                </div>
                            </div>
                            
                            <!-- Special Requests -->
                            <?php if (!empty($booking['special_requests'])): ?>
                                <div class="mt-3 p-3 bg-gray-50 rounded-lg">
                                    <p class="text-sm text-gray-600">
                                        <strong>Special Requests:</strong><br>
                                        <?php echo htmlspecialchars($booking['special_requests']); ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Action Buttons -->
                            <div class="mt-4 flex space-x-2">
                                <a href="experience_details.php?id=<?php echo $booking['experience_id']; ?>" 
                                   class="flex-1 btn-outline text-center">
                                    View Experience
                                </a>
                                
                                <?php if ($booking['status'] === 'confirmed' && $experience_date > $now): ?>
                                    <button onclick="cancelBooking(<?php echo $booking['id']; ?>)" 
                                            class="flex-1 bg-red-600 text-white px-3 py-2 rounded-lg text-sm font-medium hover:bg-red-700 transition-colors">
                                        Cancel
                                    </button>
                                <?php elseif ($booking['status'] === 'completed'): ?>
                                    <a href="reviews.php?experience_id=<?php echo $booking['experience_id']; ?>" 
                                       class="flex-1 btn-primary text-center">
                                        Write Review
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination (if needed) -->
            <div class="mt-8 flex justify-center">
                <nav class="flex items-center space-x-2">
                    <!-- Add pagination if you have many bookings -->
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function cancelBooking(bookingId) {
    if (confirm('Are you sure you want to cancel this booking? This action cannot be undone.')) {
        fetch('../api/bookings.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'cancel',
                booking_id: bookingId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Booking cancelled successfully', 'success');
                location.reload();
            } else {
                showNotification(data.message || 'Failed to cancel booking', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred while cancelling the booking', 'error');
        });
    }
}

function showNotification(message, type) {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 ${
        type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
    }`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Remove after 3 seconds
    setTimeout(() => {
        notification.remove();
    }, 3000);
}
</script>

<?php require_once '../includes/footer.php'; ?>

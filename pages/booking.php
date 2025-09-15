<?php
require_once '../config/config.php';
require_once '../includes/header.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$error = '';
$success = '';

// Handle booking form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $experience_id = (int)$_POST['experience_id'];
    $booking_date = $_POST['booking_date'];
    $participants = (int)$_POST['participants'];
    
    try {
        $db = getDB();
        
        // Get experience details
        $stmt = $db->prepare("SELECT * FROM experiences WHERE id = ? AND is_available = 1");
        $stmt->execute([$experience_id]);
        $experience = $stmt->fetch();
        
        if (!$experience) {
            throw new Exception('Experience not found or not available');
        }
        
        // Validate participants
        if ($participants < 1 || $participants > $experience['max_participants']) {
            throw new Exception('Invalid number of participants');
        }
        
        // Validate date
        if (strtotime($booking_date) <= time()) {
            throw new Exception('Booking date must be in the future');
        }
        
        // Calculate total amount
        $total_amount = $experience['price'] * $participants;
        
        // Insert booking
        $stmt = $db->prepare("INSERT INTO bookings (user_id, experience_id, booking_date, participants, total_amount, status) 
                             VALUES (?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([$_SESSION['user_id'], $experience_id, $booking_date, $participants, $total_amount]);
        
        $booking_id = $db->lastInsertId();
        
        // Update experience booking count
        $stmt = $db->prepare("UPDATE experiences SET total_bookings = total_bookings + 1 WHERE id = ?");
        $stmt->execute([$experience_id]);
        
        $success = "Booking confirmed! Your booking ID is #" . $booking_id;
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-2xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-sm p-8">
            <h1 class="text-3xl font-bold mb-6">Booking Confirmation</h1>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <?php echo htmlspecialchars($success); ?>
                </div>
                <div class="text-center">
                    <a href="user_profile.php" class="bg-primary text-white px-6 py-3 rounded-md hover:bg-primary-dark transition-colors">
                        View My Bookings
                    </a>
                </div>
            <?php else: ?>
                <p class="text-gray-600 mb-6">There was an issue processing your booking. Please try again.</p>
                <div class="text-center">
                    <a href="experience_listings.php" class="bg-primary text-white px-6 py-3 rounded-md hover:bg-primary-dark transition-colors">
                        Back to Experiences
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

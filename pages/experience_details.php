<?php
require_once '../config/config.php';
require_once '../includes/header.php';

// Get experience ID from URL
$experience_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$experience_id) {
    header('Location: experience_listings.php');
    exit();
}

// Fetch experience details
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT e.*, ec.name as category_name, ec.color as category_color, 
                         u.first_name, u.last_name, u.profile_image, u.phone, u.email
                         FROM experiences e 
                         LEFT JOIN experience_categories ec ON e.category_id = ec.id 
                         LEFT JOIN users u ON e.guide_id = u.id 
                         WHERE e.id = ? AND e.is_available = 1");
    $stmt->execute([$experience_id]);
    $experience = $stmt->fetch();
    
    if (!$experience) {
        header('Location: experience_listings.php');
        exit();
    }
    
    // Parse JSON fields
    $images = json_decode($experience['images'], true) ?: [];
    $includes = json_decode($experience['includes'], true) ?: [];
    $requirements = json_decode($experience['requirements'], true) ?: [];
    
} catch (Exception $e) {
    handleError($e->getMessage());
    header('Location: experience_listings.php');
    exit();
}
?>

<div class="min-h-screen bg-gray-50">
    <!-- Hero Section with Image Gallery -->
    <div class="relative h-96 bg-gray-900">
        <?php if (!empty($images)): ?>
            <img src="<?php echo htmlspecialchars($images[0]); ?>" 
                 alt="<?php echo htmlspecialchars($experience['title']); ?>" 
                 class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <?php endif; ?>
        
        <div class="absolute bottom-0 left-0 right-0 p-8 text-white">
            <div class="max-w-7xl mx-auto">
                <span class="inline-block px-3 py-1 rounded-full text-sm font-medium mb-4" 
                      style="background-color: <?php echo htmlspecialchars($experience['category_color']); ?>">
                    <?php echo htmlspecialchars($experience['category_name']); ?>
                </span>
                <h1 class="text-4xl font-bold mb-2"><?php echo htmlspecialchars($experience['title']); ?></h1>
                <p class="text-xl opacity-90"><?php echo htmlspecialchars($experience['location']); ?></p>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Main Content -->
            <div class="lg:col-span-2">
                <!-- Description -->
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                    <h2 class="text-2xl font-semibold mb-4">About This Experience</h2>
                    <p class="text-gray-700 leading-relaxed"><?php echo nl2br(htmlspecialchars($experience['description'])); ?></p>
                </div>

                <!-- What's Included -->
                <?php if (!empty($includes)): ?>
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                    <h2 class="text-2xl font-semibold mb-4">What's Included</h2>
                    <ul class="space-y-2">
                        <?php foreach ($includes as $item): ?>
                            <li class="flex items-center">
                                <svg class="w-5 h-5 text-green-500 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <?php echo htmlspecialchars($item); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- Requirements -->
                <?php if (!empty($requirements)): ?>
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                    <h2 class="text-2xl font-semibold mb-4">Requirements</h2>
                    <ul class="space-y-2">
                        <?php foreach ($requirements as $requirement): ?>
                            <li class="flex items-center">
                                <svg class="w-5 h-5 text-blue-500 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                </svg>
                                <?php echo htmlspecialchars($requirement); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- Guide Information -->
                <?php if ($experience['guide_id']): ?>
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h2 class="text-2xl font-semibold mb-4">Your Guide</h2>
                    <div class="flex items-center">
                        <img src="<?php echo htmlspecialchars($experience['profile_image'] ?: 'https://via.placeholder.com/64x64?text=Guide'); ?>" 
                             alt="Guide" class="w-16 h-16 rounded-full object-cover mr-4">
                        <div>
                            <h3 class="font-semibold text-lg"><?php echo htmlspecialchars($experience['first_name'] . ' ' . $experience['last_name']); ?></h3>
                            <p class="text-gray-600">Local Guide</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Booking Sidebar -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-sm p-6 sticky top-4">
                    <div class="text-center mb-6">
                        <div class="text-3xl font-bold text-primary mb-2">
                            $<?php echo number_format($experience['price'], 2); ?>
                        </div>
                        <div class="text-gray-600">per person</div>
                    </div>

                    <!-- Experience Details -->
                    <div class="space-y-4 mb-6">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Duration:</span>
                            <span class="font-medium"><?php echo htmlspecialchars($experience['duration']); ?> hours</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Max Participants:</span>
                            <span class="font-medium"><?php echo htmlspecialchars($experience['max_participants']); ?> people</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Difficulty:</span>
                            <span class="font-medium"><?php echo htmlspecialchars($experience['difficulty_level']); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Rating:</span>
                            <div class="flex items-center">
                                <span class="font-medium"><?php echo number_format($experience['average_rating'], 1); ?></span>
                                <svg class="w-4 h-4 text-yellow-400 ml-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                                <span class="text-gray-500 text-sm ml-1">(<?php echo $experience['total_reviews']; ?> reviews)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Booking Form -->
                    <form action="booking.php" method="POST" class="space-y-4">
                        <input type="hidden" name="experience_id" value="<?php echo $experience['id']; ?>">
                        
                        <div>
                            <label for="booking_date" class="block text-sm font-medium text-gray-700 mb-1">Select Date</label>
                            <input type="date" id="booking_date" name="booking_date" required
                                   min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>
                        
                        <div>
                            <label for="participants" class="block text-sm font-medium text-gray-700 mb-1">Participants</label>
                            <select id="participants" name="participants" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary">
                                <?php for ($i = 1; $i <= $experience['max_participants']; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?> <?php echo $i == 1 ? 'person' : 'people'; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <button type="submit" class="w-full bg-primary text-white py-3 px-4 rounded-md hover:bg-primary-dark transition-colors font-medium">
                            Book Now
                        </button>
                    </form>

                    <div class="mt-4 text-center">
                        <button onclick="addToWishlist(<?php echo $experience['id']; ?>)" 
                                class="text-primary hover:text-primary-dark font-medium">
                            ♡ Add to Wishlist
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function addToWishlist(experienceId) {
    fetch('../api/wishlist.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'add',
            experience_id: experienceId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Added to wishlist!');
        } else {
            alert(data.message || 'Please login to add to wishlist');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred');
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>

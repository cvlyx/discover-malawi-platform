<?php
require_once '../config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

require_once '../includes/header.php';

$user_id = $_SESSION['user_id'];

try {
    $db = getDB();
    
    // Get user's reviews for experiences
    $stmt = $db->prepare("SELECT r.*, e.title as experience_title, e.location, e.images,
                         ec.name as category_name, ec.color as category_color
                         FROM reviews r
                         JOIN experiences e ON r.reviewable_id = e.id
                         LEFT JOIN experience_categories ec ON e.category_id = ec.id
                         WHERE r.user_id = ? AND r.reviewable_type = 'experience'
                         ORDER BY r.created_at DESC");
    $stmt->execute([$user_id]);
    $experience_reviews = $stmt->fetchAll();
    
    // Get user's reviews for products
    $stmt = $db->prepare("SELECT r.*, p.name as product_name, p.images,
                         a.specialization, u.first_name as artist_first_name, u.last_name as artist_last_name
                         FROM reviews r
                         JOIN products p ON r.reviewable_id = p.id
                         JOIN artists a ON p.artist_id = a.id
                         JOIN users u ON a.user_id = u.id
                         WHERE r.user_id = ? AND r.reviewable_type = 'product'
                         ORDER BY r.created_at DESC");
    $stmt->execute([$user_id]);
    $product_reviews = $stmt->fetchAll();
    
} catch (Exception $e) {
    handleError($e->getMessage());
    $experience_reviews = [];
    $product_reviews = [];
}
?>

<div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">My Reviews</h1>
            <p class="text-gray-600">View and manage your reviews for experiences and products</p>
        </div>

        <!-- Tab Navigation -->
        <div class="mb-8">
            <nav class="flex space-x-8">
                <button onclick="showTab('experiences')" id="experiences-tab" 
                        class="py-2 px-1 border-b-2 border-primary text-primary font-medium">
                    Experience Reviews (<?php echo count($experience_reviews); ?>)
                </button>
                <button onclick="showTab('products')" id="products-tab" 
                        class="py-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                    Product Reviews (<?php echo count($product_reviews); ?>)
                </button>
            </nav>
        </div>

        <!-- Experience Reviews Tab -->
        <div id="experiences-content" class="tab-content">
            <?php if (empty($experience_reviews)): ?>
                <div class="bg-white rounded-lg shadow-sm p-12 text-center">
                    <svg class="w-24 h-24 text-gray-300 mx-auto mb-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                    </svg>
                    <h2 class="text-2xl font-semibold text-gray-900 mb-4">No Experience Reviews Yet</h2>
                    <p class="text-gray-600 mb-8">Share your experiences to help other travelers!</p>
                    <a href="user_bookings.php" class="bg-primary text-white px-6 py-3 rounded-md hover:bg-primary-dark transition-colors">
                        View My Bookings
                    </a>
                </div>
            <?php else: ?>
                <div class="space-y-6">
                    <?php foreach ($experience_reviews as $review): 
                        $images = json_decode($review['images'], true) ?: [];
                        $main_image = !empty($images) ? $images[0] : 'https://images.pixabay.com/photo/2019/07/25/18/58/lake-malawi-4362341_1280.jpg';
                    ?>
                        <div class="bg-white rounded-lg shadow-sm p-6">
                            <div class="flex">
                                <img src="<?php echo strpos($main_image, 'http') === 0 ? htmlspecialchars($main_image) : '../' . htmlspecialchars($main_image); ?>" 
                                     alt="<?php echo htmlspecialchars($review['experience_title']); ?>" 
                                     class="w-24 h-24 rounded-lg object-cover mr-6">
                                
                                <div class="flex-1">
                                    <div class="flex justify-between items-start mb-2">
                                        <div>
                                            <span class="inline-block px-2 py-1 rounded-full text-xs font-medium mb-2" 
                                                  style="background-color: <?php echo htmlspecialchars($review['category_color']); ?>; color: white;">
                                                <?php echo htmlspecialchars($review['category_name']); ?>
                                            </span>
                                            <h3 class="text-lg font-semibold">
                                                <a href="experience_details.php?id=<?php echo $review['experience_id']; ?>" 
                                                   class="hover:text-primary transition-colors">
                                                    <?php echo htmlspecialchars($review['experience_title']); ?>
                                                </a>
                                            </h3>
                                            <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($review['location']); ?></p>
                                        </div>
                                        
                                        <div class="text-right">
                                            <div class="flex items-center mb-1">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <svg class="w-4 h-4 <?php echo $i <= $review['rating'] ? 'text-yellow-400' : 'text-gray-300'; ?>" 
                                                         fill="currentColor" viewBox="0 0 20 20">
                                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                                    </svg>
                                                <?php endfor; ?>
                                            </div>
                                            <p class="text-sm text-gray-500"><?php echo date('M j, Y', strtotime($review['created_at'])); ?></p>
                                        </div>
                                    </div>
                                    
                                    <p class="text-gray-700 leading-relaxed"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                    
                                    <div class="mt-4 flex space-x-4">
                                        <button onclick="editReview('experience', <?php echo $review['id']; ?>)" 
                                                class="text-primary hover:text-primary-dark text-sm font-medium">
                                            Edit Review
                                        </button>
                                        <button onclick="deleteReview('experience', <?php echo $review['id']; ?>)" 
                                                class="text-red-600 hover:text-red-800 text-sm font-medium">
                                            Delete Review
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Product Reviews Tab -->
        <div id="products-content" class="tab-content hidden">
            <?php if (empty($product_reviews)): ?>
                <div class="bg-white rounded-lg shadow-sm p-12 text-center">
                    <svg class="w-24 h-24 text-gray-300 mx-auto mb-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                    </svg>
                    <h2 class="text-2xl font-semibold text-gray-900 mb-4">No Product Reviews Yet</h2>
                    <p class="text-gray-600 mb-8">Share your thoughts on artisan products you've purchased!</p>
                    <a href="orders.php" class="bg-primary text-white px-6 py-3 rounded-md hover:bg-primary-dark transition-colors">
                        View My Orders
                    </a>
                </div>
            <?php else: ?>
                <div class="space-y-6">
                    <?php foreach ($product_reviews as $review): ?>
                        <div class="bg-white rounded-lg shadow-sm p-6">
                            <div class="flex">
                                <?php
                                $images = json_decode($review['images'], true);
                                $main_image = !empty($images) ? $images[0] : 'https://via.placeholder.com/96x96?text=Product';
                                ?>
                                <img src="<?php echo strpos($main_image, 'http') === 0 ? htmlspecialchars($main_image) : '../' . htmlspecialchars($main_image); ?>" 
                                     alt="<?php echo htmlspecialchars($review['product_name']); ?>" 
                                     class="w-24 h-24 rounded-lg object-cover mr-6">
                                
                                <div class="flex-1">
                                    <div class="flex justify-between items-start mb-2">
                                        <div>
                                            <h3 class="text-lg font-semibold">
                                                <a href="product_details.php?id=<?php echo $review['product_id']; ?>" 
                                                   class="hover:text-primary transition-colors">
                                                    <?php echo htmlspecialchars($review['product_name']); ?>
                                                </a>
                                            </h3>
                                            <p class="text-gray-600 text-sm">
                                                By <?php echo htmlspecialchars($review['artist_first_name'] . ' ' . $review['artist_last_name']); ?>
                                            </p>
                                            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($review['specialization']); ?></p>
                                        </div>
                                        
                                        <div class="text-right">
                                            <div class="flex items-center mb-1">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <svg class="w-4 h-4 <?php echo $i <= $review['rating'] ? 'text-yellow-400' : 'text-gray-300'; ?>" 
                                                         fill="currentColor" viewBox="0 0 20 20">
                                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                                    </svg>
                                                <?php endfor; ?>
                                            </div>
                                            <p class="text-sm text-gray-500"><?php echo date('M j, Y', strtotime($review['created_at'])); ?></p>
                                        </div>
                                    </div>
                                    
                                    <p class="text-gray-700 leading-relaxed"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                    
                                    <div class="mt-4 flex space-x-4">
                                        <button onclick="editReview('product', <?php echo $review['id']; ?>)" 
                                                class="text-primary hover:text-primary-dark text-sm font-medium">
                                            Edit Review
                                        </button>
                                        <button onclick="deleteReview('product', <?php echo $review['id']; ?>)" 
                                                class="text-red-600 hover:text-red-800 text-sm font-medium">
                                            Delete Review
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function showTab(tabName) {
    // Hide all tab contents
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.add('hidden');
    });
    
    // Remove active class from all tabs
    document.querySelectorAll('[id$="-tab"]').forEach(tab => {
        tab.classList.remove('border-primary', 'text-primary');
        tab.classList.add('border-transparent', 'text-gray-500');
    });
    
    // Show selected tab content
    document.getElementById(tabName + '-content').classList.remove('hidden');
    
    // Add active class to selected tab
    const activeTab = document.getElementById(tabName + '-tab');
    activeTab.classList.remove('border-transparent', 'text-gray-500');
    activeTab.classList.add('border-primary', 'text-primary');
}

function editReview(type, reviewId) {
    // Redirect to edit review page
    window.location.href = `edit_review.php?type=${type}&id=${reviewId}`;
}

function deleteReview(type, reviewId) {
    if (confirm('Are you sure you want to delete this review?')) {
        fetch('../api/reviews.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'delete',
                type: type,
                review_id: reviewId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Error deleting review');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred');
        });
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

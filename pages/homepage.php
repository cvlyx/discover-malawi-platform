<?php
$page_title = "Authentic Experiences & Artisan Crafts";
$page_description = "Discover authentic Malawian tourism experiences and handcrafted artisan products. Support local communities through sustainable tourism and fair trade marketplace.";

require_once '../includes/header.php';

// Fetch featured experiences
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT e.*, ec.name as category_name, u.first_name, u.last_name 
                         FROM experiences e 
                         LEFT JOIN experience_categories ec ON e.category_id = ec.id 
                         LEFT JOIN users u ON e.guide_id = u.id 
                         WHERE e.is_featured = 1 AND e.is_available = 1 
                         ORDER BY e.average_rating DESC LIMIT 3");
    $stmt->execute();
    $featured_experiences = $stmt->fetchAll();
} catch (Exception $e) {
    $featured_experiences = [];
    handleError($e->getMessage());
}

// Fetch featured artisans
try {
    $stmt = $db->prepare("SELECT a.*, u.first_name, u.last_name, u.profile_image,
                         (SELECT COUNT(*) FROM products p WHERE p.artist_id = a.id AND p.is_available = 1) as product_count
                         FROM artists a 
                         JOIN users u ON a.user_id = u.id 
                         WHERE a.is_featured = 1 
                         ORDER BY a.rating DESC LIMIT 3");
    $stmt->execute();
    $featured_artisans = $stmt->fetchAll();
} catch (Exception $e) {
    $featured_artisans = [];
    handleError($e->getMessage());
}

// Get community impact stats
try {
    $stmt = $db->query("SELECT 
                       (SELECT COUNT(*) FROM artists) as total_artisans,
                       (SELECT COUNT(*) FROM users WHERE role IN ('artist', 'user')) as total_users,
                       (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'delivered') as total_income,
                       (SELECT COUNT(*) FROM bookings WHERE status = 'completed') as total_visitors");
    $stats = $stmt->fetch();
} catch (Exception $e) {
    $stats = ['total_artisans' => 0, 'total_users' => 0, 'total_income' => 0, 'total_visitors' => 0];
    handleError($e->getMessage());
}
?>

<!-- Hero Section -->
<section class="relative h-screen flex items-center justify-center overflow-hidden">
    <div class="absolute inset-0 z-0">
        <img src="https://images.unsplash.com/photo-1578662996442-48f60103fc96?q=80&w=2940&auto=format&fit=crop&ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D" alt="Malawian landscape with traditional village" class="w-full h-full object-cover" loading="eager" onerror="this.src='https://images.pexels.com/photos/1450360/pexels-photo-1450360.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=2'; this.onerror=null;" />
    </div>
    <div class="absolute inset-0 bg-gradient-to-r from-black/60 via-black/40 to-transparent z-10"></div>
    
    <div class="relative z-20 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-fluid-3xl md:text-6xl font-heading font-bold text-white mb-6 animate-fade-in-up">
            Discover Authentic <span class="text-accent">Malawi</span>
        </h1>
        <p class="text-fluid-lg md:text-xl text-white/90 mb-8 max-w-2xl mx-auto animate-fade-in-up" style="animation-delay: 0.2s;">
            Connect with local communities through sustainable tourism experiences and support traditional artisans with handcrafted treasures
        </p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center animate-fade-in-up" style="animation-delay: 0.4s;">
            <a href="experience_listings.php" class="btn-primary text-lg px-8 py-4 hover:scale-105 transition-transform">
                Explore Experiences
            </a>
            <a href="artisan_marketplace.php" class="btn-secondary text-lg px-8 py-4 hover:scale-105 transition-transform">
                Shop Artisan Products
            </a>
        </div>
    </div>

    <!-- Scroll Indicator -->
    <div class="absolute bottom-8 left-1/2 transform -translate-x-1/2 z-20">
        <div class="animate-bounce">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
            </svg>
        </div>
    </div>
</section>

<!-- Featured Experiences Section -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-fluid-2xl md:text-4xl font-heading font-bold text-gray-900 mb-4">
                Featured Experiences
            </h2>
            <p class="text-fluid-base text-gray-600 max-w-2xl mx-auto">
                Immerse yourself in authentic Malawian culture through carefully curated experiences that benefit local communities
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php if (empty($featured_experiences)): ?>
                <!-- Default experiences if none in database -->
                <div class="card group cursor-pointer" onclick="window.location.href='experience_details.php?id=1'">
                    <div class="relative overflow-hidden rounded-t-lg">
                        <img src="https://images.pixabay.com/photo/2019/07/25/18/58/lake-malawi-4362341_1280.jpg" alt="Lake Malawi cultural tour" class="w-full h-48 object-cover group-hover:scale-110 transition-transform duration-300" loading="lazy" />
                        <div class="absolute top-4 left-4">
                            <span class="bg-primary text-white px-3 py-1 rounded-full text-sm font-medium">Cultural</span>
                        </div>
                    </div>
                    <div class="p-6">
                        <h3 class="font-heading font-semibold text-lg text-gray-900 mb-2">Lake Malawi Village Experience</h3>
                        <p class="text-gray-600 text-sm mb-4">Experience traditional fishing methods and local customs with lakeside communities</p>
                        <div class="flex items-center justify-between text-sm text-gray-500 mb-4">
                            <span class="flex items-center">
                                <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                </svg>
                                3 days
                            </span>
                            <span class="flex items-center">
                                <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                                </svg>
                                Mangochi
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-2xl font-bold text-primary">$285</span>
                            <span class="text-sm text-gray-500">per person</span>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($featured_experiences as $experience): ?>
                    <div class="card group cursor-pointer" onclick="window.location.href='experience_details.php?id=<?php echo $experience['id']; ?>'">
                        <div class="relative overflow-hidden rounded-t-lg">
                            <?php 
                            $images = json_decode($experience['images'], true);
                            $main_image = !empty($images) ? $images[0] : 'https://images.pixabay.com/photo/2019/07/25/18/58/lake-malawi-4362341_1280.jpg';
                            ?>
                            <img src="<?php echo strpos($main_image, 'http') === 0 ? htmlspecialchars($main_image) : '../' . htmlspecialchars($main_image); ?>" alt="<?php echo htmlspecialchars($experience['title']); ?>" class="w-full h-48 object-cover group-hover:scale-110 transition-transform duration-300" loading="lazy" />
                            <div class="absolute top-4 left-4">
                                <span class="bg-primary text-white px-3 py-1 rounded-full text-sm font-medium"><?php echo htmlspecialchars($experience['category_name']); ?></span>
                            </div>
                        </div>
                        <div class="p-6">
                            <h3 class="font-heading font-semibold text-lg text-gray-900 mb-2"><?php echo htmlspecialchars($experience['title']); ?></h3>
                            <p class="text-gray-600 text-sm mb-4"><?php echo htmlspecialchars(substr($experience['description'], 0, 100) . '...'); ?></p>
                            <div class="flex items-center justify-between text-sm text-gray-500 mb-4">
                                <span class="flex items-center">
                                    <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                    </svg>
                                    <?php echo htmlspecialchars($experience['duration']); ?>
                                </span>
                                <span class="flex items-center">
                                    <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                                    </svg>
                                    <?php echo htmlspecialchars($experience['location']); ?>
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-2xl font-bold text-primary"><?php echo formatPrice($experience['price']); ?></span>
                                <span class="text-sm text-gray-500">per person</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="text-center mt-12">
            <a href="experience_listings.php" class="btn-primary">View All Experiences</a>
        </div>
    </div>
</section>

<!-- Artisan Spotlight Section -->
<section class="py-16 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-fluid-2xl md:text-4xl font-heading font-bold text-gray-900 mb-4">
                Featured Artisans
            </h2>
            <p class="text-fluid-base text-gray-600 max-w-2xl mx-auto">
                Meet the talented craftspeople preserving Malawian traditions through their beautiful handmade creations
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php if (empty($featured_artisans)): ?>
                <!-- Default artisans if none in database -->
                <div class="card group cursor-pointer" onclick="window.location.href='artist_profile.php?id=1'">
                    <div class="p-6">
                        <div class="flex items-center mb-4">
                            <img src="https://images.pexels.com/photos/1222271/pexels-photo-1222271.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=2" alt="Grace Mwale - Traditional Weaver" class="w-16 h-16 rounded-full object-cover mr-4" loading="lazy" />
                            <div>
                                <h3 class="font-heading font-semibold text-lg text-gray-900">Grace Mwale</h3>
                                <p class="text-gray-600 text-sm">Traditional Weaver</p>
                            </div>
                        </div>
                        <p class="text-gray-600 text-sm mb-4">Specializing in traditional chitenje fabrics and contemporary designs that celebrate Malawian heritage</p>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-500">15+ products</span>
                            <span class="text-primary font-medium">View Collection</span>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($featured_artisans as $artisan): ?>
                    <div class="card group cursor-pointer" onclick="window.location.href='artist_profile.php?id=<?php echo $artisan['user_id']; ?>'">
                        <div class="p-6">
                            <div class="flex items-center mb-4">
                                <img src="<?php echo $artisan['profile_image'] ?: 'https://images.pexels.com/photos/1222271/pexels-photo-1222271.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=2'; ?>" alt="<?php echo htmlspecialchars($artisan['first_name'] . ' ' . $artisan['last_name']); ?>" class="w-16 h-16 rounded-full object-cover mr-4" loading="lazy" />
                                <div>
                                    <h3 class="font-heading font-semibold text-lg text-gray-900"><?php echo htmlspecialchars($artisan['first_name'] . ' ' . $artisan['last_name']); ?></h3>
                                    <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($artisan['specialization'] ?: 'Artisan'); ?></p>
                                </div>
                            </div>
                            <p class="text-gray-600 text-sm mb-4"><?php echo htmlspecialchars($artisan['community_impact_description'] ?: 'Creating beautiful handcrafted items that celebrate Malawian culture and traditions.'); ?></p>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-500"><?php echo $artisan['product_count']; ?>+ products</span>
                                <span class="text-primary font-medium">View Collection</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="text-center mt-12">
            <a href="artisan_marketplace.php" class="btn-secondary">Explore Marketplace</a>
        </div>
    </div>
</section>

<!-- Impact Statistics Section -->
<section class="py-16 bg-primary text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-fluid-2xl md:text-4xl font-heading font-bold mb-4">
                Community Impact
            </h2>
            <p class="text-fluid-base text-white/90 max-w-2xl mx-auto">
                Together, we're creating sustainable livelihoods and preserving cultural heritage across Malawi
            </p>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
            <div class="text-center">
                <div class="text-4xl md:text-5xl font-bold text-accent mb-2" data-target="<?php echo $stats['total_users']; ?>">0</div>
                <p class="text-white/90">Local Businesses Supported</p>
            </div>
            <div class="text-center">
                <div class="text-4xl md:text-5xl font-bold text-accent mb-2" data-target="<?php echo $stats['total_artisans']; ?>">0</div>
                <p class="text-white/90">Artisans Empowered</p>
            </div>
            <div class="text-center">
                <div class="text-4xl md:text-5xl font-bold text-accent mb-2" data-target="<?php echo number_format($stats['total_income']); ?>">$0</div>
                <p class="text-white/90">Community Income Generated</p>
            </div>
            <div class="text-center">
                <div class="text-4xl md:text-5xl font-bold text-accent mb-2" data-target="<?php echo $stats['total_visitors']; ?>">0</div>
                <p class="text-white/90">Travelers Connected</p>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-fluid-2xl md:text-4xl font-heading font-bold text-gray-900 mb-4">
                Traveler Stories
            </h2>
            <p class="text-fluid-base text-gray-600 max-w-2xl mx-auto">
                Hear from fellow travelers who've experienced the magic of authentic Malawian hospitality
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <!-- Testimonial 1 -->
            <div class="card p-6">
                <div class="flex items-center mb-4">
                    <img src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?q=80&w=2940&auto=format&fit=crop&ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D" alt="Sarah Johnson" class="w-12 h-12 rounded-full object-cover mr-4" loading="lazy" />
                    <div>
                        <h4 class="font-semibold text-gray-900">Sarah Johnson</h4>
                        <p class="text-sm text-gray-600">United Kingdom</p>
                    </div>
                </div>
                <div class="flex mb-3">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <svg class="w-5 h-5 text-accent" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                    <?php endfor; ?>
                </div>
                <p class="text-gray-600 text-sm">
                    "The Lake Malawi village experience was absolutely transformative. The warmth of the local community and the authentic cultural immersion exceeded all my expectations."
                </p>
            </div>

            <!-- Testimonial 2 -->
            <div class="card p-6">
                <div class="flex items-center mb-4">
                    <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=2787&auto=format&fit=crop&ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D" alt="Michael Chen" class="w-12 h-12 rounded-full object-cover mr-4" loading="lazy" />
                    <div>
                        <h4 class="font-semibold text-gray-900">Michael Chen</h4>
                        <p class="text-sm text-gray-600">Australia</p>
                    </div>
                </div>
                <div class="flex mb-3">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <svg class="w-5 h-5 text-accent" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                    <?php endfor; ?>
                </div>
                <p class="text-gray-600 text-sm">
                    "The handcrafted items I purchased from the marketplace are not just beautiful souvenirs, but meaningful connections to the talented artisans who created them."
                </p>
            </div>

            <!-- Testimonial 3 -->
            <div class="card p-6">
                <div class="flex items-center mb-4">
                    <img src="https://images.unsplash.com/photo-1494790108755-2616c9c0b8e4?q=80&w=2787&auto=format&fit=crop&ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D" alt="Emma Rodriguez" class="w-12 h-12 rounded-full object-cover mr-4" loading="lazy" />
                    <div>
                        <h4 class="font-semibold text-gray-900">Emma Rodriguez</h4>
                        <p class="text-sm text-gray-600">Spain</p>
                    </div>
                </div>
                <div class="flex mb-3">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <svg class="w-5 h-5 text-accent" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                    <?php endfor; ?>
                </div>
                <p class="text-gray-600 text-sm">
                    "Knowing that my purchase directly supports local artisans and their families makes every item even more special. This is responsible tourism at its best."
                </p>
            </div>
        </div>
    </div>
</section>

<script>
// Counter animation for impact statistics
function animateCounters() {
    const counters = document.querySelectorAll('[data-target]');
    
    counters.forEach(counter => {
        const target = parseInt(counter.getAttribute('data-target'));
        const increment = target / 100;
        let current = 0;
        
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                counter.textContent = target.toLocaleString();
                clearInterval(timer);
            } else {
                counter.textContent = Math.floor(current).toLocaleString();
            }
        }, 20);
    });
}

// Trigger animation when section comes into view
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            animateCounters();
            observer.unobserve(entry.target);
        }
    });
});

const statsSection = document.querySelector('.bg-primary');
if (statsSection) {
    observer.observe(statsSection);
}
</script>

<?php require_once '../includes/footer.php'; ?>

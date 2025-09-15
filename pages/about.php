<?php
$page_title = "About Discover Malawi";
require_once '../config/config.php';

try {
    $db = getDB();
    
    // Get some statistics for the about page
    $stats = [];
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE role != 'admin'");
    $stats['users'] = $stmt->fetch()['count'];
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM artists WHERE is_verified = 1");
    $stats['artists'] = $stmt->fetch()['count'];
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM products WHERE is_available = 1");
    $stats['products'] = $stmt->fetch()['count'];
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM experiences WHERE is_available = 1");
    $stats['experiences'] = $stmt->fetch()['count'];
    
} catch (Exception $e) {
    $stats = ['users' => 0, 'artists' => 0, 'products' => 0, 'experiences' => 0];
}

require_once '../includes/header.php';
?>

<!-- Hero Section -->
<section class="relative bg-gradient-to-r from-primary to-primary-700 text-white py-20">
    <div class="absolute inset-0 bg-black opacity-20"></div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-4xl md:text-6xl font-heading font-bold mb-6">
            About Discover Malawi
        </h1>
        <p class="text-xl md:text-2xl mb-8 max-w-3xl mx-auto">
            Connecting the world to the authentic heart and soul of Malawi through meaningful experiences and artisan crafts
        </p>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <!-- Mission Section -->
    <section class="mb-20">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
            <div>
                <h2 class="text-3xl font-heading font-bold text-gray-900 mb-6">Our Mission</h2>
                <p class="text-lg text-gray-700 mb-6 leading-relaxed">
                    Discover Malawi is more than just a platform – we're a bridge connecting travelers and art enthusiasts 
                    with the authentic culture, traditions, and craftsmanship of Malawi. We believe in the power of 
                    meaningful connections and sustainable tourism that benefits local communities.
                </p>
                <p class="text-lg text-gray-700 leading-relaxed">
                    Our mission is to showcase the incredible talent of Malawian artisans while providing travelers 
                    with unforgettable, authentic experiences that create lasting memories and positive impact.
                </p>
            </div>
            <div class="relative">
                <img src="../assets/images/about-mission.jpg" alt="Malawian artisan at work" 
                     class="rounded-lg shadow-lg w-full h-96 object-cover">
            </div>
        </div>
    </section>

    <!-- Values Section -->
    <section class="mb-20">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-heading font-bold text-gray-900 mb-4">Our Values</h2>
            <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                Everything we do is guided by our core values that reflect the spirit of Malawi
            </p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="text-center">
                <div class="bg-primary-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-3">Authenticity</h3>
                <p class="text-gray-600">
                    We celebrate genuine Malawian culture, traditions, and craftsmanship without compromise.
                </p>
            </div>
            
            <div class="text-center">
                <div class="bg-secondary-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-3">Community</h3>
                <p class="text-gray-600">
                    We foster connections between visitors and local communities, creating mutual understanding and respect.
                </p>
            </div>
            
            <div class="text-center">
                <div class="bg-green-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-3">Sustainability</h3>
                <p class="text-gray-600">
                    We promote responsible tourism and fair trade practices that benefit local artisans and preserve culture.
                </p>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="mb-20 bg-gray-50 rounded-2xl p-12">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-heading font-bold text-gray-900 mb-4">Our Impact</h2>
            <p class="text-lg text-gray-600">
                Together, we're building a thriving community that celebrates Malawian culture
            </p>
        </div>
        
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-8">
            <div class="text-center">
                <div class="text-4xl font-bold text-primary mb-2"><?php echo number_format($stats['users']); ?>+</div>
                <div class="text-gray-600">Happy Travelers</div>
            </div>
            
            <div class="text-center">
                <div class="text-4xl font-bold text-secondary mb-2"><?php echo number_format($stats['artists']); ?>+</div>
                <div class="text-gray-600">Verified Artisans</div>
            </div>
            
            <div class="text-center">
                <div class="text-4xl font-bold text-green-600 mb-2"><?php echo number_format($stats['products']); ?>+</div>
                <div class="text-gray-600">Unique Products</div>
            </div>
            
            <div class="text-center">
                <div class="text-4xl font-bold text-purple-600 mb-2"><?php echo number_format($stats['experiences']); ?>+</div>
                <div class="text-gray-600">Cultural Experiences</div>
            </div>
        </div>
    </section>

    <!-- Story Section -->
    <section class="mb-20">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
            <div class="order-2 lg:order-1">
                <img src="../assets/images/about-story.jpg" alt="Malawi landscape" 
                     class="rounded-lg shadow-lg w-full h-96 object-cover">
            </div>
            <div class="order-1 lg:order-2">
                <h2 class="text-3xl font-heading font-bold text-gray-900 mb-6">Our Story</h2>
                <p class="text-lg text-gray-700 mb-6 leading-relaxed">
                    Born from a deep love for Malawi's rich cultural heritage, Discover Malawi was founded to address 
                    the gap between authentic local experiences and global accessibility. We recognized that many 
                    talented artisans and experience providers lacked the platform to reach international audiences.
                </p>
                <p class="text-lg text-gray-700 mb-6 leading-relaxed">
                    What started as a small initiative to support local craftspeople has grown into a comprehensive 
                    platform that connects thousands of travelers with authentic Malawian experiences and products.
                </p>
                <p class="text-lg text-gray-700 leading-relaxed">
                    Today, we're proud to be the leading platform for authentic Malawian tourism and artisan products, 
                    creating sustainable livelihoods while preserving and celebrating our beautiful culture.
                </p>
            </div>
        </div>
    </section>

    <!-- Team Section -->
    <section class="mb-20">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-heading font-bold text-gray-900 mb-4">Meet Our Team</h2>
            <p class="text-lg text-gray-600">
                Passionate individuals dedicated to showcasing the best of Malawi
            </p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="text-center">
                <img src="../assets/images/team-member-1.jpg" alt="Team Member" 
                     class="w-32 h-32 rounded-full mx-auto mb-4 object-cover">
                <h3 class="text-xl font-semibold text-gray-900 mb-2">Sarah Banda</h3>
                <p class="text-primary font-medium mb-2">Founder & CEO</p>
                <p class="text-gray-600 text-sm">
                    Passionate about sustainable tourism and cultural preservation, Sarah leads our mission to connect the world with Malawi.
                </p>
            </div>
            
            <div class="text-center">
                <img src="../assets/images/team-member-2.jpg" alt="Team Member" 
                     class="w-32 h-32 rounded-full mx-auto mb-4 object-cover">
                <h3 class="text-xl font-semibold text-gray-900 mb-2">James Mwale</h3>
                <p class="text-primary font-medium mb-2">Head of Artisan Relations</p>
                <p class="text-gray-600 text-sm">
                    With deep roots in Malawian craft traditions, James ensures our artisan partners receive the support they deserve.
                </p>
            </div>
            
            <div class="text-center">
                <img src="../assets/images/team-member-3.jpg" alt="Team Member" 
                     class="w-32 h-32 rounded-full mx-auto mb-4 object-cover">
                <h3 class="text-xl font-semibold text-gray-900 mb-2">Grace Phiri</h3>
                <p class="text-primary font-medium mb-2">Experience Curator</p>
                <p class="text-gray-600 text-sm">
                    Grace curates authentic experiences that showcase the true spirit of Malawian hospitality and culture.
                </p>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="text-center bg-primary text-white rounded-2xl p-12">
        <h2 class="text-3xl font-heading font-bold mb-4">Join Our Journey</h2>
        <p class="text-xl mb-8 max-w-3xl mx-auto">
            Whether you're a traveler seeking authentic experiences or an artisan ready to share your craft with the world, 
            we invite you to be part of our growing community.
        </p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="experience_listings.php" class="btn-secondary">Explore Experiences</a>
            <a href="artisan_marketplace.php" class="btn-white">Shop Artisan Products</a>
            <?php if (!isLoggedIn()): ?>
                <a href="../auth/signup.php" class="btn-outline-white">Join Our Community</a>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require_once '../includes/footer.php'; ?>

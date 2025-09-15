<?php
// Determine the correct path to config based on current directory
$config_path = '';
if (strpos($_SERVER['SCRIPT_NAME'], '/auth/') !== false) {
    $config_path = '../config/config.php';
} elseif (strpos($_SERVER['SCRIPT_NAME'], '/pages/') !== false) {
    $config_path = '../config/config.php';
} elseif (strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false) {
    $config_path = '../config/config.php';
} else {
    $config_path = 'config/config.php';
}
require_once $config_path;
$current_user = getCurrentUser();

// Base URL for links
$base_url = '';
if (strpos($_SERVER['SCRIPT_NAME'], '/auth/') !== false) {
    $base_url = '../';
} elseif (strpos($_SERVER['SCRIPT_NAME'], '/pages/') !== false) {
    $base_url = '../';
} elseif (strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false) {
    $base_url = '../';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo isset($page_title) ? $page_title . ' - ' . SITE_NAME : SITE_NAME; ?></title>
    <link href="../css/tailwind.css" rel="stylesheet">
    <link href="../css/main.css" rel="stylesheet">
    <link href="../css/animations.css" rel="stylesheet">
    <?php if (isset($page_description)): ?>
    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>" />
    <?php endif; ?>
</head>
<body class="bg-background">
    <!-- Navigation Header -->
    <nav class="nav-sticky bg-white/95 backdrop-blur-cultural border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <div class="flex items-center">
                    <a href="<?php echo $base_url; ?>pages/homepage.php" class="flex items-center space-x-2">
                        <svg class="w-8 h-8 text-primary" viewBox="0 0 32 32" fill="currentColor">
                            <path d="M16 2L4 8v16l12 6 12-6V8L16 2zm0 2.5L25.5 9 16 13.5 6.5 9 16 4.5zM6 10.5l9 4.5v11l-9-4.5v-11zm11 15.5v-11l9-4.5v11l-9 4.5z"/>
                        </svg>
                        <span class="font-heading font-bold text-xl text-primary"><?php echo SITE_NAME; ?></span>
                    </a>
                </div>

                <!-- Desktop Navigation -->
                <div class="hidden md:flex items-center space-x-8">
                    <a href="<?php echo $base_url; ?>pages/homepage.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'homepage.php' ? 'text-primary font-medium' : 'text-gray-700 hover:text-primary transition-colors'; ?>">Home</a>
                    <a href="<?php echo $base_url; ?>pages/experience_listings.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'experience_listings.php' ? 'text-primary font-medium' : 'text-gray-700 hover:text-primary transition-colors'; ?>">Experiences</a>
                    <a href="<?php echo $base_url; ?>pages/artisan_marketplace.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'artisan_marketplace.php' ? 'text-primary font-medium' : 'text-gray-700 hover:text-primary transition-colors'; ?>">Marketplace</a>
                    <a href="<?php echo $base_url; ?>pages/about.php" class="text-gray-700 hover:text-primary transition-colors">About</a>
                    <a href="<?php echo $base_url; ?>pages/contact.php" class="text-gray-700 hover:text-primary transition-colors">Contact</a>
                    
                    <?php if (isLoggedIn()): ?>
                        <!-- Shopping Cart -->
                        <div class="relative">
                            <a href="<?php echo $base_url; ?>pages/cart.php" class="touch-target text-gray-700 hover:text-primary transition-colors relative">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-1.5 6M7 13l-1.5 6m0 0h9M17 13v6a2 2 0 01-2 2H9a2 2 0 01-2-2v-6"/>
                                </svg>
                                <span id="cart-counter" class="absolute -top-2 -right-2 bg-accent text-white text-xs rounded-full h-5 w-5 flex items-center justify-center hidden">0</span>
                            </a>
                        </div>
                        
                        <!-- User Menu -->
                        <div class="relative">
                            <button id="user-menu-button" class="flex items-center space-x-2 text-gray-700 hover:text-primary transition-colors">
                                <?php if ($current_user['profile_image']): ?>
                                    <img src="<?php echo $base_url . htmlspecialchars($current_user['profile_image']); ?>" alt="Profile" class="w-8 h-8 rounded-full object-cover border border-gray-200">
                                <?php else: ?>
                                    <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center border border-gray-200">
                                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                <span><?php echo htmlspecialchars($current_user['first_name']); ?></span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div id="user-menu" class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50 hidden">
                                <a href="<?php echo $base_url; ?>pages/user_profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">My Profile</a>
                                <a href="<?php echo $base_url; ?>pages/profile_settings.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profile Settings</a>
                                <?php if (isArtist()): ?>
                                    <a href="<?php echo $base_url; ?>pages/artist_dashboard.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Artist Dashboard</a>
                                <?php endif; ?>
                                <a href="<?php echo $base_url; ?>pages/orders.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">My Orders</a>
                                <a href="<?php echo $base_url; ?>pages/bookings.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">My Bookings</a>
                                <?php if (isAdmin()): ?>
                                    <div class="border-t border-gray-100"></div>
                                    <a href="<?php echo $base_url; ?>admin/dashboard.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Admin Dashboard</a>
                                <?php endif; ?>
                                <div class="border-t border-gray-100"></div>
                                <a href="<?php echo $base_url; ?>auth/logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="<?php echo $base_url; ?>auth/login.php" class="btn-secondary">Login</a>
                        <a href="<?php echo $base_url; ?>auth/signup.php" class="btn-primary">Sign Up</a>
                    <?php endif; ?>
                </div>

                <!-- Mobile Menu Button -->
                <div class="md:hidden flex items-center space-x-4">
                    <?php if (isLoggedIn()): ?>
                        <!-- Mobile Cart -->
                        <div class="relative">
                            <a href="<?php echo $base_url; ?>pages/cart.php" class="touch-target text-gray-700 hover:text-primary transition-colors relative">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-1.5 6M7 13l-1.5 6m0 0h9M17 13v6a2 2 0 01-2 2H9a2 2 0 01-2-2v-6"/>
                                </svg>
                                <span id="mobile-cart-counter" class="absolute -top-2 -right-2 bg-accent text-white text-xs rounded-full h-5 w-5 flex items-center justify-center hidden">0</span>
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <button id="mobile-menu-button" class="touch-target text-gray-700 hover:text-primary">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Menu -->
            <div id="mobile-menu" class="md:hidden hidden border-t border-gray-100 py-4">
                <div class="flex flex-col space-y-4">
                    <a href="<?php echo $base_url; ?>pages/homepage.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'homepage.php' ? 'text-primary font-medium' : 'text-gray-700 hover:text-primary transition-colors'; ?>">Home</a>
                    <a href="<?php echo $base_url; ?>pages/experience_listings.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'experience_listings.php' ? 'text-primary font-medium' : 'text-gray-700 hover:text-primary transition-colors'; ?>">Experiences</a>
                    <a href="<?php echo $base_url; ?>pages/artisan_marketplace.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'artisan_marketplace.php' ? 'text-primary font-medium' : 'text-gray-700 hover:text-primary transition-colors'; ?>">Marketplace</a>
                    <a href="<?php echo $base_url; ?>pages/about.php" class="text-gray-700 hover:text-primary transition-colors">About</a>
                    <a href="<?php echo $base_url; ?>pages/contact.php" class="text-gray-700 hover:text-primary transition-colors">Contact</a>
                    
                    <?php if (isLoggedIn()): ?>
                        <div class="border-t border-gray-100 pt-4">
                            <a href="<?php echo $base_url; ?>pages/user_profile.php" class="text-gray-700 hover:text-primary transition-colors">My Profile</a>
                            <?php if (isArtist()): ?>
                                <a href="<?php echo $base_url; ?>pages/artist_dashboard.php" class="text-gray-700 hover:text-primary transition-colors">Artist Dashboard</a>
                            <?php endif; ?>
                            <a href="<?php echo $base_url; ?>pages/orders.php" class="text-gray-700 hover:text-primary transition-colors">My Orders</a>
                            <a href="<?php echo $base_url; ?>pages/bookings.php" class="text-gray-700 hover:text-primary transition-colors">My Bookings</a>
                            <?php if (isAdmin()): ?>
                                <a href="<?php echo $base_url; ?>admin/dashboard.php" class="text-gray-700 hover:text-primary transition-colors">Admin Dashboard</a>
                            <?php endif; ?>
                            <a href="<?php echo $base_url; ?>auth/logout.php" class="text-gray-700 hover:text-primary transition-colors">Logout</a>
                        </div>
                    <?php else: ?>
                        <div class="border-t border-gray-100 pt-4 space-y-2">
                            <a href="<?php echo $base_url; ?>auth/login.php" class="btn-secondary w-full text-center">Login</a>
                            <a href="<?php echo $base_url; ?>auth/signup.php" class="btn-primary w-full text-center">Sign Up</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <script>
        // Mobile menu toggle
        document.getElementById('mobile-menu-button').addEventListener('click', function() {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
        });

        // User menu toggle
        const userMenuButton = document.getElementById('user-menu-button');
        const userMenu = document.getElementById('user-menu');
        
        if (userMenuButton && userMenu) {
            userMenuButton.addEventListener('click', function() {
                userMenu.classList.toggle('hidden');
            });

            // Close menu when clicking outside
            document.addEventListener('click', function(event) {
                if (!userMenuButton.contains(event.target) && !userMenu.contains(event.target)) {
                    userMenu.classList.add('hidden');
                }
            });
        }
    </script>

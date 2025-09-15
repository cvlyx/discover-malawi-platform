<?php
require_once '../config/config.php';
require_once '../includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <!-- Hero Section -->
    <div class="bg-primary text-white py-16">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <h1 class="text-4xl font-bold mb-4">Help Center</h1>
            <p class="text-xl opacity-90">Find answers to your questions about Discover Malawi</p>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 py-12">
        <!-- Search Bar -->
        <div class="max-w-2xl mx-auto mb-12">
            <div class="relative">
                <input type="text" placeholder="Search for help articles..." 
                       class="w-full px-6 py-4 pl-12 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                <svg class="absolute left-4 top-4 w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
        </div>

        <!-- FAQ Categories -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 mb-12">
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-semibold mb-2">Booking & Reservations</h3>
                <p class="text-gray-600 mb-4">Learn about booking experiences, cancellations, and modifications</p>
                <a href="#booking" class="text-primary hover:text-primary-dark font-medium">View Articles →</a>
            </div>

            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-semibold mb-2">Marketplace & Shopping</h3>
                <p class="text-gray-600 mb-4">Information about purchasing artisan products and shipping</p>
                <a href="#shopping" class="text-primary hover:text-primary-dark font-medium">View Articles →</a>
            </div>

            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-semibold mb-2">Account & Profile</h3>
                <p class="text-gray-600 mb-4">Manage your account settings, profile, and preferences</p>
                <a href="#account" class="text-primary hover:text-primary-dark font-medium">View Articles →</a>
            </div>
        </div>

        <!-- FAQ Sections -->
        <div class="space-y-8">
            <!-- Booking & Reservations -->
            <section id="booking" class="bg-white rounded-lg shadow-sm p-8">
                <h2 class="text-2xl font-bold mb-6">Booking & Reservations</h2>
                <div class="space-y-4">
                    <div class="border-b border-gray-200 pb-4">
                        <h3 class="font-semibold text-lg mb-2">How do I book an experience?</h3>
                        <p class="text-gray-600">To book an experience, browse our experiences page, select your desired experience, choose your date and number of participants, then click "Book Now". You'll need to create an account or log in to complete your booking.</p>
                    </div>
                    <div class="border-b border-gray-200 pb-4">
                        <h3 class="font-semibold text-lg mb-2">Can I cancel or modify my booking?</h3>
                        <p class="text-gray-600">Yes, you can cancel or modify your booking up to 48 hours before the experience date. Visit your profile page to manage your bookings. Cancellations made less than 48 hours in advance may be subject to fees.</p>
                    </div>
                    <div class="border-b border-gray-200 pb-4">
                        <h3 class="font-semibold text-lg mb-2">What payment methods do you accept?</h3>
                        <p class="text-gray-600">We accept major credit cards (Visa, MasterCard, American Express), PayPal, and mobile money payments for local customers in Malawi.</p>
                    </div>
                </div>
            </section>

            <!-- Marketplace & Shopping -->
            <section id="shopping" class="bg-white rounded-lg shadow-sm p-8">
                <h2 class="text-2xl font-bold mb-6">Marketplace & Shopping</h2>
                <div class="space-y-4">
                    <div class="border-b border-gray-200 pb-4">
                        <h3 class="font-semibold text-lg mb-2">How do I purchase artisan products?</h3>
                        <p class="text-gray-600">Browse our marketplace, add items to your cart, and proceed to checkout. All purchases directly support local artisans and their communities.</p>
                    </div>
                    <div class="border-b border-gray-200 pb-4">
                        <h3 class="font-semibold text-lg mb-2">Do you ship internationally?</h3>
                        <p class="text-gray-600">Yes, we ship worldwide. Shipping costs and delivery times vary by destination. You'll see shipping options and costs at checkout.</p>
                    </div>
                    <div class="border-b border-gray-200 pb-4">
                        <h3 class="font-semibold text-lg mb-2">What is your return policy?</h3>
                        <p class="text-gray-600">We accept returns within 30 days of delivery for unused items in original condition. Custom or personalized items cannot be returned unless defective.</p>
                    </div>
                </div>
            </section>

            <!-- Account & Profile -->
            <section id="account" class="bg-white rounded-lg shadow-sm p-8">
                <h2 class="text-2xl font-bold mb-6">Account & Profile</h2>
                <div class="space-y-4">
                    <div class="border-b border-gray-200 pb-4">
                        <h3 class="font-semibold text-lg mb-2">How do I create an account?</h3>
                        <p class="text-gray-600">Click "Sign Up" in the top navigation, fill in your details, and verify your email address. Creating an account allows you to book experiences, track orders, and save favorites.</p>
                    </div>
                    <div class="border-b border-gray-200 pb-4">
                        <h3 class="font-semibold text-lg mb-2">I forgot my password. How do I reset it?</h3>
                        <p class="text-gray-600">Click "Forgot Password" on the login page, enter your email address, and follow the instructions in the reset email we send you.</p>
                    </div>
                    <div class="border-b border-gray-200 pb-4">
                        <h3 class="font-semibold text-lg mb-2">How do I update my profile information?</h3>
                        <p class="text-gray-600">Log in to your account and visit your profile page where you can update your personal information, contact details, and preferences.</p>
                    </div>
                </div>
            </section>
        </div>

        <!-- Contact Support -->
        <div class="bg-primary text-white rounded-lg p-8 mt-12 text-center">
            <h2 class="text-2xl font-bold mb-4">Still Need Help?</h2>
            <p class="mb-6">Can't find what you're looking for? Our support team is here to help.</p>
            <a href="contact.php" class="inline-block bg-white text-primary px-6 py-3 rounded-md hover:bg-gray-100 transition-colors font-medium">
                Contact Support
            </a>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

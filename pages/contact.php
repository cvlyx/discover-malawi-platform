<?php
$page_title = "Contact Us";
require_once '../config/config.php';

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Validation
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error_message = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } else {
        try {
            $db = getDB();
            
            $stmt = $db->prepare("INSERT INTO contact_messages (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$name, $email, $subject, $message]);
            
            $success_message = 'Thank you for your message! We\'ll get back to you within 24 hours.';
            
            // Clear form data on success
            $name = $email = $subject = $message = '';
            
        } catch (Exception $e) {
            handleError($e->getMessage());
            $error_message = 'Sorry, there was an error sending your message. Please try again.';
        }
    }
}

require_once '../includes/header.php';
?>

<!-- Hero Section -->
<section class="relative bg-gradient-to-r from-primary to-primary-700 text-white py-20">
    <div class="absolute inset-0 bg-black opacity-20"></div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-4xl md:text-6xl font-heading font-bold mb-6">
            Get in Touch
        </h1>
        <p class="text-xl md:text-2xl mb-8 max-w-3xl mx-auto">
            We'd love to hear from you. Send us a message and we'll respond as soon as possible.
        </p>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-16">
        <!-- Contact Form -->
        <div>
            <h2 class="text-3xl font-heading font-bold text-gray-900 mb-8">Send us a Message</h2>
            
            <?php if ($success_message): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name ?? ''); ?>" 
                               required class="form-input w-full">
                    </div>
                    
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email ?? ''); ?>" 
                               required class="form-input w-full">
                    </div>
                </div>
                
                <div>
                    <label for="subject" class="block text-sm font-medium text-gray-700 mb-2">Subject *</label>
                    <select id="subject" name="subject" required class="form-select w-full">
                        <option value="">Select a subject</option>
                        <option value="General Inquiry" <?php echo ($subject ?? '') === 'General Inquiry' ? 'selected' : ''; ?>>General Inquiry</option>
                        <option value="Booking Support" <?php echo ($subject ?? '') === 'Booking Support' ? 'selected' : ''; ?>>Booking Support</option>
                        <option value="Artisan Partnership" <?php echo ($subject ?? '') === 'Artisan Partnership' ? 'selected' : ''; ?>>Artisan Partnership</option>
                        <option value="Technical Issue" <?php echo ($subject ?? '') === 'Technical Issue' ? 'selected' : ''; ?>>Technical Issue</option>
                        <option value="Feedback" <?php echo ($subject ?? '') === 'Feedback' ? 'selected' : ''; ?>>Feedback</option>
                        <option value="Media Inquiry" <?php echo ($subject ?? '') === 'Media Inquiry' ? 'selected' : ''; ?>>Media Inquiry</option>
                        <option value="Other" <?php echo ($subject ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                
                <div>
                    <label for="message" class="block text-sm font-medium text-gray-700 mb-2">Message *</label>
                    <textarea id="message" name="message" rows="6" required 
                              class="form-textarea w-full" 
                              placeholder="Tell us how we can help you..."><?php echo htmlspecialchars($message ?? ''); ?></textarea>
                </div>
                
                <button type="submit" class="btn-primary w-full">
                    Send Message
                </button>
            </form>
        </div>
        
        <!-- Contact Information -->
        <div>
            <h2 class="text-3xl font-heading font-bold text-gray-900 mb-8">Contact Information</h2>
            
            <div class="space-y-8">
                <!-- Office Address -->
                <div class="flex items-start space-x-4">
                    <div class="bg-primary-100 rounded-full p-3">
                        <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Office Address</h3>
                        <p class="text-gray-600">
                            123 Heritage Street<br>
                            Lilongwe, Malawi<br>
                            P.O. Box 12345
                        </p>
                    </div>
                </div>
                
                <!-- Phone -->
                <div class="flex items-start space-x-4">
                    <div class="bg-secondary-100 rounded-full p-3">
                        <svg class="w-6 h-6 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Phone</h3>
                        <p class="text-gray-600">
                            +265 1 234 5678<br>
                            +265 999 123 456 (Mobile)
                        </p>
                    </div>
                </div>
                
                <!-- Email -->
                <div class="flex items-start space-x-4">
                    <div class="bg-green-100 rounded-full p-3">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Email</h3>
                        <p class="text-gray-600">
                            <a href="mailto:info@discovermalawi.com" class="hover:text-primary">info@discovermalawi.com</a><br>
                            <a href="mailto:support@discovermalawi.com" class="hover:text-primary">support@discovermalawi.com</a>
                        </p>
                    </div>
                </div>
                
                <!-- Business Hours -->
                <div class="flex items-start space-x-4">
                    <div class="bg-purple-100 rounded-full p-3">
                        <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Business Hours</h3>
                        <p class="text-gray-600">
                            Monday - Friday: 8:00 AM - 6:00 PM<br>
                            Saturday: 9:00 AM - 4:00 PM<br>
                            Sunday: Closed
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Social Media -->
            <div class="mt-12">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Follow Us</h3>
                <div class="flex space-x-4">
                    <a href="#" class="bg-blue-600 text-white p-3 rounded-full hover:bg-blue-700 transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M24 4.557c-.883.392-1.832.656-2.828.775 1.017-.609 1.798-1.574 2.165-2.724-.951.564-2.005.974-3.127 1.195-.897-.957-2.178-1.555-3.594-1.555-3.179 0-5.515 2.966-4.797 6.045-4.091-.205-7.719-2.165-10.148-5.144-1.29 2.213-.669 5.108 1.523 6.574-.806-.026-1.566-.247-2.229-.616-.054 2.281 1.581 4.415 3.949 4.89-.693.188-1.452.232-2.224.084.626 1.956 2.444 3.379 4.6 3.419-2.07 1.623-4.678 2.348-7.29 2.04 2.179 1.397 4.768 2.212 7.548 2.212 9.142 0 14.307-7.721 13.995-14.646.962-.695 1.797-1.562 2.457-2.549z"/>
                        </svg>
                    </a>
                    
                    <a href="#" class="bg-blue-800 text-white p-3 rounded-full hover:bg-blue-900 transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M22.46 6c-.77.35-1.6.58-2.46.69.88-.53 1.56-1.37 1.88-2.38-.83.5-1.75.85-2.72 1.05C18.37 4.5 17.26 4 16 4c-2.35 0-4.27 1.92-4.27 4.29 0 .34.04.67.11.98C8.28 9.09 5.11 7.38 3 4.79c-.37.63-.58 1.37-.58 2.15 0 1.49.75 2.81 1.91 3.56-.71 0-1.37-.2-1.95-.5v.03c0 2.08 1.48 3.82 3.44 4.21a4.22 4.22 0 0 1-1.93.07 4.28 4.28 0 0 0 4 2.98 8.521 8.521 0 0 1-5.33 1.84c-.34 0-.68-.02-1.02-.06C3.44 20.29 5.7 21 8.12 21 16 21 20.33 14.46 20.33 8.79c0-.19 0-.37-.01-.56.84-.6 1.56-1.36 2.14-2.23z"/>
                        </svg>
                    </a>
                    
                    <a href="#" class="bg-pink-600 text-white p-3 rounded-full hover:bg-pink-700 transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.174-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.6 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.41 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.099.12.112.225.085.345-.09.375-.293 1.199-.334 1.363-.053.225-.172.271-.402.165-1.495-.69-2.433-2.878-2.433-4.646 0-3.776 2.748-7.252 7.92-7.252 4.158 0 7.392 2.967 7.392 6.923 0 4.135-2.607 7.462-6.233 7.462-1.214 0-2.357-.629-2.75-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146C9.57 23.812 10.763 24.009 12.017 24.009c6.624 0 11.99-5.367 11.99-11.988C24.007 5.367 18.641.001.012.001z"/>
                        </svg>
                    </a>
                    
                    <a href="#" class="bg-red-600 text-white p-3 rounded-full hover:bg-red-700 transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 0C5.374 0 0 5.373 0 12s5.374 12 12 12 12-5.373 12-12S18.626 0 12 0zm5.568 8.16c-.169 1.858-.896 3.433-2.188 4.72-1.29 1.288-2.87 2.02-4.72 2.188-.424.04-.84.04-1.264 0-1.85-.168-3.43-.9-4.72-2.188C2.984 11.593 2.252 10.018 2.084 8.16c-.04-.424-.04-.84 0-1.264.168-1.85.9-3.43 2.188-4.72C5.56 1.016 7.134.284 8.984.116c.424-.04.84-.04 1.264 0 1.85.168 3.43.9 4.72 2.188 1.288 1.29 2.02 2.87 2.188 4.72.04.424.04.84 0 1.264-.168 1.858-.9 3.433-2.188 4.72z"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- FAQ Section -->
    <div class="mt-20">
        <h2 class="text-3xl font-heading font-bold text-gray-900 text-center mb-12">Frequently Asked Questions</h2>
        
        <div class="max-w-4xl mx-auto space-y-6">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-3">How do I book an experience?</h3>
                <p class="text-gray-600">
                    Browse our experiences page, select your preferred experience, choose your dates, and follow the booking process. 
                    You'll receive confirmation details via email once your booking is complete.
                </p>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-3">What payment methods do you accept?</h3>
                <p class="text-gray-600">
                    We accept major credit cards (Visa, MasterCard, American Express), PayPal, and mobile money payments. 
                    All transactions are secure and encrypted.
                </p>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-3">Can I cancel or modify my booking?</h3>
                <p class="text-gray-600">
                    Yes, you can cancel or modify your booking up to 48 hours before your scheduled experience. 
                    Please contact us as soon as possible to make changes.
                </p>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-3">How do I become an artisan partner?</h3>
                <p class="text-gray-600">
                    Sign up as an artist during registration, complete your profile with your portfolio and specialization, 
                    and our team will review your application. Once approved, you can start listing your products.
                </p>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-3">Do you offer international shipping?</h3>
                <p class="text-gray-600">
                    Yes, we ship artisan products worldwide. Shipping costs and delivery times vary by destination. 
                    You'll see shipping options and costs during checkout.
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

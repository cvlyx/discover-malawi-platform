-- Discover Malawi Platform Database Schema
-- Run this in phpMyAdmin or MySQL command line

CREATE DATABASE IF NOT EXISTS discover_malawi;
USE discover_malawi;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin', 'user', 'artist') DEFAULT 'user',
    status ENUM('active', 'suspended', 'pending') DEFAULT 'active',
    profile_image VARCHAR(255),
    bio TEXT,
    location VARCHAR(100),
    is_verified BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Artists table (extends users for artist-specific info)
CREATE TABLE artists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    specialization VARCHAR(100),
    years_experience INT,
    workshop_location VARCHAR(200),
    certification VARCHAR(255),
    portfolio_images TEXT, -- JSON array of image URLs
    social_media TEXT, -- JSON object with social links
    community_impact_description TEXT,
    total_sales DECIMAL(10,2) DEFAULT 0,
    rating DECIMAL(3,2) DEFAULT 0,
    total_reviews INT DEFAULT 0,
    is_featured BOOLEAN DEFAULT FALSE,
    is_verified BOOLEAN DEFAULT FALSE,
    verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Categories table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    artist_id INT NOT NULL,
    category_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    images TEXT, -- JSON array of image URLs
    materials VARCHAR(255),
    dimensions VARCHAR(100),
    weight VARCHAR(50),
    stock_quantity INT DEFAULT 1,
    is_available BOOLEAN DEFAULT TRUE,
    is_featured BOOLEAN DEFAULT FALSE,
    rating DECIMAL(3,2) DEFAULT 0,
    total_reviews INT DEFAULT 0,
    total_sales INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (artist_id) REFERENCES artists(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Experience categories
CREATE TABLE experience_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    icon VARCHAR(100),
    color VARCHAR(20) DEFAULT '#3B82F6',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Experiences table
CREATE TABLE experiences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    guide_id INT, -- References users table
    title VARCHAR(200) NOT NULL,
    description TEXT,
    location VARCHAR(100),
    price DECIMAL(10,2) NOT NULL,
    duration INT, -- Duration in hours
    max_participants INT,
    difficulty_level ENUM('Easy', 'Medium', 'Hard') DEFAULT 'Easy',
    includes TEXT, -- JSON array of what's included
    requirements TEXT, -- JSON array of requirements
    images TEXT, -- JSON array of image URLs
    is_featured BOOLEAN DEFAULT FALSE,
    is_available BOOLEAN DEFAULT TRUE,
    average_rating DECIMAL(3,2) DEFAULT 0,
    total_reviews INT DEFAULT 0,
    total_bookings INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES experience_categories(id),
    FOREIGN KEY (guide_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Bookings table
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    experience_id INT NOT NULL,
    booking_date DATE NOT NULL,
    participants INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'pending',
    special_requests TEXT,
    payment_status ENUM('pending', 'paid', 'refunded') DEFAULT 'pending',
    payment_method VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (experience_id) REFERENCES experiences(id) ON DELETE CASCADE
);

-- Orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid', 'refunded') DEFAULT 'pending',
    payment_method VARCHAR(50),
    shipping_address TEXT,
    billing_address TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Order items table
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Reviews table (for both products and experiences)
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reviewable_type ENUM('product', 'experience') NOT NULL,
    reviewable_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    title VARCHAR(200),
    comment TEXT,
    images TEXT, -- JSON array of image URLs
    is_verified BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Wishlist table
CREATE TABLE wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, product_id)
);

-- Cart table
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (user_id, product_id)
);

-- Blog posts table
CREATE TABLE blog_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    author_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(200) UNIQUE NOT NULL,
    content TEXT,
    excerpt VARCHAR(500),
    featured_image VARCHAR(255),
    status ENUM('draft', 'published') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Contact messages table
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(200),
    message TEXT NOT NULL,
    status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default categories
INSERT INTO categories (name, slug, description) VALUES
('Textiles', 'textiles', 'Traditional fabrics and woven items'),
('Pottery', 'pottery', 'Handcrafted clay items and ceramics'),
('Jewelry', 'jewelry', 'Traditional beadwork and accessories'),
('Woodwork', 'woodwork', 'Carved wooden items and sculptures'),
('Basketry', 'basketry', 'Woven baskets and containers');

INSERT INTO experience_categories (name, slug, description, icon, color) VALUES
('Cultural', 'cultural', 'Traditional cultural experiences', 'culture', '#8B5CF6'),
('Adventure', 'adventure', 'Outdoor adventure activities', 'mountain', '#10B981'),
('Safari', 'safari', 'Wildlife viewing experiences', 'binoculars', '#F59E0B'),
('Workshop', 'workshop', 'Hands-on learning experiences', 'tools', '#EF4444');

-- Insert default admin user (password: password123)
INSERT INTO users (username, email, password, first_name, last_name, role) VALUES
('admin', 'admin@discovermalawi.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Admin', 'User', 'admin');

-- Insert sample guide users
INSERT INTO users (username, email, password, first_name, last_name, role, phone, location) VALUES
('guide1', 'guide1@discovermalawi.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Joseph', 'Banda', 'user', '+265 991 234 567', 'Lilongwe'),
('guide2', 'guide2@discovermalawi.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Grace', 'Phiri', 'user', '+265 991 345 678', 'Blantyre'),
('guide3', 'guide3@discovermalawi.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Patrick', 'Mwale', 'user', '+265 991 456 789', 'Mzuzu');

-- Insert sample artist users (password: password123)
INSERT INTO users (username, email, password, first_name, last_name, role, phone, location, is_verified) VALUES
('artist1', 'artist1@discovermalawi.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Mercy', 'Chikwawa', 'artist', '+265 991 567 890', 'Blantyre', 1),
('artist2', 'artist2@discovermalawi.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'James', 'Nyirenda', 'artist', '+265 991 678 901', 'Lilongwe', 1);

-- Insert artist profiles (assuming user IDs 5 and 6 for the artists)
INSERT INTO artists (user_id, specialization, years_experience, workshop_location, certification, portfolio_images, social_media, community_impact_description, total_sales, rating, total_reviews, is_featured, is_verified) VALUES
(5, 'Traditional Pottery & Ceramics', 8, 'Blantyre Arts District, Blantyre', 'Master Craftsperson Certificate - Malawi Arts Council', '["pottery1.jpg", "pottery2.jpg", "pottery3.jpg"]', '{"facebook": "mercy.pottery", "instagram": "@mercypottery"}', 'Teaching pottery skills to over 200 women in rural communities, helping them generate income through traditional crafts.', 2500.00, 4.8, 45, 1, 1),
(6, 'Wood Carving & Sculpture', 12, 'Nyirenda Workshop, Area 47, Lilongwe', 'Traditional Arts Master - Cultural Heritage Foundation', '["carving1.jpg", "carving2.jpg", "carving3.jpg"]', '{"facebook": "james.carvings", "website": "nyirendacarvings.com"}', 'Preserving traditional Chewa carving techniques and mentoring 50+ young artisans in sustainable wood sourcing.', 4200.00, 4.9, 67, 1, 1);

-- Insert sample experiences
INSERT INTO experiences (category_id, guide_id, title, description, location, price, duration, max_participants, difficulty_level, includes, requirements, images, is_featured, is_available, average_rating, total_reviews) VALUES
(1, 2, 'Traditional Chewa Village Experience', 'Immerse yourself in authentic Chewa culture with traditional dances, local cuisine, and storytelling sessions with village elders.', 'Lilongwe', 75.00, 6, 12, 'Easy', '["Traditional meal", "Cultural performance", "Village tour", "Local guide"]', '["Comfortable walking shoes", "Sun hat", "Camera"]', '["village1.jpg", "chewa-dance.jpg", "traditional-meal.jpg"]', 1, 1, 4.8, 24),
(2, 3, 'Mount Mulanje Hiking Adventure', 'Challenge yourself with a guided hike up Malawi\'s highest peak, featuring stunning views and diverse wildlife.', 'Mount Mulanje', 120.00, 8, 8, 'Hard', '["Professional guide", "Safety equipment", "Packed lunch", "Transportation"]', '["Good fitness level", "Hiking boots", "Weather-appropriate clothing"]', '["mulanje1.jpg", "hiking-trail.jpg", "mountain-view.jpg"]', 1, 1, 4.9, 18),
(3, 2, 'Lake Malawi Safari & Snorkeling', 'Explore the crystal-clear waters of Lake Malawi with snorkeling and observe the famous cichlid fish species.', 'Cape Maclear', 95.00, 7, 10, 'Medium', '["Snorkeling equipment", "Boat trip", "Fish guide", "Lunch"]', '["Swimming ability", "Sun protection", "Waterproof camera"]', '["lake-malawi1.jpg", "snorkeling.jpg", "cichlid-fish.jpg"]', 1, 1, 4.7, 32),
(4, 1, 'Pottery Making Workshop', 'Learn traditional Malawian pottery techniques from master craftsmen and create your own ceramic pieces.', 'Dedza', 45.00, 4, 15, 'Easy', '["All materials", "Tools", "Instructor", "Tea/coffee"]', '["Comfortable clothes", "Apron (provided)", "Creativity"]', '["pottery1.jpg", "clay-work.jpg", "finished-pots.jpg"]', 0, 1, 4.6, 15),
(1, 3, 'Malawian Cooking Class', 'Master the art of preparing traditional Malawian dishes including nsima, chambo, and local vegetables.', 'Blantyre', 55.00, 5, 12, 'Easy', '["All ingredients", "Cooking utensils", "Recipe booklet", "Full meal"]', '["Apron (provided)", "Appetite", "Open mind"]', '["cooking1.jpg", "nsima-prep.jpg", "traditional-dishes.jpg"]', 0, 1, 4.5, 28),
(2, 1, 'Liwonde National Park Safari', 'Experience Malawi\'s premier wildlife destination with elephants, hippos, and diverse bird species.', 'Liwonde National Park', 150.00, 8, 6, 'Easy', '["4WD vehicle", "Professional guide", "Packed lunch", "Binoculars"]', '["Camera", "Sun hat", "Comfortable clothing"]', '["liwonde1.jpg", "elephants.jpg", "hippos.jpg"]', 1, 1, 4.9, 41),
(3, 2, 'Zomba Plateau Nature Walk', 'Discover the beauty of Zomba Plateau with its cool climate, waterfalls, and panoramic views.', 'Zomba', 65.00, 6, 15, 'Medium', '["Nature guide", "Trail map", "Light refreshments"]', '["Walking shoes", "Light jacket", "Water bottle"]', '["zomba1.jpg", "waterfall.jpg", "plateau-view.jpg"]', 0, 1, 4.4, 19),
(4, 3, 'Wood Carving Workshop', 'Learn the ancient art of Malawian wood carving and create your own traditional sculpture.', 'Mzuzu', 40.00, 3, 10, 'Easy', '["Wood materials", "Carving tools", "Instructor", "Safety equipment"]', '["Comfortable clothes", "Patience", "Creativity"]', '["woodcarving1.jpg", "carving-tools.jpg", "finished-sculpture.jpg"]', 0, 1, 4.3, 12);

<?php
require_once 'config/config.php';

try {
    $db = getDB();
    
    // Insert sample artist users (password: password123)
    $stmt = $db->prepare("INSERT INTO users (username, email, password, first_name, last_name, role, phone, location, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $artists = [
        ['artist1', 'artist1@discovermalawi.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Mercy', 'Chikwawa', 'artist', '+265 991 567 890', 'Blantyre', 1],
        ['artist2', 'artist2@discovermalawi.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'James', 'Nyirenda', 'artist', '+265 991 678 901', 'Lilongwe', 1]
    ];
    
    foreach ($artists as $artist) {
        try {
            $stmt->execute($artist);
            echo "Added artist user: " . $artist[3] . " " . $artist[4] . "\n";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry
                echo "Artist user " . $artist[3] . " " . $artist[4] . " already exists\n";
            } else {
                throw $e;
            }
        }
    }
    
    // Get the user IDs for the artists we just inserted
    $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE role = 'artist' ORDER BY id");
    $stmt->execute();
    $artistUsers = $stmt->fetchAll();
    
    // Insert artist profiles
    $stmt = $db->prepare("INSERT INTO artists (user_id, specialization, years_experience, workshop_location, certification, portfolio_images, social_media, community_impact_description, total_sales, rating, total_reviews, is_featured, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $artistProfiles = [
        [
            'specialization' => 'Traditional Pottery & Ceramics',
            'years_experience' => 8,
            'workshop_location' => 'Blantyre Arts District, Blantyre',
            'certification' => 'Master Craftsperson Certificate - Malawi Arts Council',
            'portfolio_images' => '["pottery1.jpg", "pottery2.jpg", "pottery3.jpg"]',
            'social_media' => '{"facebook": "mercy.pottery", "instagram": "@mercypottery"}',
            'community_impact_description' => 'Teaching pottery skills to over 200 women in rural communities, helping them generate income through traditional crafts.',
            'total_sales' => 2500.00,
            'rating' => 4.8,
            'total_reviews' => 45,
            'is_featured' => 1,
            'is_verified' => 1
        ],
        [
            'specialization' => 'Wood Carving & Sculpture',
            'years_experience' => 12,
            'workshop_location' => 'Nyirenda Workshop, Area 47, Lilongwe',
            'certification' => 'Traditional Arts Master - Cultural Heritage Foundation',
            'portfolio_images' => '["carving1.jpg", "carving2.jpg", "carving3.jpg"]',
            'social_media' => '{"facebook": "james.carvings", "website": "nyirendacarvings.com"}',
            'community_impact_description' => 'Preserving traditional Chewa carving techniques and mentoring 50+ young artisans in sustainable wood sourcing.',
            'total_sales' => 4200.00,
            'rating' => 4.9,
            'total_reviews' => 67,
            'is_featured' => 1,
            'is_verified' => 1
        ]
    ];
    
    foreach ($artistUsers as $index => $user) {
        if (isset($artistProfiles[$index])) {
            $profile = $artistProfiles[$index];
            try {
                $stmt->execute([
                    $user['id'],
                    $profile['specialization'],
                    $profile['years_experience'],
                    $profile['workshop_location'],
                    $profile['certification'],
                    $profile['portfolio_images'],
                    $profile['social_media'],
                    $profile['community_impact_description'],
                    $profile['total_sales'],
                    $profile['rating'],
                    $profile['total_reviews'],
                    $profile['is_featured'],
                    $profile['is_verified']
                ]);
                echo "Added artist profile for: " . $user['first_name'] . " " . $user['last_name'] . "\n";
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) { // Duplicate entry
                    echo "Artist profile for " . $user['first_name'] . " " . $user['last_name'] . " already exists\n";
                } else {
                    throw $e;
                }
            }
        }
    }
    
    echo "\nArtist users setup completed successfully!\n";
    echo "You can now login with:\n";
    echo "Username: artist1, Password: password123\n";
    echo "Username: artist2, Password: password123\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

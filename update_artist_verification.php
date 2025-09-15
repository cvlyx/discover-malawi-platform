<?php
require_once 'config/config.php';

try {
    $db = getDB();
    echo "Updating artist verification status...<br><br>";
    
    // Set all artists as verified for local development
    $stmt = $db->prepare("UPDATE artists SET is_verified = 1");
    $stmt->execute();
    
    // Also set all users with artist role as verified
    $stmt = $db->prepare("UPDATE users SET is_verified = 1 WHERE role = 'artist'");
    $stmt->execute();
    
    echo "All artists have been verified!<br><br>";
    
    // Show current artist status
    $stmt = $db->query("SELECT u.first_name, u.last_name, u.email, a.specialization, a.is_verified as artist_verified, u.is_verified as user_verified 
                       FROM artists a 
                       JOIN users u ON a.user_id = u.id");
    $artists = $stmt->fetchAll();
    
    echo "Current artist status:<br>";
    foreach ($artists as $artist) {
        echo "Name: {$artist['first_name']} {$artist['last_name']}<br>";
        echo "Email: {$artist['email']}<br>";
        echo "Specialization: {$artist['specialization']}<br>";
        echo "Artist Verified: " . ($artist['artist_verified'] ? 'Yes' : 'No') . "<br>";
        echo "User Verified: " . ($artist['user_verified'] ? 'Yes' : 'No') . "<br><br>";
    }
    
    echo "<a href='pages/artist_dashboard.php'>Go to Artist Dashboard</a>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

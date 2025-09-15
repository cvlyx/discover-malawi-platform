<?php
require_once 'config/config.php';

try {
    $db = getDB();
    echo "Fixing categories table schema...<br><br>";
    
    // Add color column to categories table if it doesn't exist
    $stmt = $db->prepare("ALTER TABLE categories ADD COLUMN color VARCHAR(7) DEFAULT '#8B5CF6'");
    $stmt->execute();
    echo "Added color column to categories table.<br>";
    
    echo "<br><strong>Categories table schema fixed!</strong><br>";
    echo "<a href='setup_sample_data.php'>Continue with sample data setup</a>";
    
} catch (Exception $e) {
    // Check if column already exists
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Color column already exists in categories table.<br>";
        echo "<a href='setup_sample_data.php'>Continue with sample data setup</a>";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>

<?php
// Simple test script to debug file upload issues
echo "<h2>Upload Test</h2>";

// Check PHP upload settings
echo "<h3>PHP Upload Settings:</h3>";
echo "upload_max_filesize: " . ini_get('upload_max_filesize') . "<br>";
echo "post_max_size: " . ini_get('post_max_size') . "<br>";
echo "max_file_uploads: " . ini_get('max_file_uploads') . "<br>";
echo "file_uploads: " . (ini_get('file_uploads') ? 'Enabled' : 'Disabled') . "<br>";

// Check directory permissions
$upload_dir = __DIR__ . '/uploads/profiles/';
echo "<h3>Directory Check:</h3>";
echo "Upload directory: " . $upload_dir . "<br>";
echo "Directory exists: " . (is_dir($upload_dir) ? 'Yes' : 'No') . "<br>";
echo "Directory writable: " . (is_writable($upload_dir) ? 'Yes' : 'No') . "<br>";

// Test file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['test_file'])) {
    echo "<h3>Upload Test Results:</h3>";
    $file = $_FILES['test_file'];
    
    echo "File name: " . $file['name'] . "<br>";
    echo "File size: " . $file['size'] . " bytes<br>";
    echo "File type: " . $file['type'] . "<br>";
    echo "Upload error: " . $file['error'] . "<br>";
    echo "Temp file: " . $file['tmp_name'] . "<br>";
    echo "Temp file exists: " . (file_exists($file['tmp_name']) ? 'Yes' : 'No') . "<br>";
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $filename = 'test_' . time() . '_' . $file['name'];
        $filepath = $upload_dir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            echo "<strong style='color: green;'>SUCCESS: File uploaded to " . $filepath . "</strong><br>";
        } else {
            echo "<strong style='color: red;'>FAILED: Could not move uploaded file</strong><br>";
        }
    } else {
        echo "<strong style='color: red;'>Upload error code: " . $file['error'] . "</strong><br>";
    }
}
?>

<form method="POST" enctype="multipart/form-data">
    <h3>Test File Upload:</h3>
    <input type="file" name="test_file" accept="image/*" required>
    <button type="submit">Upload Test File</button>
</form>

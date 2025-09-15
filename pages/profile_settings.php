<?php
require_once '../config/config.php';
require_once '../config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

try {
    $db = getDB();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        
        // Handle profile picture upload
        if (isset($_POST['upload_profile_picture']) && isset($_FILES['profile_picture'])) {
            $file = $_FILES['profile_picture'];
            
            // Validate file
            if ($file['error'] === UPLOAD_ERR_OK) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $max_size = 5 * 1024 * 1024; // 5MB
                
                if (!in_array($file['type'], $allowed_types)) {
                    $error_message = 'Please upload a valid image file (JPEG, PNG, GIF, or WebP).';
                } elseif ($file['size'] > $max_size) {
                    $error_message = 'File size must be less than 5MB.';
                } else {
                    // Create uploads directory if it doesn't exist
                    $upload_dir = dirname(__DIR__) . '/uploads/profiles/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    // Generate unique filename
                    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = 'profile_' . $user_id . '_' . time() . '.' . $extension;
                    $filepath = $upload_dir . $filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $filepath)) {
                        // Update database
                        $stmt = $db->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                        if ($stmt->execute(['uploads/profiles/' . $filename, $user_id])) {
                            $success_message = 'Profile picture updated successfully!';
                        } else {
                            $error_message = 'Failed to update profile picture in database.';
                        }
                    } else {
                        $error_message = 'Failed to upload file. Check directory permissions.';
                    }
                }
            } else {
                switch ($file['error']) {
                    case UPLOAD_ERR_INI_SIZE:
                    case UPLOAD_ERR_FORM_SIZE:
                        $error_message = 'File is too large.';
                        break;
                    case UPLOAD_ERR_PARTIAL:
                        $error_message = 'File was only partially uploaded.';
                        break;
                    case UPLOAD_ERR_NO_FILE:
                        $error_message = 'No file was uploaded.';
                        break;
                    case UPLOAD_ERR_NO_TMP_DIR:
                        $error_message = 'Missing temporary folder.';
                        break;
                    case UPLOAD_ERR_CANT_WRITE:
                        $error_message = 'Failed to write file to disk.';
                        break;
                    default:
                        $error_message = 'Unknown upload error.';
                        break;
                }
            }
        }
        
        // Handle profile information update
        if (isset($_POST['update_profile'])) {
            $first_name = trim($_POST['first_name']);
            $last_name = trim($_POST['last_name']);
            $phone = trim($_POST['phone']);
            $bio = trim($_POST['bio']);
            $location = trim($_POST['location']);
            
            if (empty($first_name) || empty($last_name)) {
                $error_message = 'First name and last name are required.';
            } else {
                $stmt = $db->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ?, bio = ?, location = ? WHERE id = ?");
                if ($stmt->execute([$first_name, $last_name, $phone, $bio, $location, $user_id])) {
                    $success_message = 'Profile updated successfully!';
                } else {
                    $error_message = 'Failed to update profile.';
                }
            }
        }
    }
    
    // Get current user data
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
}

include '../includes/header.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Profile Settings</h1>
            <p class="text-gray-600 mt-2">Manage your personal information and preferences</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($success_message): ?>
            <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-md">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Profile Picture Section -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h2 class="text-xl font-semibold mb-4">Profile Picture</h2>
                    
                    <!-- Current Profile Picture -->
                    <div class="text-center mb-6">
                        <div class="relative inline-block">
                            <?php if ($user['profile_image']): ?>
                                <img src="../<?php echo htmlspecialchars($user['profile_image']); ?>" 
                                     alt="Profile Picture" 
                                     class="w-32 h-32 rounded-full object-cover border-4 border-gray-200"
                                     id="current-profile-pic">
                            <?php else: ?>
                                <div class="w-32 h-32 rounded-full bg-gray-200 flex items-center justify-center border-4 border-gray-200" id="current-profile-pic">
                                    <svg class="w-16 h-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Upload Form -->
                    <form method="POST" enctype="multipart/form-data" class="space-y-4">
                        <div>
                            <label for="profile_picture" class="block text-sm font-medium text-gray-700 mb-2">
                                Choose New Picture
                            </label>
                            <input type="file" 
                                   id="profile_picture" 
                                   name="profile_picture" 
                                   accept="image/*"
                                   class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-primary file:text-white hover:file:bg-primary-dark"
                                   onchange="previewImage(this)">
                        </div>
                        
                        <!-- Image Preview -->
                        <div id="image-preview" class="hidden">
                            <img id="preview-img" class="w-32 h-32 rounded-full object-cover border-4 border-gray-200 mx-auto">
                        </div>
                        
                        <button type="submit" 
                                name="upload_profile_picture"
                                class="w-full bg-primary text-white py-2 px-4 rounded-md hover:bg-primary-dark transition-colors">
                            Upload Picture
                        </button>
                    </form>
                </div>
            </div>

            <!-- Profile Information Section -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h2 class="text-xl font-semibold mb-6">Personal Information</h2>
                    
                    <form method="POST" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">
                                    First Name *
                                </label>
                                <input type="text" 
                                       id="first_name" 
                                       name="first_name" 
                                       value="<?php echo htmlspecialchars($user['first_name']); ?>"
                                       required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary">
                            </div>
                            
                            <div>
                                <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">
                                    Last Name *
                                </label>
                                <input type="text" 
                                       id="last_name" 
                                       name="last_name" 
                                       value="<?php echo htmlspecialchars($user['last_name']); ?>"
                                       required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary">
                            </div>
                        </div>

                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">
                                Phone Number
                            </label>
                            <input type="tel" 
                                   id="phone" 
                                   name="phone" 
                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>

                        <div>
                            <label for="location" class="block text-sm font-medium text-gray-700 mb-2">
                                Location
                            </label>
                            <input type="text" 
                                   id="location" 
                                   name="location" 
                                   value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>"
                                   placeholder="e.g., Lilongwe, Malawi"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>

                        <div>
                            <label for="bio" class="block text-sm font-medium text-gray-700 mb-2">
                                Bio
                            </label>
                            <textarea id="bio" 
                                      name="bio" 
                                      rows="4"
                                      placeholder="Tell us about yourself..."
                                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" 
                                    name="update_profile"
                                    class="bg-primary text-white py-2 px-6 rounded-md hover:bg-primary-dark transition-colors">
                                Update Profile
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Account Information (Read-only) -->
                <div class="bg-white rounded-lg shadow-sm p-6 mt-6">
                    <h2 class="text-xl font-semibold mb-6">Account Information</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                            <input type="text" 
                                   value="<?php echo htmlspecialchars($user['username']); ?>"
                                   readonly
                                   class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-md text-gray-600">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                            <input type="email" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>"
                                   readonly
                                   class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-md text-gray-600">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                            <input type="text" 
                                   value="<?php echo ucfirst($user['role']); ?>"
                                   readonly
                                   class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-md text-gray-600">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Member Since</label>
                            <input type="text" 
                                   value="<?php echo date('F j, Y', strtotime($user['created_at'])); ?>"
                                   readonly
                                   class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-md text-gray-600">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('image-preview');
    const previewImg = document.getElementById('preview-img');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            preview.classList.remove('hidden');
        }
        
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.classList.add('hidden');
    }
}
</script>

<?php include '../includes/footer.php'; ?>

<?php
require_once '../config/config.php';

// Check if user is logged in and is an artist
if (!isLoggedIn() || $_SESSION['user_role'] !== 'artist') {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

try {
    $db = getDB();
    
    // Get artist profile
    $stmt = $db->prepare("SELECT * FROM artists WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $artist = $stmt->fetch();
    
    if (!$artist) {
        $error_message = 'Artist profile not found. Please complete your profile first.';
    }
    
    // Get categories for dropdown
    $stmt = $db->prepare("SELECT * FROM categories ORDER BY name");
    $stmt->execute();
    $categories = $stmt->fetchAll();
    
} catch (Exception $e) {
    handleError($e->getMessage());
    $error_message = 'Unable to load page. Please try again later.';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $artist) {
    $name = sanitizeInput($_POST['name'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $category_id = intval($_POST['category_id'] ?? 0);
    $materials = sanitizeInput($_POST['materials'] ?? '');
    $dimensions = sanitizeInput($_POST['dimensions'] ?? '');
    $weight = sanitizeInput($_POST['weight'] ?? '');
    $stock_quantity = intval($_POST['stock_quantity'] ?? 1);
    
    // Basic validation
    if (empty($name) || empty($description) || $price <= 0 || $category_id <= 0) {
        $error_message = 'Please fill in all required fields with valid values.';
    } else {
        try {
            // Process uploaded images
            $image_array = [];
            
            if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                $upload_dir = dirname(__DIR__) . '/uploads/products/';
                
                // Create upload directory if it doesn't exist
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                $max_file_size = 5 * 1024 * 1024; // 5MB
                
                foreach ($_FILES['images']['name'] as $key => $filename) {
                    if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                        $file_tmp = $_FILES['images']['tmp_name'][$key];
                        $file_size = $_FILES['images']['size'][$key];
                        $file_type = $_FILES['images']['type'][$key];
                        
                        // Validate file type and size
                        if (in_array($file_type, $allowed_types) && $file_size <= $max_file_size) {
                            $file_extension = pathinfo($filename, PATHINFO_EXTENSION);
                            $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
                            $upload_path = $upload_dir . $new_filename;
                            
                            if (move_uploaded_file($file_tmp, $upload_path)) {
                                $image_array[] = 'uploads/products/' . $new_filename;
                            }
                        }
                    }
                }
            }
            
            $images_json = json_encode($image_array);
            
            // Insert product
            $stmt = $db->prepare("INSERT INTO products (artist_id, category_id, name, description, price, images, materials, dimensions, weight, stock_quantity, is_available) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            
            $result = $stmt->execute([
                $user_id,
                $category_id,
                $name,
                $description,
                $price,
                $images_json,
                $materials,
                $dimensions,
                $weight,
                $stock_quantity
            ]);
            
            if ($result) {
                $success_message = 'Product added successfully!';
                // Clear form data
                $_POST = [];
            } else {
                $error_message = 'Failed to add product. Please try again.';
            }
            
        } catch (Exception $e) {
            handleError($e->getMessage());
            $error_message = 'An error occurred while adding the product.';
        }
    }
}

require_once '../includes/header.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex items-center space-x-4 mb-4">
                <a href="artist_dashboard.php" class="text-primary hover:text-primary-dark">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                </a>
                <h1 class="text-3xl font-heading font-bold text-gray-900">Add New Product</h1>
            </div>
            <p class="text-gray-600">Create a new product listing for your artisan marketplace</p>
        </div>

        <?php if ($success_message): ?>
            <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
                <div class="flex">
                    <svg class="w-5 h-5 text-green-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div class="ml-3">
                        <p class="text-green-800"><?php echo htmlspecialchars($success_message); ?></p>
                        <div class="mt-2">
                            <a href="artist_dashboard.php" class="text-green-700 hover:text-green-600 font-medium">
                                Return to Dashboard →
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                <div class="flex">
                    <svg class="w-5 h-5 text-red-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                    </svg>
                    <div class="ml-3">
                        <p class="text-red-800"><?php echo htmlspecialchars($error_message); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($artist): ?>
            <!-- Product Form -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <form method="POST" enctype="multipart/form-data" class="space-y-6">
                    <!-- Basic Information -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                                Product Name *
                            </label>
                            <input type="text" id="name" name="name" required
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary"
                                   placeholder="Enter product name">
                        </div>

                        <div>
                            <label for="category_id" class="block text-sm font-medium text-gray-700 mb-2">
                                Category *
                            </label>
                            <select id="category_id" name="category_id" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary">
                                <option value="">Select a category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                            <?php echo (($_POST['category_id'] ?? '') == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                            Description *
                        </label>
                        <textarea id="description" name="description" rows="4" required
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary"
                                  placeholder="Describe your product, its features, and what makes it special"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>

                    <!-- Pricing and Inventory -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="price" class="block text-sm font-medium text-gray-700 mb-2">
                                Price (USD) *
                            </label>
                            <input type="number" id="price" name="price" step="0.01" min="0.01" required
                                   value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary"
                                   placeholder="0.00">
                        </div>

                        <div>
                            <label for="stock_quantity" class="block text-sm font-medium text-gray-700 mb-2">
                                Stock Quantity
                            </label>
                            <input type="number" id="stock_quantity" name="stock_quantity" min="1"
                                   value="<?php echo htmlspecialchars($_POST['stock_quantity'] ?? '1'); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary"
                                   placeholder="1">
                        </div>
                    </div>

                    <!-- Product Details -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label for="materials" class="block text-sm font-medium text-gray-700 mb-2">
                                Materials
                            </label>
                            <input type="text" id="materials" name="materials"
                                   value="<?php echo htmlspecialchars($_POST['materials'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary"
                                   placeholder="e.g., Wood, Clay, Cotton">
                        </div>

                        <div>
                            <label for="dimensions" class="block text-sm font-medium text-gray-700 mb-2">
                                Dimensions
                            </label>
                            <input type="text" id="dimensions" name="dimensions"
                                   value="<?php echo htmlspecialchars($_POST['dimensions'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary"
                                   placeholder="e.g., 20cm x 15cm x 10cm">
                        </div>

                        <div>
                            <label for="weight" class="block text-sm font-medium text-gray-700 mb-2">
                                Weight
                            </label>
                            <input type="text" id="weight" name="weight"
                                   value="<?php echo htmlspecialchars($_POST['weight'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary"
                                   placeholder="e.g., 500g">
                        </div>
                    </div>

                    <!-- Images -->
                    <div>
                        <label for="images" class="block text-sm font-medium text-gray-700 mb-2">
                            Product Images
                        </label>
                        <input type="file" id="images" name="images[]" multiple accept="image/*"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary">
                        <p class="mt-1 text-sm text-gray-500">
                            Upload product images (JPEG, PNG, GIF, WebP). Maximum 5MB per image. The first image will be used as the main product image.
                        </p>
                        <div id="image-preview" class="mt-3 grid grid-cols-2 md:grid-cols-4 gap-2"></div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                        <a href="artist_dashboard.php" class="btn-outline">
                            Cancel
                        </a>
                        <button type="submit" class="btn-primary">
                            Add Product
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Form validation and image preview
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    const priceInput = document.getElementById('price');
    const stockInput = document.getElementById('stock_quantity');
    const imageInput = document.getElementById('images');
    const imagePreview = document.getElementById('image-preview');
    
    // Price validation
    priceInput.addEventListener('input', function() {
        const value = parseFloat(this.value);
        if (value <= 0) {
            this.setCustomValidity('Price must be greater than 0');
        } else {
            this.setCustomValidity('');
        }
    });
    
    // Stock validation
    stockInput.addEventListener('input', function() {
        const value = parseInt(this.value);
        if (value < 1) {
            this.setCustomValidity('Stock quantity must be at least 1');
        } else {
            this.setCustomValidity('');
        }
    });
    
    // Image preview
    imageInput.addEventListener('change', function() {
        imagePreview.innerHTML = '';
        const files = Array.from(this.files);
        
        files.forEach((file, index) => {
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const div = document.createElement('div');
                    div.className = 'relative';
                    div.innerHTML = `
                        <img src="${e.target.result}" alt="Preview ${index + 1}" 
                             class="w-full h-24 object-cover rounded-lg border">
                        <div class="absolute top-1 right-1 bg-black bg-opacity-50 text-white text-xs px-1 rounded">
                            ${index + 1}
                        </div>
                    `;
                    imagePreview.appendChild(div);
                };
                reader.readAsDataURL(file);
            }
        });
    });
    
    // Form submission validation
    form.addEventListener('submit', function(e) {
        const name = document.getElementById('name').value.trim();
        const description = document.getElementById('description').value.trim();
        const price = parseFloat(document.getElementById('price').value);
        const category = document.getElementById('category_id').value;
        
        if (!name || !description || !price || !category || price <= 0) {
            e.preventDefault();
            alert('Please fill in all required fields with valid values.');
            return false;
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>

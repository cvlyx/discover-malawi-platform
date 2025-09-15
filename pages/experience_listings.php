<?php
$page_title = "Discover Experiences";
require_once '../config/config.php';

// Handle search and filters
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$location_filter = $_GET['location'] ?? '';
$price_filter = $_GET['price'] ?? '';
$duration_filter = $_GET['duration'] ?? '';
$sort = $_GET['sort'] ?? 'featured';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 12;
$offset = ($page - 1) * $per_page;

try {
    $db = getDB();
    
    // Get categories for filter
    $stmt = $db->query("SELECT * FROM experience_categories ORDER BY name");
    $categories = $stmt->fetchAll();
    
    // Build query conditions
    $conditions = ["e.is_available = 1"];
    $params = [];
    
    if ($search) {
        $conditions[] = "(e.title LIKE ? OR e.description LIKE ? OR e.location LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    if ($category_filter) {
        $conditions[] = "e.category_id = ?";
        $params[] = $category_filter;
    }
    
    if ($location_filter) {
        $conditions[] = "e.location LIKE ?";
        $params[] = "%$location_filter%";
    }
    
    if ($price_filter) {
        switch ($price_filter) {
            case 'under-50':
                $conditions[] = "e.price < 50";
                break;
            case '50-100':
                $conditions[] = "e.price BETWEEN 50 AND 100";
                break;
            case '100-200':
                $conditions[] = "e.price BETWEEN 100 AND 200";
                break;
            case 'over-200':
                $conditions[] = "e.price > 200";
                break;
        }
    }
    
    if ($duration_filter) {
        switch ($duration_filter) {
            case 'half-day':
                $conditions[] = "e.duration <= 4";
                break;
            case 'full-day':
                $conditions[] = "e.duration BETWEEN 5 AND 8";
                break;
            case 'multi-day':
                $conditions[] = "e.duration > 8";
                break;
        }
    }
    
    $where_clause = implode(' AND ', $conditions);
    
    // Determine sort order
    $order_by = "e.created_at DESC";
    switch ($sort) {
        case 'price-low':
            $order_by = "e.price ASC";
            break;
        case 'price-high':
            $order_by = "e.price DESC";
            break;
        case 'rating':
            $order_by = "e.average_rating DESC, e.created_at DESC";
            break;
        case 'duration':
            $order_by = "e.duration ASC";
            break;
        case 'featured':
        default:
            $order_by = "e.is_featured DESC, e.created_at DESC";
            break;
    }
    
    // Get total count
    $count_sql = "SELECT COUNT(*) as total FROM experiences e WHERE $where_clause";
    $stmt = $db->prepare($count_sql);
    $stmt->execute($params);
    $total_experiences = $stmt->fetch()['total'];
    $total_pages = ceil($total_experiences / $per_page);
    
    // Get experiences with pagination
    $sql = "SELECT e.*, ec.name as category_name, ec.color as category_color
            FROM experiences e 
            LEFT JOIN experience_categories ec ON e.category_id = ec.id 
            WHERE $where_clause 
            ORDER BY $order_by 
            LIMIT " . (int)$per_page . " OFFSET " . (int)$offset;
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $experiences = $stmt->fetchAll();
    
    // Process images for each experience
    foreach ($experiences as &$experience) {
        $experience['images'] = json_decode($experience['images'], true) ?: [];
    }
    
} catch (Exception $e) {
    // Log the error for debugging
    error_log("Experience listings error: " . $e->getMessage());
    
    // Show more specific error in development
    if (defined('DEBUG') && DEBUG) {
        echo "Database Error: " . $e->getMessage();
    }
    
    $experiences = [];
    $categories = [];
    $total_experiences = 0;
    $total_pages = 1;
}

require_once '../includes/header.php';
?>

<!-- Hero Section -->
<section class="relative bg-gradient-to-r from-primary to-primary-700 text-white py-20">
    <div class="absolute inset-0 bg-black opacity-20"></div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-4xl md:text-6xl font-heading font-bold mb-6">
            Discover Authentic Malawian Experiences
        </h1>
        <p class="text-xl md:text-2xl mb-8 max-w-3xl mx-auto">
            Immerse yourself in the heart of Malawi through unique cultural experiences, adventures, and authentic encounters
        </p>
        
        <!-- Search Bar -->
        <div class="max-w-2xl mx-auto">
            <form method="GET" class="flex flex-col md:flex-row gap-4">
                <div class="flex-1">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Search experiences..." 
                           class="w-full px-6 py-4 rounded-lg text-gray-900 text-lg focus:outline-none focus:ring-2 focus:ring-white">
                </div>
                <button type="submit" class="bg-secondary hover:bg-secondary-700 text-white px-8 py-4 rounded-lg font-semibold transition-colors">
                    Search
                </button>
            </form>
        </div>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Filters Sidebar -->
        <div class="lg:w-1/4">
            <div class="bg-white rounded-lg shadow-md p-6 sticky top-6">
                <h3 class="text-lg font-semibold mb-4">Filter Experiences</h3>
                
                <form method="GET" id="filterForm">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    
                    <!-- Category Filter -->
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                        <select name="category" class="form-select w-full" onchange="document.getElementById('filterForm').submit()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Location Filter -->
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                        <input type="text" name="location" value="<?php echo htmlspecialchars($location_filter); ?>" 
                               placeholder="Enter location..." class="form-input w-full">
                    </div>
                    
                    <!-- Price Filter -->
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Price Range</label>
                        <select name="price" class="form-select w-full" onchange="document.getElementById('filterForm').submit()">
                            <option value="">Any Price</option>
                            <option value="under-50" <?php echo $price_filter === 'under-50' ? 'selected' : ''; ?>>Under $50</option>
                            <option value="50-100" <?php echo $price_filter === '50-100' ? 'selected' : ''; ?>>$50 - $100</option>
                            <option value="100-200" <?php echo $price_filter === '100-200' ? 'selected' : ''; ?>>$100 - $200</option>
                            <option value="over-200" <?php echo $price_filter === 'over-200' ? 'selected' : ''; ?>>Over $200</option>
                        </select>
                    </div>
                    
                    <!-- Duration Filter -->
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Duration</label>
                        <select name="duration" class="form-select w-full" onchange="document.getElementById('filterForm').submit()">
                            <option value="">Any Duration</option>
                            <option value="half-day" <?php echo $duration_filter === 'half-day' ? 'selected' : ''; ?>>Half Day (≤4 hours)</option>
                            <option value="full-day" <?php echo $duration_filter === 'full-day' ? 'selected' : ''; ?>>Full Day (5-8 hours)</option>
                            <option value="multi-day" <?php echo $duration_filter === 'multi-day' ? 'selected' : ''; ?>>Multi-day (>8 hours)</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn-primary w-full mb-4">Apply Filters</button>
                    <a href="experience_listings.php" class="btn-secondary w-full text-center block">Clear All</a>
                </form>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="lg:w-3/4">
            <!-- Results Header -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h2 class="text-2xl font-heading font-bold text-gray-900 mb-2">
                        <?php if ($search): ?>
                            Search Results for "<?php echo htmlspecialchars($search); ?>"
                        <?php else: ?>
                            All Experiences
                        <?php endif; ?>
                    </h2>
                    <p class="text-gray-600"><?php echo number_format($total_experiences); ?> experiences found</p>
                </div>
                
                <div class="mt-4 md:mt-0">
                    <form method="GET" class="flex items-center gap-2">
                        <?php foreach ($_GET as $key => $value): ?>
                            <?php if ($key !== 'sort'): ?>
                                <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>
                        
                        <label class="text-sm font-medium text-gray-700">Sort by:</label>
                        <select name="sort" class="form-select" onchange="this.form.submit()">
                            <option value="featured" <?php echo $sort === 'featured' ? 'selected' : ''; ?>>Featured</option>
                            <option value="price-low" <?php echo $sort === 'price-low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price-high" <?php echo $sort === 'price-high' ? 'selected' : ''; ?>>Price: High to Low</option>
                            <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
                            <option value="duration" <?php echo $sort === 'duration' ? 'selected' : ''; ?>>Duration</option>
                        </select>
                    </form>
                </div>
            </div>
            
            <!-- Experience Grid -->
            <?php if (empty($experiences)): ?>
                <div class="text-center py-12">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No experiences found</h3>
                    <p class="mt-1 text-sm text-gray-500">Try adjusting your search criteria or browse all experiences.</p>
                    <div class="mt-6">
                        <a href="experience_listings.php" class="btn-primary">View All Experiences</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($experiences as $experience): ?>
                        <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow">
                            <div class="relative">
                                <img src="<?php echo !empty($experience['images']) ? htmlspecialchars($experience['images'][0]) : '../assets/images/experience-placeholder.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($experience['title']); ?>" 
                                     class="w-full h-48 object-cover">
                                
                                <?php if ($experience['is_featured']): ?>
                                    <span class="absolute top-3 left-3 bg-secondary text-white px-2 py-1 rounded-full text-xs font-semibold">
                                        Featured
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($experience['category_name']): ?>
                                    <span class="absolute top-3 right-3 px-2 py-1 rounded-full text-xs font-semibold text-white"
                                          style="background-color: <?php echo $experience['category_color'] ?: '#6B7280'; ?>">
                                        <?php echo htmlspecialchars($experience['category_name']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="p-6">
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">
                                    <?php echo htmlspecialchars($experience['title']); ?>
                                </h3>
                                
                                <p class="text-gray-600 text-sm mb-3 line-clamp-2">
                                    <?php echo htmlspecialchars(substr($experience['description'], 0, 100)) . '...'; ?>
                                </p>
                                
                                <div class="flex items-center text-sm text-gray-500 mb-3">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    </svg>
                                    <?php echo htmlspecialchars($experience['location']); ?>
                                </div>
                                
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center">
                                        <svg class="w-4 h-4 text-yellow-400 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                        </svg>
                                        <span class="text-sm text-gray-600">
                                            <?php echo number_format($experience['average_rating'], 1); ?> (<?php echo $experience['total_reviews']; ?>)
                                        </span>
                                    </div>
                                    
                                    <div class="text-sm text-gray-500">
                                        <?php echo $experience['duration']; ?> hours
                                    </div>
                                </div>
                                
                                <div class="flex items-center justify-between">
                                    <div class="text-2xl font-bold text-primary">
                                        <?php echo formatPrice($experience['price']); ?>
                                        <span class="text-sm font-normal text-gray-500">per person</span>
                                    </div>
                                    
                                    <a href="experience_details.php?id=<?php echo $experience['id']; ?>" 
                                       class="btn-primary text-sm">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="mt-12 flex justify-center">
                        <nav class="flex space-x-2">
                            <?php if ($page > 1): ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                                   class="btn-secondary">Previous</a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                                   class="<?php echo $i === $page ? 'btn-primary' : 'btn-secondary'; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                                   class="btn-secondary">Next</a>
                            <?php endif; ?>
                        </nav>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

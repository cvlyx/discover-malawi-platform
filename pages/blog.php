<?php
require_once '../config/config.php';
require_once '../includes/header.php';

// Sample blog posts data (in a real application, this would come from a database)
$blog_posts = [
    [
        'id' => 1,
        'title' => 'Discovering the Hidden Gems of Lake Malawi',
        'excerpt' => 'Explore the pristine beaches and vibrant fishing communities along Africa\'s third-largest lake.',
        'author' => 'Sarah Johnson',
        'date' => '2024-01-15',
        'image' => 'https://images.pixabay.com/photo/2019/07/25/18/58/lake-malawi-4362341_1280.jpg',
        'category' => 'Travel Tips'
    ],
    [
        'id' => 2,
        'title' => 'Traditional Malawian Crafts: A Cultural Journey',
        'excerpt' => 'Meet the artisans preserving centuries-old traditions through their beautiful handcrafted works.',
        'author' => 'Michael Chen',
        'date' => '2024-01-10',
        'image' => 'https://images.pixabay.com/photo/2020/07/12/07/47/basket-5396735_1280.jpg',
        'category' => 'Culture'
    ],
    [
        'id' => 3,
        'title' => 'Sustainable Tourism: Making a Difference in Malawi',
        'excerpt' => 'Learn how your travel choices can positively impact local communities and preserve natural heritage.',
        'author' => 'Emma Rodriguez',
        'date' => '2024-01-05',
        'image' => 'https://images.pixabay.com/photo/2018/01/14/23/12/nature-3082832_1280.jpg',
        'category' => 'Sustainability'
    ],
    [
        'id' => 4,
        'title' => 'Mount Mulanje: A Hiker\'s Paradise',
        'excerpt' => 'Discover the breathtaking trails and unique biodiversity of Malawi\'s highest peak.',
        'author' => 'David Wilson',
        'date' => '2023-12-28',
        'image' => 'https://images.pixabay.com/photo/2016/11/29/05/45/astronomy-1867616_1280.jpg',
        'category' => 'Adventure'
    ]
];
?>

<div class="min-h-screen bg-gray-50">
    <!-- Hero Section -->
    <div class="bg-primary text-white py-16">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <h1 class="text-4xl font-bold mb-4">Discover Malawi Blog</h1>
            <p class="text-xl opacity-90">Stories, tips, and insights from the heart of Africa</p>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 py-12">
        <!-- Featured Post -->
        <div class="mb-12">
            <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                <div class="md:flex">
                    <div class="md:w-1/2">
                        <img src="<?php echo $blog_posts[0]['image']; ?>" 
                             alt="<?php echo htmlspecialchars($blog_posts[0]['title']); ?>" 
                             class="w-full h-64 md:h-full object-cover">
                    </div>
                    <div class="md:w-1/2 p-8">
                        <span class="inline-block px-3 py-1 bg-primary text-white text-sm rounded-full mb-4">
                            Featured
                        </span>
                        <h2 class="text-3xl font-bold mb-4">
                            <a href="blog_post.php?id=<?php echo $blog_posts[0]['id']; ?>" 
                               class="hover:text-primary transition-colors">
                                <?php echo htmlspecialchars($blog_posts[0]['title']); ?>
                            </a>
                        </h2>
                        <p class="text-gray-600 mb-4"><?php echo htmlspecialchars($blog_posts[0]['excerpt']); ?></p>
                        <div class="flex items-center text-sm text-gray-500">
                            <span>By <?php echo htmlspecialchars($blog_posts[0]['author']); ?></span>
                            <span class="mx-2">•</span>
                            <span><?php echo date('F j, Y', strtotime($blog_posts[0]['date'])); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Blog Posts Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach (array_slice($blog_posts, 1) as $post): ?>
                <article class="bg-white rounded-lg shadow-sm overflow-hidden hover:shadow-md transition-shadow">
                    <img src="<?php echo $post['image']; ?>" 
                         alt="<?php echo htmlspecialchars($post['title']); ?>" 
                         class="w-full h-48 object-cover">
                    <div class="p-6">
                        <span class="inline-block px-2 py-1 bg-gray-100 text-gray-600 text-xs rounded mb-3">
                            <?php echo htmlspecialchars($post['category']); ?>
                        </span>
                        <h3 class="text-xl font-semibold mb-3">
                            <a href="blog_post.php?id=<?php echo $post['id']; ?>" 
                               class="hover:text-primary transition-colors">
                                <?php echo htmlspecialchars($post['title']); ?>
                            </a>
                        </h3>
                        <p class="text-gray-600 mb-4"><?php echo htmlspecialchars($post['excerpt']); ?></p>
                        <div class="flex items-center text-sm text-gray-500">
                            <span>By <?php echo htmlspecialchars($post['author']); ?></span>
                            <span class="mx-2">•</span>
                            <span><?php echo date('M j, Y', strtotime($post['date'])); ?></span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- Newsletter Signup -->
        <div class="bg-primary text-white rounded-lg p-8 mt-12 text-center">
            <h2 class="text-2xl font-bold mb-4">Stay Updated</h2>
            <p class="mb-6">Get the latest stories and travel tips delivered to your inbox</p>
            <form class="max-w-md mx-auto flex gap-4">
                <input type="email" placeholder="Enter your email" 
                       class="flex-1 px-4 py-2 rounded-md text-gray-900 focus:outline-none focus:ring-2 focus:ring-white">
                <button type="submit" 
                        class="bg-white text-primary px-6 py-2 rounded-md hover:bg-gray-100 transition-colors font-medium">
                    Subscribe
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

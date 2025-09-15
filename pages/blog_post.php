<?php
require_once '../config/config.php';
require_once '../includes/header.php';

// Get post ID from URL
$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 1;

// Sample blog post data (in a real application, this would come from a database)
$blog_posts = [
    1 => [
        'title' => 'Discovering the Hidden Gems of Lake Malawi',
        'content' => 'Lake Malawi, also known as Lake Nyasa, is one of Africa\'s Great Lakes and a UNESCO World Heritage Site. This magnificent body of water stretches over 560 kilometers and is home to more species of fish than any other lake in the world.

The lake\'s crystal-clear waters and pristine beaches offer visitors a chance to experience authentic Malawian culture while supporting local fishing communities. From the bustling markets of Monkey Bay to the tranquil shores of Cape Maclear, every corner of Lake Malawi tells a unique story.

Traditional fishing methods passed down through generations continue to sustain local communities. Visitors can join fishermen on their early morning expeditions, learning about sustainable fishing practices while witnessing breathtaking sunrises over the water.

The lake is also famous for its cichlid fish, which have evolved into hundreds of unique species found nowhere else on Earth. Snorkeling and diving enthusiasts can explore underwater gardens teeming with colorful fish, making Lake Malawi a true aquatic paradise.',
        'author' => 'Sarah Johnson',
        'date' => '2024-01-15',
        'image' => 'https://images.pixabay.com/photo/2019/07/25/18/58/lake-malawi-4362341_1280.jpg',
        'category' => 'Travel Tips'
    ],
    2 => [
        'title' => 'Traditional Malawian Crafts: A Cultural Journey',
        'content' => 'Malawi\'s rich cultural heritage is beautifully preserved through the skilled hands of traditional artisans. From intricate wood carvings to vibrant textiles, each piece tells a story of ancestral wisdom and artistic excellence.

The art of basket weaving, passed down through generations of women, creates functional and beautiful pieces using locally sourced materials. These baskets serve not only as storage solutions but as symbols of community cooperation and cultural identity.

Wood carving traditions vary across different regions of Malawi. The Makonde people are renowned for their detailed sculptures, while other communities specialize in functional items like stools, bowls, and ceremonial masks. Each carving reflects the carver\'s connection to their cultural roots and natural environment.

Textile arts, particularly the creation of chitenje fabrics, represent another important aspect of Malawian craftsmanship. These colorful cloths are not just clothing items but carry deep cultural significance, often used in ceremonies and as symbols of social status.',
        'author' => 'Michael Chen',
        'date' => '2024-01-10',
        'image' => 'https://images.pixabay.com/photo/2020/07/12/07/47/basket-5396735_1280.jpg',
        'category' => 'Culture'
    ]
];

$post = $blog_posts[$post_id] ?? $blog_posts[1];
?>

<div class="min-h-screen bg-gray-50">
    <!-- Hero Section -->
    <div class="relative h-96 bg-gray-900">
        <img src="<?php echo $post['image']; ?>" 
             alt="<?php echo htmlspecialchars($post['title']); ?>" 
             class="w-full h-full object-cover">
        <div class="absolute inset-0 bg-black bg-opacity-50"></div>
        
        <div class="absolute bottom-0 left-0 right-0 p-8 text-white">
            <div class="max-w-4xl mx-auto">
                <span class="inline-block px-3 py-1 bg-primary rounded-full text-sm font-medium mb-4">
                    <?php echo htmlspecialchars($post['category']); ?>
                </span>
                <h1 class="text-4xl font-bold mb-4"><?php echo htmlspecialchars($post['title']); ?></h1>
                <div class="flex items-center text-lg opacity-90">
                    <span>By <?php echo htmlspecialchars($post['author']); ?></span>
                    <span class="mx-3">•</span>
                    <span><?php echo date('F j, Y', strtotime($post['date'])); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Article Content -->
    <div class="max-w-4xl mx-auto px-4 py-12">
        <article class="bg-white rounded-lg shadow-sm p-8">
            <div class="prose prose-lg max-w-none">
                <?php 
                $paragraphs = explode("\n\n", $post['content']);
                foreach ($paragraphs as $paragraph): 
                ?>
                    <p class="mb-6 text-gray-700 leading-relaxed"><?php echo nl2br(htmlspecialchars($paragraph)); ?></p>
                <?php endforeach; ?>
            </div>
        </article>

        <!-- Share Section -->
        <div class="bg-white rounded-lg shadow-sm p-6 mt-8">
            <h3 class="text-lg font-semibold mb-4">Share this article</h3>
            <div class="flex space-x-4">
                <button class="flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors">
                    <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M24 4.557c-.883.392-1.832.656-2.828.775 1.017-.609 1.798-1.574 2.165-2.724-.951.564-2.005.974-3.127 1.195-.897-.957-2.178-1.555-3.594-1.555-3.179 0-5.515 2.966-4.797 6.045-4.091-.205-7.719-2.165-10.148-5.144-1.29 2.213-.669 5.108 1.523 6.574-.806-.026-1.566-.247-2.229-.616-.054 2.281 1.581 4.415 3.949 4.89-.693.188-1.452.232-2.224.084.626 1.956 2.444 3.379 4.6 3.419-2.07 1.623-4.678 2.348-7.29 2.04 2.179 1.397 4.768 2.212 7.548 2.212 9.142 0 14.307-7.721 13.995-14.646.962-.695 1.797-1.562 2.457-2.549z"/>
                    </svg>
                    Twitter
                </button>
                <button class="flex items-center px-4 py-2 bg-blue-800 text-white rounded-md hover:bg-blue-900 transition-colors">
                    <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                    Facebook
                </button>
                <button class="flex items-center px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors">
                    <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0020.885 3.488"/>
                    </svg>
                    WhatsApp
                </button>
            </div>
        </div>

        <!-- Related Articles -->
        <div class="mt-12">
            <h3 class="text-2xl font-bold mb-6">Related Articles</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php 
                $related_posts = array_filter($blog_posts, function($key) use ($post_id) {
                    return $key != $post_id;
                }, ARRAY_FILTER_USE_KEY);
                $related_posts = array_slice($related_posts, 0, 2, true);
                
                foreach ($related_posts as $id => $related_post): 
                ?>
                    <article class="bg-white rounded-lg shadow-sm overflow-hidden hover:shadow-md transition-shadow">
                        <img src="<?php echo $related_post['image']; ?>" 
                             alt="<?php echo htmlspecialchars($related_post['title']); ?>" 
                             class="w-full h-32 object-cover">
                        <div class="p-4">
                            <span class="inline-block px-2 py-1 bg-gray-100 text-gray-600 text-xs rounded mb-2">
                                <?php echo htmlspecialchars($related_post['category']); ?>
                            </span>
                            <h4 class="font-semibold mb-2">
                                <a href="blog_post.php?id=<?php echo $id; ?>" 
                                   class="hover:text-primary transition-colors">
                                    <?php echo htmlspecialchars($related_post['title']); ?>
                                </a>
                            </h4>
                            <div class="text-sm text-gray-500">
                                <span>By <?php echo htmlspecialchars($related_post['author']); ?></span>
                                <span class="mx-2">•</span>
                                <span><?php echo date('M j, Y', strtotime($related_post['date'])); ?></span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

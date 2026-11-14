<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session if needed
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'includes/functions.php';

$page_title = 'Tutorials - MoFPED Resource Centre';
$current_page = 'tutorials';

// Fetch tutorials from database
try {
    // Direct database connection if functions.php doesn't have getTutorials()
    $stmt = $pdo->prepare("SELECT * FROM tutorials WHERE is_active = 1 ORDER BY display_order, created_at DESC");
    $stmt->execute();
    $tutorials = $stmt->fetchAll();
} catch (PDOException $e) {
    $tutorials = [];
    error_log("Error fetching tutorials: " . $e->getMessage());
}

// Get unique categories from tutorials (if you have category field)
$categories = [];
foreach ($tutorials as $tutorial) {
    // You can add a category field to tutorials table
    // For now, using tutorial_type as category
    $cat = ucfirst($tutorial['tutorial_type']);
    if (!in_array($cat, $categories)) {
        $categories[] = $cat;
    }
}
// Add default categories if none exist
if (empty($categories)) {
    $categories = ['Getting Started', 'Search', 'Download', 'Research'];
}

// Safely get session variables with defaults
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$username = isset($_SESSION['username']) ? $_SESSION['username'] : null;
$role_name = isset($_SESSION['role_name']) ? $_SESSION['role_name'] : null;
$full_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : null;

function safeHtml($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body class="bg-gray-50">

<!-- Navigation -->
<nav class="bg-white shadow-lg sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <div class="flex-shrink-0 flex items-center">
                    <img class="h-10 w-10 rounded-full object-cover" src="assets/images/11.jpeg" alt="MoFPED Logo">
                    <div class="ml-3">
                        <div class="font-bold text-gray-800">MoFPED</div>
                        <div class="text-xs text-gray-500">Resource Centre</div>
                    </div>
                </div>
                <div class="hidden md:ml-6 md:flex md:space-x-8">
                    <a href="index.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium <?php echo $current_page == 'home' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-700 hover:text-blue-600'; ?>">
                        Home
                    </a>
                    <a href="about.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        About
                    </a>
                    <a href="resources.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        Resources
                    </a>
                    <a href="user-guide.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        User Guide
                    </a>
                    <a href="tutorials.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium <?php echo $current_page == 'tutorials' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-700 hover:text-blue-600'; ?>">
                        Tutorials
                    </a>
                    <a href="faq.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        FAQ
                    </a>
                    <a href="contact.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        Contact
                    </a>
                    <a href="announcements.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        Announcements
                    </a>
                </div>
            </div>
            <div class="flex items-center space-x-4">
                <?php if ($user_id): ?>
                    <div class="relative group">
                        <button class="flex items-center space-x-2 text-gray-700 hover:text-blue-600">
                            <i class="ri-user-line text-xl"></i>
                            <span><?php echo safeHtml($username); ?></span>
                            <i class="ri-arrow-down-s-line"></i>
                        </button>
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg hidden group-hover:block z-50">
                            <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profile</a>
                            <a href="bookmarks.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Bookmarks</a>
                            <?php if ($role_name == 'administrator' || $role_name == 'librarian'): ?>
                                <a href="admin/dashboard.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Admin Panel</a>
                            <?php endif; ?>
                            <hr class="my-1">
                            <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-100">Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="text-gray-700 hover:text-blue-600">Login</a>
                    <a href="register.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="relative bg-gradient-to-r from-blue-900 to-blue-700 text-white py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-4xl md:text-5xl font-bold mb-4">Tutorials & Guides</h1>
        <p class="text-xl max-w-3xl mx-auto">Step-by-step guides and video tutorials to help you make the most of the Resource Centre</p>
    </div>
</section>

<!-- Tutorial Categories -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex flex-wrap gap-3 justify-center">
        <button class="filter-btn active bg-blue-600 text-white px-4 py-2 rounded-lg" data-category="all">All Tutorials</button>
        <?php foreach ($categories as $cat): ?>
            <button class="filter-btn bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300" data-category="<?php echo strtolower($cat); ?>">
                <?php echo safeHtml($cat); ?>
            </button>
        <?php endforeach; ?>
    </div>
</div>

<!-- Tutorials Grid - DYNAMIC from Database -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <?php if (empty($tutorials)): ?>
        <div class="text-center py-12">
            <i class="ri-video-line text-6xl text-gray-400 mb-4"></i>
            <h3 class="text-xl font-semibold text-gray-800 mb-2">No tutorials available yet</h3>
            <p class="text-gray-600">Check back soon for helpful guides and video tutorials.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach ($tutorials as $tutorial): ?>
                <div class="tutorial-card bg-white rounded-lg shadow-lg overflow-hidden hover:shadow-xl transition" 
                     data-category="<?php echo strtolower($tutorial['tutorial_type']); ?>">
                    <div class="relative">
                        <!-- Thumbnail based on tutorial type -->
                        <?php if ($tutorial['tutorial_type'] == 'video'): ?>
                            <div class="w-full h-48 bg-gradient-to-r from-blue-500 to-purple-600 flex items-center justify-center">
                                <i class="ri-video-line text-6xl text-white"></i>
                            </div>
                        <?php elseif ($tutorial['tutorial_type'] == 'pdf'): ?>
                            <div class="w-full h-48 bg-gradient-to-r from-red-500 to-red-700 flex items-center justify-center">
                                <i class="ri-file-pdf-line text-6xl text-white"></i>
                            </div>
                        <?php else: ?>
                            <div class="w-full h-48 bg-gradient-to-r from-green-500 to-green-700 flex items-center justify-center">
                                <i class="ri-file-text-line text-6xl text-white"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center">
                            <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center cursor-pointer hover:scale-110 transition">
                                <?php if ($tutorial['tutorial_type'] == 'video'): ?>
                                    <i class="ri-play-fill text-blue-600 text-3xl ml-1"></i>
                                <?php else: ?>
                                    <i class="ri-eye-line text-blue-600 text-3xl"></i>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if (!empty($tutorial['duration'])): ?>
                            <span class="absolute top-2 right-2 bg-red-500 text-white text-xs px-2 py-1 rounded"><?php echo safeHtml($tutorial['duration']); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-semibold px-2 py-1 rounded <?php 
                                echo $tutorial['tutorial_type'] == 'video' ? 'bg-blue-100 text-blue-600' : 
                                    ($tutorial['tutorial_type'] == 'pdf' ? 'bg-red-100 text-red-600' : 'bg-green-100 text-green-600'); 
                            ?>">
                                <?php echo ucfirst($tutorial['tutorial_type']); ?> Tutorial
                            </span>
                        </div>
                        <h3 class="text-xl font-semibold mb-2 line-clamp-2"><?php echo safeHtml($tutorial['title']); ?></h3>
                        <p class="text-gray-600 mb-4 line-clamp-3"><?php echo safeHtml(substr($tutorial['description'] ?? '', 0, 120)); ?>...</p>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-2">
                                <div class="w-8 h-8 bg-gray-200 rounded-full flex items-center justify-center">
                                    <i class="ri-user-line text-gray-600 text-sm"></i>
                                </div>
                                <span class="text-sm text-gray-600">MoFPED</span>
                            </div>
                            <a href="tutorial-detail.php?id=<?php echo $tutorial['id']; ?>" 
                               class="text-blue-600 hover:text-blue-800 font-medium">
                                <?php echo $tutorial['tutorial_type'] == 'video' ? 'Watch Now →' : 'Read More →'; ?>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Information Literacy Section -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="bg-gradient-to-r from-indigo-50 to-purple-50 rounded-lg shadow-lg p-8">
        <div class="text-center mb-8">
            <h2 class="text-3xl font-bold text-gray-800 mb-4">Information Literacy Training</h2>
            <p class="text-gray-600 max-w-2xl mx-auto">Enhance your research skills with our comprehensive training materials</p>
        </div>
        
        <div class="grid md:grid-cols-3 gap-6">
            <div class="bg-white rounded-lg p-6 text-center hover:shadow-lg transition">
                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="ri-file-copy-line text-2xl text-blue-600"></i>
                </div>
                <h3 class="font-semibold mb-2">Research Methodology</h3>
                <p class="text-sm text-gray-600">Download our research guide for economic research</p>
                <a href="#" class="inline-block mt-3 text-blue-600 text-sm">Download PDF →</a>
            </div>
            
            <div class="bg-white rounded-lg p-6 text-center hover:shadow-lg transition">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="ri-database-2-line text-2xl text-green-600"></i>
                </div>
                <h3 class="font-semibold mb-2">Data Analysis Tools</h3>
                <p class="text-sm text-gray-600">Guide to using statistical tools for research</p>
                <a href="#" class="inline-block mt-3 text-green-600 text-sm">Download PDF →</a>
            </div>
            
            <div class="bg-white rounded-lg p-6 text-center hover:shadow-lg transition">
                <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="ri-quill-pen-line text-2xl text-purple-600"></i>
                </div>
                <h3 class="font-semibold mb-2">Academic Writing</h3>
                <p class="text-sm text-gray-600">Tips for writing impactful research papers</p>
                <a href="#" class="inline-block mt-3 text-purple-600 text-sm">Download PDF →</a>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-gray-900 text-white pt-12 pb-6 mt-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
            <div>
                <h3 class="text-lg font-semibold mb-4">About MoFPED</h3>
                <p class="text-gray-400 text-sm">Ministry of Finance, Planning and Economic Development Resource Centre</p>
            </div>
            <div>
                <h3 class="text-lg font-semibold mb-4">Quick Links</h3>
                <ul class="space-y-2 text-sm text-gray-400">
                    <li><a href="about.php" class="hover:text-white">About Us</a></li>
                    <li><a href="contact.php" class="hover:text-white">Contact</a></li>
                    <li><a href="privacy.php" class="hover:text-white">Privacy Policy</a></li>
                    <li><a href="terms.php" class="hover:text-white">Terms of Use</a></li>
                </ul>
            </div>
            <div>
                <h3 class="text-lg font-semibold mb-4">Contact Info</h3>
                <ul class="space-y-2 text-sm text-gray-400">
                    <li><i class="ri-map-pin-line mr-2"></i> Kampala, Uganda</li>
                    <li><i class="ri-phone-line mr-2"></i> +256 414 123456</li>
                    <li><i class="ri-mail-line mr-2"></i> resource@mofped.go.ug</li>
                </ul>
            </div>
            <div>
                <h3 class="text-lg font-semibold mb-4">Newsletter</h3>
                <form class="flex">
                    <input type="email" placeholder="Your email" class="flex-1 px-4 py-2 text-gray-900 rounded-l">
                    <button class="bg-blue-600 px-4 py-2 rounded-r hover:bg-blue-700">Subscribe</button>
                </form>
            </div>
        </div>
        <div class="border-t border-gray-800 pt-6 text-center text-sm text-gray-400">
            <p>&copy; <?php echo date('Y'); ?> MoFPED Resource Centre. All rights reserved.</p>
        </div>
    </div>
</footer>

<script>
// Filter functionality for tutorials
document.querySelectorAll('.filter-btn').forEach(button => {
    button.addEventListener('click', () => {
        const category = button.getAttribute('data-category');
        
        // Update active button styling
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.classList.remove('active', 'bg-blue-600', 'text-white');
            btn.classList.add('bg-gray-200', 'text-gray-700');
        });
        button.classList.add('active', 'bg-blue-600', 'text-white');
        button.classList.remove('bg-gray-200', 'text-gray-700');
        
        // Filter tutorials
        document.querySelectorAll('.tutorial-card').forEach(card => {
            if (category === 'all' || card.getAttribute('data-category') === category) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    });
});
</script>

</body>
</html>
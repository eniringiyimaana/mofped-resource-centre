<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';
require_once 'includes/functions.php';

// Initialize variables
$page_title = 'Resources - MoFPED Resource Centre';
$current_page = 'resources';
$error_message = '';
$success_message = '';

// Get parameters
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

$category = isset($_GET['category']) ? (int)$_GET['category'] : null;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$per_page = 12;
$offset = ($page - 1) * $per_page;

// Get data
$resources = getResources($category, $search, $offset, $per_page);
$total_resources = getTotalResources($category, $search);
$total_pages = ($total_resources > 0) ? ceil($total_resources / $per_page) : 1;
$categories = getAllCategories();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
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
                    <a href="tutorials.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        Tutorials
                    </a>
                    <a href="faq.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        FAQ
                    </a>
                    <a href="contact.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        Contact
                    </a>
                    <a href="announcements.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        Announcements</a>
                </div>
            </div>
            <div class="flex items-center space-x-4">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="relative group">
                        <button class="flex items-center space-x-2 text-gray-700 hover:text-blue-600">
                            <i class="ri-user-line text-xl"></i>
                            <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                            <i class="ri-arrow-down-s-line"></i>
                        </button>
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg hidden group-hover:block">
                            <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profile</a>
                            <a href="bookmarks.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Bookmarks</a>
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
<section class="bg-gradient-to-r from-blue-900 to-blue-700 text-white py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl md:text-4xl font-bold mb-4">Resource Repository</h1>
        <p class="text-xl">Access government publications, economic reports, and policy documents</p>
    </div>
</section>

<!-- Main Content -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Search and Filter Bar -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <form method="GET" action="resources.php" class="flex flex-col md:flex-row gap-4">
            <div class="flex-1">
                <input type="text" name="search" placeholder="Search resources by title, author, or description..." 
                       value="<?php echo htmlspecialchars($search); ?>"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div class="md:w-48">
                <select name="category" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">All Categories</option>
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($category == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div>
                <button type="submit" class="w-full md:w-auto bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                    <i class="ri-search-line mr-2"></i> Search
                </button>
            </div>
        </form>
    </div>
    
    <!-- Results Info -->
    <div class="mb-4">
        <p class="text-gray-600">Showing <?php echo count($resources); ?> of <?php echo $total_resources; ?> resources</p>
    </div>
    
    <!-- Resources Grid -->
    <?php if (empty($resources)): ?>
        <div class="bg-white rounded-lg shadow-md p-12 text-center">
            <i class="ri-file-search-line text-6xl text-gray-400 mb-4"></i>
            <h3 class="text-xl font-semibold mb-2">No resources found</h3>
            <p class="text-gray-600">Try adjusting your search or filter criteria</p>
            <a href="resources.php" class="inline-block mt-4 text-blue-600 hover:text-blue-800">Clear all filters</a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($resources as $resource): ?>
                <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition-all duration-300">
                                    <div class="p-6">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-semibold text-blue-600 bg-blue-100 px-2 py-1 rounded">
                                <?php echo htmlspecialchars($resource['category_name'] ?? 'Uncategorized'); ?>
                            </span>
                            <i class="ri-file-pdf-line text-red-500 text-2xl"></i>
                        </div>
                        <h3 class="text-lg font-semibold mb-2 line-clamp-2"><?php echo htmlspecialchars($resource['title']); ?></h3>
                        <?php if (!empty($resource['author'])): ?>
                            <p class="text-sm text-gray-600 mb-2">By: <?php echo htmlspecialchars($resource['author']); ?></p>
                        <?php endif; ?>
                        <p class="text-gray-600 text-sm mb-4 line-clamp-3">
                            <?php echo htmlspecialchars(substr($resource['description'] ?? '', 0, 120)); ?>
                            <?php if (strlen($resource['description'] ?? '') > 120): ?>...<?php endif; ?>
                        </p>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3 text-sm text-gray-500">
                                <?php if (!empty($resource['publication_year'])): ?>
                                    <span><i class="ri-calendar-line"></i> <?php echo $resource['publication_year']; ?></span>
                                <?php endif; ?>
                                <span><i class="ri-download-line"></i> <?php echo number_format($resource['download_count'] ?? 0); ?></span>
                            </div>
                            <a href="resource-detail.php?id=<?php echo $resource['id']; ?>" 
                               class="text-blue-600 hover:text-blue-800 text-sm font-medium inline-flex items-center">
                                View Details <i class="ri-arrow-right-line ml-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="flex justify-center mt-8">
                <nav class="flex items-center space-x-2">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&category=<?php echo $category; ?>&search=<?php echo urlencode($search); ?>" 
                           class="px-3 py-2 bg-white border rounded-lg hover:bg-gray-50 transition">
                            <i class="ri-arrow-left-s-line"></i> Previous
                        </a>
                    <?php endif; ?>
                    
                    <div class="flex space-x-1">
                        <?php
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                            <?php if ($i == $page): ?>
                                <span class="px-3 py-2 bg-blue-600 text-white rounded-lg"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&category=<?php echo $category; ?>&search=<?php echo urlencode($search); ?>" 
                                   class="px-3 py-2 bg-white border rounded-lg hover:bg-gray-50 transition">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&category=<?php echo $category; ?>&search=<?php echo urlencode($search); ?>" 
                           class="px-3 py-2 bg-white border rounded-lg hover:bg-gray-50 transition">
                            Next <i class="ri-arrow-right-s-line"></i>
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Footer -->
<footer class="bg-gray-900 text-white pt-12 pb-6 mt-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
            <div>
                <h3 class="text-lg font-semibold mb-4">About MoFPED</h3>
                <p class="text-gray-400 text-sm">
                    Ministry of Finance, Planning and Economic Development Resource Centre
                </p>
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

</body>
</html>
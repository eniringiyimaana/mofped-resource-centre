<?php
require_once 'config/config.php';
require_once 'includes/functions.php';

$page_title = 'Home - MoFPED Resource Centre';
$current_page = 'home';

// Get latest resources
$latest_resources = getLatestResources(6);
$featured_resources = getFeaturedResources(4);
$announcements = getLatestAnnouncements(3);
$statistics = getSystemStatistics();

include 'includes/header.php';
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
                <div class="flex-shrink-0">
                    <!-- Perfect circle logo -->
                    <img class="h-10 w-10 rounded-full object-cover border-2 border-blue-600" 
                         src="assets/images/11.jpeg" 
                         alt="MoFPED Logo">
                </div>
                <div class="ml-3">
                    <div class="font-bold text-gray-800">MoFPED</div>
                    <div class="text-xs text-gray-500">Resource Centre</div>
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
                            <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"><i class="ri-user-settings-line"></i> Profile</a>
                            <a href="bookmarks.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"><i class="ri-bookmark-line"></i> Bookmarks</a>
                            <a href="downloads.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"><i class="ri-download-line"></i> Downloads</a>
                            <?php if ($_SESSION['role_name'] == 'administrator' || $_SESSION['role_name'] == 'librarian'): ?>
                                <a href="admin/dashboard.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"><i class="ri-dashboard-line"></i> Dashboard</a>
                            <?php endif; ?>
                            <hr class="my-1">
                            <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-100"><i class="ri-logout-box-line"></i> Logout</a>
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
<section class="relative bg-gradient-to-r from-blue-900 to-blue-700 text-white">
    <div class="absolute inset-0 bg-black opacity-50"></div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-24 md:py-32">
        <div class="text-center">
            <h1 class="text-4xl md:text-6xl font-bold mb-6">
                MoFPED Resource Centre
            </h1>
            <p class="text-xl md:text-2xl mb-8 max-w-3xl mx-auto">
                Your Gateway to Economic Knowledge and Government Publications
            </p>
            
            <!-- Search Bar -->
            <div class="max-w-2xl mx-auto">
                <form action="search.php" method="GET" class="flex">
                    <input type="text" name="q" placeholder="Search resources, publications, reports..." 
                           class="flex-1 px-6 py-4 text-gray-900 rounded-l-lg focus:outline-none">
                    <button type="submit" class="bg-yellow-500 hover:bg-yellow-600 px-8 py-4 rounded-r-lg transition">
                        <i class="ri-search-line text-xl"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="py-12 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <div class="text-center">
                <div class="text-4xl font-bold text-blue-600"><?php echo $statistics['total_resources']; ?></div>
                <div class="text-gray-600 mt-2">Resources Available</div>
            </div>
            <div class="text-center">
                <div class="text-4xl font-bold text-blue-600"><?php echo $statistics['total_downloads']; ?></div>
                <div class="text-gray-600 mt-2">Total Downloads</div>
            </div>
            <div class="text-center">
                <div class="text-4xl font-bold text-blue-600"><?php echo $statistics['total_users']; ?></div>
                <div class="text-gray-600 mt-2">Active Users</div>
            </div>
            <div class="text-center">
                <div class="text-4xl font-bold text-blue-600"><?php echo $statistics['total_requests']; ?></div>
                <div class="text-gray-600 mt-2">Requests Fulfilled</div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Resources -->
<section class="py-12 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold text-gray-900">Featured Publications</h2>
            <p class="mt-4 text-gray-600">Explore our most accessed and important documents</p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($featured_resources as $resource): ?>
                <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-xs font-semibold text-blue-600 bg-blue-100 px-2 py-1 rounded">
                                <?php echo htmlspecialchars($resource['category_name']); ?>
                            </span>
                            <i class="ri-file-pdf-line text-red-500 text-2xl"></i>
                        </div>
                        <h3 class="text-lg font-semibold mb-2 line-clamp-2"><?php echo htmlspecialchars($resource['title']); ?></h3>
                        <p class="text-gray-600 text-sm mb-4 line-clamp-3"><?php echo htmlspecialchars($resource['description']); ?></p>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-500">
                                <i class="ri-calendar-line"></i> <?php echo $resource['publication_year']; ?>
                            </span>
                            <a href="resource-detail.php?id=<?php echo $resource['id']; ?>" 
                               class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                View Details <i class="ri-arrow-right-line"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Latest Resources -->
<section class="py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-8">
            <h2 class="text-3xl font-bold text-gray-900">Latest Resources</h2>
            <a href="resources.php" class="text-blue-600 hover:text-blue-800">View All <i class="ri-arrow-right-line"></i></a>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($latest_resources as $resource): ?>
                <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-2"><?php echo htmlspecialchars($resource['title']); ?></h3>
                        <p class="text-gray-600 text-sm mb-4"><?php echo htmlspecialchars(substr($resource['description'], 0, 100)); ?>...</p>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <span class="text-sm text-gray-500">
                                    <i class="ri-download-line"></i> <?php echo number_format($resource['download_count']); ?>
                                </span>
                                <span class="text-sm text-gray-500">
                                    <i class="ri-eye-line"></i> <?php echo number_format($resource['view_count']); ?>
                                </span>
                            </div>
                            <a href="resource-detail.php?id=<?php echo $resource['id']; ?>" 
                               class="text-blue-600 hover:text-blue-800">
                                Read More
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Announcements -->
<!-- Add this to your index.php in the announcements section -->
<section class="py-12 bg-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="bg-blue-600 text-white px-6 py-4">
                <h3 class="text-xl font-semibold"><i class="ri-megaphone-line"></i> Latest Announcements</h3>
            </div>
            <div class="divide-y">
                <?php 
                // Fetch active announcements from database
                $stmt = $pdo->prepare("SELECT * FROM announcements 
                                       WHERE is_active = 1 
                                       AND (start_date <= NOW() OR start_date IS NULL) 
                                       AND (end_date >= NOW() OR end_date IS NULL) 
                                       ORDER BY created_at DESC LIMIT 3");
                $stmt->execute();
                $home_announcements = $stmt->fetchAll();
                ?>
                
                <?php if (empty($home_announcements)): ?>
                    <div class="p-6 text-center text-gray-500">
                        No announcements at this time. Check back soon!
                    </div>
                <?php else: ?>
                    <?php foreach ($home_announcements as $announcement): ?>
                        <div class="p-6 hover:bg-gray-50 transition">
                            <div class="flex items-start space-x-4">
                                <div class="flex-shrink-0">
                                    <div class="w-12 h-12 rounded-full flex items-center justify-center <?php 
                                        echo $announcement['announcement_type'] == 'event' ? 'bg-purple-100' : 
                                            ($announcement['announcement_type'] == 'alert' ? 'bg-red-100' : 'bg-blue-100');
                                    ?>">
                                        <i class="ri-<?php 
                                            echo $announcement['announcement_type'] == 'event' ? 'calendar-event-line' : 
                                                ($announcement['announcement_type'] == 'alert' ? 'alert-line' : 'megaphone-line');
                                        ?> text-xl <?php 
                                            echo $announcement['announcement_type'] == 'event' ? 'text-purple-600' : 
                                                ($announcement['announcement_type'] == 'alert' ? 'text-red-600' : 'text-blue-600');
                                        ?>"></i>
                                    </div>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-2">
                                        <h4 class="text-lg font-semibold text-gray-900">
                                            <?php echo htmlspecialchars($announcement['title']); ?>
                                        </h4>
                                        <span class="text-sm text-gray-500">
                                            <?php echo date('M d, Y', strtotime($announcement['created_at'])); ?>
                                        </span>
                                    </div>
                                    <p class="text-gray-600"><?php echo htmlspecialchars($announcement['content']); ?></p>
                                    <?php if ($announcement['announcement_type'] == 'event'): ?>
                                        <div class="mt-2 text-sm text-purple-600">
                                            <i class="ri-time-line"></i> 
                                            <?php 
                                            if ($announcement['start_date']) {
                                                echo date('M d, Y g:i A', strtotime($announcement['start_date']));
                                                if ($announcement['end_date']) {
                                                    echo ' - ' . date('M d, Y g:i A', strtotime($announcement['end_date']));
                                                }
                                            }
                                            ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php if (count($home_announcements) >= 3): ?>
                <div class="bg-gray-50 px-6 py-3 text-center">
                    <a href="announcements.php" class="text-blue-600 hover:text-blue-800 text-sm">
                        View All Announcements →
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Quick Links Section -->
<section class="py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <a href="user-guide.php" class="bg-white p-6 rounded-lg shadow-md text-center hover:shadow-lg transition group">
                <i class="ri-book-open-line text-3xl text-blue-600 mb-2 group-hover:scale-110 transition"></i>
                <p class="font-medium">User Guide</p>
            </a>
            <a href="tutorials.php" class="bg-white p-6 rounded-lg shadow-md text-center hover:shadow-lg transition group">
                <i class="ri-video-line text-3xl text-blue-600 mb-2 group-hover:scale-110 transition"></i>
                <p class="font-medium">Video Tutorials</p>
            </a>
            <a href="request-document.php" class="bg-white p-6 rounded-lg shadow-md text-center hover:shadow-lg transition group">
                <i class="ri-file-request-line text-3xl text-blue-600 mb-2 group-hover:scale-110 transition"></i>
                <p class="font-medium">Request Document</p>
            </a>
            <a href="feedback.php" class="bg-white p-6 rounded-lg shadow-md text-center hover:shadow-lg transition group">
                <i class="ri-feedback-line text-3xl text-blue-600 mb-2 group-hover:scale-110 transition"></i>
                <p class="font-medium">Give Feedback</p>
            </a>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="bg-gray-900 text-white pt-12 pb-6">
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
                    <li><i class="ri-map-pin-line"></i> Kampala, Uganda</li>
                    <li><i class="ri-phone-line"></i> +256 414 123456</li>
                    <li><i class="ri-mail-line"></i> resource@mofped.go.ug</li>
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

<script src="assets/js/main.js"></script>
</body>
</html>

<?php include 'includes/footer.php'; ?>
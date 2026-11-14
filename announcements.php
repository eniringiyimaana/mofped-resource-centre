<?php
// announcements.php - Complete announcements page
session_start();
require_once 'config/database.php';

// Safely get session variables with defaults
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$username = isset($_SESSION['username']) ? $_SESSION['username'] : null;
$role_name = isset($_SESSION['role_name']) ? $_SESSION['role_name'] : null;
$full_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : null;

function safeHtml($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

$page_title = 'Announcements - MoFPED Resource Centre';

// Get all active announcements
try {
    $stmt = $pdo->prepare("SELECT * FROM announcements 
                           WHERE is_active = 1 
                           AND (start_date <= NOW() OR start_date IS NULL) 
                           AND (end_date >= NOW() OR end_date IS NULL) 
                           ORDER BY 
                               CASE announcement_type 
                                   WHEN 'alert' THEN 1 
                                   WHEN 'update' THEN 2 
                                   WHEN 'event' THEN 3 
                                   ELSE 4 
                               END, 
                               created_at DESC");
    $stmt->execute();
    $announcements = $stmt->fetchAll();
} catch (PDOException $e) {
    $announcements = [];
}

// Get filter by type
$filter = isset($_GET['type']) ? $_GET['type'] : 'all';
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

<!-- Navigation (same as other pages) -->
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
                    <a href="index.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Home</a>
                    <a href="about.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">About</a>
                    <a href="resources.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Resources</a>
                    <a href="user-guide.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">User Guide</a>
                    <a href="tutorials.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Tutorials</a>
                    <a href="faq.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">FAQ</a>
                    <a href="contact.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Contact</a>
                    <a href="announcements.php" class="text-blue-600 border-b-2 border-blue-600 px-3 py-2 text-sm font-medium">Announcements</a>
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
        <h1 class="text-4xl md:text-5xl font-bold mb-4">Announcements</h1>
        <p class="text-xl max-w-3xl mx-auto">Stay updated with the latest news, events, and updates from the Resource Centre</p>
    </div>
</section>

<!-- Filter Tabs -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex flex-wrap gap-3 justify-center">
        <a href="?type=all" class="px-4 py-2 rounded-lg <?php echo $filter == 'all' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
            All Announcements
        </a>
        <a href="?type=news" class="px-4 py-2 rounded-lg <?php echo $filter == 'news' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
            <i class="ri-megaphone-line mr-1"></i> News
        </a>
        <a href="?type=event" class="px-4 py-2 rounded-lg <?php echo $filter == 'event' ? 'bg-purple-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
            <i class="ri-calendar-event-line mr-1"></i> Events
        </a>
        <a href="?type=update" class="px-4 py-2 rounded-lg <?php echo $filter == 'update' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
            <i class="ri-information-line mr-1"></i> Updates
        </a>
        <a href="?type=alert" class="px-4 py-2 rounded-lg <?php echo $filter == 'alert' ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
            <i class="ri-alert-line mr-1"></i> Alerts
        </a>
    </div>
</div>

<!-- Announcements List -->
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <?php if (empty($announcements)): ?>
        <div class="bg-white rounded-lg shadow-md p-12 text-center">
            <i class="ri-megaphone-line text-6xl text-gray-400 mb-4"></i>
            <h3 class="text-xl font-semibold text-gray-800 mb-2">No Announcements</h3>
            <p class="text-gray-600">There are no announcements at this time. Check back later!</p>
        </div>
    <?php else: ?>
        <div class="space-y-6">
            <?php foreach ($announcements as $announcement): ?>
                <?php if ($filter != 'all' && $announcement['announcement_type'] != $filter) continue; ?>
                
                <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition">
                    <div class="border-l-4 <?php 
                        echo $announcement['announcement_type'] == 'event' ? 'border-purple-500' : 
                            ($announcement['announcement_type'] == 'alert' ? 'border-red-500' : 'border-blue-500');
                    ?>">
                        <div class="p-6">
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex items-center space-x-3">
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold <?php 
                                        echo $announcement['announcement_type'] == 'event' ? 'bg-purple-100 text-purple-800' : 
                                            ($announcement['announcement_type'] == 'alert' ? 'bg-red-100 text-red-800' : 
                                            ($announcement['announcement_type'] == 'update' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'));
                                    ?>">
                                        <i class="ri-<?php 
                                            echo $announcement['announcement_type'] == 'event' ? 'calendar-event-line' : 
                                                ($announcement['announcement_type'] == 'alert' ? 'alert-line' : 'megaphone-line');
                                        ?> mr-1"></i>
                                        <?php echo ucfirst($announcement['announcement_type']); ?>
                                    </span>
                                    <span class="text-sm text-gray-500">
                                        <i class="ri-time-line mr-1"></i>
                                        <?php echo date('F d, Y', strtotime($announcement['created_at'])); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <h2 class="text-xl font-bold text-gray-900 mb-3"><?php echo safeHtml($announcement['title']); ?></h2>
                            <p class="text-gray-700 leading-relaxed mb-4"><?php echo nl2br(safeHtml($announcement['content'])); ?></p>
                            
                            <?php if ($announcement['announcement_type'] == 'event' && $announcement['start_date']): ?>
                                <div class="bg-gray-50 rounded-lg p-4 mt-2">
                                    <div class="flex flex-wrap items-center gap-4 text-sm">
                                        <div class="flex items-center text-gray-600">
                                            <i class="ri-calendar-line mr-2 text-purple-600"></i>
                                            <span><?php echo date('l, F d, Y', strtotime($announcement['start_date'])); ?></span>
                                        </div>
                                        <div class="flex items-center text-gray-600">
                                            <i class="ri-time-line mr-2 text-purple-600"></i>
                                            <span><?php echo date('g:i A', strtotime($announcement['start_date'])); ?></span>
                                        </div>
                                        <?php if ($announcement['end_date']): ?>
                                            <div class="flex items-center text-gray-600">
                                                <i class="ri-calendar-close-line mr-2 text-purple-600"></i>
                                                <span>Until <?php echo date('F d, Y', strtotime($announcement['end_date'])); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Subscribe to Updates -->
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg shadow-lg p-8 text-center">
        <i class="ri-mail-send-line text-4xl text-blue-600 mb-4"></i>
        <h2 class="text-2xl font-bold text-gray-800 mb-2">Stay Updated</h2>
        <p class="text-gray-600 mb-6">Subscribe to receive notifications about new resources and announcements</p>
        <form class="max-w-md mx-auto flex gap-3">
            <input type="email" placeholder="Your email address" class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            <button class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">Subscribe</button>
        </form>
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
                    <li><a href="announcements.php" class="hover:text-white">Announcements</a></li>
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
                    <input type="email" placeholder="Your email" class="flex-1 px-4 py-2 text-gray-900 rounded-l focus:outline-none">
                    <button class="bg-blue-600 px-4 py-2 rounded-r hover:bg-blue-700 transition">Subscribe</button>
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
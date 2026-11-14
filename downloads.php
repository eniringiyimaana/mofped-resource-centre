<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Database connection
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=mofped_resource_centre;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed");
}

function safeHtml($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

$user_id = $_SESSION['user_id'];

// Get user's download history
$stmt = $pdo->prepare("SELECT d.*, r.title, r.description, r.author, r.publication_year, r.download_count as total_downloads, rc.name as category_name 
                       FROM downloads d 
                       JOIN resources r ON d.resource_id = r.id 
                       LEFT JOIN resource_categories rc ON r.category_id = rc.id 
                       WHERE d.user_id = ? 
                       ORDER BY d.downloaded_at DESC");
$stmt->execute([$user_id]);
$downloads = $stmt->fetchAll();

// Get download statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total, COUNT(DISTINCT resource_id) as unique_resources FROM downloads WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

$page_title = 'My Downloads - MoFPED Resource Centre';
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
<body class="bg-gray-100">

<!-- Navigation (same as profile.php) -->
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
                </div>
            </div>
            <div class="flex items-center space-x-4">
                <div class="relative group">
                    <button class="flex items-center space-x-2 text-gray-700 hover:text-blue-600">
                        <i class="ri-user-line text-xl"></i>
                        <span><?php echo safeHtml($_SESSION['username']); ?></span>
                        <i class="ri-arrow-down-s-line"></i>
                    </button>
                    <div class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg hidden group-hover:block">
                        <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profile</a>
                        <a href="bookmarks.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Bookmarks</a>
                        <a href="downloads.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Downloads</a>
                        <hr class="my-1">
                        <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-100">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6">
        <h1 class="text-2xl font-bold">My Downloads</h1>
        <p class="text-gray-600">History of all documents you have downloaded</p>
    </div>
    
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Total Downloads</p>
                    <p class="text-2xl font-bold"><?php echo number_format($stats['total']); ?></p>
                </div>
                <i class="ri-download-line text-3xl text-blue-600"></i>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Unique Resources</p>
                    <p class="text-2xl font-bold"><?php echo number_format($stats['unique_resources']); ?></p>
                </div>
                <i class="ri-file-line text-3xl text-green-600"></i>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Download Limit</p>
                    <p class="text-2xl font-bold">50 / month</p>
                </div>
                <i class="ri-bar-chart-line text-3xl text-purple-600"></i>
            </div>
        </div>
    </div>
    
    <?php if (empty($downloads)): ?>
        <div class="bg-white rounded-lg shadow-md p-12 text-center">
            <i class="ri-download-line text-6xl text-gray-400 mb-4"></i>
            <h3 class="text-xl font-semibold mb-2">No downloads yet</h3>
            <p class="text-gray-600 mb-4">Start exploring and downloading resources from our collection.</p>
            <a href="resources.php" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                Browse Resources
            </a>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Resource</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Downloaded On</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($downloads as $download): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="font-medium text-gray-900"><?php echo safeHtml($download['title']); ?></div>
                                <?php if ($download['author']): ?>
                                    <div class="text-sm text-gray-500">by <?php echo safeHtml($download['author']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded text-xs bg-blue-100 text-blue-800">
                                    <?php echo safeHtml($download['category_name'] ?? 'Uncategorized'); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                <?php echo date('M d, Y g:i A', strtotime($download['downloaded_at'])); ?>
                            </td>
                            <td class="px-6 py-4">
                                <a href="resource-detail.php?id=<?php echo $download['resource_id']; ?>" 
                                   class="text-blue-600 hover:text-blue-800">
                                    View Resource →
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Footer (same as profile.php) -->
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
<?php
session_start();

// Simple security functions
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function safeHtml($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// Safely get session variables with defaults
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$username = isset($_SESSION['username']) ? $_SESSION['username'] : null;
$role_name = isset($_SESSION['role_name']) ? $_SESSION['role_name'] : null;
$full_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : null;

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
    die("Database connection failed: " . $e->getMessage());
}

// Get resource ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: resources.php');
    exit();
}

// Get resource details
$stmt = $pdo->prepare("SELECT r.*, rc.name as category_name, rc.id as category_id, rt.name as type_name 
                       FROM resources r 
                       LEFT JOIN resource_categories rc ON r.category_id = rc.id 
                       LEFT JOIN resource_types rt ON r.resource_type_id = rt.id 
                       WHERE r.id = ? AND r.is_active = 1");
$stmt->execute([$id]);
$resource = $stmt->fetch();

if (!$resource) {
    header('Location: resources.php');
    exit();
}

// Update view count
$stmt = $pdo->prepare("UPDATE resources SET view_count = view_count + 1 WHERE id = ?");
$stmt->execute([$id]);

// Get related resources (same category)
$stmt = $pdo->prepare("SELECT id, title, download_count, publication_year 
                       FROM resources 
                       WHERE category_id = ? AND id != ? AND is_active = 1 
                       LIMIT 4");
$stmt->execute([$resource['category_id'], $id]);
$related_resources = $stmt->fetchAll();

// Check if user has bookmarked this resource
$is_bookmarked = false;
if ($user_id) {
    $stmt = $pdo->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND resource_id = ?");
    $stmt->execute([$user_id, $id]);
    $is_bookmarked = $stmt->fetch() ? true : false;
}

$current_page = 'resources';
$page_title = safeHtml($resource['title']) . ' - MoFPED Resource Centre';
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
                    <a href="resources.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium <?php echo $current_page == 'resources' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-700 hover:text-blue-600'; ?>">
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

<!-- Main Content -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Breadcrumb -->
    <div class="mb-6">
        <div class="flex items-center text-sm text-gray-500">
            <a href="index.php" class="hover:text-blue-600">Home</a>
            <i class="ri-arrow-right-s-line mx-2"></i>
            <a href="resources.php" class="hover:text-blue-600">Resources</a>
            <i class="ri-arrow-right-s-line mx-2"></i>
            <span class="text-gray-700"><?php echo safeHtml($resource['title']); ?></span>
        </div>
    </div>
    
    <div class="grid lg:grid-cols-3 gap-8">
        <!-- Main Content -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                <div class="p-6">
                    <!-- Category Badge -->
                    <div class="mb-4">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                            <i class="ri-folder-line mr-1"></i> <?php echo safeHtml($resource['category_name'] ?? 'Uncategorized'); ?>
                        </span>
                        <?php if ($resource['type_name']): ?>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800 ml-2">
                                <i class="ri-file-line mr-1"></i> <?php echo safeHtml($resource['type_name']); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Title -->
                    <h1 class="text-3xl font-bold text-gray-900 mb-4"><?php echo safeHtml($resource['title']); ?></h1>
                    
                    <!-- Metadata -->
                    <div class="flex flex-wrap gap-4 mb-6 pb-6 border-b">
                        <?php if ($resource['author']): ?>
                            <div class="flex items-center text-gray-600">
                                <i class="ri-user-line mr-2"></i>
                                <span>Author: <?php echo safeHtml($resource['author']); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($resource['publication_year']): ?>
                            <div class="flex items-center text-gray-600">
                                <i class="ri-calendar-line mr-2"></i>
                                <span>Year: <?php echo $resource['publication_year']; ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="flex items-center text-gray-600">
                            <i class="ri-download-line mr-2"></i>
                            <span>Downloads: <?php echo number_format($resource['download_count']); ?></span>
                        </div>
                        <div class="flex items-center text-gray-600">
                            <i class="ri-eye-line mr-2"></i>
                            <span>Views: <?php echo number_format($resource['view_count']); ?></span>
                        </div>
                    </div>
                    
                    <!-- Description -->
                    <div class="mb-6">
                        <h2 class="text-xl font-semibold mb-3">Description</h2>
                        <div class="text-gray-700 leading-relaxed">
                            <?php echo nl2br(safeHtml($resource['description'] ?: 'No description available.')); ?>
                        </div>
                    </div>
                    
                    <!-- Additional Info -->
                    <?php if ($resource['isbn'] || $resource['publisher']): ?>
                        <div class="mb-6">
                            <h2 class="text-xl font-semibold mb-3">Additional Information</h2>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <?php if ($resource['publisher']): ?>
                                    <p class="mb-2"><strong>Publisher:</strong> <?php echo safeHtml($resource['publisher']); ?></p>
                                <?php endif; ?>
                                <?php if ($resource['isbn']): ?>
                                    <p><strong>ISBN:</strong> <?php echo safeHtml($resource['isbn']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="lg:col-span-1">
            <!-- Action Buttons -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h3 class="text-lg font-semibold mb-4">Actions</h3>
                <div class="space-y-3">
                    <?php if ($resource['file_path']): ?>
                        <a href="download.php?id=<?php echo $resource['id']; ?>" 
                           class="block w-full text-center bg-green-600 text-white py-3 rounded-lg hover:bg-green-700 transition">
                            <i class="ri-download-line mr-2"></i> Download Document
                        </a>
                    <?php else: ?>
                        <button disabled class="block w-full text-center bg-gray-400 text-white py-3 rounded-lg cursor-not-allowed">
                            <i class="ri-file-line mr-2"></i> File Not Available
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($user_id): ?>
                        <button onclick="toggleBookmark(<?php echo $resource['id']; ?>)" 
                                class="block w-full text-center border-2 border-yellow-500 text-yellow-600 py-3 rounded-lg hover:bg-yellow-50 transition">
                            <i class="ri-bookmark-<?php echo $is_bookmarked ? 'fill' : 'line'; ?> mr-2"></i>
                            <?php echo $is_bookmarked ? 'Bookmarked' : 'Bookmark Resource'; ?>
                        </button>
                        <a href="request-document.php?title=<?php echo urlencode($resource['title']); ?>" 
                           class="block w-full text-center border-2 border-blue-600 text-blue-600 py-3 rounded-lg hover:bg-blue-50 transition">
                            <i class="ri-file-request-line mr-2"></i> Request Similar Document
                        </a>
                    <?php else: ?>
                        <a href="login.php" 
                           class="block w-full text-center border-2 border-yellow-500 text-yellow-600 py-3 rounded-lg hover:bg-yellow-50 transition">
                            <i class="ri-bookmark-line mr-2"></i> Login to Bookmark
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Share This Resource -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h3 class="text-lg font-semibold mb-4">Share This Resource</h3>
                <div class="flex flex-wrap gap-2">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                       target="_blank" class="flex-1 text-center bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition min-w-[40px]">
                        <i class="ri-facebook-fill"></i>
                    </a>
                    <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($resource['title']); ?>" 
                       target="_blank" class="flex-1 text-center bg-blue-400 text-white py-2 rounded-lg hover:bg-blue-500 transition min-w-[40px]">
                        <i class="ri-twitter-x-line"></i>
                    </a>
                    <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                       target="_blank" class="flex-1 text-center bg-blue-700 text-white py-2 rounded-lg hover:bg-blue-800 transition min-w-[40px]">
                        <i class="ri-linkedin-fill"></i>
                    </a>
                    <a href="mailto:?subject=<?php echo urlencode($resource['title']); ?>&body=Check out this resource: <?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                       class="flex-1 text-center bg-gray-600 text-white py-2 rounded-lg hover:bg-gray-700 transition min-w-[40px]">
                        <i class="ri-mail-line"></i>
                    </a>
                </div>
            </div>
            
            <!-- Citation -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h3 class="text-lg font-semibold mb-4">Citation</h3>
                <div class="bg-gray-50 rounded p-3 text-sm">
                    <p class="font-mono text-xs break-words">
                        <?php echo safeHtml($resource['author'] ?: 'Ministry of Finance'); ?>. 
                        (<?php echo $resource['publication_year'] ?: date('Y'); ?>). 
                        <em><?php echo safeHtml($resource['title']); ?></em>. 
                        MoFPED Resource Centre. Retrieved from <?php echo 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Related Resources -->
    <?php if (!empty($related_resources)): ?>
        <div class="mt-12">
            <h2 class="text-2xl font-bold mb-6">Related Resources</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach ($related_resources as $related): ?>
                    <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition">
                        <div class="p-4">
                            <h3 class="font-semibold mb-2 line-clamp-2"><?php echo safeHtml($related['title']); ?></h3>
                            <div class="flex items-center justify-between text-sm text-gray-500">
                                <span><i class="ri-calendar-line"></i> <?php echo $related['publication_year']; ?></span>
                                <span><i class="ri-download-line"></i> <?php echo number_format($related['download_count']); ?></span>
                            </div>
                            <a href="resource-detail.php?id=<?php echo $related['id']; ?>" 
                               class="block mt-3 text-blue-600 hover:text-blue-800 text-sm">
                                View Details →
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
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

<script>
function toggleBookmark(resourceId) {
    <?php if (!$user_id): ?>
        window.location.href = 'login.php';
        return;
    <?php endif; ?>
    
    fetch('ajax/toggle-bookmark.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'resource_id=' + resourceId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Error toggling bookmark');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred');
    });
}
</script>

</body>
</html>
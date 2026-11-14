<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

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

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: tutorials.php');
    exit();
}

// Get tutorial details
$stmt = $pdo->prepare("SELECT * FROM tutorials WHERE id = ? AND is_active = 1");
$stmt->execute([$id]);
$tutorial = $stmt->fetch();

if (!$tutorial) {
    header('Location: tutorials.php');
    exit();
}

// Set current page for navigation highlighting
$current_page = 'tutorials';

// Safely get session variables with defaults
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$username = isset($_SESSION['username']) ? $_SESSION['username'] : null;
$role_name = isset($_SESSION['role_name']) ? $_SESSION['role_name'] : null;
$full_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : null;

// Safe htmlspecialchars function that handles null
function safeHtml($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

$page_title = safeHtml($tutorial['title']) . ' - MoFPED Resource Centre';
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

<!-- Main Content -->
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Breadcrumb -->
    <div class="mb-6">
        <div class="flex items-center text-sm text-gray-500">
            <a href="index.php" class="hover:text-blue-600">Home</a>
            <i class="ri-arrow-right-s-line mx-2"></i>
            <a href="tutorials.php" class="hover:text-blue-600">Tutorials</a>
            <i class="ri-arrow-right-s-line mx-2"></i>
            <span class="text-gray-700"><?php echo safeHtml($tutorial['title']); ?></span>
        </div>
    </div>
    
    <!-- Tutorial Content -->
    <div class="bg-white rounded-lg shadow-lg overflow-hidden">
        <div class="p-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-4"><?php echo safeHtml($tutorial['title']); ?></h1>
            
            <div class="flex items-center space-x-4 mb-6 pb-6 border-b">
                <span class="px-3 py-1 rounded-full text-sm <?php 
                    $type = $tutorial['tutorial_type'] ?? 'text';
                    echo $type == 'video' ? 'bg-red-100 text-red-800' : 
                        ($type == 'pdf' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'); 
                ?>">
                    <i class="ri-<?php echo $type == 'video' ? 'video-line' : ($type == 'pdf' ? 'file-pdf-line' : 'file-text-line'); ?> mr-1"></i>
                    <?php echo ucfirst($type); ?> Tutorial
                </span>
                <?php if (!empty($tutorial['duration'])): ?>
                    <span class="text-gray-500 text-sm">
                        <i class="ri-time-line mr-1"></i> Duration: <?php echo safeHtml($tutorial['duration']); ?>
                    </span>
                <?php endif; ?>
            </div>
            
            <?php if ($tutorial['tutorial_type'] == 'video' && !empty($tutorial['video_url'])): ?>
                <!-- Video Embed -->
                <div class="mb-8">
                    <div class="aspect-w-16 aspect-h-9 bg-black rounded-lg overflow-hidden">
                        <iframe src="<?php 
                            $url = $tutorial['video_url'];
                            if (strpos($url, 'youtube.com/watch?v=') !== false) {
                                echo str_replace('watch?v=', 'embed/', $url);
                            } elseif (strpos($url, 'youtu.be/') !== false) {
                                $video_id = substr($url, strpos($url, 'youtu.be/') + 9);
                                echo 'https://www.youtube.com/embed/' . $video_id;
                            } else {
                                echo $url;
                            }
                        ?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen class="w-full h-96"></iframe>
                    </div>
                </div>
            <?php elseif ($tutorial['tutorial_type'] == 'pdf' && !empty($tutorial['file_path'])): ?>
                <!-- PDF Viewer -->
                <div class="mb-8">
                    <div class="bg-gray-100 rounded-lg p-8 text-center">
                        <i class="ri-file-pdf-line text-6xl text-red-500 mb-4"></i>
                        <p class="text-gray-600 mb-4">PDF Document Available for Download</p>
                        <div class="flex justify-center space-x-4">
                            <a href="assets/uploads/tutorials/<?php echo safeHtml($tutorial['file_path']); ?>" target="_blank" class="inline-flex items-center bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700">
                                <i class="ri-file-pdf-line mr-2"></i> Open PDF
                            </a>
                            <a href="assets/uploads/tutorials/<?php echo safeHtml($tutorial['file_path']); ?>" download class="inline-flex items-center bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700">
                                <i class="ri-download-line mr-2"></i> Download PDF
                            </a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Text Content -->
                <div class="prose max-w-none">
                    <div class="text-gray-700 leading-relaxed">
                        <?php 
                        $content = $tutorial['content'] ?? 'No content available for this tutorial yet.';
                        echo nl2br(htmlspecialchars($content, ENT_QUOTES, 'UTF-8')); 
                        ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($tutorial['description'])): ?>
                <div class="mt-8 pt-6 border-t">
                    <h3 class="text-lg font-semibold mb-2">About this tutorial</h3>
                    <p class="text-gray-600"><?php echo safeHtml($tutorial['description']); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Navigation Buttons -->
    <div class="flex justify-between mt-8">
        <a href="tutorials.php" class="inline-flex items-center text-blue-600 hover:text-blue-800">
            <i class="ri-arrow-left-line mr-2"></i> Back to Tutorials
        </a>
        <?php
        // Get next tutorial
        $stmt = $pdo->prepare("SELECT id, title FROM tutorials WHERE display_order > ? AND is_active = 1 ORDER BY display_order LIMIT 1");
        $stmt->execute([$tutorial['display_order'] ?? 0]);
        $next = $stmt->fetch();
        
        if ($next):
        ?>
            <a href="tutorial-detail.php?id=<?php echo $next['id']; ?>" class="inline-flex items-center text-blue-600 hover:text-blue-800">
                Next Tutorial: <?php echo safeHtml($next['title']); ?> <i class="ri-arrow-right-line ml-2"></i>
            </a>
        <?php endif; ?>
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

</body>
</html>
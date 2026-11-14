<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session if needed
if (session_status() === PHP_SESSION_NONE) {
    session_start();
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
    die("Database connection failed: " . $e->getMessage());
}

// Helper functions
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

// Get all categories
function getAllCategories() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT id, name FROM resource_categories WHERE is_active = 1 ORDER BY name");
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// Get available years
function getAvailableYears() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT DISTINCT publication_year FROM resources WHERE publication_year IS NOT NULL AND publication_year > 0 ORDER BY publication_year DESC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        return [];
    }
}

// Get resource types
function getResourceTypes() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT id, name FROM resource_types ORDER BY name");
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// Advanced search function
function advancedSearch($query, $category = null, $year = null, $type = null, $sort = 'relevance', $offset = 0, $limit = 12) {
    global $pdo;
    
    $params = [];
    $sql = "SELECT r.*, rc.name as category_name, rt.name as type_name 
            FROM resources r 
            LEFT JOIN resource_categories rc ON r.category_id = rc.id 
            LEFT JOIN resource_types rt ON r.resource_type_id = rt.id 
            WHERE r.is_active = 1";
    
    if (!empty($query)) {
        $sql .= " AND (r.title LIKE :query OR r.description LIKE :query OR r.author LIKE :query)";
        $params[':query'] = "%$query%";
    }
    
    if ($category && $category > 0) {
        $sql .= " AND r.category_id = :category";
        $params[':category'] = $category;
    }
    
    if ($year && $year > 0) {
        $sql .= " AND r.publication_year = :year";
        $params[':year'] = $year;
    }
    
    if ($type && $type > 0) {
        $sql .= " AND r.resource_type_id = :type";
        $params[':type'] = $type;
    }
    
    switch ($sort) {
        case 'newest':
            $sql .= " ORDER BY r.publication_year DESC, r.created_at DESC";
            break;
        case 'oldest':
            $sql .= " ORDER BY r.publication_year ASC";
            break;
        case 'downloads':
            $sql .= " ORDER BY r.download_count DESC";
            break;
        case 'views':
            $sql .= " ORDER BY r.view_count DESC";
            break;
        default:
            $sql .= " ORDER BY r.created_at DESC";
    }
    
    $sql .= " LIMIT :limit OFFSET :offset";
    $params[':limit'] = $limit;
    $params[':offset'] = $offset;
    
    try {
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            if ($key == ':limit' || $key == ':offset') {
                $stmt->bindValue($key, (int)$val, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $val);
            }
        }
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Search error: " . $e->getMessage());
        return [];
    }
}

// Get search count
function getSearchCount($query, $category = null, $year = null, $type = null) {
    global $pdo;
    
    $params = [];
    $sql = "SELECT COUNT(*) FROM resources r WHERE r.is_active = 1";
    
    if (!empty($query)) {
        $sql .= " AND (r.title LIKE :query OR r.description LIKE :query OR r.author LIKE :query)";
        $params[':query'] = "%$query%";
    }
    
    if ($category && $category > 0) {
        $sql .= " AND r.category_id = :category";
        $params[':category'] = $category;
    }
    
    if ($year && $year > 0) {
        $sql .= " AND r.publication_year = :year";
        $params[':year'] = $year;
    }
    
    if ($type && $type > 0) {
        $sql .= " AND r.resource_type_id = :type";
        $params[':type'] = $type;
    }
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

$page_title = 'Search Results - MoFPED Resource Centre';
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : null;
$year = isset($_GET['year']) ? (int)$_GET['year'] : null;
$type = isset($_GET['type']) ? (int)$_GET['type'] : null;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'relevance';

$per_page = 12;
$offset = ($page - 1) * $per_page;

// Build search query
$search_results = advancedSearch($search_query, $category, $year, $type, $sort, $offset, $per_page);
$total_results = getSearchCount($search_query, $category, $year, $type);
$total_pages = $total_results > 0 ? ceil($total_results / $per_page) : 1;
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
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="relative group">
                        <button class="flex items-center space-x-2 text-gray-700 hover:text-blue-600">
                            <i class="ri-user-line text-xl"></i>
                            <span><?php echo safeHtml($_SESSION['username']); ?></span>
                            <i class="ri-arrow-down-s-line"></i>
                        </button>
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg hidden group-hover:block">
                            <?php if ($_SESSION['role_name'] == 'administrator' || $_SESSION['role_name'] == 'librarian'): ?>
                                <a href="admin/dashboard.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Admin Panel</a>
                            <?php else: ?>
                                <a href="user/dashboard.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">My Dashboard</a>
                            <?php endif; ?>
                            <a href="bookmarks.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Bookmarks</a>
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

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Filters Sidebar -->
        <aside class="lg:w-1/4">
            <div class="bg-white rounded-lg shadow-md p-6 sticky top-24">
                <h3 class="text-lg font-semibold mb-4">Filters</h3>
                
                <form action="search.php" method="GET" id="search-form">
                    <input type="hidden" name="q" value="<?php echo safeHtml($search_query); ?>">
                    
                    <!-- Categories -->
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Categories</label>
                        <select name="category" class="w-full border rounded-lg px-3 py-2">
                            <option value="">All Categories</option>
                            <?php
                            $categories = getAllCategories();
                            foreach ($categories as $cat):
                            ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo safeHtml($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Year -->
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Publication Year</label>
                        <select name="year" class="w-full border rounded-lg px-3 py-2">
                            <option value="">All Years</option>
                            <?php
                            $years = getAvailableYears();
                            foreach ($years as $yr):
                            ?>
                                <option value="<?php echo $yr; ?>" <?php echo $year == $yr ? 'selected' : ''; ?>>
                                    <?php echo $yr; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Resource Type -->
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Resource Type</label>
                        <select name="type" class="w-full border rounded-lg px-3 py-2">
                            <option value="">All Types</option>
                            <?php
                            $types = getResourceTypes();
                            foreach ($types as $t):
                            ?>
                                <option value="<?php echo $t['id']; ?>" <?php echo $type == $t['id'] ? 'selected' : ''; ?>>
                                    <?php echo safeHtml($t['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Sort -->
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Sort By</label>
                        <select name="sort" class="w-full border rounded-lg px-3 py-2">
                            <option value="relevance" <?php echo $sort == 'relevance' ? 'selected' : ''; ?>>Relevance</option>
                            <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="oldest" <?php echo $sort == 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                            <option value="downloads" <?php echo $sort == 'downloads' ? 'selected' : ''; ?>>Most Downloaded</option>
                            <option value="views" <?php echo $sort == 'views' ? 'selected' : ''; ?>>Most Viewed</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition">
                        Apply Filters
                    </button>
                    
                    <?php if ($search_query || $category || $year || $type): ?>
                        <a href="search.php" class="block text-center mt-3 text-sm text-gray-500 hover:text-gray-700">
                            Clear all filters
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </aside>
        
        <!-- Search Results -->
        <div class="lg:w-3/4">
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h2 class="text-2xl font-bold mb-2">Search Results</h2>
                <?php if ($search_query): ?>
                    <p class="text-gray-600">Found <?php echo number_format($total_results); ?> results for "<strong><?php echo safeHtml($search_query); ?></strong>"</p>
                <?php else: ?>
                    <p class="text-gray-600">Showing all <?php echo number_format($total_results); ?> resources</p>
                <?php endif; ?>
            </div>
            
            <?php if (empty($search_results)): ?>
                <div class="bg-white rounded-lg shadow-md p-12 text-center">
                    <i class="ri-file-search-line text-6xl text-gray-400 mb-4"></i>
                    <h3 class="text-xl font-semibold mb-2">No results found</h3>
                    <p class="text-gray-600">Try adjusting your search terms or filters</p>
                    <div class="mt-4">
                        <a href="resources.php" class="text-blue-600 hover:text-blue-800">Browse all resources →</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($search_results as $result): ?>
                        <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition">
                            <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                                <div class="flex-1">
                                    <div class="flex flex-wrap items-center gap-2 mb-2">
                                        <span class="text-xs font-semibold text-blue-600 bg-blue-100 px-2 py-1 rounded">
                                            <?php echo safeHtml($result['category_name'] ?? 'Uncategorized'); ?>
                                        </span>
                                        <?php if ($result['publication_year']): ?>
                                            <span class="text-xs text-gray-500">
                                                <i class="ri-calendar-line"></i> <?php echo $result['publication_year']; ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($result['type_name']): ?>
                                            <span class="text-xs text-gray-500">
                                                <i class="ri-file-line"></i> <?php echo $result['type_name']; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <h3 class="text-xl font-semibold mb-2">
                                        <a href="resource-detail.php?id=<?php echo $result['id']; ?>" class="hover:text-blue-600">
                                            <?php echo safeHtml($result['title']); ?>
                                        </a>
                                    </h3>
                                    <?php if ($result['author']): ?>
                                        <p class="text-gray-600 text-sm mb-2">
                                            <i class="ri-user-line"></i> <?php echo safeHtml($result['author']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <p class="text-gray-500 text-sm mb-4">
                                        <?php 
                                        $desc = $result['description'] ?? '';
                                        echo safeHtml(substr($desc, 0, 200)); 
                                        if (strlen($desc) > 200) echo '...';
                                        ?>
                                    </p>
                                    <div class="flex flex-wrap items-center gap-4 text-sm text-gray-500">
                                        <span>
                                            <i class="ri-download-line"></i> <?php echo number_format($result['download_count'] ?? 0); ?> downloads
                                        </span>
                                        <span>
                                            <i class="ri-eye-line"></i> <?php echo number_format($result['view_count'] ?? 0); ?> views
                                        </span>
                                        <?php if (isset($_SESSION['user_id'])): ?>
                                            <button onclick="toggleBookmark(<?php echo $result['id']; ?>)" 
                                                    class="text-gray-500 hover:text-yellow-500 transition">
                                                <i class="ri-bookmark-line"></i> Bookmark
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="flex-shrink-0">
                                    <a href="download.php?id=<?php echo $result['id']; ?>" 
                                       class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition w-full md:w-auto justify-center">
                                        <i class="ri-download-line mr-2"></i> Download
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="flex justify-center mt-8">
                        <nav class="flex items-center space-x-2 flex-wrap gap-2">
                            <?php if ($page > 1): ?>
                                <a href="?q=<?php echo urlencode($search_query); ?>&page=<?php echo $page - 1; ?>&category=<?php echo $category; ?>&year=<?php echo $year; ?>&type=<?php echo $type; ?>&sort=<?php echo $sort; ?>" 
                                   class="px-3 py-2 bg-white border rounded-lg hover:bg-gray-50">
                                    ← Previous
                                </a>
                            <?php endif; ?>
                            
                            <?php 
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            for ($i = $start_page; $i <= $end_page; $i++): 
                            ?>
                                <?php if ($i == $page): ?>
                                    <span class="px-3 py-2 bg-blue-600 text-white rounded-lg"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?q=<?php echo urlencode($search_query); ?>&page=<?php echo $i; ?>&category=<?php echo $category; ?>&year=<?php echo $year; ?>&type=<?php echo $type; ?>&sort=<?php echo $sort; ?>" 
                                       class="px-3 py-2 bg-white border rounded-lg hover:bg-gray-50">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="?q=<?php echo urlencode($search_query); ?>&page=<?php echo $page + 1; ?>&category=<?php echo $category; ?>&year=<?php echo $year; ?>&type=<?php echo $type; ?>&sort=<?php echo $sort; ?>" 
                                   class="px-3 py-2 bg-white border rounded-lg hover:bg-gray-50">
                                    Next →
                                </a>
                            <?php endif; ?>
                        </nav>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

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
function toggleBookmark(resourceId) {
    <?php if (!isset($_SESSION['user_id'])): ?>
        if (confirm('Please login to bookmark resources. Go to login page?')) {
            window.location.href = 'login.php';
        }
        return;
    <?php endif; ?>
    
    fetch('api/bookmark.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ resource_id: resourceId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
        } else {
            showToast(data.message || 'Error occurred', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('An error occurred', 'error');
    });
}

function showToast(message, type) {
    // Simple alert for now - you can enhance this with a fancy toast notification
    alert(message);
}
</script>

</body>
</html>
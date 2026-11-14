<?php
session_start();

// Check authentication
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_name'], ['administrator', 'librarian'])) {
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
    die("Database connection failed: " . $e->getMessage());
}

function safeHtml($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// FIXED: Format number with null safety
function formatNumber($num) {
    if ($num === null || $num === '') {
        return '0';
    }
    return number_format((float)$num);
}

// FIXED: Safe integer conversion
function safeInt($value) {
    return $value === null ? 0 : (int)$value;
}

// FIXED: Safe float conversion
function safeFloat($value) {
    return $value === null ? 0 : (float)$value;
}

$active_report = isset($_GET['report']) ? $_GET['report'] : 'overview';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d', strtotime('-30 days'));
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');

// Get report data based on selection
$report_data = [];
$chart_labels = [];
$chart_data = [];

// Overview Statistics
if ($active_report == 'overview') {
    // User statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total, 
                                SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_users 
                         FROM users");
    $result = $stmt->fetch();
    $report_data['users'] = [
        'total' => safeInt($result['total']),
        'new_users' => safeInt($result['new_users'])
    ];
    
    // Resource statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total, 
                                COALESCE(SUM(download_count), 0) as total_downloads,
                                COALESCE(SUM(view_count), 0) as total_views,
                                SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_resources
                         FROM resources");
    $result = $stmt->fetch();
    $report_data['resources'] = [
        'total' => safeInt($result['total']),
        'total_downloads' => safeInt($result['total_downloads']),
        'total_views' => safeInt($result['total_views']),
        'new_resources' => safeInt($result['new_resources'])
    ];
    
    // Download statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total_downloads,
                                COUNT(DISTINCT user_id) as unique_users,
                                SUM(CASE WHEN downloaded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as monthly_downloads
                         FROM downloads");
    $result = $stmt->fetch();
    $report_data['downloads'] = [
        'total_downloads' => safeInt($result['total_downloads']),
        'unique_users' => safeInt($result['unique_users']),
        'monthly_downloads' => safeInt($result['monthly_downloads'])
    ];
    
    // Request statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total,
                                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
                         FROM document_requests");
    $result = $stmt->fetch();
    $report_data['requests'] = [
        'total' => safeInt($result['total']),
        'pending' => safeInt($result['pending']),
        'approved' => safeInt($result['approved']),
        'rejected' => safeInt($result['rejected'])
    ];
    
    // Feedback statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total,
                                AVG(rating) as avg_rating,
                                SUM(CASE WHEN feedback_type = 'suggestion' THEN 1 ELSE 0 END) as suggestions,
                                SUM(CASE WHEN feedback_type = 'complaint' THEN 1 ELSE 0 END) as complaints
                         FROM feedback WHERE rating > 0");
    $feedback = $stmt->fetch();
    $report_data['feedback'] = [
        'total' => safeInt($feedback['total'] ?? 0),
        'avg_rating' => safeFloat($feedback['avg_rating'] ?? 0),
        'suggestions' => safeInt($feedback['suggestions'] ?? 0),
        'complaints' => safeInt($feedback['complaints'] ?? 0)
    ];
    
    // Monthly downloads chart
    $stmt = $pdo->query("SELECT DATE_FORMAT(downloaded_at, '%M') as month, 
                                COUNT(*) as count 
                         FROM downloads 
                         WHERE downloaded_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                         GROUP BY DATE_FORMAT(downloaded_at, '%Y-%m')
                         ORDER BY downloaded_at ASC");
    $monthly = $stmt->fetchAll();
    $chart_labels = array_column($monthly, 'month');
    $chart_data = array_column($monthly, 'count');
}

// Popular Resources Report
elseif ($active_report == 'popular_resources') {
    $stmt = $pdo->prepare("SELECT r.title, COALESCE(r.download_count, 0) as download_count, 
                                  COALESCE(r.view_count, 0) as view_count, 
                                  rc.name as category_name,
                                  r.publication_year, r.author
                           FROM resources r
                           LEFT JOIN resource_categories rc ON r.category_id = rc.id
                           WHERE r.is_active = 1
                           ORDER BY r.download_count DESC
                           LIMIT 20");
    $stmt->execute();
    $report_data = $stmt->fetchAll();
}

// User Activity Report
elseif ($active_report == 'user_activity') {
    $stmt = $pdo->prepare("SELECT u.id, u.username, u.email, u.full_name, u.created_at as registered,
                                  COALESCE(COUNT(DISTINCT d.id), 0) as downloads,
                                  COALESCE(COUNT(DISTINCT b.id), 0) as bookmarks,
                                  COALESCE(COUNT(DISTINCT r.id), 0) as requests,
                                  u.last_login
                           FROM users u
                           LEFT JOIN downloads d ON u.id = d.user_id
                           LEFT JOIN bookmarks b ON u.id = b.user_id
                           LEFT JOIN document_requests r ON u.id = r.user_id
                           GROUP BY u.id
                           ORDER BY downloads DESC
                           LIMIT 50");
    $stmt->execute();
    $report_data = $stmt->fetchAll();
}

// Category Distribution Report
elseif ($active_report == 'categories') {
    $stmt = $pdo->query("SELECT rc.name, COUNT(r.id) as resource_count,
                                COALESCE(SUM(r.download_count), 0) as total_downloads,
                                COALESCE(SUM(r.view_count), 0) as total_views
                         FROM resource_categories rc
                         LEFT JOIN resources r ON rc.id = r.category_id
                         GROUP BY rc.id
                         ORDER BY resource_count DESC");
    $report_data = $stmt->fetchAll();
    $chart_labels = array_column($report_data, 'name');
    $chart_data = array_column($report_data, 'resource_count');
}

// Feedback Analysis Report
elseif ($active_report == 'feedback') {
    $stmt = $pdo->prepare("SELECT f.*, u.username, u.full_name
                           FROM feedback f
                           LEFT JOIN users u ON f.user_id = u.id
                           ORDER BY f.created_at DESC
                           LIMIT 50");
    $stmt->execute();
    $report_data = $stmt->fetchAll();
    
    // Rating distribution
    $stmt = $pdo->query("SELECT rating, COUNT(*) as count 
                         FROM feedback 
                         WHERE rating > 0 
                         GROUP BY rating 
                         ORDER BY rating");
    $ratings = $stmt->fetchAll();
    $chart_labels = array_map(function($r) { return $r['rating'] . ' Star'; }, $ratings);
    $chart_data = array_column($ratings, 'count');
}

// Document Requests Report
elseif ($active_report == 'document_requests') {
    $stmt = $pdo->prepare("SELECT r.*, u.username, u.email, u.full_name
                           FROM document_requests r
                           LEFT JOIN users u ON r.user_id = u.id
                           ORDER BY r.created_at DESC
                           LIMIT 50");
    $stmt->execute();
    $report_data = $stmt->fetchAll();
}

$page_title = 'Reports - Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <div class="p-8">
                <h1 class="text-2xl font-bold mb-6">Reports & Analytics</h1>
                
                <!-- Report Navigation -->
                <div class="bg-white rounded-lg shadow mb-6">
                    <div class="border-b border-gray-200">
                        <nav class="flex flex-wrap -mb-px">
                            <a href="?report=overview" class="inline-block py-4 px-6 text-sm font-medium <?php echo $active_report == 'overview' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                <i class="ri-dashboard-line mr-2"></i> Overview
                            </a>
                            <a href="?report=popular_resources" class="inline-block py-4 px-6 text-sm font-medium <?php echo $active_report == 'popular_resources' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                <i class="ri-fire-line mr-2"></i> Popular Resources
                            </a>
                            <a href="?report=user_activity" class="inline-block py-4 px-6 text-sm font-medium <?php echo $active_report == 'user_activity' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                <i class="ri-user-line mr-2"></i> User Activity
                            </a>
                            <a href="?report=categories" class="inline-block py-4 px-6 text-sm font-medium <?php echo $active_report == 'categories' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                <i class="ri-folder-line mr-2"></i> Categories
                            </a>
                            <a href="?report=feedback" class="inline-block py-4 px-6 text-sm font-medium <?php echo $active_report == 'feedback' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                <i class="ri-feedback-line mr-2"></i> Feedback Analysis
                            </a>
                            <a href="?report=document_requests" class="inline-block py-4 px-6 text-sm font-medium <?php echo $active_report == 'document_requests' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                <i class="ri-file-request-line mr-2"></i> Document Requests
                            </a>
                        </nav>
                    </div>
                </div>
                
                <!-- Export Button -->
                <div class="flex justify-end mb-4 space-x-3">
                    <button onclick="exportToCSV()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
                        <i class="ri-file-excel-line mr-2"></i> Export to CSV
                    </button>
                    <button onclick="window.print()" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">
                        <i class="ri-printer-line mr-2"></i> Print Report
                    </button>
                </div>
                
                <!-- Report Content -->
                <div id="reportContent">
                    
                    <!-- Overview Report -->
                    <?php if ($active_report == 'overview'): ?>
                        <!-- Summary Cards -->
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                            <div class="bg-white rounded-lg shadow p-6">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-gray-500 text-sm">Total Users</p>
                                        <p class="text-2xl font-bold"><?php echo formatNumber($report_data['users']['total']); ?></p>
                                        <p class="text-green-600 text-xs">+<?php echo formatNumber($report_data['users']['new_users']); ?> new (30d)</p>
                                    </div>
                                    <i class="ri-user-line text-3xl text-blue-600"></i>
                                </div>
                            </div>
                            <div class="bg-white rounded-lg shadow p-6">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-gray-500 text-sm">Total Resources</p>
                                        <p class="text-2xl font-bold"><?php echo formatNumber($report_data['resources']['total']); ?></p>
                                        <p class="text-green-600 text-xs">+<?php echo formatNumber($report_data['resources']['new_resources']); ?> new (30d)</p>
                                    </div>
                                    <i class="ri-file-line text-3xl text-green-600"></i>
                                </div>
                            </div>
                            <div class="bg-white rounded-lg shadow p-6">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-gray-500 text-sm">Total Downloads</p>
                                        <p class="text-2xl font-bold"><?php echo formatNumber($report_data['downloads']['total_downloads']); ?></p>
                                        <p class="text-green-600 text-xs"><?php echo formatNumber($report_data['downloads']['monthly_downloads']); ?> this month</p>
                                    </div>
                                    <i class="ri-download-line text-3xl text-purple-600"></i>
                                </div>
                            </div>
                            <div class="bg-white rounded-lg shadow p-6">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-gray-500 text-sm">Avg Rating</p>
                                        <p class="text-2xl font-bold"><?php echo $report_data['feedback']['avg_rating'] > 0 ? round($report_data['feedback']['avg_rating'], 1) : 'N/A'; ?></p>
                                        <div class="flex text-yellow-500 text-sm">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="ri-star-<?php echo $i <= ($report_data['feedback']['avg_rating'] ?? 0) ? 'fill' : 'line'; ?> text-sm"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <i class="ri-star-line text-3xl text-yellow-600"></i>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Charts -->
                        <div class="grid lg:grid-cols-2 gap-6 mb-8">
                            <div class="bg-white rounded-lg shadow p-6">
                                <h3 class="text-lg font-semibold mb-4">Monthly Downloads Trend</h3>
                                <canvas id="trendChart" height="250"></canvas>
                            </div>
                            <div class="bg-white rounded-lg shadow p-6">
                                <h3 class="text-lg font-semibold mb-4">Document Request Status</h3>
                                <canvas id="requestChart" height="250"></canvas>
                            </div>
                        </div>
                        
                        <!-- More Statistics -->
                        <div class="grid lg:grid-cols-2 gap-6">
                            <div class="bg-white rounded-lg shadow p-6">
                                <h3 class="text-lg font-semibold mb-4">Feedback Breakdown</h3>
                                <div class="space-y-4">
                                    <div>
                                        <div class="flex justify-between mb-1">
                                            <span class="text-sm">Suggestions</span>
                                            <span class="text-sm font-medium"><?php echo formatNumber($report_data['feedback']['suggestions']); ?></span>
                                        </div>
                                        <div class="w-full bg-gray-200 rounded-full h-2">
                                            <?php $total_feedback = $report_data['feedback']['suggestions'] + $report_data['feedback']['complaints']; ?>
                                            <div class="bg-yellow-500 h-2 rounded-full" style="width: <?php echo $total_feedback > 0 ? min(100, ($report_data['feedback']['suggestions'] / $total_feedback) * 100) : 0; ?>%"></div>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="flex justify-between mb-1">
                                            <span class="text-sm">Complaints</span>
                                            <span class="text-sm font-medium"><?php echo formatNumber($report_data['feedback']['complaints']); ?></span>
                                        </div>
                                        <div class="w-full bg-gray-200 rounded-full h-2">
                                            <div class="bg-red-500 h-2 rounded-full" style="width: <?php echo $total_feedback > 0 ? min(100, ($report_data['feedback']['complaints'] / $total_feedback) * 100) : 0; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-white rounded-lg shadow p-6">
                                <h3 class="text-lg font-semibold mb-4">Quick Stats</h3>
                                <div class="space-y-3">
                                    <div class="flex justify-between items-center border-b pb-2">
                                        <span class="text-gray-600">Total Views on Resources</span>
                                        <span class="font-semibold"><?php echo formatNumber($report_data['resources']['total_views']); ?></span>
                                    </div>
                                    <div class="flex justify-between items-center border-b pb-2">
                                        <span class="text-gray-600">Pending Document Requests</span>
                                        <span class="font-semibold text-yellow-600"><?php echo formatNumber($report_data['requests']['pending']); ?></span>
                                    </div>
                                    <div class="flex justify-between items-center border-b pb-2">
                                        <span class="text-gray-600">Approved Requests</span>
                                        <span class="font-semibold text-green-600"><?php echo formatNumber($report_data['requests']['approved']); ?></span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-gray-600">Unique Downloading Users</span>
                                        <span class="font-semibold"><?php echo formatNumber($report_data['downloads']['unique_users']); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <script>
                        // Monthly Downloads Chart
                        new Chart(document.getElementById('trendChart'), {
                            type: 'line',
                            data: {
                                labels: <?php echo json_encode($chart_labels); ?>,
                                datasets: [{
                                    label: 'Downloads',
                                    data: <?php echo json_encode($chart_data); ?>,
                                    borderColor: '#3b82f6',
                                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                    tension: 0.4,
                                    fill: true
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: true,
                                plugins: {
                                    legend: { position: 'top' }
                                }
                            }
                        });
                        
                        // Request Status Chart
                        new Chart(document.getElementById('requestChart'), {
                            type: 'doughnut',
                            data: {
                                labels: ['Pending', 'Approved', 'Rejected'],
                                datasets: [{
                                    data: [<?php echo $report_data['requests']['pending']; ?>, <?php echo $report_data['requests']['approved']; ?>, <?php echo $report_data['requests']['rejected']; ?>],
                                    backgroundColor: ['#eab308', '#10b981', '#ef4444']
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: true,
                                plugins: {
                                    legend: { position: 'bottom' }
                                }
                            }
                        });
                        </script>
                    <?php endif; ?>
                    
                    <!-- Popular Resources Report -->
                    <?php if ($active_report == 'popular_resources'): ?>
                        <div class="bg-white rounded-lg shadow overflow-hidden">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rank</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Downloads</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Views</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Year</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php $rank = 1; ?>
                                    <?php foreach ($report_data as $resource): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 text-sm font-medium">#<?php echo $rank++; ?></td>
                                            <td class="px-6 py-4 text-sm"><?php echo safeHtml($resource['title']); ?></td>
                                            <td class="px-6 py-4 text-sm"><?php echo safeHtml($resource['category_name'] ?? 'Uncategorized'); ?></td>
                                            <td class="px-6 py-4 text-sm font-semibold text-blue-600"><?php echo formatNumber($resource['download_count']); ?></td>
                                            <td class="px-6 py-4 text-sm"><?php echo formatNumber($resource['view_count']); ?></td>
                                            <td class="px-6 py-4 text-sm"><?php echo $resource['publication_year'] ?? '-'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    
                    <!-- User Activity Report -->
                    <?php if ($active_report == 'user_activity'): ?>
                        <div class="bg-white rounded-lg shadow overflow-hidden">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Downloads</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bookmarks</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Requests</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Registered</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Last Login</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($report_data as $user): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4">
                                                <div class="font-medium"><?php echo safeHtml($user['full_name'] ?? $user['username']); ?></div>
                                                <div class="text-xs text-gray-500"><?php echo safeHtml($user['email']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 text-sm font-semibold text-blue-600"><?php echo formatNumber($user['downloads']); ?></td>
                                            <td class="px-6 py-4 text-sm"><?php echo formatNumber($user['bookmarks']); ?></td>
                                            <td class="px-6 py-4 text-sm"><?php echo formatNumber($user['requests']); ?></td>
                                            <td class="px-6 py-4 text-sm"><?php echo date('M d, Y', strtotime($user['registered'])); ?></td>
                                            <td class="px-6 py-4 text-sm"><?php echo $user['last_login'] ? date('M d, Y', strtotime($user['last_login'])) : 'Never'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Category Distribution Report -->
                    <?php if ($active_report == 'categories'): ?>
                        <div class="grid lg:grid-cols-2 gap-6 mb-8">
                            <div class="bg-white rounded-lg shadow p-6">
                                <h3 class="text-lg font-semibold mb-4">Resource Distribution by Category</h3>
                                <canvas id="categoryChart" height="250"></canvas>
                            </div>
                            <div class="bg-white rounded-lg shadow p-6">
                                <h3 class="text-lg font-semibold mb-4">Category Performance</h3>
                                <div class="space-y-4">
                                    <?php $max_downloads = !empty($report_data) ? max(array_column($report_data, 'total_downloads')) : 1; ?>
                                    <?php foreach ($report_data as $cat): ?>
                                        <div>
                                            <div class="flex justify-between text-sm mb-1">
                                                <span><?php echo safeHtml($cat['name']); ?></span>
                                                <span><?php echo formatNumber($cat['total_downloads']); ?> downloads</span>
                                            </div>
                                            <div class="w-full bg-gray-200 rounded-full h-2">
                                                <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo min(100, ($cat['total_downloads'] / max(1, $max_downloads)) * 100); ?>%"></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        
                        <script>
                        new Chart(document.getElementById('categoryChart'), {
                            type: 'bar',
                            data: {
                                labels: <?php echo json_encode($chart_labels); ?>,
                                datasets: [{
                                    label: 'Number of Resources',
                                    data: <?php echo json_encode($chart_data); ?>,
                                    backgroundColor: '#3b82f6',
                                    borderRadius: 5
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: true,
                                scales: {
                                    y: { beginAtZero: true }
                                }
                            }
                        });
                        </script>
                    <?php endif; ?>
                    
                    <!-- Feedback Analysis Report -->
                    <?php if ($active_report == 'feedback'): ?>
                        <?php if (!empty($chart_labels)): ?>
                        <div class="bg-white rounded-lg shadow p-6 mb-8">
                            <h3 class="text-lg font-semibold mb-4">Rating Distribution</h3>
                            <canvas id="ratingChart" height="200"></canvas>
                        </div>
                        <script>
                        new Chart(document.getElementById('ratingChart'), {
                            type: 'bar',
                            data: {
                                labels: <?php echo json_encode($chart_labels); ?>,
                                datasets: [{
                                    label: 'Number of Ratings',
                                    data: <?php echo json_encode($chart_data); ?>,
                                    backgroundColor: '#fbbf24',
                                    borderRadius: 5
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: true,
                                scales: {
                                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                                }
                            }
                        });
                        </script>
                        <?php endif; ?>
                        
                        <div class="bg-white rounded-lg shadow overflow-hidden">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rating</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Comment</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($report_data as $feedback): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 text-sm"><?php echo date('M d, Y', strtotime($feedback['created_at'])); ?></td>
                                            <td class="px-6 py-4 text-sm"><?php echo safeHtml($feedback['full_name'] ?? $feedback['username'] ?? 'Guest'); ?></td>
                                            <td class="px-6 py-4 text-sm capitalize"><?php echo $feedback['feedback_type']; ?></td>
                                            <td class="px-6 py-4 text-sm">
                                                <?php if ($feedback['rating'] > 0): ?>
                                                    <div class="flex">
                                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                                            <i class="ri-star-<?php echo $i <= $feedback['rating'] ? 'fill' : 'line'; ?> text-yellow-500 text-sm"></i>
                                                        <?php endfor; ?>
                                                    </div>
                                                <?php else: ?>-<?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-sm max-w-xs truncate"><?php echo safeHtml(substr($feedback['comment'], 0, 50)); ?></td>
                                            <td class="px-6 py-4 text-sm">
                                                <span class="px-2 py-1 rounded text-xs <?php
                                                    echo $feedback['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' :
                                                        ($feedback['status'] == 'reviewed' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800');
                                                ?>">
                                                    <?php echo ucfirst($feedback['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            <table>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Document Requests Report -->
                    <?php if ($active_report == 'document_requests'): ?>
                        <div class="bg-white rounded-lg shadow overflow-hidden">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Document</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Urgency</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($report_data as $req): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 text-sm">#<?php echo $req['id']; ?></td>
                                            <td class="px-6 py-4 text-sm"><?php echo safeHtml($req['full_name'] ?? $req['username'] ?? 'Guest'); ?></td>
                                            <td class="px-6 py-4 text-sm"><?php echo safeHtml(substr($req['title'], 0, 40)); ?></td>
                                            <td class="px-6 py-4 text-sm">
                                                <span class="px-2 py-1 rounded text-xs <?php
                                                    echo $req['urgency_level'] == 'high' ? 'bg-red-100 text-red-800' :
                                                        ($req['urgency_level'] == 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800');
                                                ?>">
                                                    <?php echo ucfirst($req['urgency_level']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-sm">
                                                <span class="px-2 py-1 rounded text-xs <?php
                                                    echo $req['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' :
                                                        ($req['status'] == 'approved' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800');
                                                ?>">
                                                    <?php echo ucfirst($req['status']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-sm"><?php echo date('M d, Y', strtotime($req['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    
                </div>
            </div>
        </div>
    </div>
    
    <script>
    function exportToCSV() {
        // Get table data
        const table = document.querySelector('table');
        if (!table) {
            alert('No table data to export');
            return;
        }
        
        let csv = [];
        const rows = table.querySelectorAll('tr');
        
        for (let row of rows) {
            const rowData = [];
            const cols = row.querySelectorAll('td, th');
            for (let col of cols) {
                rowData.push('"' + col.innerText.replace(/"/g, '""') + '"');
            }
            csv.push(rowData.join(','));
        }
        
        // Download CSV
        const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'report_<?php echo $active_report; ?>_' + new Date().toISOString().slice(0,10) + '.csv';
        a.click();
        window.URL.revokeObjectURL(url);
    }
    </script>
</body>
</html>
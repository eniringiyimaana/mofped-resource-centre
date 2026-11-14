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

$message = '';
$error = '';
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'pending';
$view_feedback_id = isset($_GET['view']) ? (int)$_GET['view'] : null;

// Handle feedback status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $feedback_id = (int)$_POST['feedback_id'];
    $status = sanitizeInput($_POST['status']);
    
    try {
        $stmt = $pdo->prepare("UPDATE feedback SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $_SESSION['user_id'], $feedback_id]);
        $message = "Feedback status updated successfully!";
    } catch (PDOException $e) {
        $error = "Failed to update status";
    }
}

// Handle reply to feedback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_action'])) {
    $feedback_id = (int)$_POST['feedback_id'];
    $reply_message = sanitizeInput($_POST['reply_message']);
    
    try {
        // Store reply in feedback table (you may need to add a reply column)
        $stmt = $pdo->prepare("UPDATE feedback SET admin_reply = ?, replied_at = NOW(), replied_by = ? WHERE id = ?");
        $stmt->execute([$reply_message, $_SESSION['user_id'], $feedback_id]);
        $message = "Reply sent successfully!";
        
        // Here you could also send email notification to user
    } catch (PDOException $e) {
        $error = "Failed to send reply";
    }
}

// Get feedback based on filter
$status_filter = $active_tab;
if ($status_filter == 'all') {
    $stmt = $pdo->prepare("SELECT f.*, u.username, u.email, u.full_name, 
                                  ru.username as reviewed_by_name,
                                  rep.username as replied_by_name
                           FROM feedback f 
                           LEFT JOIN users u ON f.user_id = u.id 
                           LEFT JOIN users ru ON f.reviewed_by = ru.id
                           LEFT JOIN users rep ON f.replied_by = rep.id
                           ORDER BY f.created_at DESC");
    $stmt->execute();
} else {
    $stmt = $pdo->prepare("SELECT f.*, u.username, u.email, u.full_name,
                                  ru.username as reviewed_by_name,
                                  rep.username as replied_by_name
                           FROM feedback f 
                           LEFT JOIN users u ON f.user_id = u.id 
                           LEFT JOIN users ru ON f.reviewed_by = ru.id
                           LEFT JOIN users rep ON f.replied_by = rep.id
                           WHERE f.status = ?
                           ORDER BY f.created_at DESC");
    $stmt->execute([$status_filter]);
}
$feedback_list = $stmt->fetchAll();

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) FROM feedback WHERE status = 'pending'");
$pending_count = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM feedback WHERE status = 'reviewed'");
$reviewed_count = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM feedback WHERE status = 'resolved'");
$resolved_count = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM feedback");
$total_count = $stmt->fetchColumn();

// Get rating distribution
$stmt = $pdo->query("SELECT rating, COUNT(*) as count FROM feedback WHERE rating > 0 GROUP BY rating ORDER BY rating");
$rating_distribution = $stmt->fetchAll();

// Get single feedback for viewing
$view_feedback = null;
if ($view_feedback_id) {
    $stmt = $pdo->prepare("SELECT f.*, u.username, u.email, u.full_name 
                           FROM feedback f 
                           LEFT JOIN users u ON f.user_id = u.id 
                           WHERE f.id = ?");
    $stmt->execute([$view_feedback_id]);
    $view_feedback = $stmt->fetch();
}

$page_title = 'Feedback Management - Admin';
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
                <h1 class="text-2xl font-bold mb-6">Feedback Management</h1>
                
                <?php if ($message): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        <i class="ri-checkbox-circle-line mr-2"></i> <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        <i class="ri-error-warning-line mr-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white rounded-lg shadow p-6 cursor-pointer hover:shadow-md transition" onclick="window.location.href='?tab=all'">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Total Feedback</p>
                                <p class="text-2xl font-bold"><?php echo number_format($total_count); ?></p>
                            </div>
                            <i class="ri-feedback-line text-3xl text-blue-600"></i>
                        </div>
                    </div>
                    <div class="bg-yellow-50 rounded-lg shadow p-6 cursor-pointer hover:shadow-md transition" onclick="window.location.href='?tab=pending'">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-yellow-600 text-sm">Pending Review</p>
                                <p class="text-2xl font-bold text-yellow-700"><?php echo number_format($pending_count); ?></p>
                            </div>
                            <i class="ri-time-line text-3xl text-yellow-600"></i>
                        </div>
                    </div>
                    <div class="bg-blue-50 rounded-lg shadow p-6 cursor-pointer hover:shadow-md transition" onclick="window.location.href='?tab=reviewed'">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-blue-600 text-sm">Reviewed</p>
                                <p class="text-2xl font-bold text-blue-700"><?php echo number_format($reviewed_count); ?></p>
                            </div>
                            <i class="ri-eye-line text-3xl text-blue-600"></i>
                        </div>
                    </div>
                    <div class="bg-green-50 rounded-lg shadow p-6 cursor-pointer hover:shadow-md transition" onclick="window.location.href='?tab=resolved'">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-green-600 text-sm">Resolved</p>
                                <p class="text-2xl font-bold text-green-700"><?php echo number_format($resolved_count); ?></p>
                            </div>
                            <i class="ri-checkbox-circle-line text-3xl text-green-600"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Rating Distribution Chart -->
                <?php if (!empty($rating_distribution)): ?>
                <div class="bg-white rounded-lg shadow p-6 mb-8">
                    <h3 class="text-lg font-semibold mb-4">Rating Distribution</h3>
                    <div class="h-64">
                        <canvas id="ratingChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Tabs -->
                <div class="border-b border-gray-200 mb-6">
                    <ul class="flex flex-wrap -mb-px">
                        <li class="mr-2">
                            <a href="?tab=all" class="inline-block py-2 px-4 text-sm font-medium <?php echo $active_tab == 'all' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                All Feedback
                            </a>
                        </li>
                        <li class="mr-2">
                            <a href="?tab=pending" class="inline-block py-2 px-4 text-sm font-medium <?php echo $active_tab == 'pending' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                Pending
                                <?php if ($pending_count > 0): ?>
                                    <span class="ml-1 px-2 py-0.5 text-xs bg-yellow-500 text-white rounded-full"><?php echo $pending_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="mr-2">
                            <a href="?tab=reviewed" class="inline-block py-2 px-4 text-sm font-medium <?php echo $active_tab == 'reviewed' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                Reviewed
                            </a>
                        </li>
                        <li class="mr-2">
                            <a href="?tab=resolved" class="inline-block py-2 px-4 text-sm font-medium <?php echo $active_tab == 'resolved' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                Resolved
                            </a>
                        </li>
                    </ul>
                </div>
                
                <!-- Feedback Table -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">From</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Feedback</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rating</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (empty($feedback_list)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                        No feedback found.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($feedback_list as $feedback): ?>
                                    <tr class="hover:bg-gray-50 <?php echo $feedback['status'] == 'pending' ? 'bg-yellow-50' : ''; ?>">
                                        <td class="px-6 py-4 text-sm"><?php echo $feedback['id']; ?></td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium <?php
                                                echo $feedback['feedback_type'] == 'suggestion' ? 'bg-yellow-100 text-yellow-800' :
                                                    ($feedback['feedback_type'] == 'complaint' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800');
                                            ?>">
                                                <i class="ri-<?php
                                                    echo $feedback['feedback_type'] == 'suggestion' ? 'lightbulb-line' :
                                                        ($feedback['feedback_type'] == 'complaint' ? 'error-warning-line' : 'star-line');
                                                ?> mr-1"></i>
                                                <?php echo ucfirst($feedback['feedback_type']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <?php if ($feedback['user_id']): ?>
                                                <div class="font-medium"><?php echo safeHtml($feedback['full_name'] ?? $feedback['username']); ?></div>
                                                <div class="text-xs text-gray-500"><?php echo safeHtml($feedback['email']); ?></div>
                                            <?php else: ?>
                                                <span class="text-gray-400">Guest User</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm max-w-md">
                                            <div class="line-clamp-2"><?php echo safeHtml(substr($feedback['comment'], 0, 100)); ?></div>
                                            <?php if (strlen($feedback['comment']) > 100): ?>...<?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <?php if ($feedback['rating'] > 0): ?>
                                                <div class="flex items-center">
                                                    <span class="font-bold mr-1"><?php echo $feedback['rating']; ?></span>
                                                    <div class="flex">
                                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                                            <i class="ri-star-<?php echo $i <= $feedback['rating'] ? 'fill' : 'line'; ?> text-yellow-500 text-sm"></i>
                                                        <?php endfor; ?>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-gray-400">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 rounded text-xs font-medium <?php
                                                echo $feedback['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' :
                                                    ($feedback['status'] == 'reviewed' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800');
                                            ?>">
                                                <?php echo ucfirst($feedback['status']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm space-x-2">
                                            <a href="?view=<?php echo $feedback['id']; ?>&tab=<?php echo $active_tab; ?>" 
                                               class="text-blue-600 hover:text-blue-800" title="View Details">
                                                <i class="ri-eye-line"></i>
                                            </a>
                                            <form method="POST" action="" class="inline">
                                                <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                                                <input type="hidden" name="status" value="<?php echo $feedback['status'] == 'pending' ? 'reviewed' : ($feedback['status'] == 'reviewed' ? 'resolved' : 'reviewed'); ?>">
                                                <button type="submit" name="action" value="update" 
                                                        class="text-green-600 hover:text-green-800" title="Update Status">
                                                    <i class="ri-check-line"></i>
                                                </button>
                                            </form>
                                        </td
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- View Feedback Modal -->
    <?php if ($view_feedback): ?>
    <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg w-full max-w-2xl p-6 max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold">Feedback Details</h2>
                <a href="?tab=<?php echo $active_tab; ?>" class="text-gray-500 hover:text-gray-700">
                    <i class="ri-close-line text-2xl"></i>
                </a>
            </div>
            
            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm text-gray-500">Feedback ID</label>
                        <p class="font-medium">#<?php echo $view_feedback['id']; ?></p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Date Submitted</label>
                        <p class="font-medium"><?php echo date('F d, Y g:i A', strtotime($view_feedback['created_at'])); ?></p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">From</label>
                        <p class="font-medium">
                            <?php if ($view_feedback['user_id']): ?>
                                <?php echo safeHtml($view_feedback['full_name'] ?? $view_feedback['username']); ?>
                                <span class="text-xs text-gray-500">(<?php echo safeHtml($view_feedback['email']); ?>)</span>
                            <?php else: ?>
                                Guest User
                            <?php endif; ?>
                        </p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Type</label>
                        <p class="font-medium capitalize"><?php echo $view_feedback['feedback_type']; ?></p>
                    </div>
                    <?php if ($view_feedback['rating'] > 0): ?>
                        <div>
                            <label class="text-sm text-gray-500">Rating</label>
                            <div class="flex items-center">
                                <span class="font-bold mr-1"><?php echo $view_feedback['rating']; ?></span>
                                <div class="flex">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="ri-star-<?php echo $i <= $view_feedback['rating'] ? 'fill' : 'line'; ?> text-yellow-500 text-sm"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div>
                        <label class="text-sm text-gray-500">Status</label>
                        <p>
                            <span class="px-2 py-1 rounded text-xs font-medium <?php
                                echo $view_feedback['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' :
                                    ($view_feedback['status'] == 'reviewed' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800');
                            ?>">
                                <?php echo ucfirst($view_feedback['status']); ?>
                            </span>
                        </p>
                    </div>
                </div>
                
                <div>
                    <label class="text-sm text-gray-500 block mb-1">Feedback Message</label>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-gray-700 whitespace-pre-wrap"><?php echo nl2br(safeHtml($view_feedback['comment'])); ?></p>
                    </div>
                </div>
                
                <?php if ($view_feedback['admin_reply']): ?>
                    <div>
                        <label class="text-sm text-gray-500 block mb-1">Admin Reply</label>
                        <div class="bg-blue-50 rounded-lg p-4">
                            <p class="text-gray-700 whitespace-pre-wrap"><?php echo nl2br(safeHtml($view_feedback['admin_reply'])); ?></p>
                            <p class="text-xs text-gray-500 mt-2">
                                Replied by <?php echo safeHtml($view_feedback['replied_by_name'] ?? 'Admin'); ?> 
                                on <?php echo date('F d, Y', strtotime($view_feedback['replied_at'])); ?>
                            </p>
                        </div>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="mt-4">
                    <input type="hidden" name="feedback_id" value="<?php echo $view_feedback['id']; ?>">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Reply to User</label>
                        <textarea name="reply_message" rows="4" class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500" 
                                  placeholder="Type your reply here..."></textarea>
                    </div>
                    <div class="flex justify-end space-x-3 mt-4">
                        <a href="?tab=<?php echo $active_tab; ?>" class="px-4 py-2 border rounded-lg hover:bg-gray-50">Close</a>
                        <button type="submit" name="reply_action" value="reply" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            Send Reply
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <script>
        // Rating Distribution Chart
        <?php if (!empty($rating_distribution)): ?>
        const ctx = document.getElementById('ratingChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_map(function($item) { return $item['rating'] . ' Star'; }, $rating_distribution)); ?>,
                datasets: [{
                    label: 'Number of Ratings',
                    data: <?php echo json_encode(array_column($rating_distribution, 'count')); ?>,
                    backgroundColor: ['#fbbf24', '#fbbf24', '#fbbf24', '#fbbf24', '#fbbf24'],
                    borderColor: '#d97706',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>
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

$message = '';
$error = '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'open';
$view_ticket_id = isset($_GET['view']) ? (int)$_GET['view'] : null;
$reply_ticket_id = isset($_GET['reply']) ? (int)$_GET['reply'] : null;

// Handle reply to ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_action'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $admin_reply = sanitizeInput($_POST['admin_reply']);
    $status = sanitizeInput($_POST['status']);
    
    if (empty($admin_reply)) {
        $error = "Please enter a reply message";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE support_tickets SET admin_reply = ?, replied_by = ?, replied_at = NOW(), status = ? WHERE id = ?");
            $stmt->execute([$admin_reply, $_SESSION['user_id'], $status, $ticket_id]);
            $message = "Reply sent successfully!";
            $reply_ticket_id = null;
        } catch (PDOException $e) {
            $error = "Failed to send reply: " . $e->getMessage();
        }
    }
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $status = sanitizeInput($_POST['status']);
    
    try {
        $stmt = $pdo->prepare("UPDATE support_tickets SET status = ? WHERE id = ?");
        $stmt->execute([$status, $ticket_id]);
        $message = "Ticket status updated successfully!";
    } catch (PDOException $e) {
        $error = "Failed to update status";
    }
}

// Get tickets based on filter
if ($status_filter == 'all') {
    $stmt = $pdo->prepare("SELECT t.*, u.username, u.email, u.full_name 
                           FROM support_tickets t 
                           LEFT JOIN users u ON t.user_id = u.id 
                           ORDER BY 
                               CASE t.priority 
                                   WHEN 'high' THEN 1 
                                   WHEN 'medium' THEN 2 
                                   ELSE 3 
                               END,
                               t.created_at DESC");
    $stmt->execute();
} else {
    $stmt = $pdo->prepare("SELECT t.*, u.username, u.email, u.full_name 
                           FROM support_tickets t 
                           LEFT JOIN users u ON t.user_id = u.id 
                           WHERE t.status = ? 
                           ORDER BY 
                               CASE t.priority 
                                   WHEN 'high' THEN 1 
                                   WHEN 'medium' THEN 2 
                                   ELSE 3 
                               END,
                               t.created_at DESC");
    $stmt->execute([$status_filter]);
}
$tickets = $stmt->fetchAll();

// Get single ticket for viewing
$view_ticket = null;
if ($view_ticket_id) {
    $stmt = $pdo->prepare("SELECT t.*, u.username, u.email, u.full_name, 
                                  a.username as replied_by_name
                           FROM support_tickets t 
                           LEFT JOIN users u ON t.user_id = u.id 
                           LEFT JOIN users a ON t.replied_by = a.id
                           WHERE t.id = ?");
    $stmt->execute([$view_ticket_id]);
    $view_ticket = $stmt->fetch();
}

// Get ticket for reply
$reply_ticket = null;
if ($reply_ticket_id) {
    $stmt = $pdo->prepare("SELECT t.*, u.username, u.email, u.full_name 
                           FROM support_tickets t 
                           LEFT JOIN users u ON t.user_id = u.id 
                           WHERE t.id = ?");
    $stmt->execute([$reply_ticket_id]);
    $reply_ticket = $stmt->fetch();
}

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status = 'open'");
$open_count = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status = 'in_progress'");
$in_progress_count = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status = 'closed'");
$closed_count = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM support_tickets WHERE priority = 'high' AND status != 'closed'");
$urgent_count = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM support_tickets");
$total_count = $stmt->fetchColumn();

$page_title = 'Support Tickets - Admin';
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
    <div class="flex h-screen">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <div class="p-8">
                <h1 class="text-2xl font-bold mb-6">Support Tickets</h1>
                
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
                <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-8">
                    <div class="bg-white rounded-lg shadow p-4 cursor-pointer hover:shadow-md transition" onclick="window.location.href='?status=all'">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Total Tickets</p>
                                <p class="text-2xl font-bold"><?php echo number_format($total_count); ?></p>
                            </div>
                            <i class="ri-ticket-line text-3xl text-blue-600"></i>
                        </div>
                    </div>
                    <div class="bg-yellow-50 rounded-lg shadow p-4 cursor-pointer hover:shadow-md transition" onclick="window.location.href='?status=open'">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-yellow-600 text-sm">Open</p>
                                <p class="text-2xl font-bold text-yellow-700"><?php echo number_format($open_count); ?></p>
                            </div>
                            <i class="ri-mail-open-line text-3xl text-yellow-600"></i>
                        </div>
                    </div>
                    <div class="bg-blue-50 rounded-lg shadow p-4 cursor-pointer hover:shadow-md transition" onclick="window.location.href='?status=in_progress'">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-blue-600 text-sm">In Progress</p>
                                <p class="text-2xl font-bold text-blue-700"><?php echo number_format($in_progress_count); ?></p>
                            </div>
                            <i class="ri-progress-line text-3xl text-blue-600"></i>
                        </div>
                    </div>
                    <div class="bg-green-50 rounded-lg shadow p-4 cursor-pointer hover:shadow-md transition" onclick="window.location.href='?status=closed'">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-green-600 text-sm">Closed</p>
                                <p class="text-2xl font-bold text-green-700"><?php echo number_format($closed_count); ?></p>
                            </div>
                            <i class="ri-checkbox-circle-line text-3xl text-green-600"></i>
                        </div>
                    </div>
                    <div class="bg-red-50 rounded-lg shadow p-4 cursor-pointer hover:shadow-md transition" onclick="window.location.href='?priority=high'">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-red-600 text-sm">Urgent</p>
                                <p class="text-2xl font-bold text-red-700"><?php echo number_format($urgent_count); ?></p>
                            </div>
                            <i class="ri-alert-line text-3xl text-red-600"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="bg-white rounded-lg shadow p-4 mb-6">
                    <div class="flex flex-wrap gap-2">
                        <a href="?status=all" class="px-3 py-1 rounded-full text-sm <?php echo $status_filter == 'all' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                            All Tickets
                        </a>
                        <a href="?status=open" class="px-3 py-1 rounded-full text-sm <?php echo $status_filter == 'open' ? 'bg-yellow-600 text-white' : 'bg-yellow-100 text-yellow-700 hover:bg-yellow-200'; ?>">
                            <i class="ri-mail-open-line mr-1"></i> Open
                        </a>
                        <a href="?status=in_progress" class="px-3 py-1 rounded-full text-sm <?php echo $status_filter == 'in_progress' ? 'bg-blue-600 text-white' : 'bg-blue-100 text-blue-700 hover:bg-blue-200'; ?>">
                            <i class="ri-progress-line mr-1"></i> In Progress
                        </a>
                        <a href="?status=closed" class="px-3 py-1 rounded-full text-sm <?php echo $status_filter == 'closed' ? 'bg-green-600 text-white' : 'bg-green-100 text-green-700 hover:bg-green-200'; ?>">
                            <i class="ri-checkbox-circle-line mr-1"></i> Closed
                        </a>
                    </div>
                </div>
                
                <!-- Tickets Table -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Subject</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Priority</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Created</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (empty($tickets)): ?>
                                <tr>
                                    <td colspan="8" class="px-6 py-8 text-center text-gray-500">
                                        No support tickets found.
                                                                        </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($tickets as $ticket): ?>
                                    <tr class="hover:bg-gray-50 <?php echo $ticket['priority'] == 'high' && $ticket['status'] != 'closed' ? 'bg-red-50' : ''; ?>">
                                        <td class="px-6 py-4 text-sm">#<?php echo $ticket['id']; ?></td>
                                        <td class="px-6 py-4">
                                            <?php if ($ticket['user_id']): ?>
                                                <div class="font-medium"><?php echo safeHtml($ticket['full_name'] ?? $ticket['username']); ?></div>
                                                <div class="text-xs text-gray-500"><?php echo safeHtml($ticket['email']); ?></div>
                                            <?php else: ?>
                                                <div class="font-medium"><?php echo safeHtml($ticket['user_name'] ?? 'Guest'); ?></div>
                                                <div class="text-xs text-gray-500"><?php echo safeHtml($ticket['user_email']); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="font-medium"><?php echo safeHtml(substr($ticket['subject'], 0, 50)); ?></div>
                                            <div class="text-xs text-gray-500"><?php echo safeHtml(substr($ticket['message'], 0, 60)); ?>...</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 rounded text-xs font-medium <?php
                                                echo $ticket['category'] == 'technical' ? 'bg-purple-100 text-purple-800' :
                                                    ($ticket['category'] == 'account' ? 'bg-blue-100 text-blue-800' :
                                                    ($ticket['category'] == 'download' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'));
                                            ?>">
                                                <?php echo ucfirst($ticket['category']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 rounded text-xs font-medium <?php
                                                echo $ticket['priority'] == 'high' ? 'bg-red-100 text-red-800' :
                                                    ($ticket['priority'] == 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800');
                                            ?>">
                                                <i class="ri-<?php echo $ticket['priority'] == 'high' ? 'alert-line' : ($ticket['priority'] == 'medium' ? 'time-line' : 'checkbox-line'); ?> mr-1"></i>
                                                <?php echo ucfirst($ticket['priority']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 rounded text-xs font-medium <?php
                                                echo $ticket['status'] == 'open' ? 'bg-green-100 text-green-800' :
                                                    ($ticket['status'] == 'in_progress' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800');
                                            ?>">
                                                <?php echo $ticket['status'] == 'in_progress' ? 'In Progress' : ucfirst($ticket['status']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500">
                                            <?php echo date('M d, Y', strtotime($ticket['created_at'])); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm space-x-2">
                                            <a href="?view=<?php echo $ticket['id']; ?>&status=<?php echo $status_filter; ?>" 
                                               class="text-blue-600 hover:text-blue-800" title="View Details">
                                                <i class="ri-eye-line"></i>
                                            </a>
                                            <a href="?reply=<?php echo $ticket['id']; ?>&status=<?php echo $status_filter; ?>" 
                                               class="text-green-600 hover:text-green-800" title="Reply">
                                                <i class="ri-reply-line"></i>
                                            </a>
                                            <form method="POST" action="" class="inline" onsubmit="return confirm('Update ticket status?')">
                                                <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                                                <select name="status" onchange="this.form.submit()" class="text-xs border rounded px-1 py-0.5">
                                                    <option value="open" <?php echo $ticket['status'] == 'open' ? 'selected' : ''; ?>>Open</option>
                                                    <option value="in_progress" <?php echo $ticket['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                                    <option value="closed" <?php echo $ticket['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- View Ticket Modal -->
    <?php if ($view_ticket): ?>
    <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg w-full max-w-2xl p-6 max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold">Ticket #<?php echo $view_ticket['id']; ?></h2>
                <a href="?status=<?php echo $status_filter; ?>" class="text-gray-500 hover:text-gray-700">
                    <i class="ri-close-line text-2xl"></i>
                </a>
            </div>
            
            <div class="space-y-4">
                <!-- Ticket Info -->
                <div class="grid grid-cols-2 gap-4 p-4 bg-gray-50 rounded-lg">
                    <div>
                        <p class="text-xs text-gray-500">Submitted by</p>
                        <p class="font-medium">
                            <?php if ($view_ticket['user_id']): ?>
                                <?php echo safeHtml($view_ticket['full_name'] ?? $view_ticket['username']); ?>
                                <span class="text-xs text-gray-500">(Registered)</span>
                            <?php else: ?>
                                <?php echo safeHtml($view_ticket['user_name'] ?? 'Guest'); ?>
                            <?php endif; ?>
                        </p>
                        <p class="text-sm text-gray-600"><?php echo safeHtml($view_ticket['email'] ?? $view_ticket['user_email']); ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Submitted on</p>
                        <p class="font-medium"><?php echo date('F d, Y g:i A', strtotime($view_ticket['created_at'])); ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Category</p>
                        <p class="font-medium capitalize"><?php echo $view_ticket['category']; ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Priority</p>
                        <p class="font-medium capitalize"><?php echo $view_ticket['priority']; ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Status</p>
                        <p class="font-medium capitalize"><?php echo $view_ticket['status']; ?></p>
                    </div>
                    <?php if ($view_ticket['replied_by_name']): ?>
                        <div>
                            <p class="text-xs text-gray-500">Replied by</p>
                            <p class="font-medium"><?php echo safeHtml($view_ticket['replied_by_name']); ?></p>
                            <p class="text-xs text-gray-500">on <?php echo date('M d, Y', strtotime($view_ticket['replied_at'])); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Subject -->
                <div>
                    <p class="text-sm font-medium text-gray-700 mb-1">Subject</p>
                    <p class="text-gray-900"><?php echo safeHtml($view_ticket['subject']); ?></p>
                </div>
                
                <!-- User Message -->
                <div>
                    <p class="text-sm font-medium text-gray-700 mb-1">User Message</p>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-gray-700 whitespace-pre-wrap"><?php echo nl2br(safeHtml($view_ticket['message'])); ?></p>
                    </div>
                </div>
                
                <!-- Admin Reply -->
                <?php if ($view_ticket['admin_reply']): ?>
                    <div>
                        <p class="text-sm font-medium text-green-700 mb-1">Admin Reply</p>
                        <div class="bg-green-50 rounded-lg p-4">
                            <p class="text-gray-700 whitespace-pre-wrap"><?php echo nl2br(safeHtml($view_ticket['admin_reply'])); ?></p>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Reply Form -->
                <div class="border-t pt-4 mt-4">
                    <h3 class="font-semibold mb-3">Reply to User</h3>
                    <form method="POST" action="">
                        <input type="hidden" name="ticket_id" value="<?php echo $view_ticket['id']; ?>">
                        <textarea name="admin_reply" rows="4" class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500" 
                                  placeholder="Type your reply here..."></textarea>
                        <div class="flex justify-end space-x-3 mt-3">
                            <select name="status" class="px-3 py-2 border rounded-lg">
                                <option value="open" <?php echo $view_ticket['status'] == 'open' ? 'selected' : ''; ?>>Open</option>
                                <option value="in_progress" <?php echo $view_ticket['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="closed" <?php echo $view_ticket['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                            </select>
                            <button type="submit" name="reply_action" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                                <i class="ri-send-plane-line mr-2"></i> Send Reply
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Reply Ticket Modal -->
    <?php if ($reply_ticket): ?>
    <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg w-full max-w-2xl p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold">Reply to Ticket #<?php echo $reply_ticket['id']; ?></h2>
                <a href="?status=<?php echo $status_filter; ?>" class="text-gray-500 hover:text-gray-700">
                    <i class="ri-close-line text-2xl"></i>
                </a>
            </div>
            
            <div class="mb-4 p-3 bg-gray-50 rounded-lg">
                <p class="text-sm font-medium">From: <?php echo safeHtml($reply_ticket['full_name'] ?? $reply_ticket['user_name'] ?? 'Guest'); ?></p>
                <p class="text-sm text-gray-600">Subject: <?php echo safeHtml($reply_ticket['subject']); ?></p>
                <p class="text-xs text-gray-500 mt-2"><?php echo safeHtml(substr($reply_ticket['message'], 0, 100)); ?>...</p>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="ticket_id" value="<?php echo $reply_ticket['id']; ?>">
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Your Reply *</label>
                    <textarea name="admin_reply" rows="6" required class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500" 
                              placeholder="Type your response here..."></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <select name="status" class="px-3 py-2 border rounded-lg">
                        <option value="open">Open</option>
                        <option value="in_progress" selected>In Progress</option>
                        <option value="closed">Closed</option>
                    </select>
                    <button type="submit" name="reply_action" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        <i class="ri-send-plane-line mr-2"></i> Send Reply
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</body>
</html>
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
$editing_announcement = null;
$type_filter = isset($_GET['type_filter']) ? $_GET['type_filter'] : 'all';

// Handle Add/Edit/Delete Announcement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';
    $announcement_id = isset($_POST['announcement_id']) ? (int)$_POST['announcement_id'] : 0;
    
    if ($action === 'add') {
        $title = sanitizeInput($_POST['title']);
        $content = sanitizeInput($_POST['content']);
        $announcement_type = sanitizeInput($_POST['announcement_type']);
        $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
        $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        
        try {
            $stmt = $pdo->prepare("INSERT INTO announcements (title, content, announcement_type, start_date, end_date, created_by, is_active) 
                                   VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$title, $content, $announcement_type, $start_date, $end_date, $_SESSION['user_id']]);
            $message = "Announcement added successfully!";
        } catch (PDOException $e) {
            $error = "Failed to add announcement: " . $e->getMessage();
        }
    } elseif ($action === 'edit' && $announcement_id > 0) {
        $title = sanitizeInput($_POST['title']);
        $content = sanitizeInput($_POST['content']);
        $announcement_type = sanitizeInput($_POST['announcement_type']);
        $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
        $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        try {
            $stmt = $pdo->prepare("UPDATE announcements SET title = ?, content = ?, announcement_type = ?, start_date = ?, end_date = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$title, $content, $announcement_type, $start_date, $end_date, $is_active, $announcement_id]);
            $message = "Announcement updated successfully!";
        } catch (PDOException $e) {
            $error = "Failed to update announcement: " . $e->getMessage();
        }
    } elseif ($action === 'delete') {
        $announcement_id = (int)$_POST['announcement_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
            $stmt->execute([$announcement_id]);
            $message = "Announcement deleted successfully!";
        } catch (PDOException $e) {
            $error = "Failed to delete announcement";
        }
    } elseif ($action === 'toggle_status') {
        $announcement_id = (int)$_POST['announcement_id'];
        $current_status = (int)$_POST['current_status'];
        $new_status = $current_status ? 0 : 1;
        
        try {
            $stmt = $pdo->prepare("UPDATE announcements SET is_active = ? WHERE id = ?");
            $stmt->execute([$new_status, $announcement_id]);
            $message = "Announcement status updated successfully!";
        } catch (PDOException $e) {
            $error = "Failed to update status";
        }
    }
}

// Get editing announcement data
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM announcements WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing_announcement = $stmt->fetch();
}

// Build query with type filter
$sql = "SELECT a.*, u.username as author 
        FROM announcements a 
        LEFT JOIN users u ON a.created_by = u.id";
if ($type_filter != 'all') {
    $sql .= " WHERE a.announcement_type = :type";
}
$sql .= " ORDER BY 
            CASE a.announcement_type 
                WHEN 'alert' THEN 1 
                WHEN 'update' THEN 2 
                WHEN 'event' THEN 3 
                ELSE 4 
            END, 
            a.created_at DESC";

if ($type_filter != 'all') {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':type' => $type_filter]);
    $announcements = $stmt->fetchAll();
} else {
    $announcements = $pdo->query($sql)->fetchAll();
}

// Get statistics
$total = count($announcements);
$active = count(array_filter($announcements, function($a) { return $a['is_active']; }));
$events = count(array_filter($announcements, function($a) { return $a['announcement_type'] == 'event'; }));
$updates = count(array_filter($announcements, function($a) { return $a['announcement_type'] == 'update'; }));
$news = count(array_filter($announcements, function($a) { return $a['announcement_type'] == 'news'; }));
$alerts = count(array_filter($announcements, function($a) { return $a['announcement_type'] == 'alert'; }));

// Type configuration for styling
$type_config = [
    'news' => ['icon' => 'megaphone-line', 'color' => 'blue', 'bg' => 'blue-100', 'text' => 'blue-800', 'label' => '📢 News'],
    'event' => ['icon' => 'calendar-event-line', 'color' => 'purple', 'bg' => 'purple-100', 'text' => 'purple-800', 'label' => '🎉 Event'],
    'update' => ['icon' => 'information-line', 'color' => 'green', 'bg' => 'green-100', 'text' => 'green-800', 'label' => '🔄 Update'],
    'alert' => ['icon' => 'alert-line', 'color' => 'red', 'bg' => 'red-100', 'text' => 'red-800', 'label' => '⚠️ Alert']
];

$page_title = 'Announcements Management - Admin';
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
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold">Announcements Management</h1>
                    <button onclick="openAddModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        <i class="ri-add-line mr-2"></i> New Announcement
                    </button>
                </div>
                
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
                <div class="grid grid-cols-1 md:grid-cols-6 gap-4 mb-6">
                    <div class="bg-white rounded-lg shadow p-4 cursor-pointer hover:shadow-md transition" onclick="filterByType('all')">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-xs">Total</p>
                                <p class="text-2xl font-bold"><?php echo $total; ?></p>
                            </div>
                            <i class="ri-megaphone-line text-2xl text-gray-600"></i>
                        </div>
                    </div>
                    <div class="bg-blue-50 rounded-lg shadow p-4 cursor-pointer hover:shadow-md transition" onclick="filterByType('news')">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-blue-600 text-xs">News</p>
                                <p class="text-2xl font-bold text-blue-700"><?php echo $news; ?></p>
                            </div>
                            <i class="ri-megaphone-line text-2xl text-blue-600"></i>
                        </div>
                    </div>
                    <div class="bg-purple-50 rounded-lg shadow p-4 cursor-pointer hover:shadow-md transition" onclick="filterByType('event')">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-purple-600 text-xs">Events</p>
                                <p class="text-2xl font-bold text-purple-700"><?php echo $events; ?></p>
                            </div>
                            <i class="ri-calendar-event-line text-2xl text-purple-600"></i>
                        </div>
                    </div>
                    <div class="bg-green-50 rounded-lg shadow p-4 cursor-pointer hover:shadow-md transition" onclick="filterByType('update')">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-green-600 text-xs">Updates</p>
                                <p class="text-2xl font-bold text-green-700"><?php echo $updates; ?></p>
                            </div>
                            <i class="ri-information-line text-2xl text-green-600"></i>
                        </div>
                    </div>
                    <div class="bg-red-50 rounded-lg shadow p-4 cursor-pointer hover:shadow-md transition" onclick="filterByType('alert')">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-red-600 text-xs">Alerts</p>
                                <p class="text-2xl font-bold text-red-700"><?php echo $alerts; ?></p>
                            </div>
                            <i class="ri-alert-line text-2xl text-red-600"></i>
                        </div>
                    </div>
                    <div class="bg-green-50 rounded-lg shadow p-4 cursor-pointer hover:shadow-md transition" onclick="filterByType('active')">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-green-600 text-xs">Active</p>
                                <p class="text-2xl font-bold text-green-700"><?php echo $active; ?></p>
                            </div>
                            <i class="ri-checkbox-circle-line text-2xl text-green-600"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Filter Bar -->
                <div class="bg-white rounded-lg shadow p-4 mb-6">
                    <div class="flex flex-wrap gap-2">
                        <a href="?type_filter=all" class="px-3 py-1 rounded-full text-sm <?php echo $type_filter == 'all' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                            All Types
                        </a>
                        <a href="?type_filter=news" class="px-3 py-1 rounded-full text-sm <?php echo $type_filter == 'news' ? 'bg-blue-600 text-white' : 'bg-blue-100 text-blue-700 hover:bg-blue-200'; ?>">
                            <i class="ri-megaphone-line mr-1"></i> News
                        </a>
                        <a href="?type_filter=event" class="px-3 py-1 rounded-full text-sm <?php echo $type_filter == 'event' ? 'bg-purple-600 text-white' : 'bg-purple-100 text-purple-700 hover:bg-purple-200'; ?>">
                            <i class="ri-calendar-event-line mr-1"></i> Events
                        </a>
                        <a href="?type_filter=update" class="px-3 py-1 rounded-full text-sm <?php echo $type_filter == 'update' ? 'bg-green-600 text-white' : 'bg-green-100 text-green-700 hover:bg-green-200'; ?>">
                            <i class="ri-information-line mr-1"></i> Updates
                        </a>
                        <a href="?type_filter=alert" class="px-3 py-1 rounded-full text-sm <?php echo $type_filter == 'alert' ? 'bg-red-600 text-white' : 'bg-red-100 text-red-700 hover:bg-red-200'; ?>">
                            <i class="ri-alert-line mr-1"></i> Alerts
                        </a>
                        <a href="?type_filter=active" class="px-3 py-1 rounded-full text-sm <?php echo $type_filter == 'active' ? 'bg-green-600 text-white' : 'bg-green-100 text-green-700 hover:bg-green-200'; ?>">
                            <i class="ri-checkbox-circle-line mr-1"></i> Active Only
                        </a>
                    </div>
                </div>
                
                <!-- Announcements Table -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title & Content</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Schedule</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (empty($announcements)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                        <i class="ri-megaphone-line text-4xl mb-2 block"></i>
                                        No announcements found. Click "New Announcement" to create one.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($announcements as $announcement): ?>
                                    <?php 
                                    $config = $type_config[$announcement['announcement_type']] ?? $type_config['news'];
                                    $is_expired = $announcement['end_date'] && strtotime($announcement['end_date']) < time();
                                    ?>
                                    <tr class="<?php echo $is_expired ? 'bg-gray-50' : ''; ?>">
                                        <td class="px-6 py-4 text-sm"><?php echo $announcement['id']; ?></td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-<?php echo $config['bg']; ?> text-<?php echo $config['text']; ?>">
                                                <i class="ri-<?php echo $config['icon']; ?> mr-1"></i>
                                                <?php echo $config['label']; ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-medium text-gray-900"><?php echo safeHtml($announcement['title']); ?></div>
                                            <div class="text-xs text-gray-500 mt-1 max-w-md">
                                                <?php echo safeHtml(substr($announcement['content'], 0, 100)); ?>
                                                <?php if (strlen($announcement['content']) > 100): ?>...<?php endif; ?>
                                            </div>
                                            <div class="text-xs text-gray-400 mt-1">
                                                Created: <?php echo date('M d, Y', strtotime($announcement['created_at'])); ?>
                                                by <?php echo safeHtml($announcement['author'] ?? 'System'); ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <?php if ($announcement['start_date'] || $announcement['end_date']): ?>
                                                <div class="text-xs">
                                                    <?php if ($announcement['start_date']): ?>
                                                        <div>From: <?php echo date('M d, Y g:i A', strtotime($announcement['start_date'])); ?></div>
                                                    <?php endif; ?>
                                                    <?php if ($announcement['end_date']): ?>
                                                        <div>To: <?php echo date('M d, Y g:i A', strtotime($announcement['end_date'])); ?></div>
                                                        <?php if ($is_expired): ?>
                                                            <span class="text-red-600 text-xs mt-1 inline-block">(Expired)</span>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <div>Ongoing</div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-gray-400">Immediate - Ongoing</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <button onclick="toggleStatus(<?php echo $announcement['id']; ?>, <?php echo $announcement['is_active']; ?>)" 
                                                    class="px-2 py-1 rounded text-xs <?php echo $announcement['is_active'] && !$is_expired ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-red-100 text-red-800 hover:bg-red-200'; ?>">
                                                <i class="ri-<?php echo $announcement['is_active'] && !$is_expired ? 'check-line' : 'close-line'; ?> mr-1"></i>
                                                <?php 
                                                if (!$announcement['is_active']) echo 'Inactive';
                                                elseif ($is_expired) echo 'Expired';
                                                else echo 'Active';
                                                ?>
                                            </button>
                                        </td>
                                        <td class="px-6 py-4 text-sm space-x-2">
                                            <a href="announcements.php?edit=<?php echo $announcement['id']; ?>&type_filter=<?php echo $type_filter; ?>" 
                                               class="text-blue-600 hover:text-blue-800" title="Edit">
                                                <i class="ri-edit-line"></i>
                                            </a>
                                            <button onclick="deleteAnnouncement(<?php echo $announcement['id']; ?>)" 
                                                    class="text-red-600 hover:text-red-800" title="Delete">
                                                <i class="ri-delete-bin-line"></i>
                                            </button>
                                            <a href="../index.php" target="_blank" class="text-green-600 hover:text-green-800" title="View on Site">
                                                <i class="ri-eye-line"></i>
                                            </a>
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
    
    <!-- Add/Edit Announcement Modal -->
    <div id="announcementModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg w-full max-w-2xl p-6 max-h-screen overflow-y-auto">
            <h2 class="text-xl font-bold mb-4" id="modalTitle"><?php echo $editing_announcement ? 'Edit Announcement' : 'New Announcement'; ?></h2>
            
            <form method="POST" action="" id="announcementForm">
                <input type="hidden" name="action" value="<?php echo $editing_announcement ? 'edit' : 'add'; ?>">
                <?php if ($editing_announcement): ?>
                    <input type="hidden" name="announcement_id" value="<?php echo $editing_announcement['id']; ?>">
                <?php endif; ?>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Announcement Type *</label>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <label class="relative flex items-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                            <input type="radio" name="announcement_type" value="news" 
                                   <?php echo (!$editing_announcement || $editing_announcement['announcement_type'] == 'news') ? 'checked' : ''; ?> 
                                   class="sr-only">
                            <div class="text-center w-full">
                                <i class="ri-megaphone-line text-2xl text-blue-600"></i>
                                <p class="text-sm font-medium mt-1">📢 News</p>
                            </div>
                        </label>
                        <label class="relative flex items-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50 has-[:checked]:border-purple-500 has-[:checked]:bg-purple-50">
                            <input type="radio" name="announcement_type" value="event" 
                                   <?php echo ($editing_announcement && $editing_announcement['announcement_type'] == 'event') ? 'checked' : ''; ?> 
                                   class="sr-only">
                            <div class="text-center w-full">
                                <i class="ri-calendar-event-line text-2xl text-purple-600"></i>
                                <p class="text-sm font-medium mt-1">🎉 Event</p>
                            </div>
                        </label>
                        <label class="relative flex items-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50 has-[:checked]:border-green-500 has-[:checked]:bg-green-50">
                            <input type="radio" name="announcement_type" value="update" 
                                   <?php echo ($editing_announcement && $editing_announcement['announcement_type'] == 'update') ? 'checked' : ''; ?> 
                                   class="sr-only">
                            <div class="text-center w-full">
                                <i class="ri-information-line text-2xl text-green-600"></i>
                                <p class="text-sm font-medium mt-1">🔄 Update</p>
                            </div>
                        </label>
                        <label class="relative flex items-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50 has-[:checked]:border-red-500 has-[:checked]:bg-red-50">
                            <input type="radio" name="announcement_type" value="alert" 
                                   <?php echo ($editing_announcement && $editing_announcement['announcement_type'] == 'alert') ? 'checked' : ''; ?> 
                                   class="sr-only">
                            <div class="text-center w-full">
                                <i class="ri-alert-line text-2xl text-red-600"></i>
                                <p class="text-sm font-medium mt-1">⚠️ Alert</p>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Title *</label>
                    <input type="text" name="title" required 
                           value="<?php echo $editing_announcement ? safeHtml($editing_announcement['title']) : ''; ?>" 
                           class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Content *</label>
                    <textarea name="content" rows="5" required 
                              class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500"><?php echo $editing_announcement ? safeHtml($editing_announcement['content']) : ''; ?></textarea>
                    <p class="text-xs text-gray-500 mt-1">HTML tags are allowed for formatting.</p>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Start Date (Optional)</label>
                        <input type="datetime-local" name="start_date" 
                               value="<?php echo $editing_announcement && $editing_announcement['start_date'] ? date('Y-m-d\TH:i', strtotime($editing_announcement['start_date'])) : ''; ?>" 
                               class="w-full border rounded-lg px-3 py-2">
                        <p class="text-xs text-gray-500 mt-1">Leave empty for immediate display</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">End Date (Optional)</label>
                        <input type="datetime-local" name="end_date" 
                               value="<?php echo $editing_announcement && $editing_announcement['end_date'] ? date('Y-m-d\TH:i', strtotime($editing_announcement['end_date'])) : ''; ?>" 
                               class="w-full border rounded-lg px-3 py-2">
                        <p class="text-xs text-gray-500 mt-1">Leave empty for ongoing</p>
                    </div>
                </div>
                
                <?php if ($editing_announcement): ?>
                    <div class="mb-4">
                        <label class="flex items-center">
                            <input type="checkbox" name="is_active" value="1" <?php echo ($editing_announcement['is_active'] == 1) ? 'checked' : ''; ?> class="mr-2">
                            <span class="text-sm font-medium">Active (visible on website)</span>
                        </label>
                    </div>
                <?php endif; ?>
                
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 border rounded-lg hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <?php echo $editing_announcement ? 'Update Announcement' : 'Publish Announcement'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function filterByType(type) {
            window.location.href = '?type_filter=' + type;
        }
        
        function openAddModal() {
            document.getElementById('announcementModal').classList.remove('hidden');
            document.getElementById('announcementModal').classList.add('flex');
            document.getElementById('modalTitle').textContent = 'New Announcement';
            document.getElementById('announcementForm').reset();
        }
        
        function closeModal() {
            document.getElementById('announcementModal').classList.add('hidden');
            document.getElementById('announcementModal').classList.remove('flex');
        }
        
        function deleteAnnouncement(id) {
            if (confirm('Are you sure you want to delete this announcement? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="announcement_id" value="' + id + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function toggleStatus(id, currentStatus) {
            const newStatus = currentStatus ? 'Inactive' : 'Active';
            if (confirm('Are you sure you want to make this announcement ' + newStatus + '?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="toggle_status"><input type="hidden" name="announcement_id" value="' + id + '"><input type="hidden" name="current_status" value="' + currentStatus + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        <?php if ($editing_announcement): ?>
            window.onload = function() {
                document.getElementById('announcementModal').classList.remove('hidden');
                document.getElementById('announcementModal').classList.add('flex');
            };
        <?php endif; ?>
        
        // Radio button styling
        document.querySelectorAll('input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const labels = document.querySelectorAll('label');
                labels.forEach(label => {
                    label.classList.remove('border-blue-500', 'bg-blue-50', 'border-purple-500', 'bg-purple-50', 'border-green-500', 'bg-green-50', 'border-red-500', 'bg-red-50');
                    label.classList.add('border-gray-300');
                });
                if (this.checked) {
                    const parent = this.closest('label');
                    if (this.value === 'news') {
                        parent.classList.add('border-blue-500', 'bg-blue-50');
                    } else if (this.value === 'event') {
                        parent.classList.add('border-purple-500', 'bg-purple-50');
                    } else if (this.value === 'update') {
                        parent.classList.add('border-green-500', 'bg-green-50');
                    } else if (this.value === 'alert') {
                        parent.classList.add('border-red-500', 'bg-red-50');
                    }
                }
            });
        });
    </script>
</body>
</html>
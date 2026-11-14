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
$editing_manual = null;

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';
    $manual_id = isset($_POST['manual_id']) ? (int)$_POST['manual_id'] : 0;
    
    if ($action === 'add' || $action === 'edit') {
        $title = sanitizeInput($_POST['title']);
        $description = sanitizeInput($_POST['description']);
        $version = sanitizeInput($_POST['version']);
        $display_order = (int)$_POST['display_order'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $file_path = '';
        $file_size = '';
        
        // Handle file upload
        if (isset($_FILES['manual_file']) && $_FILES['manual_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['manual_file'];
            $allowed = ['pdf', 'doc', 'docx'];
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (in_array($extension, $allowed) && $file['size'] <= 20971520) { // 20MB
                $upload_dir = '../assets/uploads/manuals/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $file['name']);
                if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                    $file_path = $filename;
                    $file_size = formatFileSize($file['size']);
                }
            } else {
                $error = "Invalid file type or size too large. Max 20MB, allowed: PDF, DOC, DOCX";
            }
        }
        
        if (empty($error)) {
            try {
                if ($action === 'add') {
                    $stmt = $pdo->prepare("INSERT INTO user_manuals (title, description, file_path, file_size, version, display_order, is_active, created_by) 
                                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$title, $description, $file_path, $file_size, $version, $display_order, $is_active, $_SESSION['user_id']]);
                    $message = "Manual uploaded successfully!";
                } elseif ($action === 'edit' && $manual_id > 0) {
                    if ($file_path) {
                        // Delete old file if exists
                        $stmt = $pdo->prepare("SELECT file_path FROM user_manuals WHERE id = ?");
                        $stmt->execute([$manual_id]);
                        $old = $stmt->fetch();
                        if ($old && $old['file_path'] && file_exists('../assets/uploads/manuals/' . $old['file_path'])) {
                            unlink('../assets/uploads/manuals/' . $old['file_path']);
                        }
                        
                        $stmt = $pdo->prepare("UPDATE user_manuals SET title=?, description=?, file_path=?, file_size=?, version=?, display_order=?, is_active=? WHERE id=?");
                        $stmt->execute([$title, $description, $file_path, $file_size, $version, $display_order, $is_active, $manual_id]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE user_manuals SET title=?, description=?, version=?, display_order=?, is_active=? WHERE id=?");
                        $stmt->execute([$title, $description, $version, $display_order, $is_active, $manual_id]);
                    }
                    $message = "Manual updated successfully!";
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $manual_id = (int)$_POST['manual_id'];
        // Delete file
        $stmt = $pdo->prepare("SELECT file_path FROM user_manuals WHERE id = ?");
        $stmt->execute([$manual_id]);
        $manual = $stmt->fetch();
        if ($manual && $manual['file_path'] && file_exists('../assets/uploads/manuals/' . $manual['file_path'])) {
            unlink('../assets/uploads/manuals/' . $manual['file_path']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM user_manuals WHERE id = ?");
        $stmt->execute([$manual_id]);
        $message = "Manual deleted successfully!";
    }
}

// Get editing manual data
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM user_manuals WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing_manual = $stmt->fetch();
}

// Get all manuals
$manuals = $pdo->query("SELECT m.*, u.username as author 
                        FROM user_manuals m 
                        LEFT JOIN users u ON m.created_by = u.id 
                        ORDER BY m.display_order, m.created_at DESC")->fetchAll();

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

$page_title = 'User Manuals - Admin';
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
        <div class="w-64 bg-gray-900 text-white flex flex-col">
            <div class="p-4 border-b border-gray-800">
                <h2 class="text-xl font-bold">MoFPED Admin</h2>
                <p class="text-xs text-gray-400 mt-1">Resource Centre</p>
            </div>
            
            <nav class="flex-1 overflow-y-auto py-4">
                <a href="dashboard.php" class="flex items-center px-4 py-3 hover:bg-gray-700 transition">
                    <i class="ri-dashboard-line mr-3"></i> Dashboard
                </a>
                <a href="users.php" class="flex items-center px-4 py-3 hover:bg-gray-700 transition">
                    <i class="ri-user-line mr-3"></i> Users
                </a>
                <a href="resources.php" class="flex items-center px-4 py-3 hover:bg-gray-700 transition">
                    <i class="ri-file-line mr-3"></i> Resources
                </a>
                <a href="tutorials.php" class="flex items-center px-4 py-3 hover:bg-gray-700 transition">
                    <i class="ri-video-line mr-3"></i> Tutorials
                </a>
                <a href="manuals.php" class="flex items-center px-4 py-3 bg-gray-800 hover:bg-gray-700 transition">
                    <i class="ri-file-pdf-line mr-3"></i> User Manuals
                </a>
                <a href="faq.php" class="flex items-center px-4 py-3 hover:bg-gray-700 transition">
                    <i class="ri-question-line mr-3"></i> FAQ
                </a>
                <a href="announcements.php" class="flex items-center px-4 py-3 hover:bg-gray-700 transition">
                    <i class="ri-megaphone-line mr-3"></i> Announcements
                </a>
                <a href="../index.php" class="flex items-center px-4 py-3 hover:bg-gray-700 transition">
                    <i class="ri-home-line mr-3"></i> Back to Site
                </a>
            </nav>
            
            <div class="p-4 border-t border-gray-800">
                <div class="flex items-center space-x-3 mb-3">
                    <div class="w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center">
                        <i class="ri-user-line text-white"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium"><?php echo safeHtml($_SESSION['full_name'] ?? $_SESSION['username']); ?></p>
                        <p class="text-xs text-gray-400"><?php echo ucfirst($_SESSION['role_name']); ?></p>
                    </div>
                </div>
                <a href="../logout.php" class="flex items-center text-red-400 hover:text-red-300 transition">
                    <i class="ri-logout-box-line mr-2"></i> Logout
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <div class="p-8">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold">User Manuals</h1>
                    <button onclick="openAddModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        <i class="ri-upload-line mr-2"></i> Upload Manual
                    </button>
                </div>
                
                <?php if ($message): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4"><?php echo $message; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Version</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Size</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Downloads</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (empty($manuals)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                        No manuals found. Click "Upload Manual" to add one.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($manuals as $manual): ?>
                                    <tr>
                                        <td class="px-6 py-4 text-sm"><?php echo $manual['id']; ?></td>
                                        <td class="px-6 py-4">
                                            <div class="font-medium"><?php echo safeHtml($manual['title']); ?></div>
                                            <div class="text-xs text-gray-500"><?php echo safeHtml(substr($manual['description'] ?? '', 0, 50)); ?></div>
                                        </td>
                                        <td class="px-6 py-4 text-sm"><?php echo safeHtml($manual['version'] ?? '1.0'); ?></td>
                                        <td class="px-6 py-4 text-sm"><?php echo safeHtml($manual['file_size']); ?></td>
                                        <td class="px-6 py-4 text-sm"><?php echo number_format($manual['download_count']); ?></td>
                                        <td class="px-6 py-4 text-sm">
                                            <span class="px-2 py-1 rounded text-xs <?php echo $manual['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                <?php echo $manual['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm space-x-2">
                                            <a href="manuals.php?edit=<?php echo $manual['id']; ?>" class="text-blue-600 hover:text-blue-800">
                                                <i class="ri-edit-line"></i>
                                            </a>
                                            <button onclick="deleteManual(<?php echo $manual['id']; ?>)" class="text-red-600 hover:text-red-800">
                                                <i class="ri-delete-bin-line"></i>
                                            </button>
                                            <a href="../download-manual.php?id=<?php echo $manual['id']; ?>" target="_blank" class="text-green-600 hover:text-green-800">
                                                <i class="ri-download-line"></i>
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
    
    <!-- Add/Edit Manual Modal -->
    <div id="manualModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg w-full max-w-2xl p-6 max-h-screen overflow-y-auto">
            <h2 class="text-xl font-bold mb-4" id="modalTitle"><?php echo $editing_manual ? 'Edit Manual' : 'Upload New Manual'; ?></h2>
            
            <form method="POST" action="" enctype="multipart/form-data" id="manualForm">
                <input type="hidden" name="action" value="<?php echo $editing_manual ? 'edit' : 'add'; ?>">
                <?php if ($editing_manual): ?>
                    <input type="hidden" name="manual_id" value="<?php echo $editing_manual['id']; ?>">
                <?php endif; ?>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Title *</label>
                    <input type="text" name="title" required 
                           value="<?php echo $editing_manual ? safeHtml($editing_manual['title']) : ''; ?>" 
                           class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Description</label>
                    <textarea name="description" rows="3" 
                              class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500"><?php echo $editing_manual ? safeHtml($editing_manual['description']) : ''; ?></textarea>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Version</label>
                        <input type="text" name="version" value="<?php echo $editing_manual ? safeHtml($editing_manual['version']) : '1.0'; ?>" 
                               class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Display Order</label>
                        <input type="number" name="display_order" value="<?php echo $editing_manual ? $editing_manual['display_order'] : '0'; ?>" 
                               class="w-full border rounded-lg px-3 py-2">
                        <p class="text-xs text-gray-500 mt-1">Lower numbers appear first</p>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Upload File (PDF, DOC, DOCX) *</label>
                    <input type="file" name="manual_file" accept=".pdf,.doc,.docx" <?php echo $editing_manual ? '' : 'required'; ?> 
                           class="w-full border rounded-lg px-3 py-2">
                    <p class="text-xs text-gray-500 mt-1">Max size: 20MB. Allowed: PDF, DOC, DOCX</p>
                    <?php if ($editing_manual && $editing_manual['file_path']): ?>
                        <p class="text-xs text-green-600 mt-1">Current file: <?php echo basename($editing_manual['file_path']); ?></p>
                    <?php endif; ?>
                </div>
                
                <div class="mb-4">
                    <label class="flex items-center">
                        <input type="checkbox" name="is_active" value="1" <?php echo (!$editing_manual || $editing_manual['is_active'] == 1) ? 'checked' : ''; ?> class="mr-2">
                        <span class="text-sm font-medium">Active (visible on website)</span>
                    </label>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 border rounded-lg hover:bg-gray-50">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <?php echo $editing_manual ? 'Update Manual' : 'Upload Manual'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('manualModal').classList.remove('hidden');
            document.getElementById('manualModal').classList.add('flex');
            document.getElementById('modalTitle').textContent = 'Upload New Manual';
            document.getElementById('manualForm').reset();
        }
        
        function closeModal() {
            document.getElementById('manualModal').classList.add('hidden');
            document.getElementById('manualModal').classList.remove('flex');
        }
        
        function deleteManual(id) {
            if (confirm('Are you sure you want to delete this manual? The file will be permanently removed.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="manual_id" value="' + id + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        <?php if ($editing_manual): ?>
            window.onload = function() {
                document.getElementById('manualModal').classList.remove('hidden');
                document.getElementById('manualModal').classList.add('flex');
                document.getElementById('modalTitle').textContent = 'Edit Manual';
            };
        <?php endif; ?>
    </script>
</body>
</html>
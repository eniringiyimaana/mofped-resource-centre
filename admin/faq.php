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
$editing_faq = null;

// Handle Add/Edit/Delete FAQ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';
    $faq_id = isset($_POST['faq_id']) ? (int)$_POST['faq_id'] : 0;
    
    if ($action === 'add') {
        $question = sanitizeInput($_POST['question']);
        $answer = sanitizeInput($_POST['answer']);
        $category = sanitizeInput($_POST['category']);
        $display_order = (int)$_POST['display_order'];
        
        try {
            $stmt = $pdo->prepare("INSERT INTO faqs (question, answer, category, display_order, created_by, is_active) 
                                   VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->execute([$question, $answer, $category, $display_order, $_SESSION['user_id']]);
            $message = "FAQ added successfully!";
        } catch (PDOException $e) {
            $error = "Failed to add FAQ: " . $e->getMessage();
        }
    } elseif ($action === 'edit' && $faq_id > 0) {
        $question = sanitizeInput($_POST['question']);
        $answer = sanitizeInput($_POST['answer']);
        $category = sanitizeInput($_POST['category']);
        $display_order = (int)$_POST['display_order'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        try {
            $stmt = $pdo->prepare("UPDATE faqs SET question = ?, answer = ?, category = ?, display_order = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$question, $answer, $category, $display_order, $is_active, $faq_id]);
            $message = "FAQ updated successfully!";
        } catch (PDOException $e) {
            $error = "Failed to update FAQ: " . $e->getMessage();
        }
    } elseif ($action === 'delete') {
        $faq_id = (int)$_POST['faq_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM faqs WHERE id = ?");
            $stmt->execute([$faq_id]);
            $message = "FAQ deleted successfully!";
        } catch (PDOException $e) {
            $error = "Failed to delete FAQ: " . $e->getMessage();
        }
    } elseif ($action === 'toggle_status') {
        $faq_id = (int)$_POST['faq_id'];
        $current_status = (int)$_POST['current_status'];
        $new_status = $current_status ? 0 : 1;
        
        try {
            $stmt = $pdo->prepare("UPDATE faqs SET is_active = ? WHERE id = ?");
            $stmt->execute([$new_status, $faq_id]);
            $message = "FAQ status updated successfully!";
        } catch (PDOException $e) {
            $error = "Failed to update status";
        }
    }
}

// Get editing FAQ data
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM faqs WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing_faq = $stmt->fetch();
}

// Get all FAQs
$faqs = $pdo->query("SELECT f.*, u.username as author 
                     FROM faqs f 
                     LEFT JOIN users u ON f.created_by = u.id 
                     ORDER BY f.display_order, f.created_at DESC")->fetchAll();

// Get unique categories
$categories = $pdo->query("SELECT DISTINCT category FROM faqs WHERE category IS NOT NULL AND category != '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

$page_title = 'FAQ Management - Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
    <style>
        .faq-preview {
            max-height: 100px;
            overflow: hidden;
            position: relative;
        }
        .faq-preview::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 30px;
            background: linear-gradient(transparent, white);
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <div class="p-8">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold">FAQ Management</h1>
                    <button onclick="openAddModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        <i class="ri-add-line mr-2"></i> Add New FAQ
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
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Total FAQs</p>
                                <p class="text-2xl font-bold"><?php echo count($faqs); ?></p>
                            </div>
                            <i class="ri-question-line text-3xl text-blue-600"></i>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Categories</p>
                                <p class="text-2xl font-bold"><?php echo count($categories); ?></p>
                            </div>
                            <i class="ri-folder-line text-3xl text-green-600"></i>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Active FAQs</p>
                                <p class="text-2xl font-bold">
                                    <?php 
                                    $active = array_filter($faqs, function($f) { return $f['is_active']; });
                                    echo count($active);
                                    ?>
                                </p>
                            </div>
                            <i class="ri-checkbox-circle-line text-3xl text-purple-600"></i>
                        </div>
                    </div>
                </div>
                
                <!-- FAQs Table -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Question</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Order</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (empty($faqs)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                        <i class="ri-question-line text-4xl mb-2 block"></i>
                                        No FAQs found. Click "Add New FAQ" to create one.
                                     </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($faqs as $faq): ?>
                                    <tr>
                                        <td class="px-6 py-4 text-sm"><?php echo $faq['id']; ?></td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-medium text-gray-900"><?php echo safeHtml($faq['question']); ?></div>
                                            <div class="text-xs text-gray-500 mt-1 faq-preview">
                                                <?php echo safeHtml(substr($faq['answer'], 0, 80)); ?>...
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <span class="px-2 py-1 rounded text-xs bg-blue-100 text-blue-800">
                                                <?php echo safeHtml($faq['category'] ?: 'General'); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm"><?php echo $faq['display_order']; ?></td>
                                        <td class="px-6 py-4 text-sm">
                                            <button onclick="toggleStatus(<?php echo $faq['id']; ?>, <?php echo $faq['is_active']; ?>)" 
                                                    class="px-2 py-1 rounded text-xs <?php echo $faq['is_active'] ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-red-100 text-red-800 hover:bg-red-200'; ?>">
                                                <?php echo $faq['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </button>
                                        </td>
                                        <td class="px-6 py-4 text-sm space-x-2">
                                            <a href="faq.php?edit=<?php echo $faq['id']; ?>" class="text-blue-600 hover:text-blue-800" title="Edit">
                                                <i class="ri-edit-line"></i>
                                            </a>
                                            <button onclick="deleteFAQ(<?php echo $faq['id']; ?>)" class="text-red-600 hover:text-red-800" title="Delete">
                                                <i class="ri-delete-bin-line"></i>
                                            </button>
                                            <a href="../faq.php#faq-<?php echo $faq['id']; ?>" target="_blank" class="text-green-600 hover:text-green-800" title="View on Site">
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
    
    <!-- Add/Edit FAQ Modal -->
    <div id="faqModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg w-full max-w-2xl p-6 max-h-screen overflow-y-auto">
            <h2 class="text-xl font-bold mb-4" id="modalTitle"><?php echo $editing_faq ? 'Edit FAQ' : 'Add New FAQ'; ?></h2>
            
            <form method="POST" action="" id="faqForm">
                <input type="hidden" name="action" value="<?php echo $editing_faq ? 'edit' : 'add'; ?>">
                <?php if ($editing_faq): ?>
                    <input type="hidden" name="faq_id" value="<?php echo $editing_faq['id']; ?>">
                <?php endif; ?>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Question *</label>
                    <input type="text" name="question" required 
                           value="<?php echo $editing_faq ? safeHtml($editing_faq['question']) : ''; ?>" 
                           class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Answer *</label>
                    <textarea name="answer" rows="5" required 
                              class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500"><?php echo $editing_faq ? safeHtml($editing_faq['answer']) : ''; ?></textarea>
                    <p class="text-xs text-gray-500 mt-1">HTML tags are allowed for formatting.</p>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Category</label>
                        <input type="text" name="category" 
                               value="<?php echo $editing_faq ? safeHtml($editing_faq['category']) : ''; ?>" 
                               list="categoryOptions"
                               placeholder="e.g., Account, Resources, Downloads"
                               class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                        <datalist id="categoryOptions">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo safeHtml($cat); ?>">
                            <?php endforeach; ?>
                            <option value="Account">
                            <option value="Resources">
                            <option value="Downloads">
                            <option value="Technical Support">
                            <option value="General">
                        </datalist>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Display Order</label>
                        <input type="number" name="display_order" 
                               value="<?php echo $editing_faq ? $editing_faq['display_order'] : '0'; ?>" 
                               class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                        <p class="text-xs text-gray-500 mt-1">Lower numbers appear first</p>
                    </div>
                </div>
                
                <?php if ($editing_faq): ?>
                    <div class="mb-4">
                        <label class="flex items-center">
                            <input type="checkbox" name="is_active" value="1" <?php echo ($editing_faq['is_active'] == 1) ? 'checked' : ''; ?> class="mr-2">
                            <span class="text-sm font-medium">Active (visible on website)</span>
                        </label>
                    </div>
                <?php endif; ?>
                
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 border rounded-lg hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <?php echo $editing_faq ? 'Update FAQ' : 'Add FAQ'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('faqModal').classList.remove('hidden');
            document.getElementById('faqModal').classList.add('flex');
            document.getElementById('modalTitle').textContent = 'Add New FAQ';
            document.getElementById('faqForm').reset();
        }
        
        function closeModal() {
            document.getElementById('faqModal').classList.add('hidden');
            document.getElementById('faqModal').classList.remove('flex');
        }
        
        function deleteFAQ(id) {
            if (confirm('Are you sure you want to delete this FAQ? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="faq_id" value="' + id + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function toggleStatus(id, currentStatus) {
            const newStatus = currentStatus ? 'Inactive' : 'Active';
            if (confirm('Are you sure you want to make this FAQ ' + newStatus + '?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="toggle_status"><input type="hidden" name="faq_id" value="' + id + '"><input type="hidden" name="current_status" value="' + currentStatus + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        <?php if ($editing_faq): ?>
            window.onload = function() {
                document.getElementById('faqModal').classList.remove('hidden');
                document.getElementById('faqModal').classList.add('flex');
            };
        <?php endif; ?>
        
        // Auto-expand textarea as user types
        document.querySelectorAll('textarea').forEach(textarea => {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
        });
    </script>
</body>
</html>
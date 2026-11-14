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
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'resources';

// ============ RESOURCE MANAGEMENT ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resource_action'])) {
    $action = $_POST['resource_action'];
    
    if ($action === 'add') {
        $title = sanitizeInput($_POST['title']);
        $slug = strtolower(str_replace(' ', '-', preg_replace('/[^a-zA-Z0-9 ]/', '', $title)));
        $description = sanitizeInput($_POST['description']);
        $author = sanitizeInput($_POST['author']);
        $publication_year = !empty($_POST['publication_year']) ? (int)$_POST['publication_year'] : null;
        $category_id = (int)$_POST['category_id'];
        
        // Handle file upload
        $file_path = '';
        if (isset($_FILES['resource_file']) && $_FILES['resource_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['resource_file'];
            $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (in_array($extension, $allowed) && $file['size'] <= 10485760) {
                $upload_dir = '../assets/uploads/resources/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $file['name']);
                if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                    $file_path = $filename;
                }
            }
        }
        
        try {
            $stmt = $pdo->prepare("INSERT INTO resources (title, slug, description, author, publication_year, category_id, file_path, uploaded_by, is_active) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$title, $slug, $description, $author, $publication_year, $category_id, $file_path, $_SESSION['user_id']]);
            $message = "Resource added successfully!";
        } catch (PDOException $e) {
            $error = "Failed to add resource: " . $e->getMessage();
        }
    } elseif ($action === 'delete') {
        $resource_id = (int)$_POST['resource_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM resources WHERE id = ?");
            $stmt->execute([$resource_id]);
            $message = "Resource deleted successfully!";
        } catch (PDOException $e) {
            $error = "Failed to delete resource";
        }
    } elseif ($action === 'toggle_featured') {
        $resource_id = (int)$_POST['resource_id'];
        $current = (int)$_POST['current'];
        $new = $current ? 0 : 1;
        try {
            $stmt = $pdo->prepare("UPDATE resources SET is_featured = ? WHERE id = ?");
            $stmt->execute([$new, $resource_id]);
            $message = "Resource featured status updated!";
        } catch (PDOException $e) {
            $error = "Failed to update status";
        }
    }
}

// ============ CATEGORY MANAGEMENT ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['category_action'])) {
    $action = $_POST['category_action'];
    
    if ($action === 'add') {
        $name = sanitizeInput($_POST['name']);
        $slug = strtolower(str_replace(' ', '-', preg_replace('/[^a-zA-Z0-9 ]/', '', $name)));
        $description = sanitizeInput($_POST['cat_description']);
        $icon = sanitizeInput($_POST['icon']);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO resource_categories (name, slug, description, icon_class, is_active) VALUES (?, ?, ?, ?, 1)");
            $stmt->execute([$name, $slug, $description, $icon]);
            $message = "Category added successfully!";
        } catch (PDOException $e) {
            $error = "Failed to add category: " . $e->getMessage();
        }
    } elseif ($action === 'edit') {
        $category_id = (int)$_POST['category_id'];
        $name = sanitizeInput($_POST['name']);
        $slug = strtolower(str_replace(' ', '-', preg_replace('/[^a-zA-Z0-9 ]/', '', $name)));
        $description = sanitizeInput($_POST['cat_description']);
        $icon = sanitizeInput($_POST['icon']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        try {
            $stmt = $pdo->prepare("UPDATE resource_categories SET name = ?, slug = ?, description = ?, icon_class = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$name, $slug, $description, $icon, $is_active, $category_id]);
            $message = "Category updated successfully!";
        } catch (PDOException $e) {
            $error = "Failed to update category: " . $e->getMessage();
        }
    } elseif ($action === 'delete') {
        $category_id = (int)$_POST['category_id'];
        
        // Check if category has resources
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM resources WHERE category_id = ?");
        $stmt->execute([$category_id]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            $error = "Cannot delete category. It has $count resource(s) assigned to it. Please reassign or delete those resources first.";
        } else {
            try {
                $stmt = $pdo->prepare("DELETE FROM resource_categories WHERE id = ?");
                $stmt->execute([$category_id]);
                $message = "Category deleted successfully!";
            } catch (PDOException $e) {
                $error = "Failed to delete category";
            }
        }
    }
}

// Get editing category data
$editing_category = null;
if (isset($_GET['edit_category'])) {
    $stmt = $pdo->prepare("SELECT * FROM resource_categories WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_category']]);
    $editing_category = $stmt->fetch();
    $active_tab = 'categories';
}

// Get all resources
$resources = $pdo->query("SELECT r.*, rc.name as category_name, rc.icon_class 
                          FROM resources r 
                          LEFT JOIN resource_categories rc ON r.category_id = rc.id 
                          ORDER BY r.created_at DESC")->fetchAll();

// Get all categories
$categories = $pdo->query("SELECT c.*, COUNT(r.id) as resource_count 
                           FROM resource_categories c 
                           LEFT JOIN resources r ON c.id = r.category_id 
                           GROUP BY c.id 
                           ORDER BY c.display_order, c.name")->fetchAll();

$page_title = 'Resources & Categories Management - Admin';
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
                <h1 class="text-2xl font-bold mb-6">Resources & Categories Management</h1>
                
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
                
                <!-- Tabs -->
                <div class="border-b border-gray-200 mb-6">
                    <ul class="flex flex-wrap -mb-px">
                        <li class="mr-2">
                            <a href="?tab=resources" class="inline-block py-2 px-4 text-sm font-medium <?php echo $active_tab == 'resources' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                <i class="ri-file-line mr-1"></i> Resources
                            </a>
                        </li>
                        <li class="mr-2">
                            <a href="?tab=categories" class="inline-block py-2 px-4 text-sm font-medium <?php echo $active_tab == 'categories' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                <i class="ri-folder-line mr-1"></i> Categories
                            </a>
                        </li>
                    </ul>
                </div>
                
                <!-- Resources Tab -->
                <?php if ($active_tab == 'resources'): ?>
                <div>
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-semibold">All Resources</h2>
                        <button onclick="openResourceModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                            <i class="ri-add-line mr-2"></i> Add New Resource
                        </button>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Year</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Downloads</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Featured</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($resources)): ?>
                                    <tr>
                                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                            No resources found. Click "Add New Resource" to upload one.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($resources as $resource): ?>
                                        <tr>
                                            <td class="px-6 py-4 text-sm"><?php echo $resource['id']; ?></td>
                                            <td class="px-6 py-4">
                                                <div class="text-sm font-medium text-gray-900"><?php echo safeHtml(substr($resource['title'], 0, 50)); ?></div>
                                                <div class="text-xs text-gray-500"><?php echo safeHtml(substr($resource['description'] ?? '', 0, 60)); ?></div>
                                            </td>
                                            <td class="px-6 py-4 text-sm">
                                                <span class="px-2 py-1 rounded text-xs bg-blue-100 text-blue-800">
                                                    <?php echo safeHtml($resource['category_name'] ?? 'Uncategorized'); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-sm"><?php echo $resource['publication_year'] ?? '-'; ?></td>
                                            <td class="px-6 py-4 text-sm"><?php echo number_format($resource['download_count']); ?></td>
                                            <td class="px-6 py-4 text-sm">
                                                <button onclick="toggleFeatured(<?php echo $resource['id']; ?>, <?php echo $resource['is_featured']; ?>)" 
                                                        class="px-2 py-1 rounded text-xs <?php echo $resource['is_featured'] ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-600'; ?>">
                                                    <i class="ri-star-<?php echo $resource['is_featured'] ? 'fill' : 'line'; ?> mr-1"></i>
                                                    <?php echo $resource['is_featured'] ? 'Featured' : 'Not Featured'; ?>
                                                </button>
                                            </td>
                                            <td class="px-6 py-4 text-sm space-x-2">
                                                <button onclick="deleteResource(<?php echo $resource['id']; ?>)" class="text-red-600 hover:text-red-800">
                                                    <i class="ri-delete-bin-line"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Categories Tab -->
                <?php if ($active_tab == 'categories'): ?>
                <div>
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-semibold">Resource Categories</h2>
                        <button onclick="openCategoryModal()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
                            <i class="ri-add-line mr-2"></i> Add New Category
                        </button>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($categories as $category): ?>
                            <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition">
                                <div class="p-6">
                                    <div class="flex items-center justify-between mb-3">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                                <i class="ri-<?php echo $category['icon_class'] ?? 'folder-line'; ?> text-xl text-blue-600"></i>
                                            </div>
                                            <h3 class="font-semibold text-lg"><?php echo safeHtml($category['name']); ?></h3>
                                        </div>
                                        <span class="px-2 py-1 rounded text-xs <?php echo $category['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                            <?php echo $category['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </div>
                                    <p class="text-gray-600 text-sm mb-3"><?php echo safeHtml(substr($category['description'] ?? '', 0, 100)); ?></p>
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="text-gray-500">
                                            <i class="ri-file-line mr-1"></i> <?php echo $category['resource_count']; ?> resources
                                        </span>
                                        <div class="space-x-2">
                                            <a href="?edit_category=<?php echo $category['id']; ?>&tab=categories" class="text-blue-600 hover:text-blue-800">
                                                <i class="ri-edit-line"></i> Edit
                                            </a>
                                            <button onclick="deleteCategory(<?php echo $category['id']; ?>)" class="text-red-600 hover:text-red-800">
                                                <i class="ri-delete-bin-line"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Resource Modal -->
    <div id="resourceModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg w-full max-w-2xl p-6 max-h-screen overflow-y-auto">
            <h2 class="text-xl font-bold mb-4">Add New Resource</h2>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="resource_action" value="add">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Title *</label>
                    <input type="text" name="title" required class="w-full border rounded-lg px-3 py-2">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Description</label>
                    <textarea name="description" rows="3" class="w-full border rounded-lg px-3 py-2"></textarea>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Author</label>
                        <input type="text" name="author" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Publication Year</label>
                        <input type="number" name="publication_year" class="w-full border rounded-lg px-3 py-2">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Category</label>
                    <select name="category_id" required class="w-full border rounded-lg px-3 py-2">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                            <?php if ($category['is_active']): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo safeHtml($category['name']); ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">File (PDF, DOC, etc.)</label>
                    <input type="file" name="resource_file" accept=".pdf,.doc,.docx,.xls,.xlsx" class="w-full border rounded-lg px-3 py-2">
                    <p class="text-xs text-gray-500 mt-1">Max size: 10MB</p>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeResourceModal()" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Add Resource</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Category Modal -->
    <div id="categoryModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg w-full max-w-md p-6">
            <h2 class="text-xl font-bold mb-4"><?php echo $editing_category ? 'Edit Category' : 'Add New Category'; ?></h2>
            <form method="POST" action="">
                <input type="hidden" name="category_action" value="<?php echo $editing_category ? 'edit' : 'add'; ?>">
                <?php if ($editing_category): ?>
                    <input type="hidden" name="category_id" value="<?php echo $editing_category['id']; ?>">
                <?php endif; ?>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Category Name *</label>
                    <input type="text" name="name" required value="<?php echo $editing_category ? safeHtml($editing_category['name']) : ''; ?>" class="w-full border rounded-lg px-3 py-2">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Description</label>
                    <textarea name="cat_description" rows="3" class="w-full border rounded-lg px-3 py-2"><?php echo $editing_category ? safeHtml($editing_category['description']) : ''; ?></textarea>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Icon Class</label>
                    <select name="icon" class="w-full border rounded-lg px-3 py-2">
                        <option value="folder-line" <?php echo ($editing_category && $editing_category['icon_class'] == 'folder-line') ? 'selected' : ''; ?>>📁 Folder</option>
                        <option value="file-line" <?php echo ($editing_category && $editing_category['icon_class'] == 'file-line') ? 'selected' : ''; ?>>📄 File</option>
                        <option value="bar-chart-line" <?php echo ($editing_category && $editing_category['icon_class'] == 'bar-chart-line') ? 'selected' : ''; ?>>📊 Chart</option>
                        <option value="money-dollar-circle-line" <?php echo ($editing_category && $editing_category['icon_class'] == 'money-dollar-circle-line') ? 'selected' : ''; ?>>💰 Finance</option>
                        <option value="government-line" <?php echo ($editing_category && $editing_category['icon_class'] == 'government-line') ? 'selected' : ''; ?>>🏛️ Government</option>
                        <option value="book-open-line" <?php echo ($editing_category && $editing_category['icon_class'] == 'book-open-line') ? 'selected' : ''; ?>>📚 Book</option>
                    </select>
                </div>
                
                <?php if ($editing_category): ?>
                    <div class="mb-4">
                        <label class="flex items-center">
                            <input type="checkbox" name="is_active" value="1" <?php echo ($editing_category['is_active'] == 1) ? 'checked' : ''; ?> class="mr-2">
                            <span class="text-sm font-medium">Active (visible on website)</span>
                        </label>
                    </div>
                <?php endif; ?>
                
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeCategoryModal()" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg"><?php echo $editing_category ? 'Update Category' : 'Add Category'; ?></button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openResourceModal() {
            document.getElementById('resourceModal').classList.remove('hidden');
            document.getElementById('resourceModal').classList.add('flex');
        }
        
        function closeResourceModal() {
            document.getElementById('resourceModal').classList.add('hidden');
            document.getElementById('resourceModal').classList.remove('flex');
        }
        
        function openCategoryModal() {
            document.getElementById('categoryModal').classList.remove('hidden');
            document.getElementById('categoryModal').classList.add('flex');
        }
        
        function closeCategoryModal() {
            document.getElementById('categoryModal').classList.add('hidden');
            document.getElementById('categoryModal').classList.remove('flex');
        }
        
        function deleteResource(id) {
            if (confirm('Are you sure you want to delete this resource?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="resource_action" value="delete"><input type="hidden" name="resource_id" value="' + id + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function deleteCategory(id) {
            if (confirm('Are you sure you want to delete this category? This will not delete resources in this category.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="category_action" value="delete"><input type="hidden" name="category_id" value="' + id + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function toggleFeatured(id, current) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type="hidden" name="resource_action" value="toggle_featured"><input type="hidden" name="resource_id" value="' + id + '"><input type="hidden" name="current" value="' + current + '">';
            document.body.appendChild(form);
            form.submit();
        }
        
        <?php if ($editing_category): ?>
            window.onload = function() {
                document.getElementById('categoryModal').classList.remove('hidden');
                document.getElementById('categoryModal').classList.add('flex');
            };
        <?php endif; ?>
    </script>
</body>
</html>
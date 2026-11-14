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
$editing_tutorial = null;

// Handle Add/Edit Tutorial
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';
    $tutorial_id = isset($_POST['tutorial_id']) ? (int)$_POST['tutorial_id'] : 0;
    
    $title = sanitizeInput($_POST['title']);
    $slug = strtolower(str_replace(' ', '-', preg_replace('/[^a-zA-Z0-9 ]/', '', $title)));
    $description = sanitizeInput($_POST['description']);
    $content = sanitizeInput($_POST['content']);
    $tutorial_type = sanitizeInput($_POST['tutorial_type']);
    $video_url = sanitizeInput($_POST['video_url'] ?? '');
    $duration = sanitizeInput($_POST['duration'] ?? '');
    $display_order = (int)$_POST['display_order'];
    
    // Handle file upload for PDF tutorials
    $file_path = '';
    if ($tutorial_type === 'pdf' && isset($_FILES['tutorial_file']) && $_FILES['tutorial_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['tutorial_file'];
        $allowed = ['pdf'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (in_array($extension, $allowed) && $file['size'] <= 10485760) {
            $upload_dir = '../assets/uploads/tutorials/';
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
        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO tutorials (title, slug, description, content, tutorial_type, video_url, file_path, duration, display_order, created_by) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $slug, $description, $content, $tutorial_type, $video_url, $file_path, $duration, $display_order, $_SESSION['user_id']]);
            $message = "Tutorial added successfully!";
        } elseif ($action === 'edit' && $tutorial_id > 0) {
            if ($file_path) {
                $stmt = $pdo->prepare("UPDATE tutorials SET title=?, slug=?, description=?, content=?, tutorial_type=?, video_url=?, file_path=?, duration=?, display_order=? WHERE id=?");
                $stmt->execute([$title, $slug, $description, $content, $tutorial_type, $video_url, $file_path, $duration, $display_order, $tutorial_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE tutorials SET title=?, slug=?, description=?, content=?, tutorial_type=?, video_url=?, duration=?, display_order=? WHERE id=?");
                $stmt->execute([$title, $slug, $description, $content, $tutorial_type, $video_url, $duration, $display_order, $tutorial_id]);
            }
            $message = "Tutorial updated successfully!";
        } elseif ($action === 'delete') {
            $tutorial_id = (int)$_POST['tutorial_id'];
            $stmt = $pdo->prepare("DELETE FROM tutorials WHERE id = ?");
            $stmt->execute([$tutorial_id]);
            $message = "Tutorial deleted successfully!";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get editing tutorial data
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM tutorials WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing_tutorial = $stmt->fetch();
}

// Get all tutorials
$tutorials = $pdo->query("SELECT t.*, u.username as author 
                          FROM tutorials t 
                          LEFT JOIN users u ON t.created_by = u.id 
                          ORDER BY t.display_order, t.created_at DESC")->fetchAll();

$page_title = 'Tutorials Management - Admin';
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
        .preview-box {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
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
                    <h1 class="text-2xl font-bold">Tutorials Management</h1>
                    <button onclick="openAddModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        <i class="ri-add-line mr-2"></i> Add New Tutorial
                    </button>
                </div>
                
                <?php if ($message): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4"><?php echo $message; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Tutorials List -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Order</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (empty($tutorials)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                        No tutorials found. Click "Add New Tutorial" to create one.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($tutorials as $tutorial): ?>
                                    <tr>
                                        <td class="px-6 py-4 text-sm"><?php echo $tutorial['id']; ?></td>
                                        <td class="px-6 py-4 text-sm">
                                            <div class="font-medium"><?php echo htmlspecialchars($tutorial['title']); ?></div>
                                            <div class="text-xs text-gray-500"><?php echo htmlspecialchars(substr($tutorial['description'], 0, 50)); ?>...</div>
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <span class="px-2 py-1 rounded text-xs <?php 
                                                echo $tutorial['tutorial_type'] == 'video' ? 'bg-red-100 text-red-800' : 
                                                    ($tutorial['tutorial_type'] == 'pdf' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'); 
                                            ?>">
                                                <i class="ri-<?php echo $tutorial['tutorial_type'] == 'video' ? 'video-line' : ($tutorial['tutorial_type'] == 'pdf' ? 'file-pdf-line' : 'file-text-line'); ?> mr-1"></i>
                                                <?php echo ucfirst($tutorial['tutorial_type']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm"><?php echo $tutorial['display_order']; ?></td>
                                        <td class="px-6 py-4 text-sm">
                                            <span class="px-2 py-1 rounded text-xs <?php echo $tutorial['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                <?php echo $tutorial['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm space-x-2">
                                            <a href="tutorials.php?edit=<?php echo $tutorial['id']; ?>" class="text-blue-600 hover:text-blue-800">
                                                <i class="ri-edit-line"></i>
                                            </a>
                                            <button onclick="deleteTutorial(<?php echo $tutorial['id']; ?>)" class="text-red-600 hover:text-red-800">
                                                <i class="ri-delete-bin-line"></i>
                                            </button>
                                            <a href="../tutorial-detail.php?id=<?php echo $tutorial['id']; ?>" target="_blank" class="text-green-600 hover:text-green-800">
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
    
    <!-- Add/Edit Tutorial Modal -->
    <div id="tutorialModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg w-full max-w-4xl p-6 max-h-screen overflow-y-auto">
            <h2 class="text-xl font-bold mb-4" id="modalTitle"><?php echo $editing_tutorial ? 'Edit Tutorial' : 'Add New Tutorial'; ?></h2>
            
            <form method="POST" action="" enctype="multipart/form-data" id="tutorialForm">
                <input type="hidden" name="action" value="<?php echo $editing_tutorial ? 'edit' : 'add'; ?>">
                <?php if ($editing_tutorial): ?>
                    <input type="hidden" name="tutorial_id" value="<?php echo $editing_tutorial['id']; ?>">
                <?php endif; ?>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Tutorial Title *</label>
                    <input type="text" name="title" required value="<?php echo $editing_tutorial ? htmlspecialchars($editing_tutorial['title']) : ''; ?>" class="w-full border rounded-lg px-3 py-2">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Description</label>
                    <textarea name="description" rows="2" class="w-full border rounded-lg px-3 py-2"><?php echo $editing_tutorial ? htmlspecialchars($editing_tutorial['description']) : ''; ?></textarea>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Tutorial Type *</label>
                    <select name="tutorial_type" id="tutorialType" required class="w-full border rounded-lg px-3 py-2" onchange="toggleTutorialFields()">
                        <option value="text" <?php echo ($editing_tutorial && $editing_tutorial['tutorial_type'] == 'text') ? 'selected' : ''; ?>>Text Tutorial</option>
                        <option value="video" <?php echo ($editing_tutorial && $editing_tutorial['tutorial_type'] == 'video') ? 'selected' : ''; ?>>Video Tutorial</option>
                        <option value="pdf" <?php echo ($editing_tutorial && $editing_tutorial['tutorial_type'] == 'pdf') ? 'selected' : ''; ?>>PDF Document</option>
                    </select>
                </div>
                
                <!-- Text Content Field -->
                <div id="textContentField" class="mb-4" style="display: <?php echo (!$editing_tutorial || $editing_tutorial['tutorial_type'] == 'text') ? 'block' : 'none'; ?>">
                    <label class="block text-sm font-medium mb-1">Content *</label>
                    <textarea name="content" rows="10" class="w-full border rounded-lg px-3 py-2 font-mono text-sm"><?php echo $editing_tutorial ? htmlspecialchars($editing_tutorial['content']) : ''; ?></textarea>
                    <p class="text-xs text-gray-500 mt-1">Write your tutorial content here. HTML tags are allowed.</p>
                </div>
                
                <!-- Video URL Field -->
                <div id="videoUrlField" class="mb-4" style="display: <?php echo ($editing_tutorial && $editing_tutorial['tutorial_type'] == 'video') ? 'block' : 'none'; ?>">
                    <label class="block text-sm font-medium mb-1">YouTube/Video URL</label>
                    <input type="url" name="video_url" value="<?php echo $editing_tutorial ? htmlspecialchars($editing_tutorial['video_url']) : ''; ?>" placeholder="https://www.youtube.com/watch?v=..." class="w-full border rounded-lg px-3 py-2">
                    <p class="text-xs text-gray-500 mt-1">Enter the full URL of your video (YouTube, Vimeo, etc.)</p>
                    
                    <?php if ($editing_tutorial && $editing_tutorial['video_url']): ?>
                        <div class="preview-box mt-2">
                            <p class="text-sm font-medium mb-2">Preview:</p>
                            <div class="aspect-w-16 aspect-h-9">
                                <iframe src="<?php echo str_replace('watch?v=', 'embed/', $editing_tutorial['video_url']); ?>" class="w-full h-48 rounded"></iframe>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- PDF File Field -->
                <div id="pdfFileField" class="mb-4" style="display: <?php echo ($editing_tutorial && $editing_tutorial['tutorial_type'] == 'pdf') ? 'block' : 'none'; ?>">
                    <label class="block text-sm font-medium mb-1">PDF File</label>
                    <input type="file" name="tutorial_file" accept=".pdf" class="w-full border rounded-lg px-3 py-2">
                    <p class="text-xs text-gray-500 mt-1">Upload PDF document (Max 10MB)</p>
                    <?php if ($editing_tutorial && $editing_tutorial['file_path']): ?>
                        <div class="mt-2 text-sm text-green-600">
                            <i class="ri-file-pdf-line mr-1"></i> Current file: <?php echo basename($editing_tutorial['file_path']); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Duration (e.g., 10:30)</label>
                        <input type="text" name="duration" value="<?php echo $editing_tutorial ? htmlspecialchars($editing_tutorial['duration']) : ''; ?>" placeholder="MM:SS" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Display Order</label>
                        <input type="number" name="display_order" value="<?php echo $editing_tutorial ? $editing_tutorial['display_order'] : '0'; ?>" class="w-full border rounded-lg px-3 py-2">
                        <p class="text-xs text-gray-500 mt-1">Lower numbers appear first</p>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg"><?php echo $editing_tutorial ? 'Update Tutorial' : 'Add Tutorial'; ?></button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('tutorialModal').classList.remove('hidden');
            document.getElementById('tutorialModal').classList.add('flex');
            document.getElementById('modalTitle').textContent = 'Add New Tutorial';
            document.getElementById('tutorialForm').reset();
            toggleTutorialFields();
        }
        
        function closeModal() {
            document.getElementById('tutorialModal').classList.add('hidden');
            document.getElementById('tutorialModal').classList.remove('flex');
        }
        
        function toggleTutorialFields() {
            const type = document.getElementById('tutorialType').value;
            document.getElementById('textContentField').style.display = type === 'text' ? 'block' : 'none';
            document.getElementById('videoUrlField').style.display = type === 'video' ? 'block' : 'none';
            document.getElementById('pdfFileField').style.display = type === 'pdf' ? 'block' : 'none';
        }
        
        function deleteTutorial(id) {
            if (confirm('Are you sure you want to delete this tutorial?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="tutorial_id" value="' + id + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        <?php if ($editing_tutorial): ?>
            window.onload = function() {
                document.getElementById('tutorialModal').classList.remove('hidden');
                document.getElementById('tutorialModal').classList.add('flex');
            };
        <?php endif; ?>
        
        // Video URL preview
        document.querySelector('input[name="video_url"]')?.addEventListener('change', function() {
            const url = this.value;
            if (url.includes('youtube.com') || url.includes('youtu.be')) {
                const embedUrl = url.replace('watch?v=', 'embed/').replace('youtu.be/', 'youtube.com/embed/');
                // Could add live preview here
            }
        });
    </script>
</body>
</html>
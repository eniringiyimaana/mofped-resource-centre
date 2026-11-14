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
    die("Database connection failed");
}

function safeHtml($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

$message = '';
$error = '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'pending';

// Handle request status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = (int)$_POST['request_id'];
    $status = $_POST['status'];
    $notes = $_POST['notes'] ?? '';
    
    try {
        $stmt = $pdo->prepare("UPDATE document_requests SET status = ?, approved_by = ?, approved_at = NOW(), notes = ? WHERE id = ?");
        $stmt->execute([$status, $_SESSION['user_id'], $notes, $request_id]);
        $message = "Request status updated successfully!";
    } catch (PDOException $e) {
        $error = "Failed to update status";
    }
}

// Get requests
$sql = "SELECT r.*, u.username, u.email, u.full_name 
        FROM document_requests r 
        LEFT JOIN users u ON r.user_id = u.id";
if ($status_filter != 'all') {
    $sql .= " WHERE r.status = ?";
    $stmt = $pdo->prepare($sql . " ORDER BY 
        CASE r.urgency_level 
            WHEN 'high' THEN 1 
            WHEN 'medium' THEN 2 
            ELSE 3 
        END, r.created_at DESC");
    $stmt->execute([$status_filter]);
} else {
    $stmt = $pdo->prepare($sql . " ORDER BY 
        CASE r.status 
            WHEN 'pending' THEN 1 
            WHEN 'approved' THEN 2 
            ELSE 3 
        END,
        CASE r.urgency_level 
            WHEN 'high' THEN 1 
            WHEN 'medium' THEN 2 
            ELSE 3 
        END, r.created_at DESC");
    $stmt->execute();
}
$requests = $stmt->fetchAll();

// Get counts
$stmt = $pdo->query("SELECT COUNT(*) FROM document_requests WHERE status = 'pending'");
$pending = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM document_requests WHERE status = 'approved'");
$approved = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM document_requests");
$total = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Requests - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="flex-1 overflow-y-auto">
            <div class="p-8">
                <h1 class="text-2xl font-bold mb-6">Document Requests</h1>
                
                <?php if ($message): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <!-- Stats -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="bg-yellow-50 rounded-lg shadow p-4">
                        <p class="text-yellow-600 text-sm">Pending</p>
                        <p class="text-2xl font-bold text-yellow-700"><?php echo $pending; ?></p>
                    </div>
                    <div class="bg-green-50 rounded-lg shadow p-4">
                        <p class="text-green-600 text-sm">Approved</p>
                        <p class="text-2xl font-bold text-green-700"><?php echo $approved; ?></p>
                    </div>
                    <div class="bg-blue-50 rounded-lg shadow p-4">
                        <p class="text-blue-600 text-sm">Total</p>
                        <p class="text-2xl font-bold text-blue-700"><?php echo $total; ?></p>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="bg-white rounded-lg shadow p-4 mb-6">
                    <div class="flex gap-2">
                        <a href="?status=all" class="px-3 py-1 rounded <?php echo $status_filter == 'all' ? 'bg-blue-600 text-white' : 'bg-gray-200'; ?>">All</a>
                        <a href="?status=pending" class="px-3 py-1 rounded <?php echo $status_filter == 'pending' ? 'bg-yellow-600 text-white' : 'bg-gray-200'; ?>">Pending</a>
                        <a href="?status=approved" class="px-3 py-1 rounded <?php echo $status_filter == 'approved' ? 'bg-green-600 text-white' : 'bg-gray-200'; ?>">Approved</a>
                        <a href="?status=rejected" class="px-3 py-1 rounded <?php echo $status_filter == 'rejected' ? 'bg-red-600 text-white' : 'bg-gray-200'; ?>">Rejected</a>
                        <a href="?status=fulfilled" class="px-3 py-1 rounded <?php echo $status_filter == 'fulfilled' ? 'bg-purple-600 text-white' : 'bg-gray-200'; ?>">Fulfilled</a>
                    </div>
                </div>
                
                <!-- Requests Table -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Document</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Urgency</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $req): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm">#<?php echo $req['id']; ?></td>
                                <td class="px-6 py-4">
                                    <div class="font-medium"><?php echo safeHtml($req['full_name'] ?? $req['username'] ?? 'Guest'); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo safeHtml($req['email']); ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-medium"><?php echo safeHtml($req['title']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo $req['author'] ? 'By: ' . safeHtml($req['author']) : ''; ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 rounded text-xs <?php
                                        echo $req['urgency_level'] == 'high' ? 'bg-red-100 text-red-800' :
                                            ($req['urgency_level'] == 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800');
                                    ?>">
                                        <?php echo ucfirst($req['urgency_level']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 rounded text-xs <?php
                                        echo $req['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' :
                                            ($req['status'] == 'approved' ? 'bg-green-100 text-green-800' :
                                            ($req['status'] == 'rejected' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800'));
                                    ?>">
                                        <?php echo ucfirst($req['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <button onclick="showRequestModal(<?php echo htmlspecialchars(json_encode($req)); ?>)" 
                                            class="text-blue-600 hover:text-blue-800">
                                        <i class="ri-eye-line"></i> View
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Request Modal -->
    <div id="requestModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg w-full max-w-2xl p-6 max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold">Request Details</h2>
                <button onclick="closeModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="ri-close-line text-2xl"></i>
                </button>
            </div>
            <div id="modalContent"></div>
        </div>
    </div>
    
    <script>
        function showRequestModal(req) {
            const modal = document.getElementById('requestModal');
            const content = document.getElementById('modalContent');
            
            content.innerHTML = `
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-sm text-gray-500">Request ID</label>
                            <p class="font-medium">#${req.id}</p>
                        </div>
                        <div>
                            <label class="text-sm text-gray-500">Submitted</label>
                            <p class="font-medium">${new Date(req.created_at).toLocaleDateString()}</p>
                        </div>
                        <div>
                            <label class="text-sm text-gray-500">User</label>
                            <p class="font-medium">${req.full_name || req.username || 'Guest'}</p>
                            <p class="text-xs text-gray-500">${req.email || 'No email'}</p>
                        </div>
                        <div>
                            <label class="text-sm text-gray-500">Urgency</label>
                            <p class="font-medium capitalize">${req.urgency_level}</p>
                        </div>
                    </div>
                    
                    <div>
                        <label class="text-sm text-gray-500">Document Title</label>
                        <p class="font-medium">${req.title}</p>
                    </div>
                    
                    ${req.author ? `
                    <div>
                        <label class="text-sm text-gray-500">Author</label>
                        <p>${req.author}</p>
                    </div>
                    ` : ''}
                    
                    ${req.publication_year ? `
                    <div>
                        <label class="text-sm text-gray-500">Publication Year</label>
                        <p>${req.publication_year}</p>
                    </div>
                    ` : ''}
                    
                    <div>
                        <label class="text-sm text-gray-500">Reason</label>
                        <div class="bg-gray-50 rounded-lg p-3 text-sm">
                            ${req.reason}
                        </div>
                    </div>
                    
                    <form method="POST" action="" class="space-y-4">
                        <input type="hidden" name="request_id" value="${req.id}">
                        <div>
                            <label class="block text-sm font-medium mb-1">Update Status</label>
                            <select name="status" class="w-full border rounded-lg px-3 py-2">
                                <option value="pending" ${req.status === 'pending' ? 'selected' : ''}>Pending</option>
                                <option value="approved" ${req.status === 'approved' ? 'selected' : ''}>Approved</option>
                                <option value="rejected" ${req.status === 'rejected' ? 'selected' : ''}>Rejected</option>
                                <option value="fulfilled" ${req.status === 'fulfilled' ? 'selected' : ''}>Fulfilled</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Admin Notes</label>
                            <textarea name="notes" rows="3" class="w-full border rounded-lg px-3 py-2" placeholder="Add notes about this request...">${req.notes || ''}</textarea>
                        </div>
                        <div class="flex justify-end space-x-3">
                            <button type="button" onclick="closeModal()" class="px-4 py-2 border rounded-lg">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Update Request</button>
                        </div>
                    </form>
                </div>
            `;
            
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        
        function closeModal() {
            const modal = document.getElementById('requestModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
</body>
</html>
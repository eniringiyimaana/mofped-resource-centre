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

// Safely get session variables with defaults
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$username = isset($_SESSION['username']) ? $_SESSION['username'] : null;
$role_name = isset($_SESSION['role_name']) ? $_SESSION['role_name'] : null;
$full_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : null;

// Check if user is logged in
if (!$user_id) {
    header('Location: login.php?redirect=request-document.php');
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
$success = false;
$current_page = 'request-document';

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get pre-filled title if provided
$prefilled_title = isset($_GET['title']) ? sanitizeInput($_GET['title']) : '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title']);
    $author = sanitizeInput($_POST['author'] ?? '');
    $publication_year = !empty($_POST['publication_year']) ? (int)$_POST['publication_year'] : null;
    $isbn = sanitizeInput($_POST['isbn'] ?? '');
    $reason = sanitizeInput($_POST['reason']);
    $urgency_level = sanitizeInput($_POST['urgency_level']);
    
    // Validate
    $errors = [];
    if (empty($title)) $errors[] = 'Document title is required';
    if (empty($reason)) $errors[] = 'Please provide a reason for your request';
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO document_requests (user_id, title, author, publication_year, isbn, reason, urgency_level, status) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$user_id, $title, $author, $publication_year, $isbn, $reason, $urgency_level]);
            
            $success = true;
            $message = "Your document request has been submitted successfully! Our librarians will process it within 48 hours.";
            
            // Clear form
            $prefilled_title = '';
        } catch (PDOException $e) {
            $error = "Failed to submit request. Please try again.";
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Get user's recent requests
$stmt = $pdo->prepare("SELECT * FROM document_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$recent_requests = $stmt->fetchAll();

$page_title = 'Request Document - MoFPED Resource Centre';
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
                    <a href="index.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium <?php echo $current_page == 'home' ? 'text-blue-600 border-b-2 border-blue-600' : ''; ?>">
                        Home
                    </a>
                    <a href="about.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">
                        About
                    </a>
                    <a href="resources.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium <?php echo $current_page == 'resources' ? 'text-blue-600 border-b-2 border-blue-600' : ''; ?>">
                        Resources
                    </a>
                    <a href="user-guide.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">
                        User Guide
                    </a>
                    <a href="tutorials.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">
                        Tutorials
                    </a>
                    <a href="faq.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">
                        FAQ
                    </a>
                    <a href="contact.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">
                        Contact
                    </a>
                    <a href="announcements.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">
                        Announcements
                    </a>
                </div>
            </div>
            <div class="flex items-center space-x-4">
                <?php if ($user_id): ?>
                    <div class="relative group">
                        <button class="flex items-center space-x-2 text-gray-700 hover:text-blue-600">
                            <i class="ri-user-line text-xl"></i>
                            <span><?php echo safeHtml($username); ?></span>
                            <i class="ri-arrow-down-s-line"></i>
                        </button>
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg hidden group-hover:block z-50">
                            <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profile</a>
                            <a href="bookmarks.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Bookmarks</a>
                            <a href="downloads.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Downloads</a>
                            <?php if ($role_name == 'administrator' || $role_name == 'librarian'): ?>
                                <a href="admin/dashboard.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Admin Panel</a>
                            <?php endif; ?>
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

<!-- Hero Section -->
<section class="relative bg-gradient-to-r from-blue-900 to-blue-700 text-white py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-4xl md:text-5xl font-bold mb-4">Request Document</h1>
        <p class="text-xl max-w-3xl mx-auto">Can't find what you're looking for? Submit a request and we'll help you locate the document</p>
    </div>
</section>

<!-- Main Content -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <?php if ($success): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
            <i class="ri-checkbox-circle-line mr-2"></i> <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
            <i class="ri-error-warning-line mr-2"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <div class="grid lg:grid-cols-3 gap-8">
        <!-- Request Form -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                <div class="bg-blue-600 text-white px-6 py-4">
                    <h2 class="text-xl font-bold flex items-center">
                        <i class="ri-file-request-line mr-2"></i> Document Request Form
                    </h2>
                    <p class="text-blue-100 text-sm mt-1">Please provide as much information as possible to help us locate the document</p>
                </div>
                
                <form method="POST" action="" class="p-6 space-y-6">
                    <!-- Document Title -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Document Title <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="title" required 
                               value="<?php echo safeHtml($prefilled_title); ?>"
                               placeholder="Enter the full title of the document"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <!-- Author -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Author(s) / Editor(s)
                        </label>
                        <input type="text" name="author" 
                               placeholder="e.g., Ministry of Finance, World Bank, etc."
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <p class="text-xs text-gray-500 mt-1">If known, please provide the author or publishing organization</p>
                    </div>
                    
                    <div class="grid md:grid-cols-2 gap-4">
                        <!-- Publication Year -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Publication Year
                            </label>
                            <input type="number" name="publication_year" min="1900" max="2030"
                                   placeholder="e.g., 2024"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <!-- ISBN -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                ISBN/ISSN (if known)
                            </label>
                            <input type="text" name="isbn" 
                                   placeholder="e.g., 978-0-123456-7"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                    
                    <!-- Urgency Level -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Urgency Level <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-3 gap-3">
                            <label class="relative flex items-center justify-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50 has-[:checked]:border-green-500 has-[:checked]:bg-green-50">
                                <input type="radio" name="urgency_level" value="low" checked class="sr-only">
                                <div class="text-center">
                                    <i class="ri-emotion-normal-line text-2xl text-green-600"></i>
                                    <p class="text-sm font-medium mt-1">Low</p>
                                    <p class="text-xs text-gray-500">Within a month</p>
                                </div>
                            </label>
                            <label class="relative flex items-center justify-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50 has-[:checked]:border-yellow-500 has-[:checked]:bg-yellow-50">
                                <input type="radio" name="urgency_level" value="medium" class="sr-only">
                                <div class="text-center">
                                    <i class="ri-emotion-line text-2xl text-yellow-600"></i>
                                    <p class="text-sm font-medium mt-1">Medium</p>
                                    <p class="text-xs text-gray-500">Within 2 weeks</p>
                                </div>
                            </label>
                            <label class="relative flex items-center justify-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50 has-[:checked]:border-red-500 has-[:checked]:bg-red-50">
                                <input type="radio" name="urgency_level" value="high" class="sr-only">
                                <div class="text-center">
                                    <i class="ri-emotion-unhappy-line text-2xl text-red-600"></i>
                                    <p class="text-sm font-medium mt-1">High</p>
                                    <p class="text-xs text-gray-500">Within a week</p>
                                </div>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Reason for Request -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Reason for Request <span class="text-red-500">*</span>
                        </label>
                        <textarea name="reason" rows="4" required
                                  placeholder="Please explain why you need this document (e.g., research, policy development, academic study, etc.)"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                        <p class="text-xs text-gray-500 mt-1">This helps us prioritize and better serve your needs</p>
                    </div>
                    
                    <!-- Submit Button -->
                    <div class="flex justify-end space-x-3 pt-4">
                        <a href="resources.php" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                            Cancel
                        </a>
                        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                            <i class="ri-send-plane-line mr-2"></i> Submit Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="lg:col-span-1">
            <!-- User Info -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h3 class="text-lg font-semibold mb-4 flex items-center">
                    <i class="ri-user-info-line mr-2 text-blue-600"></i>
                    Requestor Information
                </h3>
                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-gray-500">Name</p>
                        <p class="font-medium"><?php echo safeHtml($user['full_name'] ?? ''); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500">Email</p>
                        <p class="font-medium"><?php echo safeHtml($user['email'] ?? ''); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500">Department</p>
                        <p class="font-medium"><?php echo safeHtml($user['department'] ?? 'Not specified'); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Recent Requests -->
            <?php if (!empty($recent_requests)): ?>
                <div class="bg-white rounded-lg shadow-lg p-6">
                    <h3 class="text-lg font-semibold mb-4 flex items-center">
                        <i class="ri-history-line mr-2 text-blue-600"></i>
                        Your Recent Requests
                    </h3>
                    <div class="space-y-3">
                        <?php foreach ($recent_requests as $request): ?>
                            <div class="border-b pb-3 last:border-0">
                                <p class="font-medium text-sm"><?php echo safeHtml($request['title']); ?></p>
                                <div class="flex items-center justify-between mt-2">
                                    <span class="text-xs text-gray-500">
                                        <?php echo date('M d, Y', strtotime($request['created_at'])); ?>
                                    </span>
                                    <span class="text-xs px-2 py-1 rounded-full 
                                        <?php echo $request['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' : 
                                            ($request['status'] == 'approved' ? 'bg-green-100 text-green-800' : 
                                            ($request['status'] == 'rejected' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800')); ?>">
                                        <?php echo ucfirst($request['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Helpful Tips -->
            <div class="bg-blue-50 rounded-lg shadow-lg p-6 mt-6 border border-blue-200">
                <h3 class="text-lg font-semibold mb-3 flex items-center text-blue-800">
                    <i class="ri-lightbulb-line mr-2 text-yellow-500"></i>
                    Tips for Faster Processing
                </h3>
                <ul class="space-y-2 text-sm text-gray-700">
                    <li class="flex items-start">
                        <i class="ri-checkbox-circle-fill text-green-500 mr-2 mt-0.5"></i>
                        <span>Provide as much detail as possible about the document</span>
                    </li>
                    <li class="flex items-start">
                        <i class="ri-checkbox-circle-fill text-green-500 mr-2 mt-0.5"></i>
                        <span>Include any known authors or publishers</span>
                    </li>
                    <li class="flex items-start">
                        <i class="ri-checkbox-circle-fill text-green-500 mr-2 mt-0.5"></i>
                        <span>Specify the publication year if known</span>
                    </li>
                    <li class="flex items-start">
                        <i class="ri-checkbox-circle-fill text-green-500 mr-2 mt-0.5"></i>
                        <span>Select the appropriate urgency level</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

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
                    <input type="email" placeholder="Your email" class="flex-1 px-4 py-2 text-gray-900 rounded-l focus:outline-none">
                    <button class="bg-blue-600 px-4 py-2 rounded-r hover:bg-blue-700 transition">Subscribe</button>
                </form>
            </div>
        </div>
        <div class="border-t border-gray-800 pt-6 text-center text-sm text-gray-400">
            <p>&copy; <?php echo date('Y'); ?> MoFPED Resource Centre. All rights reserved.</p>
        </div>
    </div>
</footer>

<script>
// Radio button styling
document.querySelectorAll('input[type="radio"]').forEach(radio => {
    radio.addEventListener('change', function() {
        // Reset all labels
        document.querySelectorAll('.grid label').forEach(label => {
            label.classList.remove('border-green-500', 'bg-green-50', 'border-yellow-500', 'bg-yellow-50', 'border-red-500', 'bg-red-50');
            label.classList.add('border-gray-300');
        });
        if (this.checked) {
            const parent = this.closest('label');
            if (this.value === 'low') {
                parent.classList.add('border-green-500', 'bg-green-50');
            } else if (this.value === 'medium') {
                parent.classList.add('border-yellow-500', 'bg-yellow-50');
            } else if (this.value === 'high') {
                parent.classList.add('border-red-500', 'bg-red-50');
            }
        }
    });
});

// Auto-highlight the selected radio on page load
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('input[type="radio"]:checked').forEach(radio => {
        const event = new Event('change');
        radio.dispatchEvent(event);
    });
});
</script>

</body>
</html>
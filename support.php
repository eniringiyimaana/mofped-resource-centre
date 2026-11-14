<?php
session_start();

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

$message = '';
$error = '';
$success = false;
$current_page = 'support';

// Handle support ticket submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_ticket'])) {
    $subject = sanitizeInput($_POST['subject']);
    $category = sanitizeInput($_POST['category']);
    $message_text = sanitizeInput($_POST['message']);
    $priority = sanitizeInput($_POST['priority']);
    $user_name = sanitizeInput($_POST['user_name'] ?? 'Guest');
    $user_email = sanitizeInput($_POST['user_email'] ?? '');
    
    // Validate
    $errors = [];
    if (empty($subject)) $errors[] = "Subject is required";
    if (empty($message_text)) $errors[] = "Message is required";
    if (!$user_id && empty($user_email)) $errors[] = "Email is required for guests";
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO support_tickets (user_id, user_name, user_email, subject, category, message, priority, status, created_at) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, 'open', NOW())");
            $stmt->execute([$user_id, $user_name, $user_email, $subject, $category, $message_text, $priority]);
            
            $success = true;
            $message = "Your support ticket has been submitted successfully! We will respond within 24 hours.";
        } catch (PDOException $e) {
            $error = "Failed to submit ticket. Please try again.";
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Get user's recent tickets
$recent_tickets = [];
if ($user_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM support_tickets WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
        $stmt->execute([$user_id]);
        $recent_tickets = $stmt->fetchAll();
    } catch (PDOException $e) {
        $recent_tickets = [];
    }
}

$page_title = 'Support - MoFPED Resource Centre';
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
        .chat-bubble {
            animation: fadeInUp 0.3s ease-out;
        }
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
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
                    <a href="index.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium <?php echo $current_page == 'home' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-700 hover:text-blue-600'; ?>">
                        Home
                    </a>
                    <a href="about.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        About
                    </a>
                    <a href="resources.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        Resources
                    </a>
                    <a href="user-guide.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        User Guide
                    </a>
                    <a href="tutorials.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        Tutorials
                    </a>
                    <a href="faq.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        FAQ
                    </a>
                    <a href="contact.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        Contact
                    </a>
                    <a href="announcements.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium text-gray-700 hover:text-blue-600">
                        Announcements
                    </a>
                    <a href="support.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium <?php echo $current_page == 'support' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-700 hover:text-blue-600'; ?>">
                        Support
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
                            <a href="my-tickets.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">My Tickets</a>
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
        <h1 class="text-4xl md:text-5xl font-bold mb-4">Support Center</h1>
        <p class="text-xl max-w-3xl mx-auto">Get help with using the Resource Centre or report technical issues</p>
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
        <!-- Support Ticket Form -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                <div class="bg-blue-600 text-white px-6 py-4">
                    <h2 class="text-xl font-bold flex items-center">
                        <i class="ri-customer-service-line mr-2"></i> Submit a Support Request
                    </h2>
                    <p class="text-blue-100 text-sm mt-1">Our support team will respond within 24 hours</p>
                </div>
                
                <form method="POST" action="" class="p-6 space-y-5">
                    <?php if (!$user_id): ?>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Your Name *</label>
                                <input type="text" name="user_name" required 
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email Address *</label>
                                <input type="email" name="user_email" required 
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Subject *</label>
                        <input type="text" name="subject" required 
                               placeholder="Brief description of your issue"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Category *</label>
                            <select name="category" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="technical">Technical Issue</option>
                                <option value="account">Account Problem</option>
                                <option value="download">Download Issue</option>
                                <option value="search">Search Help</option>
                                <option value="request">Document Request</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Priority *</label>
                            <select name="priority" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="low">Low - General inquiry</option>
                                <option value="medium">Medium - Need assistance soon</option>
                                <option value="high">High - Urgent issue</option>
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Message *</label>
                        <textarea name="message" rows="5" required 
                                  placeholder="Please describe your issue in detail..."
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                    
                    <div class="flex justify-end">
                        <button type="submit" name="submit_ticket" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                            <i class="ri-send-plane-line mr-2"></i> Submit Ticket
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="lg:col-span-1">
            <!-- Live Chat Button -->
            <div class="bg-gradient-to-r from-green-500 to-green-600 rounded-lg shadow-lg p-6 text-white text-center mb-6">
                <i class="ri-chat-3-line text-5xl mb-3"></i>
                <h3 class="text-xl font-bold mb-2">Live Chat Support</h3>
                <p class="text-sm text-green-100 mb-4">Chat with a support agent in real-time</p>
                <button onclick="openLiveChat()" class="bg-white text-green-600 px-6 py-2 rounded-lg hover:bg-gray-100 transition font-medium">
                    <i class="ri-message-line mr-2"></i> Start Live Chat
                </button>
                <p class="text-xs text-green-100 mt-3">Available Mon-Fri, 9 AM - 5 PM EAT</p>
            </div>
            
            <!-- Recent Tickets -->
            <?php if (!empty($recent_tickets)): ?>
                <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold mb-4 flex items-center">
                        <i class="ri-history-line mr-2 text-blue-600"></i>
                        Your Recent Tickets
                    </h3>
                    <div class="space-y-3">
                        <?php foreach ($recent_tickets as $ticket): ?>
                            <div class="border-b pb-3 last:border-0">
                                <p class="font-medium text-sm"><?php echo safeHtml($ticket['subject']); ?></p>
                                <div class="flex items-center justify-between mt-1">
                                    <span class="text-xs text-gray-500">
                                        <?php echo date('M d, Y', strtotime($ticket['created_at'])); ?>
                                    </span>
                                    <span class="text-xs px-2 py-0.5 rounded-full <?php
                                        echo $ticket['status'] == 'open' ? 'bg-green-100 text-green-800' :
                                            ($ticket['status'] == 'in_progress' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800');
                                    ?>">
                                        <?php echo ucfirst($ticket['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <a href="my-tickets.php" class="block text-center mt-4 text-sm text-blue-600 hover:text-blue-800">
                        View All Tickets →
                    </a>
                </div>
            <?php endif; ?>
            
            <!-- FAQ Quick Links -->
            <div class="bg-gray-50 rounded-lg p-6">
                <h3 class="font-semibold text-gray-800 mb-3 flex items-center">
                    <i class="ri-question-line mr-2 text-blue-600"></i>
                    Quick Answers
                </h3>
                <ul class="space-y-2 text-sm">
                    <li><a href="faq.php" class="text-blue-600 hover:underline">How do I register?</a></li>
                    <li><a href="faq.php" class="text-blue-600 hover:underline">How to download documents?</a></li>
                    <li><a href="faq.php" class="text-blue-600 hover:underline">Forgot password?</a></li>
                    <li><a href="user-guide.php" class="text-blue-600 hover:underline">View User Guide</a></li>
                </ul>
            </div>
        </div>
    </div>
    
    <!-- Knowledge Base Section -->
    <div class="mt-12">
        <h2 class="text-2xl font-bold text-center mb-8">Common Solutions</h2>
        <div class="grid md:grid-cols-3 gap-6">
            <div class="bg-white rounded-lg shadow p-6 text-center hover:shadow-lg transition">
                <i class="ri-download-line text-3xl text-blue-600 mb-3"></i>
                <h3 class="font-semibold mb-2">Download Issues</h3>
                <p class="text-sm text-gray-600">Having trouble downloading documents?</p>
                <a href="faq.php#download" class="inline-block mt-3 text-blue-600 text-sm">Learn More →</a>
            </div>
            <div class="bg-white rounded-lg shadow p-6 text-center hover:shadow-lg transition">
                <i class="ri-search-line text-3xl text-blue-600 mb-3"></i>
                <h3 class="font-semibold mb-2">Search Tips</h3>
                <p class="text-sm text-gray-600">Improve your search results</p>
                <a href="user-guide.php#search" class="inline-block mt-3 text-blue-600 text-sm">Learn More →</a>
            </div>
            <div class="bg-white rounded-lg shadow p-6 text-center hover:shadow-lg transition">
                <i class="ri-user-settings-line text-3xl text-blue-600 mb-3"></i>
                <h3 class="font-semibold mb-2">Account Management</h3>
                <p class="text-sm text-gray-600">Update profile, change password</p>
                <a href="profile.php" class="inline-block mt-3 text-blue-600 text-sm">Go to Profile →</a>
            </div>
        </div>
    </div>
</div>

<!-- Live Chat Modal -->
<div id="liveChatModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg w-full max-w-md h-96 flex flex-col">
        <div class="bg-green-600 text-white px-4 py-3 rounded-t-lg flex justify-between items-center">
            <div class="flex items-center">
                <div class="w-8 h-8 bg-white rounded-full flex items-center justify-center mr-2">
                    <i class="ri-chat-3-line text-green-600"></i>
                </div>
                <div>
                    <h3 class="font-semibold">Live Support</h3>
                    <p class="text-xs text-green-100">Online - Usually replies in minutes</p>
                </div>
            </div>
            <button onclick="closeLiveChat()" class="text-white hover:text-gray-200">
                <i class="ri-close-line text-xl"></i>
            </button>
        </div>
        
        <div class="flex-1 overflow-y-auto p-4 space-y-4" id="chatMessages">
            <div class="flex justify-start">
                <div class="bg-gray-100 rounded-lg px-4 py-2 max-w-xs">
                    <p class="text-sm">👋 Hello! How can I help you today?</p>
                    <p class="text-xs text-gray-500 mt-1">Support Agent</p>
                </div>
            </div>
        </div>
        
        <div class="border-t p-3">
            <form id="chatForm" class="flex space-x-2">
                <input type="text" id="chatInput" placeholder="Type your message..." 
                       class="flex-1 px-3 py-2 border rounded-lg focus:outline-none focus:border-green-500">
                <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
                    <i class="ri-send-plane-line"></i>
                </button>
            </form>
            <p class="text-xs text-gray-500 mt-2">Chat messages are saved and will be reviewed by support staff</p>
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
                <h3 class="text-lg font-semibold mb-4">Support</h3>
                <ul class="space-y-2 text-sm text-gray-400">
                    <li><a href="support.php" class="hover:text-white">Support Center</a></li>
                    <li><a href="faq.php" class="hover:text-white">FAQ</a></li>
                    <li><a href="contact.php" class="hover:text-white">Contact Us</a></li>
                </ul>
            </div>
            <div>
                <h3 class="text-lg font-semibold mb-4">Contact Info</h3>
                <ul class="space-y-2 text-sm text-gray-400">
                    <li><i class="ri-map-pin-line mr-2"></i> Kampala, Uganda</li>
                    <li><i class="ri-phone-line mr-2"></i> +256 414 123456</li>
                    <li><i class="ri-mail-line mr-2"></i> support@mofped.go.ug</li>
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
function openLiveChat() {
    document.getElementById('liveChatModal').classList.remove('hidden');
    document.getElementById('liveChatModal').classList.add('flex');
}

function closeLiveChat() {
    document.getElementById('liveChatModal').classList.add('hidden');
    document.getElementById('liveChatModal').classList.remove('flex');
}

// Chat functionality
document.getElementById('chatForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const input = document.getElementById('chatInput');
    const message = input.value.trim();
    
    if (message) {
        // Add user message
        const messagesDiv = document.getElementById('chatMessages');
        const userMsgDiv = document.createElement('div');
        userMsgDiv.className = 'flex justify-end chat-bubble';
        userMsgDiv.innerHTML = `
            <div class="bg-green-600 text-white rounded-lg px-4 py-2 max-w-xs">
                <p class="text-sm">${escapeHtml(message)}</p>
                <p class="text-xs text-green-100 mt-1">You</p>
            </div>
        `;
        messagesDiv.appendChild(userMsgDiv);
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
        
        // Clear input
        input.value = '';
        
        // Simulate auto-reply (in production, this would send to server)
        setTimeout(() => {
            const replyDiv = document.createElement('div');
            replyDiv.className = 'flex justify-start chat-bubble';
            replyDiv.innerHTML = `
                <div class="bg-gray-100 rounded-lg px-4 py-2 max-w-xs">
                    <p class="text-sm">Thank you for your message. A support agent will respond shortly. Your ticket has been created.</p>
                    <p class="text-xs text-gray-500 mt-1">Support Agent</p>
                </div>
            `;
            messagesDiv.appendChild(replyDiv);
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        }, 1000);
    }
});

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Close modal on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeLiveChat();
    }
});

// Close modal when clicking outside
document.getElementById('liveChatModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeLiveChat();
    }
});
</script>

</body>
</html>
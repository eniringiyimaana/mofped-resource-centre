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
$current_page = 'feedback';
$selected_rating = 0;

// Handle feedback submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $feedback_type = sanitizeInput($_POST['feedback_type']);
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
    $comment = sanitizeInput($_POST['comment']);
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    
    // Validate
    $errors = [];
    if (empty($comment)) $errors[] = 'Please provide your feedback';
    if ($feedback_type === 'rating' && $rating < 1) $errors[] = 'Please select a rating';
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO feedback (user_id, feedback_type, rating, comment, status) 
                                   VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute([$user_id, $feedback_type, $rating, $comment]);
            
            $success = true;
            $message = "Thank you for your feedback! We value your input and will review it shortly.";
            
            // Reset form
            $selected_rating = 0;
        } catch (PDOException $e) {
            $error = "Failed to submit feedback. Please try again.";
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Get feedback statistics for display
$stats = [];

// Total feedback count
$stmt = $pdo->query("SELECT COUNT(*) as total FROM feedback");
$stats['total'] = (int)$stmt->fetchColumn();

// Average rating - handle NULL properly
$stmt = $pdo->query("SELECT AVG(rating) as avg_rating FROM feedback WHERE rating > 0");
$avg_rating = $stmt->fetchColumn();
$stats['avg_rating'] = $avg_rating ? round((float)$avg_rating, 1) : 0;

// Suggestions count
$stmt = $pdo->query("SELECT COUNT(*) FROM feedback WHERE feedback_type = 'suggestion'");
$stats['suggestions'] = (int)$stmt->fetchColumn();

// Complaints count
$stmt = $pdo->query("SELECT COUNT(*) FROM feedback WHERE feedback_type = 'complaint'");
$stats['complaints'] = (int)$stmt->fetchColumn();

// Ratings count
$stmt = $pdo->query("SELECT COUNT(*) FROM feedback WHERE feedback_type = 'rating'");
$stats['ratings'] = (int)$stmt->fetchColumn();

$page_title = 'Feedback - MoFPED Resource Centre';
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
        .rating-star {
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .rating-star:hover {
            transform: scale(1.1);
        }
        .rating-star.selected {
            color: #fbbf24;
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
                    <a href="index.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Home</a>
                    <a href="about.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">About</a>
                    <a href="resources.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Resources</a>
                    <a href="user-guide.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">User Guide</a>
                    <a href="tutorials.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Tutorials</a>
                    <a href="faq.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">FAQ</a>
                    <a href="contact.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Contact</a>
                </div>
            </div>
            <div class="flex items-center space-x-4">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="relative group">
                        <button class="flex items-center space-x-2 text-gray-700 hover:text-blue-600">
                            <i class="ri-user-line text-xl"></i>
                            <span><?php echo safeHtml($_SESSION['username']); ?></span>
                            <i class="ri-arrow-down-s-line"></i>
                        </button>
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg hidden group-hover:block z-50">
                            <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profile</a>
                            <a href="bookmarks.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Bookmarks</a>
                            <a href="downloads.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Downloads</a>
                            <?php if (isset($_SESSION['role_name']) && ($_SESSION['role_name'] == 'administrator' || $_SESSION['role_name'] == 'librarian')): ?>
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
        <h1 class="text-4xl md:text-5xl font-bold mb-4">We Value Your Feedback</h1>
        <p class="text-xl max-w-3xl mx-auto">Help us improve your experience at the Resource Centre</p>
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
        <!-- Feedback Form -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                <div class="bg-blue-600 text-white px-6 py-4">
                    <h2 class="text-xl font-bold flex items-center">
                        <i class="ri-feedback-line mr-2"></i> Share Your Feedback
                    </h2>
                    <p class="text-blue-100 text-sm mt-1">Your input helps us serve you better</p>
                </div>
                
                <form method="POST" action="" class="p-6 space-y-6" id="feedbackForm">
                    <!-- Feedback Type Selection -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-3">
                            Feedback Type <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <label class="relative flex items-center p-4 border rounded-lg cursor-pointer hover:bg-gray-50 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                                <input type="radio" name="feedback_type" value="suggestion" checked class="sr-only" onchange="toggleRatingField()">
                                <div class="text-center w-full">
                                    <i class="ri-lightbulb-line text-2xl text-yellow-600"></i>
                                    <p class="font-medium mt-1">Suggestion</p>
                                    <p class="text-xs text-gray-500">Share your ideas</p>
                                </div>
                            </label>
                            <label class="relative flex items-center p-4 border rounded-lg cursor-pointer hover:bg-gray-50 has-[:checked]:border-red-500 has-[:checked]:bg-red-50">
                                <input type="radio" name="feedback_type" value="complaint" class="sr-only" onchange="toggleRatingField()">
                                <div class="text-center w-full">
                                    <i class="ri-error-warning-line text-2xl text-red-600"></i>
                                    <p class="font-medium mt-1">Complaint</p>
                                    <p class="text-xs text-gray-500">Report an issue</p>
                                </div>
                            </label>
                            <label class="relative flex items-center p-4 border rounded-lg cursor-pointer hover:bg-gray-50 has-[:checked]:border-green-500 has-[:checked]:bg-green-50">
                                <input type="radio" name="feedback_type" value="rating" class="sr-only" onchange="toggleRatingField()">
                                <div class="text-center w-full">
                                    <i class="ri-star-line text-2xl text-green-600"></i>
                                    <p class="font-medium mt-1">Rating</p>
                                    <p class="text-xs text-gray-500">Rate your experience</p>
                                </div>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Rating Stars (shown only when rating type is selected) -->
                    <div id="ratingField" class="hidden">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Your Rating <span class="text-red-500">*</span>
                        </label>
                        <div class="flex space-x-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="ri-star-line text-3xl rating-star text-gray-400" data-rating="<?php echo $i; ?>" onclick="setRating(<?php echo $i; ?>)"></i>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="rating" id="ratingValue" value="0">
                        <p class="text-xs text-gray-500 mt-2">Click on the stars to rate (1 = Poor, 5 = Excellent)</p>
                    </div>
                    
                    <!-- Feedback Comment -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Your Feedback <span class="text-red-500">*</span>
                        </label>
                        <textarea name="comment" rows="5" required 
                                  placeholder="Please share your thoughts, suggestions, or describe the issue you're experiencing..."
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                    
                    <!-- User Info (for non-logged in users) -->
                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                            <p class="text-sm text-yellow-800">
                                <i class="ri-information-line mr-2"></i>
                                You are submitting as a guest. 
                                <a href="login.php" class="font-medium underline">Login</a> to have your feedback associated with your account.
                            </p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Submit Button -->
                    <div class="flex justify-end">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                            <i class="ri-send-plane-line mr-2"></i> Submit Feedback
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Recent Feedback Sample -->
            <div class="bg-blue-50 rounded-lg p-6 mt-6">
                <h3 class="font-semibold text-blue-800 mb-3 flex items-center">
                    <i class="ri-information-line mr-2"></i> How Your Feedback Helps
                </h3>
                <ul class="space-y-2 text-sm text-blue-700">
                    <li class="flex items-start">
                        <i class="ri-checkbox-circle-line mr-2 mt-0.5"></i>
                        Suggestions help us improve our services and add new features
                    </li>
                    <li class="flex items-start">
                        <i class="ri-checkbox-circle-line mr-2 mt-0.5"></i>
                        Complaints allow us to address issues promptly
                    </li>
                    <li class="flex items-start">
                        <i class="ri-checkbox-circle-line mr-2 mt-0.5"></i>
                        Ratings help us understand your satisfaction level
                    </li>
                    <li class="flex items-start">
                        <i class="ri-checkbox-circle-line mr-2 mt-0.5"></i>
                        All feedback is reviewed by our management team
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="lg:col-span-1">
            <!-- Statistics -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h3 class="text-lg font-semibold mb-4 flex items-center">
                    <i class="ri-bar-chart-line mr-2 text-blue-600"></i>
                    Feedback Statistics
                </h3>
                <div class="space-y-4">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Total Responses</span>
                        <span class="font-bold text-xl"><?php echo number_format($stats['total']); ?></span>
                    </div>
                    <?php if ($stats['avg_rating'] > 0): ?>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Average Rating</span>
                            <div class="flex items-center">
                                <span class="font-bold text-xl mr-2"><?php echo $stats['avg_rating']; ?></span>
                                <div class="flex">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="ri-star-<?php echo $i <= floor($stats['avg_rating']) ? 'fill' : 'line'; ?> text-yellow-500 text-sm"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Average Rating</span>
                            <span class="text-gray-500">Not yet rated</span>
                        </div>
                    <?php endif; ?>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Suggestions Received</span>
                        <span class="font-bold text-green-600"><?php echo number_format($stats['suggestions']); ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Complaints Received</span>
                        <span class="font-bold text-orange-600"><?php echo number_format($stats['complaints']); ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Ratings Submitted</span>
                        <span class="font-bold text-blue-600"><?php echo number_format($stats['ratings']); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Satisfaction Survey -->
            <div class="bg-gradient-to-r from-green-500 to-green-600 rounded-lg shadow-lg p-6 text-white">
                <i class="ri-survey-line text-3xl mb-3"></i>
                <h3 class="text-xl font-bold mb-2">Quick Survey</h3>
                <p class="text-sm text-green-100 mb-4">Help us improve in just 30 seconds</p>
                <a href="#" onclick="document.querySelector('input[value=\'rating\']').checked = true; toggleRatingField(); document.getElementById('feedbackForm').scrollIntoView({behavior: 'smooth'}); return false;" 
                   class="block text-center bg-white text-green-600 px-4 py-2 rounded-lg hover:bg-gray-100 transition">
                    Take Quick Survey →
                </a>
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
                    <input type="email" placeholder="Your email" class="flex-1 px-4 py-2 text-gray-900 rounded-l">
                    <button class="bg-blue-600 px-4 py-2 rounded-r hover:bg-blue-700">Subscribe</button>
                </form>
            </div>
        </div>
        <div class="border-t border-gray-800 pt-6 text-center text-sm text-gray-400">
            <p>&copy; <?php echo date('Y'); ?> MoFPED Resource Centre. All rights reserved.</p>
        </div>
    </div>
</footer>

<script>
function toggleRatingField() {
    const ratingType = document.querySelector('input[name="feedback_type"]:checked');
    if (!ratingType) return;
    
    const ratingField = document.getElementById('ratingField');
    
    if (ratingType.value === 'rating') {
        ratingField.classList.remove('hidden');
    } else {
        ratingField.classList.add('hidden');
        // Reset rating when hidden
        document.getElementById('ratingValue').value = 0;
        document.querySelectorAll('.rating-star').forEach(star => {
            star.classList.remove('selected', 'ri-star-fill');
            star.classList.add('ri-star-line');
        });
    }
}

function setRating(rating) {
    document.getElementById('ratingValue').value = rating;
    
    // Update star display
    document.querySelectorAll('.rating-star').forEach((star, index) => {
        const starRating = parseInt(star.getAttribute('data-rating'));
        if (starRating <= rating) {
            star.classList.remove('ri-star-line');
            star.classList.add('ri-star-fill', 'selected');
        } else {
            star.classList.remove('ri-star-fill', 'selected');
            star.classList.add('ri-star-line');
        }
    });
}

// Initialize - if rating is selected, show rating field
document.addEventListener('DOMContentLoaded', function() {
    const selectedType = document.querySelector('input[name="feedback_type"]:checked');
    if (selectedType && selectedType.value === 'rating') {
        document.getElementById('ratingField').classList.remove('hidden');
    }
});
</script>

</body>
</html>
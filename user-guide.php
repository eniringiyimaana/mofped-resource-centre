<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session if needed
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'includes/functions.php';

$page_title = 'User Guide - MoFPED Resource Centre';
$current_page = 'user-guide';

// Fetch user manuals from database
try {
    $stmt = $pdo->prepare("SELECT * FROM user_manuals WHERE is_active = 1 ORDER BY display_order, created_at DESC");
    $stmt->execute();
    $manuals = $stmt->fetchAll();
} catch (PDOException $e) {
    $manuals = [];
}

function safeHtml($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// Safely get session variables with defaults
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$username = isset($_SESSION['username']) ? $_SESSION['username'] : null;
$role_name = isset($_SESSION['role_name']) ? $_SESSION['role_name'] : null;
$full_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : null;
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
        .guide-step {
            transition: all 0.3s ease;
        }
        .guide-step:hover {
            transform: translateX(5px);
        }
        .step-number {
            transition: all 0.3s ease;
        }
        .guide-card:hover .step-number {
            transform: scale(1.1);
        }
        @media print {
            .no-print {
                display: none !important;
            }
            .print-only {
                display: block !important;
            }
            body {
                background: white !important;
            }
            .bg-gray-50 {
                background: white !important;
            }
            .shadow-lg, .shadow-md {
                box-shadow: none !important;
            }
            .bg-gradient-to-r {
                background: #1e40af !important;
            }
        }
    </style>
</head>
<body class="bg-gray-50">

<!-- Navigation - no-print -->
<nav class="bg-white shadow-lg sticky top-0 z-50 no-print">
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
                    <a href="user-guide.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium <?php echo $current_page == 'user-guide' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-700 hover:text-blue-600'; ?>">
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
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg hidden group-hover:block">
                            <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profile</a>
                            <a href="bookmarks.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Bookmarks</a>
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
        <h1 class="text-4xl md:text-5xl font-bold mb-4">User Guide</h1>
        <p class="text-xl max-w-3xl mx-auto">Step-by-step instructions to help you navigate and use the Resource Centre</p>
        <!-- Print button -->
        <button onclick="window.print()" class="mt-6 bg-white text-blue-900 px-6 py-3 rounded-lg hover:bg-gray-100 transition inline-flex items-center no-print">
            <i class="ri-printer-line mr-2"></i> Print This Guide
        </button>
    </div>
</section>

<!-- Quick Navigation - no-print -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 no-print">
    <div class="flex flex-wrap gap-4 justify-center">
        <a href="#registration" class="bg-white px-6 py-3 rounded-lg shadow-md hover:shadow-lg transition text-gray-700 hover:text-blue-600">
            <i class="ri-user-add-line mr-2"></i> Registration
        </a>
        <a href="#login" class="bg-white px-6 py-3 rounded-lg shadow-md hover:shadow-lg transition text-gray-700 hover:text-blue-600">
            <i class="ri-login-box-line mr-2"></i> Login
        </a>
        <a href="#search" class="bg-white px-6 py-3 rounded-lg shadow-md hover:shadow-lg transition text-gray-700 hover:text-blue-600">
            <i class="ri-search-line mr-2"></i> Searching
        </a>
        <a href="#download" class="bg-white px-6 py-3 rounded-lg shadow-md hover:shadow-lg transition text-gray-700 hover:text-blue-600">
            <i class="ri-download-line mr-2"></i> Downloading
        </a>
        <a href="#request" class="bg-white px-6 py-3 rounded-lg shadow-md hover:shadow-lg transition text-gray-700 hover:text-blue-600">
            <i class="ri-file-request-line mr-2"></i> Request Resources
        </a>
        <a href="#bookmark" class="bg-white px-6 py-3 rounded-lg shadow-md hover:shadow-lg transition text-gray-700 hover:text-blue-600">
            <i class="ri-bookmark-line mr-2"></i> Bookmarks
        </a>
    </div>
</div>

<!-- Main Content -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <!-- Registration Guide -->
    <div id="registration" class="mb-16 scroll-mt-20">
        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
            <div class="bg-gradient-to-r from-green-500 to-green-600 text-white px-6 py-4">
                <h2 class="text-2xl font-bold flex items-center">
                    <i class="ri-user-add-line mr-3 text-3xl"></i>
                    How to Register an Account
                </h2>
            </div>
            <div class="p-6">
                <div class="grid md:grid-cols-2 gap-8">
                    <div class="space-y-6">
                        <div class="guide-step flex items-start space-x-4">
                            <div class="step-number w-10 h-10 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-green-600 font-bold text-lg">1</span>
                            </div>
                            <div>
                                <h3 class="font-semibold text-lg mb-2">Click on Register Button</h3>
                                <p class="text-gray-600">Click the "Register" button located at the top right corner of the homepage.</p>
                            </div>
                        </div>
                        
                        <div class="guide-step flex items-start space-x-4">
                            <div class="step-number w-10 h-10 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-green-600 font-bold text-lg">2</span>
                            </div>
                            <div>
                                <h3 class="font-semibold text-lg mb-2">Fill in Your Details</h3>
                                <p class="text-gray-600">Complete the registration form with your personal information including full name, email address, and create a strong password.</p>
                            </div>
                        </div>
                        
                        <div class="guide-step flex items-start space-x-4">
                            <div class="step-number w-10 h-10 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-green-600 font-bold text-lg">3</span>
                            </div>
                            <div>
                                <h3 class="font-semibold text-lg mb-2">Verify Your Email</h3>
                                <p class="text-gray-600">Check your email for a verification link. Click the link to activate your account.</p>
                            </div>
                        </div>
                        
                        <div class="guide-step flex items-start space-x-4">
                            <div class="step-number w-10 h-10 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-green-600 font-bold text-lg">4</span>
                            </div>
                            <div>
                                <h3 class="font-semibold text-lg mb-2">Complete Profile</h3>
                                <p class="text-gray-600">Log in and complete your profile by adding your department and contact information.</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-100 rounded-lg p-6 flex flex-col items-center justify-center">
                        <div class="text-center">
                            <i class="ri-file-copy-line text-6xl text-green-600 mb-4"></i>
                            <p class="text-gray-600 mb-4">Download the complete registration guide</p>
                            <?php if (!empty($manuals)): ?>
                                <a href="download-manual.php?id=<?php echo $manuals[0]['id']; ?>" 
                                   class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg inline-flex items-center transition">
                                    <i class="ri-download-line mr-2"></i> Download PDF
                                </a>
                            <?php else: ?>
                                <p class="text-sm text-gray-500">No manual available</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Login Guide -->
    <div id="login" class="mb-16 scroll-mt-20">
        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 text-white px-6 py-4">
                <h2 class="text-2xl font-bold flex items-center">
                    <i class="ri-login-box-line mr-3 text-3xl"></i>
                    How to Login
                </h2>
            </div>
            <div class="p-6">
                <div class="grid md:grid-cols-3 gap-6">
                    <div class="text-center p-4">
                        <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <span class="text-blue-600 font-bold text-xl">1</span>
                        </div>
                        <h3 class="font-semibold mb-2">Navigate to Login</h3>
                        <p class="text-gray-600 text-sm">Click the "Login" button at the top right corner</p>
                    </div>
                    
                    <div class="text-center p-4">
                        <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <span class="text-blue-600 font-bold text-xl">2</span>
                        </div>
                        <h3 class="font-semibold mb-2">Enter Credentials</h3>
                        <p class="text-gray-600 text-sm">Input your registered email and password</p>
                    </div>
                    
                    <div class="text-center p-4">
                        <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <span class="text-blue-600 font-bold text-xl">3</span>
                        </div>
                        <h3 class="font-semibold mb-2">Access Dashboard</h3>
                        <p class="text-gray-600 text-sm">Click "Login" to access your personalized dashboard</p>
                    </div>
                </div>
                
                <div class="mt-6 bg-yellow-50 border-l-4 border-yellow-400 p-4">
                    <div class="flex">
                        <i class="ri-information-line text-yellow-600 text-xl mr-3"></i>
                        <div>
                            <p class="text-sm text-yellow-800">
                                <strong>Forgot Password?</strong> Click on "Forgot Password" link to reset your password via email.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Searching Guide -->
    <div id="search" class="mb-16 scroll-mt-20">
        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
            <div class="bg-gradient-to-r from-purple-500 to-purple-600 text-white px-6 py-4">
                <h2 class="text-2xl font-bold flex items-center">
                    <i class="ri-search-line mr-3 text-3xl"></i>
                    How to Search for Resources
                </h2>
            </div>
            <div class="p-6">
                <div class="space-y-6">
                    <div class="flex items-start space-x-4">
                        <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center flex-shrink-0">
                            <i class="ri-search-line text-purple-600 text-xl"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="font-semibold text-lg mb-2">Basic Search</h3>
                            <p class="text-gray-600 mb-2">Use the search bar on the homepage or Resources page to search by:</p>
                            <ul class="list-disc list-inside text-gray-600 space-y-1 ml-4">
                                <li>Document Title</li>
                                <li>Author Name</li>
                                <li>Keywords</li>
                                <li>Publication Year</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-4">
                        <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center flex-shrink-0">
                            <i class="ri-filter-line text-purple-600 text-xl"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="font-semibold text-lg mb-2">Advanced Filters</h3>
                            <p class="text-gray-600 mb-2">Refine your search using advanced filters:</p>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-3">
                                <div class="bg-gray-100 rounded p-2 text-center text-sm">By Category</div>
                                <div class="bg-gray-100 rounded p-2 text-center text-sm">By Year</div>
                                <div class="bg-gray-100 rounded p-2 text-center text-sm">By Document Type</div>
                                <div class="bg-gray-100 rounded p-2 text-center text-sm">Sort by Relevance</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-purple-50 rounded-lg p-4">
                        <p class="text-purple-800 text-sm">
                            <i class="ri-lightbulb-line mr-2"></i>
                            <strong>Pro Tip:</strong> Use quotation marks for exact phrase matching (e.g., "Budget Framework Paper")
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Download Guide -->
    <div id="download" class="mb-16 scroll-mt-20">
        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
            <div class="bg-gradient-to-r from-red-500 to-red-600 text-white px-6 py-4">
                <h2 class="text-2xl font-bold flex items-center">
                    <i class="ri-download-line mr-3 text-3xl"></i>
                    How to Download Documents
                </h2>
            </div>
            <div class="p-6">
                <div class="grid md:grid-cols-2 gap-8">
                    <div>
                        <div class="space-y-4">
                            <div class="flex items-start space-x-3">
                                <i class="ri-checkbox-circle-line text-green-600 text-xl mt-1"></i>
                                <div>
                                    <h3 class="font-semibold">Step 1: Login to your account</h3>
                                    <p class="text-gray-600 text-sm">Ensure you are logged in to access download features</p>
                                </div>
                            </div>
                            <div class="flex items-start space-x-3">
                                <i class="ri-checkbox-circle-line text-green-600 text-xl mt-1"></i>
                                <div>
                                    <h3 class="font-semibold">Step 2: Find your resource</h3>
                                    <p class="text-gray-600 text-sm">Use search or browse categories to locate the document</p>
                                </div>
                            </div>
                            <div class="flex items-start space-x-3">
                                <i class="ri-checkbox-circle-line text-green-600 text-xl mt-1"></i>
                                <div>
                                    <h3 class="font-semibold">Step 3: Click Download button</h3>
                                    <p class="text-gray-600 text-sm">Click the download button on the resource card or detail page</p>
                                </div>
                            </div>
                            <div class="flex items-start space-x-3">
                                <i class="ri-checkbox-circle-line text-green-600 text-xl mt-1"></i>
                                <div>
                                    <h3 class="font-semibold">Step 4: Save the file</h3>
                                    <p class="text-gray-600 text-sm">Choose a location on your device to save the document</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-100 rounded-lg p-6">
                        <h3 class="font-semibold mb-3">Download Limits:</h3>
                        <ul class="space-y-2 text-sm text-gray-600">
                            <li><i class="ri-file-pdf-line text-red-500 mr-2"></i> Registered Users: 50 downloads/month</li>
                            <li><i class="ri-file-word-line text-blue-500 mr-2"></i> Premium Users: Unlimited downloads</li>
                            <li><i class="ri-time-line text-gray-500 mr-2"></i> Download history tracked in your profile</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Request Resources Guide -->
    <div id="request" class="mb-16 scroll-mt-20">
        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
            <div class="bg-gradient-to-r from-yellow-500 to-yellow-600 text-white px-6 py-4">
                <h2 class="text-2xl font-bold flex items-center">
                    <i class="ri-file-request-line mr-3 text-3xl"></i>
                    How to Request Resources
                </h2>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    <div class="flex items-start space-x-4 p-3 hover:bg-gray-50 rounded-lg">
                        <div class="w-8 h-8 bg-yellow-100 rounded-full flex items-center justify-center">
                            <span class="text-yellow-600 font-bold">1</span>
                        </div>
                        <div>
                            <h3 class="font-semibold">Navigate to Request Page</h3>
                            <p class="text-gray-600">Click on "Request Document" from the homepage or your dashboard</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-4 p-3 hover:bg-gray-50 rounded-lg">
                        <div class="w-8 h-8 bg-yellow-100 rounded-full flex items-center justify-center">
                            <span class="text-yellow-600 font-bold">2</span>
                        </div>
                        <div>
                            <h3 class="font-semibold">Fill Request Form</h3>
                            <p class="text-gray-600">Provide document details including title, author, and publication year</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-4 p-3 hover:bg-gray-50 rounded-lg">
                        <div class="w-8 h-8 bg-yellow-100 rounded-full flex items-center justify-center">
                            <span class="text-yellow-600 font-bold">3</span>
                        </div>
                        <div>
                            <h3 class="font-semibold">Submit Request</h3>
                            <p class="text-gray-600">Click submit. You will receive a confirmation email</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-4 p-3 hover:bg-gray-50 rounded-lg">
                        <div class="w-8 h-8 bg-yellow-100 rounded-full flex items-center justify-center">
                            <span class="text-yellow-600 font-bold">4</span>
                        </div>
                        <div>
                            <h3 class="font-semibold">Track Status</h3>
                            <p class="text-gray-600">Monitor request status in your dashboard. Librarians will process within 48 hours</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bookmarks Guide -->
    <div id="bookmark" class="mb-16 scroll-mt-20">
        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
            <div class="bg-gradient-to-r from-pink-500 to-pink-600 text-white px-6 py-4">
                <h2 class="text-2xl font-bold flex items-center">
                    <i class="ri-bookmark-line mr-3 text-3xl"></i>
                    How to Use Bookmarks
                </h2>
            </div>
            <div class="p-6">
                <div class="grid md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="font-semibold mb-3">Adding Bookmarks:</h3>
                        <ol class="space-y-2 text-gray-600 list-decimal list-inside">
                            <li>Browse to any resource page</li>
                            <li>Click the bookmark icon (<i class="ri-bookmark-line"></i>)</li>
                            <li>The resource will be saved to your bookmarks</li>
                            <li>Access all bookmarks from your profile</li>
                        </ol>
                    </div>
                    <div>
                        <h3 class="font-semibold mb-3">Managing Bookmarks:</h3>
                        <ol class="space-y-2 text-gray-600 list-decimal list-inside">
                            <li>Go to your profile page</li>
                            <li>Click on "My Bookmarks" tab</li>
                            <li>View all saved resources</li>
                            <li>Remove bookmarks by clicking the icon again</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contact Information -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-lg overflow-hidden sticky top-24">
                <div class="bg-blue-600 text-white px-6 py-4">
                    <h2 class="text-xl font-bold"><i class="ri-information-line mr-2"></i> Get in Touch</h2>
                </div>
                <div class="p-6 space-y-6">
                    <div class="flex items-start space-x-4">
                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i class="ri-map-pin-line text-blue-600"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold mb-1">Visit Us</h3>
                            <p class="text-gray-600 text-sm">
                                Ministry of Finance, Planning and Economic Development<br>
                                Plot 2-12 Apollo Kaggwa Road<br>
                                P.O. Box 8147, Kampala, Uganda
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-4">
                        <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i class="ri-phone-line text-green-600"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold mb-1">Call Us</h3>
                            <p class="text-gray-600 text-sm">
                                Main Line: +256 414 123456<br>
                                Direct Line: +256 414 789012<br>
                                Toll Free: 0800 123 456
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-4">
                        <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i class="ri-mail-line text-purple-600"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold mb-1">Email Us</h3>
                            <p class="text-gray-600 text-sm">
                                General Inquiries: info@mofped.go.ug<br>
                                Resource Centre: resource@mofped.go.ug<br>
                                Support: support@mofped.go.ug
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-4">
                        <div class="w-10 h-10 bg-yellow-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i class="ri-time-line text-yellow-600"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold mb-1">Working Hours</h3>
                            <p class="text-gray-600 text-sm">
                                Monday - Friday: 8:00 AM - 6:00 PM<br>
                                Saturday: 9:00 AM - 4:00 PM<br>
                                Sunday: Closed
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-4">
                        <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i class="ri-global-line text-red-600"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold mb-1">Social Media</h3>
                            <div class="flex space-x-3 mt-2">
                                <a href="#" class="text-gray-500 hover:text-blue-600"><i class="ri-facebook-fill text-xl"></i></a>
                                <a href="#" class="text-gray-500 hover:text-blue-400"><i class="ri-twitter-x-line text-xl"></i></a>
                                <a href="#" class="text-gray-500 hover:text-pink-600"><i class="ri-instagram-line text-xl"></i></a>
                                <a href="#" class="text-gray-500 hover:text-blue-700"><i class="ri-linkedin-fill text-xl"></i></a>
                                <a href="#" class="text-gray-500 hover:text-red-600"><i class="ri-youtube-fill text-xl"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    
    <!-- Downloadable User Manuals - DYNAMIC from Database -->
    <div class="mt-12 bg-gradient-to-r from-gray-800 to-gray-900 rounded-lg shadow-lg p-8 text-white">
        <i class="ri-file-pdf-line text-5xl mb-4"></i>
        <h2 class="text-2xl font-bold mb-4">Download User Manuals & Guides</h2>
        <p class="mb-6">Get comprehensive PDF guides for offline reference</p>
        
        <?php if (empty($manuals)): ?>
            <div class="text-center py-4">
                <p class="text-gray-400">No manuals available at the moment. Please check back later.</p>
            </div>
        <?php else: ?>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4 mt-4">
                <?php foreach ($manuals as $manual): ?>
                    <div class="bg-gray-700 rounded-lg p-4 hover:bg-gray-600 transition">
                        <div class="flex items-start justify-between">
                            <div>
                                <h3 class="font-semibold text-sm mb-1"><?php echo safeHtml($manual['title']); ?></h3>
                                <?php if ($manual['version']): ?>
                                    <span class="text-xs text-gray-400">v<?php echo safeHtml($manual['version']); ?></span>
                                <?php endif; ?>
                                <?php if ($manual['description']): ?>
                                    <p class="text-xs text-gray-400 mt-1"><?php echo safeHtml(substr($manual['description'], 0, 80)); ?></p>
                                <?php endif; ?>
                                <span class="text-xs text-gray-500 block mt-1"><?php echo safeHtml($manual['file_size']); ?> • <?php echo number_format($manual['download_count']); ?> downloads</span>
                            </div>
                            <a href="download-manual.php?id=<?php echo $manual['id']; ?>" 
                               class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm flex items-center transition">
                                <i class="ri-download-line mr-1"></i> Download
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div class="flex flex-wrap justify-center gap-4 mt-6 no-print">
            <?php if (!empty($manuals)): ?>
                <button onclick="window.print()" class="border-2 border-white px-6 py-3 rounded-lg hover:bg-white hover:text-gray-900 transition inline-flex items-center">
                    <i class="ri-printer-line mr-2"></i> Print All Guides
                </button>
                <?php if (isset($manuals[0])): ?>
                    <a href="download-manual.php?id=<?php echo $manuals[0]['id']; ?>" class="bg-blue-600 hover:bg-blue-700 px-6 py-3 rounded-lg transition inline-flex items-center">
                        <i class="ri-download-line mr-2"></i> Download Latest Guide
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Footer - no-print -->
<footer class="bg-gray-900 text-white pt-12 pb-6 mt-12 no-print">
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
// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Check for error messages from download
<?php if (isset($_GET['error'])): ?>
    <?php if ($_GET['error'] == 'file_not_found'): ?>
        alert('The requested file could not be found. Please try again later.');
    <?php elseif ($_GET['error'] == 'manual_not_found'): ?>
        alert('The requested manual could not be found.');
    <?php endif; ?>
<?php endif; ?>
</script>

</body>
</html>
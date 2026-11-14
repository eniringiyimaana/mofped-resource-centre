<?php
require_once 'config/config.php';
require_once 'includes/functions.php';

$page_title = 'About Us - MoFPED Resource Centre';
$current_page = 'about';

include 'includes/header.php';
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

<!-- Navigation (same as index.php) -->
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
                        Announcements</a>
                </div>
            </div>
            <div class="flex items-center space-x-4">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="relative group">
                        <button class="flex items-center space-x-2 text-gray-700 hover:text-blue-600">
                            <i class="ri-user-line text-xl"></i>
                            <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                            <i class="ri-arrow-down-s-line"></i>
                        </button>
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg hidden group-hover:block">
                            <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profile</a>
                            <a href="bookmarks.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Bookmarks</a>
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
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center">
            <h1 class="text-4xl md:text-5xl font-bold mb-4">About the Resource Centre</h1>
            <p class="text-xl max-w-3xl mx-auto">Your Gateway to Economic Knowledge and Government Publications</p>
        </div>
    </div>
</section>

<!-- Main Content -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- History Section -->
    <div class="bg-white rounded-lg shadow-lg overflow-hidden mb-12">
        <div class="md:flex">
            <div class="md:w-1/2 p-8">
                <h2 class="text-3xl font-bold text-gray-800 mb-4">Our History</h2>
                <p class="text-gray-600 leading-relaxed mb-4">
                    Established in 1995, the MoFPED Resource Centre has been at the forefront of providing 
                    comprehensive economic and financial information to support Uganda's development agenda.
                </p>
                <p class="text-gray-600 leading-relaxed mb-4">
                    Over the past two decades, we have evolved from a traditional library to a modern digital 
                    resource centre, serving government officials, researchers, students, and the general public.
                </p>
                <p class="text-gray-600 leading-relaxed">
                    Today, we house over 50,000 documents, including budget papers, economic reports, 
                    strategic plans, and research publications, both in physical and digital formats.
                </p>
            </div>
            <div class="md:w-1/2 bg-gray-100 p-8">
                <div class="flex items-center justify-center h-full">
                    <i class="ri-history-line text-8xl text-blue-600"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Mission and Vision -->
    <div class="grid md:grid-cols-2 gap-8 mb-12">
        <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-lg shadow-lg p-8">
            <div class="flex items-center mb-4">
                <i class="ri-rocket-line text-3xl text-blue-600 mr-3"></i>
                <h2 class="text-2xl font-bold text-gray-800">Our Mission</h2>
            </div>
            <p class="text-gray-700 leading-relaxed">
                To provide timely, accurate, and comprehensive economic and financial information resources 
                that support evidence-based policy making, research, and decision-making for sustainable 
                development in Uganda.
            </p>
        </div>
        
        <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-lg shadow-lg p-8">
            <div class="flex items-center mb-4">
                <i class="ri-eye-line text-3xl text-green-600 mr-3"></i>
                <h2 class="text-2xl font-bold text-gray-800">Our Vision</h2>
            </div>
            <p class="text-gray-700 leading-relaxed">
                To be the premier centre of excellence for economic and financial information in East Africa, 
                empowering citizens and policymakers with knowledge for national transformation.
            </p>
        </div>
    </div>

    <!-- Core Objectives -->
    <div class="mb-12">
        <h2 class="text-3xl font-bold text-gray-800 text-center mb-8">Core Objectives</h2>
        <div class="grid md:grid-cols-3 gap-6">
            <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition">
                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mb-4">
                    <i class="ri-database-2-line text-xl text-blue-600"></i>
                </div>
                <h3 class="text-lg font-semibold mb-2">Resource Collection</h3>
                <p class="text-gray-600">Build and maintain a comprehensive collection of economic and financial resources</p>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition">
                <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mb-4">
                    <i class="ri-cloud-line text-xl text-green-600"></i>
                </div>
                <h3 class="text-lg font-semibold mb-2">Digital Access</h3>
                <p class="text-gray-600">Provide easy digital access to government publications and reports</p>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition">
                <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center mb-4">
                    <i class="ri-user-star-line text-xl text-purple-600"></i>
                </div>
                <h3 class="text-lg font-semibold mb-2">Capacity Building</h3>
                <p class="text-gray-600">Train users in information literacy and research skills</p>
            </div>
        </div>
    </div>

    <!-- Services Offered -->
    <div class="mb-12">
        <h2 class="text-3xl font-bold text-gray-800 text-center mb-8">Services We Offer</h2>
        <div class="grid md:grid-cols-4 gap-6">
            <div class="text-center">
                <div class="w-16 h-16 bg-blue-600 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="ri-search-line text-2xl text-white"></i>
                </div>
                <h3 class="font-semibold mb-1">Research Support</h3>
                <p class="text-sm text-gray-600">Expert research assistance</p>
            </div>
            
            <div class="text-center">
                <div class="w-16 h-16 bg-green-600 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="ri-download-line text-2xl text-white"></i>
                </div>
                <h3 class="font-semibold mb-1">Document Access</h3>
                <p class="text-sm text-gray-600">Digital & physical documents</p>
            </div>
            
            <div class="text-center">
                <div class="w-16 h-16 bg-purple-600 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="ri-book-open-line text-2xl text-white"></i>
                </div>
                <h3 class="font-semibold mb-1">Training Programs</h3>
                <p class="text-sm text-gray-600">Information literacy workshops</p>
            </div>
            
            <div class="text-center">
                <div class="w-16 h-16 bg-red-600 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="ri-customer-service-line text-2xl text-white"></i>
                </div>
                <h3 class="font-semibold mb-1">Reference Services</h3>
                <p class="text-sm text-gray-600">Professional reference support</p>
            </div>
        </div>
    </div>

    <!-- Opening Hours -->
    <div class="bg-white rounded-lg shadow-lg overflow-hidden mb-12">
        <div class="bg-gray-800 text-white px-6 py-4">
            <h2 class="text-2xl font-bold"><i class="ri-time-line mr-2"></i> Opening Hours</h2>
        </div>
        <div class="p-6">
            <div class="grid md:grid-cols-2 gap-6">
                <div>
                    <div class="flex justify-between py-2 border-b">
                        <span class="font-semibold">Monday - Friday:</span>
                        <span>8:00 AM - 6:00 PM</span>
                    </div>
                    <div class="flex justify-between py-2 border-b">
                        <span class="font-semibold">Saturday:</span>
                        <span>9:00 AM - 4:00 PM</span>
                    </div>
                    <div class="flex justify-between py-2 border-b">
                        <span class="font-semibold">Sunday:</span>
                        <span>Closed</span>
                    </div>
                    <div class="flex justify-between py-2">
                        <span class="font-semibold">Public Holidays:</span>
                        <span>Closed</span>
                    </div>
                </div>
                <div class="bg-blue-50 rounded-lg p-4">
                    <h3 class="font-semibold mb-2">Special Services</h3>
                    <ul class="space-y-2 text-sm">
                        <li><i class="ri-checkbox-circle-line text-green-600 mr-2"></i> 24/7 Digital Access</li>
                        <li><i class="ri-checkbox-circle-line text-green-600 mr-2"></i> Remote Research Support</li>
                        <li><i class="ri-checkbox-circle-line text-green-600 mr-2"></i> Document Delivery Service</li>
                        <li><i class="ri-checkbox-circle-line text-green-600 mr-2"></i> Inter-library Loan</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Staff Directory -->
    <div class="mb-12">
        <h2 class="text-3xl font-bold text-gray-800 text-center mb-8">Key Staff</h2>
        <div class="grid md:grid-cols-3 gap-6">
            <div class="bg-white rounded-lg shadow-md overflow-hidden text-center">
                <div class="bg-blue-600 p-6">
                    <i class="ri-user-star-line text-5xl text-white"></i>
                </div>
                <div class="p-6">
                    <h3 class="text-xl font-bold mb-1">Dr. Sarah Mukasa</h3>
                    <p class="text-blue-600 mb-3">Head of Resource Centre</p>
                    <p class="text-gray-600 text-sm">PhD in Library Science, 15+ years experience</p>
                    <div class="mt-4 flex justify-center space-x-3">
                        <a href="#" class="text-gray-400 hover:text-blue-600"><i class="ri-mail-line"></i></a>
                        <a href="#" class="text-gray-400 hover:text-blue-600"><i class="ri-linkedin-line"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md overflow-hidden text-center">
                <div class="bg-green-600 p-6">
                    <i class="ri-user-settings-line text-5xl text-white"></i>
                </div>
                <div class="p-6">
                    <h3 class="text-xl font-bold mb-1">Mr. John Okello</h3>
                    <p class="text-green-600 mb-3">Digital Resources Manager</p>
                    <p class="text-gray-600 text-sm">MSc in Information Systems, 10+ years experience</p>
                    <div class="mt-4 flex justify-center space-x-3">
                        <a href="#" class="text-gray-400 hover:text-green-600"><i class="ri-mail-line"></i></a>
                        <a href="#" class="text-gray-400 hover:text-green-600"><i class="ri-linkedin-line"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md overflow-hidden text-center">
                <div class="bg-purple-600 p-6">
                    <i class="ri-user-voice-line text-5xl text-white"></i>
                </div>
                <div class="p-6">
                    <h3 class="text-xl font-bold mb-1">Ms. Grace Nambi</h3>
                    <p class="text-purple-600 mb-3">Reference Librarian</p>
                    <p class="text-gray-600 text-sm">MLIS, 8+ years experience</p>
                    <div class="mt-4 flex justify-center space-x-3">
                        <a href="#" class="text-gray-400 hover:text-purple-600"><i class="ri-mail-line"></i></a>
                        <a href="#" class="text-gray-400 hover:text-purple-600"><i class="ri-linkedin-line"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Call to Action -->
    <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-lg shadow-lg p-8 text-center text-white">
        <h2 class="text-3xl font-bold mb-4">Visit Our Resource Centre</h2>
        <p class="text-xl mb-6">Discover a wealth of knowledge and information resources</p>
        <div class="flex justify-center space-x-4">
            <a href="contact.php" class="bg-white text-blue-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition">
                Contact Us
            </a>
            <a href="resources.php" class="border-2 border-white text-white px-6 py-3 rounded-lg font-semibold hover:bg-white hover:text-blue-600 transition">
                Explore Resources
            </a>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-gray-900 text-white pt-12 pb-6 mt-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
            <div>
                <h3 class="text-lg font-semibold mb-4">About MoFPED</h3>
                <p class="text-gray-400 text-sm">
                    Ministry of Finance, Planning and Economic Development Resource Centre
                </p>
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

</body>
</html>
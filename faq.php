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

$page_title = 'Frequently Asked Questions - MoFPED Resource Centre';
$current_page = 'faq';

// Safely get session variables with defaults
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$username = isset($_SESSION['username']) ? $_SESSION['username'] : null;
$role_name = isset($_SESSION['role_name']) ? $_SESSION['role_name'] : null;
$full_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : null;

function safeHtml($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// Get FAQ data from database
$faqs = [];
$categories = [];

try {
    // Get all FAQs
    $stmt = $pdo->query("SELECT * FROM faqs WHERE is_active = 1 ORDER BY display_order, created_at DESC");
    $faqs = $stmt->fetchAll();
    
    // Get unique categories
    $stmt = $pdo->query("SELECT DISTINCT category FROM faqs WHERE category IS NOT NULL AND category != '' AND is_active = 1");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    // If table doesn't exist yet, use sample data
    $faqs = [];
    $categories = ['General', 'Account', 'Resources', 'Downloads', 'Technical Support'];
}

// If no FAQs in database, use sample data
if (empty($faqs)) {
    $faqs = [
        ['id' => 1, 'question' => 'How do I create an account?', 'answer' => 'Click the "Register" button at the top right corner. Fill in your details including name, email, and create a password. You will receive a verification email to activate your account.', 'category' => 'Account', 'display_order' => 1],
        ['id' => 2, 'question' => 'How can I reset my password?', 'answer' => 'Click on "Forgot Password" on the login page. Enter your registered email address. You will receive a password reset link. Click the link and create a new password.', 'category' => 'Account', 'display_order' => 2],
        ['id' => 3, 'question' => 'What types of documents are available?', 'answer' => 'We offer budget documents, economic reports, policy papers, statistical abstracts, strategic plans, research reports, and various government publications.', 'category' => 'Resources', 'display_order' => 3],
        ['id' => 4, 'question' => 'How do I search for specific documents?', 'answer' => 'Use the search bar on the homepage or Resources page. You can search by title, author, keywords, or publication year. Use filters to narrow down results by category or document type.', 'category' => 'Resources', 'display_order' => 4],
        ['id' => 5, 'question' => 'Can I download documents for free?', 'answer' => 'Yes, all documents in the repository are free to download for registered users. Some documents may require librarian approval before download.', 'category' => 'Downloads', 'display_order' => 5],
        ['id' => 6, 'question' => 'How many documents can I download?', 'answer' => 'Registered users can download up to 50 documents per month. Premium users have unlimited downloads. Your download history is tracked in your profile.', 'category' => 'Downloads', 'display_order' => 6],
        ['id' => 7, 'question' => 'What if a document I need is not available?', 'answer' => 'Use the "Request Document" feature to submit a request. Our librarians will try to locate the document and notify you when available.', 'category' => 'Resources', 'display_order' => 7],
        ['id' => 8, 'question' => 'How do I save documents for later?', 'answer' => 'Use the bookmark feature on any resource page. Click the bookmark icon to save documents to your personal bookmarks collection.', 'category' => 'General', 'display_order' => 8],
        ['id' => 9, 'question' => 'Is technical support available?', 'answer' => 'Yes, contact our support team via email at support@mofped.go.ug or call +256 414 123456. Live chat is also available during business hours.', 'category' => 'Technical Support', 'display_order' => 9],
        ['id' => 10, 'question' => 'How do I cite documents from the repository?', 'answer' => 'Each document page includes a citation generator. Select your preferred citation style (APA, MLA, Chicago) and copy the formatted citation.', 'category' => 'General', 'display_order' => 10],
        ['id' => 11, 'question' => 'Can I access documents from mobile devices?', 'answer' => 'Yes, our website is fully responsive and works on all devices including smartphones and tablets.', 'category' => 'Technical Support', 'display_order' => 11],
        ['id' => 12, 'question' => 'How do I update my profile information?', 'answer' => 'Log in to your account, click on your username, and select "Profile". You can update your personal information, department, and contact details.', 'category' => 'Account', 'display_order' => 12],
    ];
}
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
        .faq-accordion {
            transition: all 0.3s ease;
        }
        .faq-question {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .faq-question:hover {
            background-color: #f3f4f6;
        }
        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.4s ease-out;
        }
        .faq-answer.active {
            max-height: 500px;
            transition: max-height 0.4s ease-in;
        }
        .faq-icon {
            transition: transform 0.3s ease;
        }
        .faq-question.active .faq-icon {
            transform: rotate(180deg);
        }
        .category-tab {
            transition: all 0.3s ease;
        }
        .category-tab.active {
            background-color: #2563eb;
            color: white;
        }
        .search-highlight {
            background-color: #fef08a;
            padding: 0 2px;
            border-radius: 3px;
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
                    <a href="faq.php" class="inline-flex items-center px-3 pt-1 text-sm font-medium <?php echo $current_page == 'faq' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-700 hover:text-blue-600'; ?>">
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
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg hidden group-hover:block z-50">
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
        <h1 class="text-4xl md:text-5xl font-bold mb-4">Frequently Asked Questions</h1>
        <p class="text-xl max-w-3xl mx-auto">Find answers to common questions about the Resource Centre</p>
    </div>
</section>

<!-- Search Section -->
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8">
    <div class="bg-white rounded-lg shadow-lg p-2">
        <div class="relative">
            <i class="ri-search-line absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400 text-xl"></i>
            <input type="text" id="faqSearch" placeholder="Search for answers..." 
                   class="w-full pl-12 pr-4 py-3 rounded-lg border-0 focus:ring-2 focus:ring-blue-500">
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    
    <!-- Category Tabs -->
    <div class="flex flex-wrap gap-2 justify-center mb-8">
        <button class="category-tab active px-4 py-2 rounded-lg bg-blue-600 text-white transition" data-category="all">
            All Questions
        </button>
        <?php foreach ($categories as $cat): ?>
            <button class="category-tab px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 transition" data-category="<?php echo strtolower(str_replace(' ', '-', $cat)); ?>">
                <?php echo safeHtml($cat); ?>
            </button>
        <?php endforeach; ?>
    </div>
    
    <!-- FAQ Accordion -->
    <div class="max-w-4xl mx-auto">
        <div id="faqContainer" class="space-y-4">
            <?php foreach ($faqs as $index => $faq): ?>
                <div class="faq-accordion bg-white rounded-lg shadow-md overflow-hidden" 
                     data-category="<?php echo strtolower(str_replace(' ', '-', $faq['category'] ?? 'general')); ?>"
                     data-question="<?php echo strtolower(safeHtml($faq['question'])); ?>"
                     data-answer="<?php echo strtolower(safeHtml($faq['answer'])); ?>">
                    <div class="faq-question p-5 flex justify-between items-center cursor-pointer hover:bg-gray-50 transition">
                        <h3 class="text-lg font-semibold text-gray-800 pr-4">
                            <?php echo safeHtml($faq['question']); ?>
                        </h3>
                        <i class="faq-icon ri-arrow-down-s-line text-2xl text-gray-500 transition-transform"></i>
                    </div>
                    <div class="faq-answer px-5 border-t border-gray-100">
                        <div class="py-4 text-gray-600 leading-relaxed">
                            <?php echo nl2br(safeHtml($faq['answer'])); ?>
                        </div>
                        <?php if ($user_id): ?>
                            <div class="pb-4 flex justify-end">
                                <button onclick="markHelpful(<?php echo $faq['id']; ?>)" class="text-sm text-green-600 hover:text-green-700">
                                    <i class="ri-thumb-up-line mr-1"></i> Was this helpful?
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- No Results Message -->
        <div id="noResults" class="hidden text-center py-12">
            <i class="ri-question-line text-6xl text-gray-400 mb-4"></i>
            <h3 class="text-xl font-semibold text-gray-800 mb-2">No matching questions found</h3>
            <p class="text-gray-600">Try different keywords or browse all categories</p>
            <button onclick="resetSearch()" class="mt-4 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                Clear Search
            </button>
        </div>
    </div>
    
    <!-- Still Have Questions? -->
    <div class="max-w-4xl mx-auto mt-12">
        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg shadow-lg p-8 text-center">
            <i class="ri-customer-service-line text-5xl text-blue-600 mb-4"></i>
            <h2 class="text-2xl font-bold text-gray-800 mb-2">Still Have Questions?</h2>
            <p class="text-gray-600 mb-6">Our support team is ready to help you</p>
            <div class="flex flex-wrap justify-center gap-4">
                <a href="contact.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition">
                    <i class="ri-mail-line mr-2"></i> Contact Support
                </a>
                <a href="support.php" class="border-2 border-blue-600 text-blue-600 px-6 py-3 rounded-lg hover:bg-blue-600 hover:text-white transition">
                    <i class="ri-chat-3-line mr-2"></i> Live Chat
                </a>
            </div>
            
            <!-- Quick Contact Info -->
            <div class="mt-8 pt-6 border-t border-blue-200">
                <div class="flex flex-wrap justify-center gap-6 text-sm">
                    <div class="flex items-center space-x-2 text-gray-600">
                        <i class="ri-phone-line text-blue-600"></i>
                        <span>+256 414 123456</span>
                    </div>
                    <div class="flex items-center space-x-2 text-gray-600">
                        <i class="ri-mail-line text-blue-600"></i>
                        <span>support@mofped.go.ug</span>
                    </div>
                    <div class="flex items-center space-x-2 text-gray-600">
                        <i class="ri-time-line text-blue-600"></i>
                        <span>Mon-Fri: 8AM - 6PM</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Popular Questions Section -->
    <div class="max-w-4xl mx-auto mt-12">
        <h2 class="text-2xl font-bold text-gray-800 text-center mb-6">Most Popular Questions</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <?php 
            $popularQuestions = array_slice($faqs, 0, 4);
            foreach ($popularQuestions as $faq): 
            ?>
                <div class="bg-white rounded-lg shadow p-4 hover:shadow-md transition cursor-pointer" onclick="scrollToQuestion(this)" data-question-text="<?php echo safeHtml($faq['question']); ?>">
                    <div class="flex items-start space-x-3">
                        <i class="ri-star-fill text-yellow-500 mt-1"></i>
                        <div>
                            <p class="font-medium text-gray-800"><?php echo safeHtml($faq['question']); ?></p>
                            <p class="text-sm text-gray-500 mt-1"><?php echo safeHtml(substr($faq['answer'], 0, 100)); ?>...</p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Submit Question Form -->
<div class="bg-gray-100 py-12 mt-12">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <div class="text-center mb-6">
                <i class="ri-question-answer-line text-4xl text-blue-600 mb-2"></i>
                <h2 class="text-2xl font-bold text-gray-800">Ask a Question</h2>
                <p class="text-gray-600">Can't find your question? Submit it and we'll get back to you</p>
            </div>
            
            <form id="askQuestionForm" class="space-y-4">
                <div>
                    <input type="text" id="questionName" placeholder="Your Name" required 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <input type="email" id="questionEmail" placeholder="Your Email" required 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <textarea id="questionText" rows="3" placeholder="Your Question" required 
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition">
                    Submit Question
                </button>
            </form>
            
            <div id="formSuccess" class="hidden mt-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg text-center">
                Thank you! Your question has been submitted. We'll respond within 24 hours.
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-gray-900 text-white pt-12 pb-6">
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
// Accordion functionality
document.querySelectorAll('.faq-question').forEach(question => {
    question.addEventListener('click', () => {
        const answer = question.nextElementSibling;
        const isActive = answer.classList.contains('active');
        
        // Close all other answers
        document.querySelectorAll('.faq-answer').forEach(item => {
            if (item !== answer) {
                item.classList.remove('active');
                item.previousElementSibling.classList.remove('active');
            }
        });
        
        // Toggle current answer
        if (!isActive) {
            answer.classList.add('active');
            question.classList.add('active');
        } else {
            answer.classList.remove('active');
            question.classList.remove('active');
        }
    });
});

// Search functionality
const searchInput = document.getElementById('faqSearch');
let searchTimeout;

searchInput.addEventListener('input', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        const searchTerm = this.value.toLowerCase().trim();
        const faqItems = document.querySelectorAll('.faq-accordion');
        let hasResults = false;
        
        if (searchTerm === '') {
            // Reset all items
            faqItems.forEach(item => {
                item.style.display = 'block';
            });
            document.getElementById('noResults').classList.add('hidden');
            return;
        }
        
        faqItems.forEach(item => {
            const question = item.getAttribute('data-question') || '';
            const answer = item.getAttribute('data-answer') || '';
            const matches = question.includes(searchTerm) || answer.includes(searchTerm);
            
            if (matches) {
                item.style.display = 'block';
                hasResults = true;
                
                // Highlight matching text
                highlightText(item, searchTerm);
            } else {
                item.style.display = 'none';
            }
        });
        
        // Show no results message
        if (!hasResults) {
            document.getElementById('noResults').classList.remove('hidden');
        } else {
            document.getElementById('noResults').classList.add('hidden');
        }
    }, 300);
});

function highlightText(element, searchTerm) {
    // Remove existing highlights
    element.querySelectorAll('.search-highlight').forEach(highlight => {
        const parent = highlight.parentNode;
        parent.replaceChild(document.createTextNode(highlight.textContent), highlight);
        parent.normalize();
    });
    
    if (!searchTerm) return;
    
    // Highlight in question
    const questionElement = element.querySelector('.faq-question h3');
    if (questionElement) {
        const questionText = questionElement.textContent;
        const regex = new RegExp(`(${searchTerm})`, 'gi');
        if (regex.test(questionText)) {
            questionElement.innerHTML = questionText.replace(regex, '<span class="search-highlight">$1</span>');
        }
    }
}

// Category filtering
document.querySelectorAll('.category-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        const category = tab.getAttribute('data-category');
        
        // Update active tab
        document.querySelectorAll('.category-tab').forEach(t => {
            t.classList.remove('active', 'bg-blue-600', 'text-white');
            t.classList.add('bg-gray-200', 'text-gray-700');
        });
        tab.classList.add('active', 'bg-blue-600', 'text-white');
        tab.classList.remove('bg-gray-200', 'text-gray-700');
        
        // Filter FAQs
        const faqItems = document.querySelectorAll('.faq-accordion');
        let hasVisible = false;
        
        faqItems.forEach(item => {
            if (category === 'all' || item.getAttribute('data-category') === category) {
                item.style.display = 'block';
                hasVisible = true;
            } else {
                item.style.display = 'none';
            }
        });
        
        // Clear search when using category filter
        if (searchInput) {
            searchInput.value = '';
        }
        
        // Show message if no items in category
        if (!hasVisible) {
            document.getElementById('noResults').classList.remove('hidden');
            document.querySelector('#noResults p').textContent = 'No questions in this category yet';
        } else {
            document.getElementById('noResults').classList.add('hidden');
        }
    });
});

function resetSearch() {
    if (searchInput) {
        searchInput.value = '';
        // Trigger search event
        const event = new Event('input');
        searchInput.dispatchEvent(event);
    }
    
    // Reset category filter
    document.querySelectorAll('.category-tab').forEach(tab => {
        if (tab.getAttribute('data-category') === 'all') {
            tab.click();
        }
    });
}

function scrollToQuestion(element) {
    const questionText = element.getAttribute('data-question-text');
    if (searchInput) {
        searchInput.value = questionText;
        const event = new Event('input');
        searchInput.dispatchEvent(event);
        
        // Scroll to first result
        setTimeout(() => {
            const firstResult = document.querySelector('.faq-accordion[style*="block"]');
            if (firstResult) {
                firstResult.scrollIntoView({ behavior: 'smooth', block: 'start' });
                // Open the FAQ
                const questionDiv = firstResult.querySelector('.faq-question');
                if (questionDiv) {
                    questionDiv.click();
                }
            }
        }, 100);
    }
}

function markHelpful(faqId) {
    // You can implement AJAX call here to track helpful votes
    alert('Thank you for your feedback!');
}

// Form submission
document.getElementById('askQuestionForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const formData = {
        name: document.getElementById('questionName').value,
        email: document.getElementById('questionEmail').value,
        question: document.getElementById('questionText').value
    };
    
    // Here you would send to your backend
    // For now, just show success message
    document.getElementById('askQuestionForm').classList.add('hidden');
    document.getElementById('formSuccess').classList.remove('hidden');
    
    // Reset form after 3 seconds
    setTimeout(() => {
        document.getElementById('askQuestionForm').reset();
        document.getElementById('askQuestionForm').classList.remove('hidden');
        document.getElementById('formSuccess').classList.add('hidden');
    }, 3000);
});

// Open first FAQ by default (optional)
setTimeout(() => {
    const firstQuestion = document.querySelector('.faq-question');
    if (firstQuestion && window.location.hash === '#faq') {
        firstQuestion.click();
    }
}, 100);
</script>

</body>
</html>
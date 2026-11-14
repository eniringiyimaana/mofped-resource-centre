<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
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

$message = '';
$error = '';
$success = false;

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username']);
    $email = sanitizeInput($_POST['email']);
    $full_name = sanitizeInput($_POST['full_name']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $department = sanitizeInput($_POST['department'] ?? '');
    
    // Validation
    $errors = [];
    
    // Username validation
    if (empty($username)) {
        $errors[] = "Username is required";
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
        $errors[] = "Username must be 3-20 characters and can only contain letters, numbers, and underscores";
    }
    
    // Email validation
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    }
    
    // Full name validation
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    // Password validation
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // Check if username or email already exists
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = "Username or email already exists. Please choose a different one.";
        }
    }
    
    // Create user if no errors
    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        // Get registered_user role_id (role_id = 2 for regular users)
        $stmt = $pdo->prepare("SELECT id FROM roles WHERE name = 'registered_user'");
        $stmt->execute();
        $role = $stmt->fetch();
        $role_id = $role ? $role['id'] : 2;
        
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, phone, department, role_id, is_active, email_verified) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, 1, 0)");
            $stmt->execute([$username, $email, $password_hash, $full_name, $phone, $department, $role_id]);
            
            $success = true;
            $message = "Registration successful! You can now login to your account.";
            
            // Auto login after registration (optional)
            // $_SESSION['user_id'] = $pdo->lastInsertId();
            // $_SESSION['username'] = $username;
            // $_SESSION['full_name'] = $full_name;
            // header('Location: index.php');
            // exit();
            
        } catch (PDOException $e) {
            $error = "Registration failed. Please try again.";
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$page_title = 'Register - MoFPED Resource Centre';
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
                <a href="login.php" class="text-gray-700 hover:text-blue-600">Login</a>
                <a href="register.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">Register</a>
            </div>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="relative bg-gradient-to-r from-blue-900 to-blue-700 text-white py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-4xl md:text-5xl font-bold mb-4">Create an Account</h1>
        <p class="text-xl max-w-3xl mx-auto">Join the MoFPED Resource Centre to access and download documents</p>
    </div>
</section>

<!-- Registration Form -->
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="bg-white rounded-lg shadow-xl overflow-hidden">
        <div class="md:flex">
            <!-- Left Side - Form -->
            <div class="md:w-2/3 p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Register New Account</h2>
                
                <?php if ($success): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
                        <i class="ri-checkbox-circle-line mr-2"></i> <?php echo $message; ?>
                    </div>
                    <div class="text-center mt-4">
                        <a href="login.php" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                            Go to Login →
                        </a>
                    </div>
                <?php else: ?>
                    <?php if ($error): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                            <i class="ri-error-warning-line mr-2"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Username <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="username" required 
                                   value="<?php echo isset($_POST['username']) ? safeHtml($_POST['username']) : ''; ?>"
                                   placeholder="Choose a username (3-20 characters)"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Only letters, numbers, and underscores</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Email Address <span class="text-red-500">*</span>
                            </label>
                            <input type="email" name="email" required 
                                   value="<?php echo isset($_POST['email']) ? safeHtml($_POST['email']) : ''; ?>"
                                   placeholder="your@email.com"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Full Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="full_name" required 
                                   value="<?php echo isset($_POST['full_name']) ? safeHtml($_POST['full_name']) : ''; ?>"
                                   placeholder="Your full name"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Password <span class="text-red-500">*</span>
                                </label>
                                <input type="password" name="password" required 
                                       placeholder="Minimum 6 characters"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Confirm Password <span class="text-red-500">*</span>
                                </label>
                                <input type="password" name="confirm_password" required 
                                       placeholder="Re-enter password"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Phone Number
                                </label>
                                <input type="tel" name="phone" 
                                       value="<?php echo isset($_POST['phone']) ? safeHtml($_POST['phone']) : ''; ?>"
                                       placeholder="+256 XXX XXX XXX"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Department/Organization
                                </label>
                                <input type="text" name="department" 
                                       value="<?php echo isset($_POST['department']) ? safeHtml($_POST['department']) : ''; ?>"
                                       placeholder="e.g., Ministry, University, Private Sector"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div class="bg-blue-50 rounded-lg p-4 mt-4">
                            <div class="flex items-start">
                                <input type="checkbox" id="terms" required class="mt-1 mr-3">
                                <label for="terms" class="text-sm text-gray-700">
                                    I agree to the <a href="terms.php" class="text-blue-600 hover:underline">Terms of Service</a> 
                                    and <a href="privacy.php" class="text-blue-600 hover:underline">Privacy Policy</a>
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition font-medium">
                            <i class="ri-user-add-line mr-2"></i> Create Account
                        </button>
                    </form>
                    
                    <div class="mt-6 text-center text-sm text-gray-600">
                        Already have an account? 
                        <a href="login.php" class="text-blue-600 hover:text-blue-800 font-medium">Login here</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Right Side - Benefits -->
            <div class="md:w-1/3 bg-gradient-to-br from-blue-600 to-blue-800 p-8 text-white">
                <h3 class="text-xl font-bold mb-4">Benefits of Registration</h3>
                <ul class="space-y-3">
                    <li class="flex items-start">
                        <i class="ri-checkbox-circle-line mr-2 mt-1"></i>
                        <span>Download documents</span>
                    </li>
                    <li class="flex items-start">
                        <i class="ri-checkbox-circle-line mr-2 mt-1"></i>
                        <span>Bookmark favorite resources</span>
                    </li>
                    <li class="flex items-start">
                        <i class="ri-checkbox-circle-line mr-2 mt-1"></i>
                        <span>Request unavailable documents</span>
                    </li>
                    <li class="flex items-start">
                        <i class="ri-checkbox-circle-line mr-2 mt-1"></i>
                        <span>Track download history</span>
                    </li>
                    <li class="flex items-start">
                        <i class="ri-checkbox-circle-line mr-2 mt-1"></i>
                        <span>Receive notifications</span>
                    </li>
                    <li class="flex items-start">
                        <i class="ri-checkbox-circle-line mr-2 mt-1"></i>
                        <span>Submit feedback and suggestions</span>
                    </li>
                </ul>
                
                <div class="mt-6 pt-6 border-t border-blue-500">
                    <p class="text-sm text-blue-100">
                        <i class="ri-information-line mr-1"></i>
                        Registration is free and takes less than 2 minutes!
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Why Register Section -->
    <div class="mt-12 text-center">
        <h3 class="text-2xl font-bold text-gray-800 mb-4">Why Join MoFPED Resource Centre?</h3>
        <div class="grid md:grid-cols-3 gap-6 mt-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="ri-file-copy-line text-xl text-blue-600"></i>
                </div>
                <h4 class="font-semibold mb-2">Access Government Publications</h4>
                <p class="text-sm text-gray-600">Get access to budget documents, economic reports, and policy papers</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="ri-download-line text-xl text-green-600"></i>
                </div>
                <h4 class="font-semibold mb-2">Free Downloads</h4>
                <p class="text-sm text-gray-600">Download up to 50 documents per month at no cost</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="ri-customer-service-line text-xl text-purple-600"></i>
                </div>
                <h4 class="font-semibold mb-2">Professional Support</h4>
                <p class="text-sm text-gray-600">Get assistance from our librarian team for research needs</p>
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
// Password strength indicator (optional enhancement)
const passwordInput = document.querySelector('input[name="password"]');
if (passwordInput) {
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        const strength = document.getElementById('passwordStrength');
        if (!strength) {
            const strengthDiv = document.createElement('div');
            strengthDiv.id = 'passwordStrength';
            strengthDiv.className = 'text-xs mt-1';
            this.parentNode.appendChild(strengthDiv);
        }
        const strengthDiv = document.getElementById('passwordStrength');
        if (password.length === 0) {
            strengthDiv.innerHTML = '';
        } else if (password.length < 6) {
            strengthDiv.innerHTML = '<span class="text-red-500">Weak - Minimum 6 characters required</span>';
        } else if (password.length < 8) {
            strengthDiv.innerHTML = '<span class="text-yellow-500">Fair - Add more characters for stronger password</span>';
        } else {
            strengthDiv.innerHTML = '<span class="text-green-500">Strong password!</span>';
        }
    });
}
</script>

</body>
</html>
<?php
session_start();

// Check authentication - only administrators can access settings
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] !== 'administrator') {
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
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'general';

// Get current settings
$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value, setting_type FROM system_settings");
while ($row = $stmt->fetch()) {
    $value = $row['setting_value'];
    if ($row['setting_type'] === 'boolean') {
        $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
    } elseif ($row['setting_type'] === 'number') {
        $value = intval($value);
    } elseif ($row['setting_type'] === 'json') {
        $value = json_decode($value, true);
    }
    $settings[$row['setting_key']] = $value;
}

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_general') {
        $site_name = sanitizeInput($_POST['site_name']);
        $site_description = sanitizeInput($_POST['site_description']);
        $contact_email = sanitizeInput($_POST['contact_email']);
        $items_per_page = (int)$_POST['items_per_page'];
        
        try {
            $stmt = $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->execute([$site_name, 'site_name']);
            $stmt->execute([$site_description, 'site_description']);
            $stmt->execute([$contact_email, 'contact_email']);
            $stmt->execute([$items_per_page, 'items_per_page']);
            $message = "General settings updated successfully!";
            
            // Refresh settings
            $settings['site_name'] = $site_name;
            $settings['site_description'] = $site_description;
            $settings['contact_email'] = $contact_email;
            $settings['items_per_page'] = $items_per_page;
        } catch (PDOException $e) {
            $error = "Failed to update settings: " . $e->getMessage();
        }
    } elseif ($action === 'update_upload') {
        $max_upload_size = (int)$_POST['max_upload_size'];
        $allowed_file_types = sanitizeInput($_POST['allowed_file_types']);
        
        try {
            $stmt = $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->execute([$max_upload_size, 'max_upload_size']);
            $stmt->execute([$allowed_file_types, 'allowed_file_types']);
            $message = "Upload settings updated successfully!";
            
            $settings['max_upload_size'] = $max_upload_size;
            $settings['allowed_file_types'] = $allowed_file_types;
        } catch (PDOException $e) {
            $error = "Failed to update upload settings";
        }
    } elseif ($action === 'update_security') {
        $maintenance_mode = isset($_POST['maintenance_mode']) ? 'true' : 'false';
        $email_notifications = isset($_POST['email_notifications']) ? 'true' : 'false';
        
        try {
            $stmt = $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->execute([$maintenance_mode, 'maintenance_mode']);
            $stmt->execute([$email_notifications, 'email_notifications']);
            $message = "Security settings updated successfully!";
            
            $settings['maintenance_mode'] = $maintenance_mode === 'true';
            $settings['email_notifications'] = $email_notifications === 'true';
        } catch (PDOException $e) {
            $error = "Failed to update security settings";
        }
    } elseif ($action === 'clear_cache') {
        // Clear cache directories
        $cache_dirs = ['../cache', '../logs'];
        foreach ($cache_dirs as $dir) {
            if (file_exists($dir)) {
                $files = glob($dir . '/*');
                foreach ($files as $file) {
                    if (is_file($file)) {
                        unlink($file);
                    }
                }
            }
        }
        $message = "Cache cleared successfully!";
    } elseif ($action === 'backup_database') {
        // Create database backup
        $backup_file = '../backups/backup_' . date('Y-m-d_H-i-s') . '.sql';
        $backup_dir = dirname($backup_file);
        
        if (!file_exists($backup_dir)) {
            mkdir($backup_dir, 0777, true);
        }
        
        // Get database credentials from config
        $db_host = 'localhost';
        $db_name = 'mofped_resource_centre';
        $db_user = 'root';
        $db_pass = '';
        
        $command = sprintf(
            'mysqldump --host=%s --user=%s --password=%s %s > %s',
            escapeshellarg($db_host),
            escapeshellarg($db_user),
            escapeshellarg($db_pass),
            escapeshellarg($db_name),
            escapeshellarg($backup_file)
        );
        
        // Note: This may not work on all servers. Alternative PHP method below.
        // For now, show manual backup instructions
        $message = "Database backup feature requires mysqldump. Please use phpMyAdmin for backups.";
    }
}

// Get system information
$system_info = [
    'php_version' => phpversion(),
    'mysql_version' => $pdo->getAttribute(PDO::ATTR_SERVER_VERSION),
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_execution_time' => ini_get('max_execution_time'),
    'memory_limit' => ini_get('memory_limit'),
];

// Get database statistics
$stmt = $pdo->query("SELECT COUNT(*) as table_count FROM information_schema.tables WHERE table_schema = 'mofped_resource_centre'");
$db_stats['table_count'] = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT SUM(data_length + index_length) as size FROM information_schema.tables WHERE table_schema = 'mofped_resource_centre'");
$db_size = $stmt->fetchColumn();
$db_stats['size'] = $db_size ? round($db_size / 1024 / 1024, 2) : 0;

$page_title = 'System Settings - Admin';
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
                <h1 class="text-2xl font-bold mb-6">System Settings</h1>
                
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
                
                <!-- Settings Tabs -->
                <div class="bg-white rounded-lg shadow mb-6">
                    <div class="border-b border-gray-200">
                        <nav class="flex flex-wrap -mb-px">
                            <a href="?tab=general" class="inline-block py-4 px-6 text-sm font-medium <?php echo $active_tab == 'general' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                <i class="ri-settings-3-line mr-2"></i> General
                            </a>
                            <a href="?tab=upload" class="inline-block py-4 px-6 text-sm font-medium <?php echo $active_tab == 'upload' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                <i class="ri-upload-line mr-2"></i> Upload Settings
                            </a>
                            <a href="?tab=security" class="inline-block py-4 px-6 text-sm font-medium <?php echo $active_tab == 'security' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                <i class="ri-lock-line mr-2"></i> Security
                            </a>
                            <a href="?tab=maintenance" class="inline-block py-4 px-6 text-sm font-medium <?php echo $active_tab == 'maintenance' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                <i class="ri-tools-line mr-2"></i> Maintenance
                            </a>
                            <a href="?tab=system" class="inline-block py-4 px-6 text-sm font-medium <?php echo $active_tab == 'system' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700'; ?>">
                                <i class="ri-information-line mr-2"></i> System Info
                            </a>
                        </nav>
                    </div>
                </div>
                
                <!-- General Settings Tab -->
                <?php if ($active_tab == 'general'): ?>
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-xl font-semibold mb-6">General Settings</h2>
                    <form method="POST" action="" class="space-y-5">
                        <input type="hidden" name="action" value="update_general">
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Site Name</label>
                            <input type="text" name="site_name" value="<?php echo safeHtml($settings['site_name'] ?? 'MoFPED Resource Centre'); ?>" 
                                   class="w-full max-w-md px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Displayed in browser title and header</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Site Description</label>
                            <textarea name="site_description" rows="3" class="w-full max-w-md px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"><?php echo safeHtml($settings['site_description'] ?? 'Ministry of Finance Resource Centre'); ?></textarea>
                            <p class="text-xs text-gray-500 mt-1">Used for SEO and meta description</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Contact Email</label>
                            <input type="email" name="contact_email" value="<?php echo safeHtml($settings['contact_email'] ?? 'resource@mofped.go.ug'); ?>" 
                                   class="w-full max-w-md px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">System notifications will be sent to this email</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Items Per Page</label>
                            <input type="number" name="items_per_page" value="<?php echo $settings['items_per_page'] ?? 12; ?>" min="5" max="100"
                                   class="w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Number of resources displayed per page (5-100)</p>
                        </div>
                        
                        <div class="flex justify-end">
                            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
                
                <!-- Upload Settings Tab -->
                <?php if ($active_tab == 'upload'): ?>
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-xl font-semibold mb-6">Upload Settings</h2>
                    <form method="POST" action="" class="space-y-5">
                        <input type="hidden" name="action" value="update_upload">
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Max Upload Size (MB)</label>
                            <input type="number" name="max_upload_size" value="<?php echo ($settings['max_upload_size'] ?? 10485760) / 1024 / 1024; ?>" 
                                   min="1" max="100" step="1"
                                   class="w-32 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Maximum file size for uploads (1-100 MB)</p>
                            <p class="text-xs text-orange-500 mt-1">Note: PHP limit is <?php echo ini_get('upload_max_filesize'); ?></p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Allowed File Types</label>
                            <input type="text" name="allowed_file_types" value="<?php echo safeHtml($settings['allowed_file_types'] ?? 'pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png'); ?>" 
                                   class="w-full max-w-lg px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Comma-separated list of allowed file extensions</p>
                            <p class="text-xs text-gray-500">Example: pdf,doc,docx,xls,xlsx</p>
                        </div>
                        
                        <div class="bg-yellow-50 rounded-lg p-4">
                            <p class="text-sm text-yellow-800">
                                <i class="ri-information-line mr-2"></i>
                                <strong>Note:</strong> Changing these settings will affect all future uploads. Existing files are not affected.
                            </p>
                        </div>
                        
                        <div class="flex justify-end">
                            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
                
                <!-- Security Settings Tab -->
                <?php if ($active_tab == 'security'): ?>
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-xl font-semibold mb-6">Security Settings</h2>
                    <form method="POST" action="" class="space-y-5">
                        <input type="hidden" name="action" value="update_security">
                        
                        <div class="flex items-center justify-between">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Maintenance Mode</label>
                                <p class="text-xs text-gray-500">When enabled, only admins can access the site</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="maintenance_mode" class="sr-only peer" 
                                       <?php echo ($settings['maintenance_mode'] ?? false) ? 'checked' : ''; ?>>
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                <span class="ml-3 text-sm font-medium text-gray-900" id="maintenanceStatus">
                                    <?php echo ($settings['maintenance_mode'] ?? false) ? 'Enabled' : 'Disabled'; ?>
                                </span>
                            </label>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Email Notifications</label>
                                <p class="text-xs text-gray-500">Send email notifications for system events</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="email_notifications" class="sr-only peer" 
                                       <?php echo ($settings['email_notifications'] ?? true) ? 'checked' : ''; ?>>
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                            </label>
                        </div>
                        
                        <div class="bg-blue-50 rounded-lg p-4">
                            <p class="text-sm text-blue-800">
                                <i class="ri-shield-check-line mr-2"></i>
                                <strong>Security Recommendations:</strong>
                            </p>
                            <ul class="text-xs text-blue-700 mt-2 space-y-1 list-disc list-inside">
                                <li>Enable HTTPS on your server</li>
                                <li>Use strong passwords for admin accounts</li>
                                <li>Regularly backup your database</li>
                                <li>Keep PHP and MySQL updated</li>
                            </ul>
                        </div>
                        
                        <div class="flex justify-end">
                            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
                
                <!-- Maintenance Tab -->
                <?php if ($active_tab == 'maintenance'): ?>
                <div class="grid gap-6">
                    <!-- Clear Cache -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-xl font-semibold mb-4">Clear Cache</h2>
                        <p class="text-gray-600 mb-4">Clear system cache to refresh data and improve performance.</p>
                        <form method="POST" action="" onsubmit="return confirm('Clear all cache files? This may temporarily slow down the system while cache rebuilds.')">
                            <input type="hidden" name="action" value="clear_cache">
                            <button type="submit" class="bg-yellow-600 text-white px-4 py-2 rounded-lg hover:bg-yellow-700">
                                <i class="ri-refresh-line mr-2"></i> Clear Cache
                            </button>
                        </form>
                    </div>
                    
                    <!-- Database Backup -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-xl font-semibold mb-4">Database Backup</h2>
                        <p class="text-gray-600 mb-4">Create a backup of your database to prevent data loss.</p>
                        <div class="flex space-x-3">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="backup_database">
                                <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
                                    <i class="ri-database-backup-line mr-2"></i> Backup Database
                                </button>
                            </form>
                            <a href="../backups/" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">
                                <i class="ri-folder-open-line mr-2"></i> View Backups
                            </a>
                        </div>
                        <p class="text-xs text-gray-500 mt-3">Backups are stored in the /backups directory</p>
                    </div>
                    
                    <!-- Database Optimization -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-xl font-semibold mb-4">Database Optimization</h2>
                        <p class="text-gray-600 mb-4">Optimize database tables for better performance.</p>
                        <form method="POST" action="" onsubmit="return confirm('Optimize database tables? This may take a few minutes.')">
                            <input type="hidden" name="action" value="optimize_db">
                            <button type="submit" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">
                                <i class="ri-speed-line mr-2"></i> Optimize Database
                            </button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- System Info Tab -->
                <?php if ($active_tab == 'system'): ?>
                <div class="grid gap-6">
                    <!-- Server Information -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-xl font-semibold mb-4">Server Information</h2>
                        <div class="space-y-3">
                            <div class="flex justify-between border-b pb-2">
                                <span class="font-medium">PHP Version:</span>
                                <span><?php echo $system_info['php_version']; ?></span>
                            </div>
                            <div class="flex justify-between border-b pb-2">
                                <span class="font-medium">MySQL Version:</span>
                                <span><?php echo $system_info['mysql_version']; ?></span>
                            </div>
                            <div class="flex justify-between border-b pb-2">
                                <span class="font-medium">Server Software:</span>
                                <span><?php echo $system_info['server_software']; ?></span>
                            </div>
                            <div class="flex justify-between border-b pb-2">
                                <span class="font-medium">Upload Max Size:</span>
                                <span><?php echo $system_info['upload_max_filesize']; ?></span>
                            </div>
                            <div class="flex justify-between border-b pb-2">
                                <span class="font-medium">Post Max Size:</span>
                                <span><?php echo $system_info['post_max_size']; ?></span>
                            </div>
                            <div class="flex justify-between border-b pb-2">
                                <span class="font-medium">Max Execution Time:</span>
                                <span><?php echo $system_info['max_execution_time']; ?> seconds</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="font-medium">Memory Limit:</span>
                                <span><?php echo $system_info['memory_limit']; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Database Information -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-xl font-semibold mb-4">Database Information</h2>
                        <div class="space-y-3">
                            <div class="flex justify-between border-b pb-2">
                                <span class="font-medium">Database Name:</span>
                                <span>mofped_resource_centre</span>
                            </div>
                            <div class="flex justify-between border-b pb-2">
                                <span class="font-medium">Number of Tables:</span>
                                <span><?php echo $db_stats['table_count']; ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="font-medium">Database Size:</span>
                                <span><?php echo $db_stats['size']; ?> MB</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- PHP Extensions -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-xl font-semibold mb-4">PHP Extensions</h2>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                            <?php
                            $extensions = ['pdo_mysql', 'mysqli', 'gd', 'json', 'session', 'openssl', 'curl', 'zip'];
                            foreach ($extensions as $ext):
                                $loaded = extension_loaded($ext);
                            ?>
                                <div class="flex items-center space-x-2">
                                    <?php if ($loaded): ?>
                                        <i class="ri-checkbox-circle-line text-green-600"></i>
                                        <span class="text-sm"><?php echo $ext; ?></span>
                                    <?php else: ?>
                                        <i class="ri-close-circle-line text-red-600"></i>
                                        <span class="text-sm text-gray-500"><?php echo $ext; ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
            </div>
        </div>
    </div>
    
    <script>
    // Toggle switch status text
    document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const statusSpan = this.parentElement.nextElementSibling;
            if (statusSpan && statusSpan.classList.contains('text-sm')) {
                statusSpan.textContent = this.checked ? 'Enabled' : 'Disabled';
            }
        });
    });
    </script>
</body>
</html>
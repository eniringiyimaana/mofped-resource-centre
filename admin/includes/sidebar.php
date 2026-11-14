<?php
// admin/includes/sidebar.php
?>
<div class="w-64 bg-gray-900 text-white flex flex-col">
    <div class="p-4 border-b border-gray-800">
        <h2 class="text-xl font-bold">MoFPED Admin</h2>
        <p class="text-xs text-gray-400 mt-1">Resource Centre</p>
    </div>
    
    <nav class="flex-1 overflow-y-auto py-4">
        <a href="dashboard.php" class="flex items-center px-4 py-3 <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-gray-800' : 'hover:bg-gray-700'; ?> transition">
            <i class="ri-dashboard-line mr-3"></i> Dashboard
        </a>
        <a href="users.php" class="flex items-center px-4 py-3 <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'bg-gray-800' : 'hover:bg-gray-700'; ?> transition">
            <i class="ri-user-line mr-3"></i> Users
        </a>
        <a href="resources.php" class="flex items-center px-4 py-3 <?php echo basename($_SERVER['PHP_SELF']) == 'resources.php' ? 'bg-gray-800' : 'hover:bg-gray-700'; ?> transition">
            <i class="ri-file-line mr-3"></i> Resources
        </a>
        <a href="support-tickets.php" class="flex items-center px-4 py-3 <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'bg-gray-800' : 'hover:bg-gray-700'; ?> transition">
            <i class="ri-folder-line mr-3"></i> Support Tickets
        </a>
        <a href="requests.php" class="flex items-center px-4 py-3 <?php echo basename($_SERVER['PHP_SELF']) == 'requests.php' ? 'bg-gray-800' : 'hover:bg-gray-700'; ?> transition">
            <i class="ri-file-request-line mr-3"></i> Document Requests
        </a>
        <a href="tutorials.php" class="flex items-center px-4 py-3 <?php echo basename($_SERVER['PHP_SELF']) == 'tutorials.php' ? 'bg-gray-800' : 'hover:bg-gray-700'; ?> transition">
            <i class="ri-video-line mr-3"></i> Tutorials
        </a>
        <a href="faq.php" class="flex items-center px-4 py-3 <?php echo basename($_SERVER['PHP_SELF']) == 'faq.php' ? 'bg-gray-800' : 'hover:bg-gray-700'; ?> transition">
            <i class="ri-question-line mr-3"></i> FAQ
        </a>
        <a href="announcements.php" class="flex items-center px-4 py-3 <?php echo basename($_SERVER['PHP_SELF']) == 'announcements.php' ? 'bg-gray-800' : 'hover:bg-gray-700'; ?> transition">
            <i class="ri-megaphone-line mr-3"></i> Announcements
        </a>
        <a href="feedback.php" class="flex items-center px-4 py-3 <?php echo basename($_SERVER['PHP_SELF']) == 'feedback.php' ? 'bg-gray-800' : 'hover:bg-gray-700'; ?> transition">
            <i class="ri-feedback-line mr-3"></i> Feedback
        </a>
        <a href="reports.php" class="flex items-center px-4 py-3 <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'bg-gray-800' : 'hover:bg-gray-700'; ?> transition">
            <i class="ri-bar-chart-line mr-3"></i> Reports
        </a>
        <a href="settings.php" class="flex items-center px-4 py-3 <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'bg-gray-800' : 'hover:bg-gray-700'; ?> transition">
            <i class="ri-settings-line mr-3"></i> Settings
        </a>
        <a href="manuals.php" class="flex items-center px-4 py-3 <?php echo basename($_SERVER['PHP_SELF']) == 'manuals.php' ? 'bg-gray-800' : 'hover:bg-gray-700'; ?> transition">
            <i class="ri-file-pdf-line mr-3"></i> User Manuals
        </a>
    </nav>
    
    <div class="p-4 border-t border-gray-800">
        <div class="flex items-center space-x-3 mb-3">
            <div class="w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center">
                <i class="ri-user-line text-white"></i>
            </div>
            <div>
                <p class="text-sm font-medium"><?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?></p>
                <p class="text-xs text-gray-400"><?php echo ucfirst($_SESSION['role_name']); ?></p>
            </div>
        </div>
        <a href="../logout.php" class="flex items-center text-red-400 hover:text-red-300 transition">
            <i class="ri-logout-box-line mr-2"></i> Logout
        </a>
    </div>
</div>
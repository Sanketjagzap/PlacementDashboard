<?php
// Installation and Setup Verification Script
// Run this file to check if everything is properly configured

error_reporting(E_ALL);
ini_set('display_errors', 1);

$results = [];
$overallStatus = true;

function checkStatus($condition, $message, $fix = '') {
    global $results, $overallStatus;
    $status = $condition ? 'PASS' : 'FAIL';
    if (!$condition) $overallStatus = false;
    
    $results[] = [
        'status' => $status,
        'message' => $message,
        'fix' => $fix
    ];
    
    return $condition;
}

// Check 1: PHP Version
checkStatus(
    version_compare(PHP_VERSION, '7.4.0', '>='),
    'PHP Version: ' . PHP_VERSION,
    'Please upgrade to PHP 7.4 or higher'
);

// Check 2: Required PHP Extensions
$requiredExtensions = ['pdo', 'pdo_mysql', 'json'];
foreach ($requiredExtensions as $ext) {
    checkStatus(
        extension_loaded($ext),
        "PHP Extension: $ext",
        "Please install the $ext PHP extension"
    );
}

// Check 3: Configuration File
checkStatus(
    file_exists('config.php'),
    'Configuration file exists',
    'Make sure config.php is present in the root directory'
);

// Check 4: Database Configuration
if (file_exists('config.php')) {
    require_once 'config.php';
    
    checkStatus(
        defined('DB_HOST') && defined('DB_USERNAME') && defined('DB_NAME'),
        'Database configuration defined',
        'Check config.php for proper database settings'
    );
    
    // Check 5: Database Connection
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        checkStatus(
            true,
            'Database connection successful',
            ''
        );
        
        // Check 6: Required Tables
        $requiredTables = ['users', 'classes', 'domains', 'students'];
        foreach ($requiredTables as $table) {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            checkStatus(
                $stmt->rowCount() > 0,
                "Database table: $table",
                "Run the database_setup.sql script to create the $table table"
            );
        }
        
        // Check 7: Admin User
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE username = 'admin'");
        $adminExists = $stmt->fetch()['count'] > 0;
        checkStatus(
            $adminExists,
            'Admin user exists',
            'Run the database_setup.sql script to create the admin user'
        );
        
        // Check 8: Sample Data
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM classes");
        $classCount = $stmt->fetch()['count'];
        checkStatus(
            $classCount > 0,
            "Sample classes loaded ($classCount classes)",
            'Sample data will be helpful for testing'
        );
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM domains");
        $domainCount = $stmt->fetch()['count'];
        checkStatus(
            $domainCount > 0,
            "Sample domains loaded ($domainCount domains)",
            'Sample data will be helpful for testing'
        );
        
    } catch (PDOException $e) {
        checkStatus(
            false,
            'Database connection failed: ' . $e->getMessage(),
            'Check your database credentials and ensure MySQL is running'
        );
    }
}

// Check 9: Required Directories
$requiredDirs = ['includes', 'api'];
foreach ($requiredDirs as $dir) {
    checkStatus(
        is_dir($dir),
        "Directory exists: $dir",
        "Create the $dir directory"
    );
}

// Check 10: Required Files
$requiredFiles = [
    'index.php' => 'Login page',
    'dashboard.php' => 'Dashboard',
    'students.php' => 'Student management',
    'settings.php' => 'Settings page',
    'filters.php' => 'Filters page',
    'auth.php' => 'Authentication',
    'database.php' => 'Database connection',
    'includes/header.php' => 'Header include',
    'includes/footer.php' => 'Footer include',
    'includes/nav.php' => 'Navigation include'
];

foreach ($requiredFiles as $file => $description) {
    checkStatus(
        file_exists($file),
        "$description ($file)",
        "Make sure $file is uploaded to the correct location"
    );
}

// Check 11: File Permissions (Unix/Linux only)
if (PHP_OS !== 'WINNT') {
    checkStatus(
        is_readable('.') && is_executable('.'),
        'Directory permissions',
        'Set directory permissions to 755'
    );
}

// Generate HTML Output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Placement Dashboard - Installation Check</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                <div class="px-6 py-4 bg-gradient-to-r from-blue-600 to-purple-600">
                    <h1 class="text-2xl font-bold text-white">
                        <i class="fas fa-cog mr-2"></i>
                        Placement Dashboard - Installation Check
                    </h1>
                    <p class="text-blue-100 mt-2">
                        Verifying system requirements and configuration
                    </p>
                </div>
                
                <div class="p-6">
                    <!-- Overall Status -->
                    <div class="mb-6 p-4 rounded-lg <?php echo $overallStatus ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200'; ?>">
                        <div class="flex items-center">
                            <div class="<?php echo $overallStatus ? 'text-green-500' : 'text-red-500'; ?>">
                                <i class="fas <?php echo $overallStatus ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> text-2xl mr-3"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold <?php echo $overallStatus ? 'text-green-800' : 'text-red-800'; ?>">
                                    <?php echo $overallStatus ? 'Installation Ready!' : 'Issues Found'; ?>
                                </h3>
                                <p class="<?php echo $overallStatus ? 'text-green-600' : 'text-red-600'; ?>">
                                    <?php echo $overallStatus ? 'All checks passed. Your system is ready to run Placement Dashboard.' : 'Please fix the issues below before proceeding.'; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Detailed Results -->
                    <div class="space-y-3">
                        <?php foreach ($results as $result): ?>
                        <div class="flex items-center justify-between p-3 rounded-lg border <?php echo $result['status'] === 'PASS' ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200'; ?>">
                            <div class="flex items-center">
                                <div class="<?php echo $result['status'] === 'PASS' ? 'text-green-500' : 'text-red-500'; ?> mr-3">
                                    <i class="fas <?php echo $result['status'] === 'PASS' ? 'fa-check' : 'fa-times'; ?>"></i>
                                </div>
                                <div>
                                    <span class="font-medium <?php echo $result['status'] === 'PASS' ? 'text-green-800' : 'text-red-800'; ?>">
                                        <?php echo htmlspecialchars($result['message']); ?>
                                    </span>
                                    <?php if ($result['status'] === 'FAIL' && !empty($result['fix'])): ?>
                                        <p class="text-sm text-red-600 mt-1">
                                            <i class="fas fa-info-circle mr-1"></i>
                                            <?php echo htmlspecialchars($result['fix']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="px-2 py-1 text-xs font-semibold rounded <?php echo $result['status'] === 'PASS' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                <?php echo $result['status']; ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="mt-6 flex flex-col sm:flex-row gap-3">
                        <?php if ($overallStatus): ?>
                        <a href="index.php" class="flex-1 bg-blue-600 text-white text-center py-2 px-4 rounded-lg hover:bg-blue-700 transition duration-200">
                            <i class="fas fa-sign-in-alt mr-2"></i>
                            Go to Login Page
                        </a>
                        <?php else: ?>
                        <button onclick="location.reload()" class="flex-1 bg-orange-600 text-white py-2 px-4 rounded-lg hover:bg-orange-700 transition duration-200">
                            <i class="fas fa-refresh mr-2"></i>
                            Recheck Installation
                        </button>
                        <?php endif; ?>
                        
                        <a href="README.md" target="_blank" class="flex-1 bg-gray-600 text-white text-center py-2 px-4 rounded-lg hover:bg-gray-700 transition duration-200">
                            <i class="fas fa-book mr-2"></i>
                            View Documentation
                        </a>
                    </div>
                    
                    <!-- Quick Setup Guide -->
                    <?php if (!$overallStatus): ?>
                    <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <h4 class="font-semibold text-blue-800 mb-2">
                            <i class="fas fa-lightbulb mr-2"></i>
                            Quick Setup Guide
                        </h4>
                        <ol class="text-sm text-blue-700 space-y-1">
                            <li>1. Import <code>database_setup.sql</code> into your MySQL database</li>
                            <li>2. Update database credentials in <code>config.php</code></li>
                            <li>3. Ensure all PHP files are uploaded correctly</li>
                            <li>4. Check file permissions (755 for directories, 644 for files)</li>
                            <li>5. Reload this page to verify the setup</li>
                        </ol>
                    </div>
                    <?php endif; ?>
                    
                    <!-- System Information -->
                    <div class="mt-6 p-4 bg-gray-50 border border-gray-200 rounded-lg">
                        <h4 class="font-semibold text-gray-800 mb-2">
                            <i class="fas fa-info-circle mr-2"></i>
                            System Information
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600">
                            <div>
                                <strong>PHP Version:</strong> <?php echo PHP_VERSION; ?>
                            </div>
                            <div>
                                <strong>Operating System:</strong> <?php echo PHP_OS; ?>
                            </div>
                            <div>
                                <strong>Web Server:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?>
                            </div>
                            <div>
                                <strong>Document Root:</strong> <?php echo $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown'; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>
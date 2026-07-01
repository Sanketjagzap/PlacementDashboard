<?php
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>

<!-- Mobile sidebar overlay -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 md:hidden hidden"></div>

<!-- Sidebar -->
<div id="sidebar" class="fixed top-0 left-0 z-50 w-64 h-screen bg-white border-r border-gray-200 sidebar-transition md:translate-x-0 sidebar-hidden md:sidebar-hidden">
    <div class="p-4 border-b border-gray-200">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-bold text-gray-800"><?php echo APP_NAME; ?></h2>
            <button onclick="toggleSidebar()" class="md:hidden text-gray-500 hover:text-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
    
    <nav class="mt-4">
        <ul class="space-y-1 px-4">
            <li>
                <a href="dashboard.php" class="flex items-center px-4 py-2 text-sm font-medium rounded-lg <?php echo $current_page == 'dashboard' ? 'bg-blue-50 text-blue-700 border-r-2 border-blue-700' : 'text-gray-700 hover:bg-gray-100'; ?>">
                    <i class="fas fa-chart-dashboard mr-3"></i>
                    Dashboard
                </a>
            </li>
            <li>
                <a href="students.php" class="flex items-center px-4 py-2 text-sm font-medium rounded-lg <?php echo $current_page == 'students' ? 'bg-blue-50 text-blue-700 border-r-2 border-blue-700' : 'text-gray-700 hover:bg-gray-100'; ?>">
                    <i class="fas fa-users mr-3"></i>
                    Students
                </a>
            </li>
            <li>
                <a href="filters.php" class="flex items-center px-4 py-2 text-sm font-medium rounded-lg <?php echo $current_page == 'filters' ? 'bg-blue-50 text-blue-700 border-r-2 border-blue-700' : 'text-gray-700 hover:bg-gray-100'; ?>">
                    <i class="fas fa-filter mr-3"></i>
                    Filters
                </a>
            </li>
            <li>
                <a href="settings.php" class="flex items-center px-4 py-2 text-sm font-medium rounded-lg <?php echo $current_page == 'settings' ? 'bg-blue-50 text-blue-700 border-r-2 border-blue-700' : 'text-gray-700 hover:bg-gray-100'; ?>">
                    <i class="fas fa-cog mr-3"></i>
                    Settings
                </a>
            </li>
        </ul>
    </nav>
    
    <div class="absolute bottom-4 left-4 right-4">
        <div class="bg-gray-50 rounded-lg p-3">
            <div class="flex items-center mb-2">
                <i class="fas fa-user-circle text-gray-400 mr-2"></i>
                <span class="text-sm font-medium text-gray-700"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
            </div>
            <a href="logout.php" class="flex items-center text-sm text-red-600 hover:text-red-800">
                <i class="fas fa-sign-out-alt mr-2"></i>
                Logout
            </a>
        </div>
    </div>
</div>

<!-- Top navigation bar -->
<div class="bg-white border-b border-gray-200 fixed top-0 right-0 left-0 md:left-64 z-30">
    <div class="px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center">
                <button onclick="toggleSidebar()" class="md:hidden text-gray-500 hover:text-gray-700 mr-4">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="text-lg font-semibold text-gray-900 capitalize">
                    <?php echo str_replace('_', ' ', $current_page); ?>
                </h1>
            </div>
            
            <div class="flex items-center space-x-4">
                <div class="text-sm text-gray-500">
                    <?php echo date('M d, Y H:i'); ?>
                </div>
                <div class="hidden md:block">
                    <span class="text-sm text-gray-700">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
                <a href="logout.php" class="text-red-600 hover:text-red-800 hidden md:block">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Main content wrapper -->
<div class="md:ml-64 pt-16">
    <main class="p-4 sm:p-6 lg:p-8">
</main>
</div>

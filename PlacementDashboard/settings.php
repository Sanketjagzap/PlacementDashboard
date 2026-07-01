<?php
require_once 'auth.php';

// Check authentication
$auth->requireLogin();

$page_title = 'Settings';
$show_nav = true;

$error_message = '';
$success_message = '';

try {
    $db = getDB();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action == 'add_class') {
            $class_name = trim($_POST['class_name'] ?? '');
            $next_class_id = (int)($_POST['next_class_id'] ?? 0);
            if (empty($class_name)) {
                $error_message = "Class name is required.";
            } else {
                // Check if class already exists
                $existing = $db->fetch("SELECT id FROM classes WHERE class_name = ?", [$class_name]);
                if ($existing) {
                    $error_message = "Class already exists!";
                } else {
                    if ($db->execute("INSERT INTO classes (class_name, next_class_id) VALUES (?, ?)", [$class_name, $next_class_id ?: null])) {
                        $success_message = "Class added successfully!";
                    } else {
                        $error_message = "Error adding class.";
                    }
                }
            }
        } elseif ($action == 'delete_class') {
            $class_id = (int)($_POST['class_id'] ?? 0);
            if ($class_id > 0) {
                // Check if class is being used by students
                $inUse = $db->fetch("SELECT COUNT(*) as count FROM students WHERE class_id = ?", [$class_id]);
                if ($inUse['count'] > 0) {
                    // First delete all students using this class
                    $db->execute("DELETE FROM students WHERE class_id = ?", [$class_id]);
                    $success_message = "Class and {$inUse['count']} associated student(s) deleted successfully!";
                }
                // Now delete the class
                if ($db->execute("DELETE FROM classes WHERE id = ?", [$class_id])) {
                    if ($inUse['count'] == 0) {
                        $success_message = "Class deleted successfully!";
                    }
                } else {
                    $error_message = "Error deleting class.";
                }
            }
        } elseif ($action == 'add_domain') {
            $domain_name = trim($_POST['domain_name'] ?? '');
            if (empty($domain_name)) {
                $error_message = "Domain name is required.";
            } else {
                // Check if domain already exists
                $existing = $db->fetch("SELECT id FROM domains WHERE domain_name = ?", [$domain_name]);
                if ($existing) {
                    $error_message = "Domain already exists!";
                } else {
                    if ($db->execute("INSERT INTO domains (domain_name) VALUES (?)", [$domain_name])) {
                        $success_message = "Domain added successfully!";
                    } else {
                        $error_message = "Error adding domain.";
                    }
                }
            }
        } elseif ($action == 'delete_domain') {
            $domain_id = (int)($_POST['domain_id'] ?? 0);
            if ($domain_id > 0) {
                // Check if domain is being used by students
                $inUse = $db->fetch("SELECT COUNT(*) as count FROM students WHERE domain_id = ?", [$domain_id]);
                if ($inUse['count'] > 0) {
                    // First delete all students using this domain
                    $db->execute("DELETE FROM students WHERE domain_id = ?", [$domain_id]);
                    $success_message = "Domain and {$inUse['count']} associated student(s) deleted successfully!";
                }
                // Now delete the domain
                if ($db->execute("DELETE FROM domains WHERE id = ?", [$domain_id])) {
                    if ($inUse['count'] == 0) {
                        $success_message = "Domain deleted successfully!";
                    }
                } else {
                    $error_message = "Error deleting domain.";
                }
            }
        } elseif ($action == 'promote_students') {
            $from_year = trim($_POST['from_year'] ?? '');
            $to_year = trim($_POST['to_year'] ?? '');
            
            if (empty($from_year) || empty($to_year)) {
                $error_message = "Please select both from and to years.";
            } else {
                // Update students' year
                $updated = $db->execute("UPDATE students SET year = ? WHERE year = ?", [$to_year, $from_year]);
                $success_message = "Students promoted from $from_year to $to_year successfully!";
            }
        } elseif ($action == 'add_academic_year') {
            $year_name = trim($_POST['year_name'] ?? '');
            $year_order = (int)($_POST['year_order'] ?? 0);
            $next_year_id = (int)($_POST['next_year_id'] ?? 0);
            
            if (empty($year_name)) {
                $error_message = "Year name is required.";
            } else {
                // Check if year already exists
                $existing = $db->fetch("SELECT id FROM academic_years WHERE year_name = ?", [$year_name]);
                if ($existing) {
                    $error_message = "Academic year already exists!";
                } else {
                    if ($db->execute("INSERT INTO academic_years (year_name, year_order, next_year_id) VALUES (?, ?, ?)", [$year_name, $year_order, $next_year_id ?: null])) {
                        $success_message = "Academic year added successfully!";
                    } else {
                        $error_message = "Error adding academic year.";
                    }
                }
            }
        } elseif ($action == 'edit_academic_year') {
            $year_id = (int)($_POST['year_id'] ?? 0);
            $year_name = trim($_POST['year_name'] ?? '');
            $year_order = (int)($_POST['year_order'] ?? 0);
            $next_year_id = (int)($_POST['next_year_id'] ?? 0);
            
            if ($year_id > 0 && !empty($year_name)) {
                if ($db->execute("UPDATE academic_years SET year_name = ?, year_order = ?, next_year_id = ? WHERE id = ?", [$year_name, $year_order, $next_year_id ?: null, $year_id])) {
                    $success_message = "Academic year updated successfully!";
                } else {
                    $error_message = "Error updating academic year.";
                }
            } else {
                $error_message = "Invalid academic year data.";
            }
        } elseif ($action == 'delete_academic_year') {
            $year_id = (int)($_POST['year_id'] ?? 0);
            if ($year_id > 0) {
                // Check if year is being used by students
                $inUse = $db->fetch("SELECT COUNT(*) as count FROM students WHERE academic_year_id = ?", [$year_id]);
                if ($inUse['count'] > 0) {
                    $error_message = "Cannot delete academic year. It is currently assigned to {$inUse['count']} student(s).";
                } else {
                    // Now delete the academic year
                    if ($db->execute("DELETE FROM academic_years WHERE id = ?", [$year_id])) {
                        $success_message = "Academic year deleted successfully!";
                    } else {
                        $error_message = "Error deleting academic year.";
                    }
                }
            }
        }
    }
    
    // Get all classes with student count and next class info
    $classes = $db->fetchAll("
        SELECT c.id, c.class_name, c.next_class_id, c.created_at, COUNT(s.id) as student_count, nc.class_name as next_class_name
        FROM classes c 
        LEFT JOIN students s ON c.id = s.class_id 
        LEFT JOIN classes nc ON c.next_class_id = nc.id
        GROUP BY c.id, c.class_name, c.next_class_id, c.created_at, nc.class_name
        ORDER BY c.class_name
    ");
    
    // Get all domains with student count
    $domains = $db->fetchAll("
        SELECT d.id, d.domain_name, d.created_at, COUNT(s.id) as student_count
        FROM domains d 
        LEFT JOIN students s ON d.id = s.domain_id 
        GROUP BY d.id, d.domain_name, d.created_at
        ORDER BY d.domain_name
    ");
    
    // Get all academic years with next year info
    $academic_years = $db->fetchAll("
        SELECT ay1.id, ay1.year_name, ay1.year_order, ay1.created_at, ay2.year_name as next_year_name
        FROM academic_years ay1
        LEFT JOIN academic_years ay2 ON ay1.next_year_id = ay2.id
        ORDER BY ay1.year_order
    ");
    
    // Define year options
    $year_options = [
        'FY' => 'FY (First Year)',
        'SY' => 'SY (Second Year)',
        'TY' => 'TY (Third Year)',
        'DSY' => 'DSY (Diploma Second Year)',
        'Final Year' => 'Final Year'
    ];
    
} catch (Exception $e) {
    error_log("Settings page error: " . $e->getMessage());
    $error_message = "Database error occurred.";
}

include 'includes/header.php';
?>

<!-- Alert Messages -->
<?php if ($error_message): ?>
    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md alert-auto-hide">
        <div class="flex items-center">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($success_message): ?>
    <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-md alert-auto-hide">
        <div class="flex items-center">
            <i class="fas fa-check-circle mr-2"></i>
            <?php echo htmlspecialchars($success_message); ?>
        </div>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <!-- Classes Management -->
    <div class="bg-white rounded-lg card-shadow">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">
                <i class="fas fa-school mr-2 text-blue-600"></i>
                Classes Management
            </h3>
        </div>
        
        <!-- Add Class Form -->
        <div class="p-6 border-b border-gray-200">
            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="action" value="add_class">
                <div>
                    <label for="class_name" class="block text-sm font-medium text-gray-700 mb-1">
                        Class Name <span class="text-red-500">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="class_name"
                        name="class_name" 
                        placeholder="Enter class name (e.g., Computer Science)" 
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                </div>
                <div>
                    <label for="next_class_id" class="block text-sm font-medium text-gray-700 mb-1">
                        Next Class (Optional)
                    </label>
                    <select 
                        id="next_class_id"
                        name="next_class_id" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                        <option value="">Select Next Class</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['class_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <button 
                        type="submit" 
                        class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                    >
                        <i class="fas fa-plus mr-2"></i>Add Class
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Classes List -->
        <div class="max-h-96 overflow-y-auto">
            <?php if (empty($classes)): ?>
                <div class="p-6 text-center text-gray-500">
                    <i class="fas fa-inbox text-3xl mb-2"></i>
                    <p>No classes added yet.</p>
                </div>
            <?php else: ?>
                <div class="divide-y divide-gray-200">
                    <?php foreach ($classes as $class): ?>
                        <div class="p-4 flex items-center justify-between hover:bg-gray-50">
                            <div class="flex-1">
                                <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($class['class_name']); ?></h4>
                                <?php if (!empty($class['next_class_name'])): ?>
                                    <p class="text-sm text-gray-500">Next Class: <?php echo htmlspecialchars($class['next_class_name']); ?></p>
                                <?php endif; ?>
                                <p class="text-sm text-gray-500">
                                    <?php echo $class['student_count']; ?> student(s) • Added <?php echo date('M d, Y', strtotime($class['created_at'])); ?>
                                </p>
                            </div>
                            <div class="flex items-center space-x-2">
                                <button 
                                    onclick="deleteClass(<?php echo $class['id']; ?>, '<?php echo htmlspecialchars($class['class_name'], ENT_QUOTES); ?>', <?php echo $class['student_count']; ?>)"
                                    class="inline-flex items-center px-3 py-1 border border-red-300 rounded-md text-sm font-medium text-red-700 bg-red-50 hover:bg-red-100 hover:text-red-800 focus:outline-none focus:ring-2 focus:ring-red-500"
                                    title="Delete Class"
                                >
                                    <i class="fas fa-trash mr-1"></i>Delete
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Domains Management -->
    <div class="bg-white rounded-lg card-shadow">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">
                <i class="fas fa-code-branch mr-2 text-green-600"></i>
                Domains Management
            </h3>
        </div>
        
        <!-- Add Domain Form -->
        <div class="p-6 border-b border-gray-200">
            <form method="POST" action="" class="flex space-x-3">
                <input type="hidden" name="action" value="add_domain">
                <div class="flex-1">
                    <input 
                        type="text" 
                        name="domain_name" 
                        placeholder="Enter domain name (e.g., Web Developer)" 
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                    >
                </div>
                <button 
                    type="submit" 
                    class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2"
                >
                    <i class="fas fa-plus mr-2"></i>Add
                </button>
            </form>
        </div>
        
        <!-- Domains List -->
        <div class="max-h-96 overflow-y-auto">
            <?php if (empty($domains)): ?>
                <div class="p-6 text-center text-gray-500">
                    <i class="fas fa-inbox text-3xl mb-2"></i>
                    <p>No domains added yet.</p>
                </div>
            <?php else: ?>
                <div class="divide-y divide-gray-200">
                    <?php foreach ($domains as $domain): ?>
                        <div class="p-4 flex items-center justify-between hover:bg-gray-50">
                            <div class="flex-1">
                                <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($domain['domain_name']); ?></h4>
                                <p class="text-sm text-gray-500">
                                    <?php echo $domain['student_count']; ?> student(s) • Added <?php echo date('M d, Y', strtotime($domain['created_at'])); ?>
                                </p>
                            </div>
                            <div class="flex items-center space-x-2">
                                <button 
                                    onclick="deleteDomain(<?php echo $domain['id']; ?>, '<?php echo htmlspecialchars($domain['domain_name'], ENT_QUOTES); ?>', <?php echo $domain['student_count']; ?>)"
                                    class="inline-flex items-center px-3 py-1 border border-red-300 rounded-md text-sm font-medium text-red-700 bg-red-50 hover:bg-red-100 hover:text-red-800 focus:outline-none focus:ring-2 focus:ring-red-500"
                                    title="Delete Domain"
                                >
                                    <i class="fas fa-trash mr-1"></i>Delete
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Academic Years Management -->
<div class="mt-8 bg-white rounded-lg card-shadow">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">
            <i class="fas fa-calendar-alt mr-2 text-purple-600"></i>
            Academic Years Management
        </h3>
    </div>
    
    <!-- Add Academic Year Form -->
    <div class="p-6 border-b border-gray-200">
        <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="action" value="add_academic_year">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="year_name" class="block text-sm font-medium text-gray-700 mb-1">
                        Year Name <span class="text-red-500">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="year_name"
                        name="year_name" 
                        placeholder="Enter year name (e.g., FY, SY)" 
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                    >
                </div>
                <div>
                    <label for="year_order" class="block text-sm font-medium text-gray-700 mb-1">
                        Year Order
                    </label>
                    <input 
                        type="number" 
                        id="year_order"
                        name="year_order" 
                        placeholder="Enter order (e.g., 1, 2, 3)" 
                        min="1"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                    >
                </div>
                <div>
                    <label for="next_year_id" class="block text-sm font-medium text-gray-700 mb-1">
                        Next Year (Optional)
                    </label>
                    <select 
                        id="next_year_id"
                        name="next_year_id" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                    >
                        <option value="">Select Next Year</option>
                        <?php foreach ($academic_years as $year): ?>
                            <option value="<?php echo $year['id']; ?>"><?php echo htmlspecialchars($year['year_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <button 
                    type="submit" 
                    class="px-4 py-2 bg-purple-600 text-white rounded-md hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2"
                >
                    <i class="fas fa-plus mr-2"></i>Add Academic Year
                </button>
            </div>
        </form>
    </div>
    
    <!-- Academic Years List -->
    <div class="max-h-96 overflow-y-auto">
        <?php if (empty($academic_years)): ?>
            <div class="p-6 text-center text-gray-500">
                <i class="fas fa-inbox text-3xl mb-2"></i>
                <p>No academic years added yet.</p>
            </div>
        <?php else: ?>
            <div class="divide-y divide-gray-200">
                <?php foreach ($academic_years as $year): ?>
                    <div class="p-4 flex items-center justify-between hover:bg-gray-50">
                        <div class="flex-1">
                            <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($year['year_name']); ?></h4>
                            <?php if (!empty($year['next_year_name'])): ?>
                                <p class="text-sm text-gray-500">Next Year: <?php echo htmlspecialchars($year['next_year_name']); ?></p>
                            <?php endif; ?>
                            <p class="text-sm text-gray-500">
                                Order: <?php echo $year['year_order']; ?> • Added <?php echo date('M d, Y', strtotime($year['created_at'])); ?>
                            </p>
                        </div>
                        <div class="flex items-center space-x-2">
                            <button 
                                onclick="editAcademicYear(<?php echo $year['id']; ?>, '<?php echo htmlspecialchars($year['year_name'], ENT_QUOTES); ?>', <?php echo $year['year_order']; ?>, <?php echo $year['next_year_name'] ? '\'' . $year['next_year_name'] . '\'' : 'null'; ?>)"
                                class="inline-flex items-center px-3 py-1 border border-blue-300 rounded-md text-sm font-medium text-blue-700 bg-blue-50 hover:bg-blue-100 hover:text-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                title="Edit Academic Year"
                            >
                                <i class="fas fa-edit mr-1"></i>Edit
                            </button>
                            <button 
                                onclick="deleteAcademicYear(<?php echo $year['id']; ?>, '<?php echo htmlspecialchars($year['year_name'], ENT_QUOTES); ?>')"
                                class="inline-flex items-center px-3 py-1 border border-red-300 rounded-md text-sm font-medium text-red-700 bg-red-50 hover:bg-red-100 hover:text-red-800 focus:outline-none focus:ring-2 focus:ring-red-500"
                                title="Delete Academic Year"
                            >
                                <i class="fas fa-trash mr-1"></i>Delete
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Student Promotion Section -->
<div class="mt-8 bg-white rounded-lg card-shadow">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">
            <i class="fas fa-user-graduate mr-2 text-indigo-600"></i>
            Promote Students
        </h3>
    </div>
    <div class="p-6">
        <form method="POST" action="" class="flex flex-wrap gap-4 items-end">
            <input type="hidden" name="action" value="promote_students">
            <div>
                <label for="from_year" class="block text-sm font-medium text-gray-700 mb-1">
                    From Year <span class="text-red-500">*</span>
                </label>
                <select 
                    id="from_year"
                    name="from_year" 
                    required
                    class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                >
                    <option value="">Select Year</option>
                    <?php foreach ($year_options as $value => $label): ?>
                        <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="to_year" class="block text-sm font-medium text-gray-700 mb-1">
                    To Year <span class="text-red-500">*</span>
                </label>
                <select 
                    id="to_year"
                    name="to_year" 
                    required
                    class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                >
                    <option value="">Select Year</option>
                    <?php foreach ($year_options as $value => $label): ?>
                        <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button 
                    type="submit" 
                    class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                >
                    <i class="fas fa-arrow-up mr-2"></i>Promote Students
                </button>
            </div>
        </form>
    </div>
</div>

<!-- System Information -->
<div class="mt-8 bg-white rounded-lg card-shadow">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">
            <i class="fas fa-info-circle mr-2 text-purple-600"></i>
            System Information
        </h3>
    </div>
    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="text-center">
                <div class="text-2xl font-bold text-blue-600"><?php echo count($classes); ?></div>
                <div class="text-sm text-gray-500">Total Classes</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold text-green-600"><?php echo count($domains); ?></div>
                <div class="text-sm text-gray-500">Total Domains</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold text-purple-600"><?php echo count($academic_years); ?></div>
                <div class="text-sm text-gray-500">Total Academic Years</div>
            </div>
        </div>
    </div>
</div>

</main>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                <i class="fas fa-exclamation-triangle text-red-600"></i>
            </div>
            <h3 class="text-lg font-medium text-gray-900 mt-2" id="delete-title">Delete Item</h3>
            <div class="mt-2 px-7 py-3">
                <p class="text-sm text-gray-500" id="delete-message"></p>
            </div>
            <div class="items-center px-4 py-3">
                <form method="POST" action="" id="deleteForm">
                    <input type="hidden" name="action" id="delete-action">
                    <input type="hidden" name="class_id" id="delete-class-id">
                    <input type="hidden" name="domain_id" id="delete-domain-id">
                    <input type="hidden" name="year_id" id="delete-year-id">
                    <div class="flex justify-center space-x-3">
                        <button 
                            type="button" 
                            onclick="closeDeleteModal()"
                            class="px-4 py-2 bg-gray-300 text-gray-800 text-base font-medium rounded-md shadow-sm hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-300"
                        >
                            Cancel
                        </button>
                        <button 
                            type="submit"
                            class="px-4 py-2 bg-red-600 text-white text-base font-medium rounded-md shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500"
                        >
                            Delete
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Delete class function
function deleteClass(id, name, studentCount) {
    document.getElementById('delete-title').textContent = 'Delete Class';
    document.getElementById('delete-action').value = 'delete_class';
    document.getElementById('delete-class-id').value = id;
    document.getElementById('delete-domain-id').value = '';
    document.getElementById('delete-year-id').value = '';
    
    let message = `Are you sure you want to delete the class "${name}"?`;
    const deleteButton = document.querySelector('#deleteForm button[type="submit"]');
    
    if (studentCount > 0) {
        message += ` <br><br><strong class="text-red-600">Warning:</strong> This class is currently assigned to ${studentCount} student(s). Deleting this class will also remove all associated students from the system.`;
        deleteButton.style.display = 'inline-block';
        deleteButton.textContent = 'Force Delete';
        deleteButton.classList.add('bg-red-700', 'hover:bg-red-800');
    } else {
        message += ' This action cannot be undone.';
        deleteButton.style.display = 'inline-block';
        deleteButton.textContent = 'Delete';
        deleteButton.classList.remove('bg-red-700', 'hover:bg-red-800');
    }
    
    document.getElementById('delete-message').innerHTML = message;
    document.getElementById('deleteModal').classList.remove('hidden');
}

// Delete domain function
function deleteDomain(id, name, studentCount) {
    document.getElementById('delete-title').textContent = 'Delete Domain';
    document.getElementById('delete-action').value = 'delete_domain';
    document.getElementById('delete-domain-id').value = id;
    document.getElementById('delete-class-id').value = '';
    document.getElementById('delete-year-id').value = '';
    
    let message = `Are you sure you want to delete the domain "${name}"?`;
    const deleteButton = document.querySelector('#deleteForm button[type="submit"]');
    
    if (studentCount > 0) {
        message += ` <br><br><strong class="text-red-600">Warning:</strong> This domain is currently assigned to ${studentCount} student(s). Deleting this domain will also remove all associated students from the system.`;
        deleteButton.style.display = 'inline-block';
        deleteButton.textContent = 'Force Delete';
        deleteButton.classList.add('bg-red-700', 'hover:bg-red-800');
    } else {
        message += ' This action cannot be undone.';
        deleteButton.style.display = 'inline-block';
        deleteButton.textContent = 'Delete';
        deleteButton.classList.remove('bg-red-700', 'hover:bg-red-800');
    }
    
    document.getElementById('delete-message').innerHTML = message;
    document.getElementById('deleteModal').classList.remove('hidden');
}

// Delete academic year function
function deleteAcademicYear(id, name) {
    document.getElementById('delete-title').textContent = 'Delete Academic Year';
    document.getElementById('delete-action').value = 'delete_academic_year';
    document.getElementById('delete-year-id').value = id;
    document.getElementById('delete-class-id').value = '';
    document.getElementById('delete-domain-id').value = '';
    
    let message = `Are you sure you want to delete the academic year "${name}"?`;
    message += ' This action cannot be undone.';
    
    const deleteButton = document.querySelector('#deleteForm button[type="submit"]');
    deleteButton.style.display = 'inline-block';
    deleteButton.textContent = 'Delete';
    deleteButton.classList.remove('bg-red-700', 'hover:bg-red-800');
    
    document.getElementById('delete-message').innerHTML = message;
    document.getElementById('deleteModal').classList.remove('hidden');
}

// Edit academic year function
function editAcademicYear(id, name, order, nextYear) {
    // For now, we'll just show an alert - in a real implementation, this would open an edit form
    alert(`Edit functionality for academic year "${name}" would go here.\nID: ${id}\nOrder: ${order}\nNext Year: ${nextYear || 'None'}`);
}

// Close delete modal
function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
}

// Form validation for adding classes and domains
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const input = form.querySelector('input[type="text"]');
            if (input && !input.value.trim()) {
                e.preventDefault();
                input.focus();
                input.classList.add('border-red-500');
                setTimeout(() => {
                    input.classList.remove('border-red-500');
                }, 3000);
            }
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>
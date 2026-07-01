<?php
require_once 'auth.php';

// Check authentication
$auth->requireLogin();

$page_title = 'Promote Students';
$show_nav = true;

$error_message = '';
$success_message = '';

try {
    $db = getDB();
    
    // Get all academic years
    $academic_years = $db->fetchAll("
        SELECT ay1.id, ay1.year_name, ay1.year_order, ay2.year_name as next_year_name, ay2.id as next_year_id
        FROM academic_years ay1
        LEFT JOIN academic_years ay2 ON ay1.next_year_id = ay2.id
        ORDER BY ay1.year_order
    ");
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action == 'preview') {
            $from_year_id = (int)($_POST['from_year_id'] ?? 0);
            
            if ($from_year_id > 0) {
                // Get students to be promoted
                $students_to_promote = $db->fetchAll("
                    SELECT s.*, c.class_name, d.domain_name, ay.year_name as current_year_name
                    FROM students s
                    JOIN classes c ON s.class_id = c.id
                    JOIN domains d ON s.domain_id = d.id
                    JOIN academic_years ay ON s.academic_year_id = ay.id
                    WHERE s.academic_year_id = ? AND s.is_alumni = 0
                    ORDER BY s.name
                ", [$from_year_id]);
            } else {
                $error_message = "Please select a valid year to promote from.";
            }
        } elseif ($action == 'promote') {
            $from_year_id = (int)($_POST['from_year_id'] ?? 0);
            
            if ($from_year_id > 0) {
                // Get the next year for the selected year
                $next_year = $db->fetch("
                    SELECT ay2.id as next_year_id, ay2.year_name as next_year_name
                    FROM academic_years ay1
                    LEFT JOIN academic_years ay2 ON ay1.next_year_id = ay2.id
                    WHERE ay1.id = ?
                ", [$from_year_id]);
                
                if ($next_year && $next_year['next_year_id']) {
                    // Check if promoting to Alumni
                    if ($next_year['next_year_name'] == 'Alumni') {
                        // Promote to Alumni
                        $db->execute("
                            UPDATE students 
                            SET academic_year_id = ?, is_alumni = 1, graduation_date = CURDATE() 
                            WHERE academic_year_id = ? AND is_alumni = 0
                        ", [$next_year['next_year_id'], $from_year_id]);
                        
                        $success_message = "Students successfully promoted to Alumni!";
                    } else {
                        // Regular promotion
                        $db->execute("
                            UPDATE students 
                            SET academic_year_id = ? 
                            WHERE academic_year_id = ? AND is_alumni = 0
                        ", [$next_year['next_year_id'], $from_year_id]);
                        
                        $success_message = "Students successfully promoted to {$next_year['next_year_name']}!";
                    }
                } else {
                    $error_message = "No next year defined for the selected year.";
                }
            } else {
                $error_message = "Please select a valid year to promote from.";
            }
        }
    }
    
} catch (Exception $e) {
    error_log("Promote page error: " . $e->getMessage());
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

<div class="bg-white rounded-lg card-shadow">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">
            <i class="fas fa-user-graduate mr-2 text-indigo-600"></i>
            Promote Students
        </h3>
    </div>
    
    <div class="p-6">
        <form method="POST" action="" class="space-y-6">
            <input type="hidden" name="action" value="preview">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="from_year_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Promote Students From <span class="text-red-500">*</span>
                    </label>
                    <select 
                        id="from_year_id"
                        name="from_year_id" 
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                    >
                        <option value="">Select Current Year</option>
                        <?php foreach ($academic_years as $year): ?>
                            <option value="<?php echo $year['id']; ?>" <?php echo (isset($_POST['from_year_id']) && $_POST['from_year_id'] == $year['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($year['year_name']); ?>
                                <?php if (!empty($year['next_year_name'])): ?>
                                    → <?php echo htmlspecialchars($year['next_year_name']); ?>
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="mt-2 text-sm text-gray-500">
                        Select the current academic year of students you want to promote.
                    </p>
                </div>
                
                <div class="flex items-end">
                    <button 
                        type="submit" 
                        class="w-full px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        <i class="fas fa-search mr-2"></i>Preview Students
                    </button>
                </div>
            </div>
        </form>
        
        <?php if (isset($students_to_promote)): ?>
            <div class="mt-8">
                <div class="flex justify-between items-center mb-4">
                    <h4 class="text-md font-medium text-gray-900">
                        Students to be Promoted (<?php echo count($students_to_promote); ?>)
                    </h4>
                    
                    <?php if (!empty($students_to_promote)): ?>
                        <form method="POST" action="" class="inline">
                            <input type="hidden" name="action" value="promote">
                            <input type="hidden" name="from_year_id" value="<?php echo htmlspecialchars($_POST['from_year_id']); ?>">
                            <button 
                                type="submit" 
                                class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2"
                                onclick="return confirm('Are you sure you want to promote all <?php echo count($students_to_promote); ?> students? This action cannot be undone.')"
                            >
                                <i class="fas fa-arrow-up mr-2"></i>Confirm Promotion
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                
                <?php if (empty($students_to_promote)): ?>
                    <div class="text-center py-8 bg-gray-50 rounded-md">
                        <i class="fas fa-users text-gray-300 text-3xl mb-2"></i>
                        <p class="text-gray-500">No students found for the selected year.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Class</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Current Year</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">PRN</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Domain</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($students_to_promote as $student): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($student['name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo htmlspecialchars($student['class_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                            <?php echo htmlspecialchars($student['current_year_name']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo htmlspecialchars($student['prn']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            <?php echo htmlspecialchars($student['domain_name']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Promotion Information -->
<div class="mt-8 bg-white rounded-lg card-shadow">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">
            <i class="fas fa-info-circle mr-2 text-blue-600"></i>
            Promotion Information
        </h3>
    </div>
    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h4 class="font-medium text-gray-900 mb-2">How Promotion Works</h4>
                <ul class="list-disc list-inside text-sm text-gray-600 space-y-1">
                    <li>Select the current academic year of students to promote</li>
                    <li>Preview the list of students who will be promoted</li>
                    <li>Confirm the promotion to move all students to their next year</li>
                    <li>Students promoted to "Alumni" will be marked as graduated</li>
                </ul>
            </div>
            <div>
                <h4 class="font-medium text-gray-900 mb-2">Academic Year Progression</h4>
                <ul class="list-disc list-inside text-sm text-gray-600 space-y-1">
                    <?php foreach ($academic_years as $year): ?>
                        <li>
                            <?php echo htmlspecialchars($year['year_name']); ?>
                            <?php if (!empty($year['next_year_name'])): ?>
                                → <?php echo htmlspecialchars($year['next_year_name']); ?>
                            <?php else: ?>
                                (End of progression)
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

</main>
</div>

<?php include 'includes/footer.php'; ?>
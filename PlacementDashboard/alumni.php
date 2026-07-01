<?php
require_once 'auth.php';

// Check authentication
$auth->requireLogin();

$page_title = 'Alumni Management';
$show_nav = true;

$error_message = '';
$success_message = '';

try {
    $db = getDB();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action == 'move_to_active') {
            $student_id = (int)($_POST['student_id'] ?? 0);
            $academic_year_id = (int)($_POST['academic_year_id'] ?? 0);
            
            if ($student_id > 0 && $academic_year_id > 0) {
                // Move alumni back to active students
                if ($db->execute("
                    UPDATE students 
                    SET is_alumni = 0, graduation_date = NULL, academic_year_id = ? 
                    WHERE id = ? AND is_alumni = 1
                ", [$academic_year_id, $student_id])) {
                    $success_message = "Student successfully moved back to active students!";
                } else {
                    $error_message = "Error moving student back to active status.";
                }
            } else {
                $error_message = "Invalid student or academic year.";
            }
        }
    }
    
    // Get alumni students
    $alumni_students = $db->fetchAll("
        SELECT s.*, c.class_name, d.domain_name, ay.year_name as academic_year_name
        FROM students s
        JOIN classes c ON s.class_id = c.id
        JOIN domains d ON s.domain_id = d.id
        JOIN academic_years ay ON s.academic_year_id = ay.id
        WHERE s.is_alumni = 1
        ORDER BY s.graduation_date DESC, s.name
    ");
    
    // Get academic years for moving alumni back to active
    $academic_years = $db->fetchAll("
        SELECT id, year_name 
        FROM academic_years 
        WHERE year_name != 'Alumni'
        ORDER BY year_order
    ");
    
} catch (Exception $e) {
    error_log("Alumni page error: " . $e->getMessage());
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
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-3 sm:space-y-0">
            <h3 class="text-lg font-semibold text-gray-900">
                <i class="fas fa-graduation-cap mr-2 text-purple-600"></i>
                Alumni Management (<?php echo count($alumni_students); ?>)
            </h3>
            <div class="flex space-x-2">
                <input 
                    type="text" 
                    id="search-input"
                    placeholder="Search alumni..." 
                    class="px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                >
            </div>
        </div>
    </div>
    
    <?php if (empty($alumni_students)): ?>
        <div class="text-center py-12">
            <i class="fas fa-graduation-cap text-gray-300 text-4xl mb-4"></i>
            <p class="text-gray-500">No alumni students found.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200" id="alumni-table">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Class</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Academic Year</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">PRN</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Domain</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Graduation Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($alumni_students as $student): ?>
                    <tr class="hover:bg-gray-50 alumni-row">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                            <?php echo htmlspecialchars($student['name']); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <?php echo htmlspecialchars($student['class_name']); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                <?php echo htmlspecialchars($student['academic_year_name']); ?>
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
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <?php echo $student['graduation_date'] ? date('M d, Y', strtotime($student['graduation_date'])) : '-'; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex space-x-2">
                                <button 
                                    onclick="moveToActive(<?php echo $student['id']; ?>)"
                                    class="text-blue-600 hover:text-blue-900"
                                    title="Move to Active Students"
                                >
                                    <i class="fas fa-undo"></i>
                                </button>
                                <button 
                                    onclick="viewDetails(<?php echo htmlspecialchars(json_encode($student)); ?>)"
                                    class="text-gray-600 hover:text-gray-900"
                                    title="View Details"
                                >
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Move to Active Modal -->
<div id="moveToActiveModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-medium text-gray-900">Move to Active Students</h3>
                <button onclick="closeMoveToActiveModal()" class="text-gray-400 hover:text-gray-500">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" action="" id="moveToActiveForm">
                <input type="hidden" name="action" value="move_to_active">
                <input type="hidden" name="student_id" id="move-student-id">
                
                <div class="mb-4">
                    <label for="academic_year_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Select Academic Year <span class="text-red-500">*</span>
                    </label>
                    <select 
                        id="academic_year_id"
                        name="academic_year_id" 
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                        <option value="">Select Academic Year</option>
                        <?php foreach ($academic_years as $year): ?>
                            <option value="<?php echo $year['id']; ?>"><?php echo htmlspecialchars($year['year_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button 
                        type="button" 
                        onclick="closeMoveToActiveModal()"
                        class="px-4 py-2 bg-gray-300 text-gray-800 text-base font-medium rounded-md shadow-sm hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-300"
                    >
                        Cancel
                    </button>
                    <button 
                        type="submit"
                        class="px-4 py-2 bg-blue-600 text-white text-base font-medium rounded-md shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        Move to Active
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Student Details Modal -->
<div id="studentDetailsModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-medium text-gray-900">Student Details</h3>
                <button onclick="closeStudentDetailsModal()" class="text-gray-400 hover:text-gray-500">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div id="student-details-content">
                <!-- Student details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<!-- Export Section -->
<div class="mt-8 bg-white rounded-lg card-shadow">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">
            <i class="fas fa-file-export mr-2 text-green-600"></i>
            Export Alumni Data
        </h3>
    </div>
    <div class="p-6">
        <div class="flex flex-wrap gap-4">
            <a href="export_alumni_excel.php" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                <i class="fas fa-file-excel text-green-600 mr-2"></i>
                Export to Excel
            </a>
            <a href="export_alumni_csv.php" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                <i class="fas fa-file-csv text-green-600 mr-2"></i>
                Export to CSV
            </a>
            <a href="export_alumni_pdf.php" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                <i class="fas fa-file-pdf text-red-600 mr-2"></i>
                Export to PDF
            </a>
        </div>
    </div>
</div>

</main>
</div>

<script>
// Search functionality
document.getElementById('search-input').addEventListener('keyup', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('.alumni-row');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(searchTerm)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// Move to active function
function moveToActive(studentId) {
    document.getElementById('move-student-id').value = studentId;
    document.getElementById('moveToActiveModal').classList.remove('hidden');
}

// Close move to active modal
function closeMoveToActiveModal() {
    document.getElementById('moveToActiveModal').classList.add('hidden');
}

// View student details
function viewDetails(student) {
    const content = `
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h4 class="font-medium text-gray-900 mb-2">Personal Information</h4>
                <div class="space-y-2">
                    <div><span class="font-medium">Name:</span> ${student.name}</div>
                    <div><span class="font-medium">PRN:</span> ${student.prn}</div>
                    <div><span class="font-medium">Class:</span> ${student.class_name}</div>
                    <div><span class="font-medium">Academic Year:</span> ${student.academic_year_name}</div>
                    <div><span class="font-medium">Domain:</span> ${student.domain_name}</div>
                    <div><span class="font-medium">Graduation Date:</span> ${student.graduation_date ? new Date(student.graduation_date).toLocaleDateString() : '-'}</div>
                </div>
            </div>
            <div>
                <h4 class="font-medium text-gray-900 mb-2">Academic Performance</h4>
                <div class="space-y-2">
                    <div><span class="font-medium">10th Marks:</span> ${student.marks_10th ? student.marks_10th + '%' : '-'}</div>
                    <div><span class="font-medium">12th Marks:</span> ${student.marks_12th ? student.marks_12th + '%' : '-'}</div>
                    <div><span class="font-medium">Diploma Marks:</span> ${student.marks_diploma ? student.marks_diploma + '%' : '-'}</div>
                    <div><span class="font-medium">FY CGPA:</span> ${student.cgpa_fy || '-'}</div>
                    <div><span class="font-medium">SY CGPA:</span> ${student.cgpa_sy || '-'}</div>
                    <div><span class="font-medium">TY CGPA:</span> ${student.cgpa_ty || '-'}</div>
                    <div><span class="font-medium">Final CGPA:</span> ${student.cgpa_final || '-'}</div>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('student-details-content').innerHTML = content;
    document.getElementById('studentDetailsModal').classList.remove('hidden');
}

// Close student details modal
function closeStudentDetailsModal() {
    document.getElementById('studentDetailsModal').classList.add('hidden');
}

// Close modals when clicking outside
window.addEventListener('click', function(event) {
    const moveToActiveModal = document.getElementById('moveToActiveModal');
    const studentDetailsModal = document.getElementById('studentDetailsModal');
    
    if (event.target === moveToActiveModal) {
        closeMoveToActiveModal();
    }
    
    if (event.target === studentDetailsModal) {
        closeStudentDetailsModal();
    }
});
</script>

<?php include 'includes/footer.php'; ?>
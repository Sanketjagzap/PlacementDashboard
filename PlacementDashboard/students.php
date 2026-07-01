<?php
require_once 'auth.php';

// Check authentication
$auth->requireLogin();

$page_title = 'Students Management';
$show_nav = true;

$error_message = '';
$success_message = '';

try {
    $db = getDB();
    
    // Get classes, domains, and academic years for dropdowns
    $classes = $db->fetchAll("SELECT id, class_name FROM classes ORDER BY class_name");
    $domains = $db->fetchAll("SELECT id, domain_name FROM domains ORDER BY domain_name");
    $academic_years = $db->fetchAll("SELECT id, year_name FROM academic_years ORDER BY year_order");
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action == 'add' || $action == 'edit') {
            // Validate and sanitize input
            $name = trim($_POST['name'] ?? '');
            $class_id = (int)($_POST['class_id'] ?? 0);
            $academic_year_id = (int)($_POST['academic_year_id'] ?? 0);
            $prn = trim($_POST['prn'] ?? '');
            $marks_10th = $_POST['marks_10th'] !== '' ? (float)$_POST['marks_10th'] : null;
            $marks_12th = $_POST['marks_12th'] !== '' ? (float)$_POST['marks_12th'] : null;
            $marks_diploma = $_POST['marks_diploma'] !== '' ? (float)$_POST['marks_diploma'] : null;
            $cgpa_fy = $_POST['cgpa_fy'] !== '' ? (float)$_POST['cgpa_fy'] : null;
            $cgpa_sy = $_POST['cgpa_sy'] !== '' ? (float)$_POST['cgpa_sy'] : null;
            $cgpa_ty = $_POST['cgpa_ty'] !== '' ? (float)$_POST['cgpa_ty'] : null;
            $cgpa_final = $_POST['cgpa_final'] !== '' ? (float)$_POST['cgpa_final'] : null;
            $domain_id = (int)($_POST['domain_id'] ?? 0);
            
            // Validation
            $errors = [];
            if (empty($name)) $errors[] = "Name is required";
            if ($class_id <= 0) $errors[] = "Please select a class";
            if ($academic_year_id <= 0) $errors[] = "Please select an academic year";
            if (empty($prn)) $errors[] = "PRN is required";
            if ($domain_id <= 0) $errors[] = "Please select a domain";
            
            // Validate marks and CGPA ranges
            if ($marks_10th !== null && ($marks_10th < 0 || $marks_10th > 100)) $errors[] = "10th marks must be between 0-100";
            if ($marks_12th !== null && ($marks_12th < 0 || $marks_12th > 100)) $errors[] = "12th marks must be between 0-100";
            if ($marks_diploma !== null && ($marks_diploma < 0 || $marks_diploma > 100)) $errors[] = "Diploma marks must be between 0-100";
            if ($cgpa_fy !== null && ($cgpa_fy < 0 || $cgpa_fy > 10)) $errors[] = "FY CGPA must be between 0-10";
            if ($cgpa_sy !== null && ($cgpa_sy < 0 || $cgpa_sy > 10)) $errors[] = "SY CGPA must be between 0-10";
            if ($cgpa_ty !== null && ($cgpa_ty < 0 || $cgpa_ty > 10)) $errors[] = "TY CGPA must be between 0-10";
            if ($cgpa_final !== null && ($cgpa_final < 0 || $cgpa_final > 10)) $errors[] = "Final CGPA must be between 0-10";
            
            if (empty($errors)) {
                if ($action == 'add') {
                    // Check for duplicate PRN
                    $existing = $db->fetch("SELECT id FROM students WHERE prn = ?", [$prn]);
                    if ($existing) {
                        $error_message = "PRN already exists!";
                    } else {
                        // Insert new student
                        $sql = "INSERT INTO students (name, class_id, academic_year_id, prn, marks_10th, marks_12th, marks_diploma, cgpa_fy, cgpa_sy, cgpa_ty, cgpa_final, domain_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                        if ($db->execute($sql, [$name, $class_id, $academic_year_id, $prn, $marks_10th, $marks_12th, $marks_diploma, $cgpa_fy, $cgpa_sy, $cgpa_ty, $cgpa_final, $domain_id])) {
                            $success_message = "Student added successfully!";
                        } else {
                            $error_message = "Error adding student.";
                        }
                    }
                } elseif ($action == 'edit') {
                    $student_id = (int)($_POST['student_id'] ?? 0);
                    if ($student_id > 0) {
                        // Check for duplicate PRN (excluding current student)
                        $existing = $db->fetch("SELECT id FROM students WHERE prn = ? AND id != ?", [$prn, $student_id]);
                        if ($existing) {
                            $error_message = "PRN already exists!";
                        } else {
                            // Update student
                            $sql = "UPDATE students SET name = ?, class_id = ?, academic_year_id = ?, prn = ?, marks_10th = ?, marks_12th = ?, marks_diploma = ?, cgpa_fy = ?, cgpa_sy = ?, cgpa_ty = ?, cgpa_final = ?, domain_id = ? WHERE id = ?";
                            if ($db->execute($sql, [$name, $class_id, $academic_year_id, $prn, $marks_10th, $marks_12th, $marks_diploma, $cgpa_fy, $cgpa_sy, $cgpa_ty, $cgpa_final, $domain_id, $student_id])) {
                                $success_message = "Student updated successfully!";
                            } else {
                                $error_message = "Error updating student.";
                            }
                        }
                    }
                }
            } else {
                $error_message = implode(", ", $errors);
            }
        } elseif ($action == 'delete') {
            $student_id = (int)($_POST['student_id'] ?? 0);
            if ($student_id > 0) {
                if ($db->execute("DELETE FROM students WHERE id = ?", [$student_id])) {
                    $success_message = "Student deleted successfully!";
                } else {
                    $error_message = "Error deleting student.";
                }
            }
        }
    }
    
    // Get all students with class, domain, and academic year names
    $students = $db->fetchAll("
        SELECT s.*, c.class_name, d.domain_name, ay.year_name as academic_year_name
        FROM students s 
        JOIN classes c ON s.class_id = c.id 
        JOIN domains d ON s.domain_id = d.id 
        LEFT JOIN academic_years ay ON s.academic_year_id = ay.id
        WHERE s.is_alumni = 0
        ORDER BY s.created_at DESC
    ");
    
} catch (Exception $e) {
    error_log("Students page error: " . $e->getMessage());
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

<!-- Add/Edit Student Form -->
<div class="bg-white rounded-lg card-shadow mb-8">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">
            <i class="fas fa-user-plus mr-2 text-blue-600"></i>
            <span id="form-title">Add New Student</span>
        </h3>
    </div>
    
    <form method="POST" action="" id="studentForm" class="p-6">
        <input type="hidden" name="action" id="form-action" value="add">
        <input type="hidden" name="student_id" id="student-id" value="">
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Name -->
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                    Name <span class="text-red-500">*</span>
                </label>
                <input 
                    type="text" 
                    id="name" 
                    name="name" 
                    required 
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    placeholder="Student full name"
                >
                <div class="text-red-500 text-sm mt-1 hidden" id="name-error"></div>
            </div>
            
            <!-- Class -->
            <div>
                <label for="class_id" class="block text-sm font-medium text-gray-700 mb-2">
                    Class <span class="text-red-500">*</span>
                </label>
                <select 
                    id="class_id" 
                    name="class_id" 
                    required 
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                >
                    <option value="">Select Class</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['class_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Academic Year -->
            <div>
                <label for="academic_year_id" class="block text-sm font-medium text-gray-700 mb-2">
                    Academic Year <span class="text-red-500">*</span>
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
            
            <!-- PRN -->
            <div>
                <label for="prn" class="block text-sm font-medium text-gray-700 mb-2">
                    PRN <span class="text-red-500">*</span>
                </label>
                <input 
                    type="text" 
                    id="prn" 
                    name="prn" 
                    required 
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    placeholder="PRN Number"
                >
            </div>
            
            <!-- 10th Marks -->
            <div>
                <label for="marks_10th" class="block text-sm font-medium text-gray-700 mb-2">
                    10th Marks (%)
                </label>
                <input 
                    type="number" 
                    id="marks_10th" 
                    name="marks_10th" 
                    min="0" 
                    max="100" 
                    step="0.01"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    placeholder="0-100"
                >
            </div>
            
            <!-- 12th Marks -->
            <div>
                <label for="marks_12th" class="block text-sm font-medium text-gray-700 mb-2">
                    12th Marks (%)
                </label>
                <input 
                    type="number" 
                    id="marks_12th" 
                    name="marks_12th" 
                    min="0" 
                    max="100" 
                    step="0.01"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    placeholder="0-100"
                >
            </div>
            
            <!-- Diploma Marks -->
            <div>
                <label for="marks_diploma" class="block text-sm font-medium text-gray-700 mb-2">
                    Diploma Marks (%) <span class="text-gray-400 text-xs">(Optional - for DSY students)</span>
                </label>
                <input 
                    type="number" 
                    id="marks_diploma" 
                    name="marks_diploma" 
                    min="0" 
                    max="100" 
                    step="0.01"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    placeholder="0-100 (For Diploma students)"
                >
            </div>
            
            <!-- FY CGPA -->
            <div>
                <label for="cgpa_fy" class="block text-sm font-medium text-gray-700 mb-2">
                    FY CGPA
                </label>
                <input 
                    type="number" 
                    id="cgpa_fy" 
                    name="cgpa_fy" 
                    min="0" 
                    max="10" 
                    step="0.01"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    placeholder="0-10"
                >
            </div>
            
            <!-- SY CGPA -->
            <div>
                <label for="cgpa_sy" class="block text-sm font-medium text-gray-700 mb-2">
                    SY CGPA
                </label>
                <input 
                    type="number" 
                    id="cgpa_sy" 
                    name="cgpa_sy" 
                    min="0" 
                    max="10" 
                    step="0.01"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    placeholder="0-10"
                >
            </div>
            
            <!-- TY CGPA -->
            <div>
                <label for="cgpa_ty" class="block text-sm font-medium text-gray-700 mb-2">
                    TY CGPA
                </label>
                <input 
                    type="number" 
                    id="cgpa_ty" 
                    name="cgpa_ty" 
                    min="0" 
                    max="10" 
                    step="0.01"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    placeholder="0-10"
                >
            </div>
            
            <!-- Final Year CGPA -->
            <div>
                <label for="cgpa_final" class="block text-sm font-medium text-gray-700 mb-2">
                    Final CGPA
                </label>
                <input 
                    type="number" 
                    id="cgpa_final" 
                    name="cgpa_final" 
                    min="0" 
                    max="10" 
                    step="0.01"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    placeholder="0-10"
                >
            </div>
            
            <!-- Domain -->
            <div>
                <label for="domain_id" class="block text-sm font-medium text-gray-700 mb-2">
                    Domain <span class="text-red-500">*</span>
                </label>
                <select 
                    id="domain_id" 
                    name="domain_id" 
                    required 
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                >
                    <option value="">Select Domain</option>
                    <?php foreach ($domains as $domain): ?>
                        <option value="<?php echo $domain['id']; ?>"><?php echo htmlspecialchars($domain['domain_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="mt-6 flex justify-end space-x-3">
            <button 
                type="button" 
                onclick="resetForm()" 
                class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
            >
                <i class="fas fa-times mr-2"></i>Cancel
            </button>
            <button 
                type="submit" 
                id="submit-btn"
                class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
            >
                <i class="fas fa-save mr-2"></i><span id="submit-text">Add Student</span>
            </button>
        </div>
    </form>
</div>

<!-- Students Table -->
<div class="bg-white rounded-lg card-shadow">
    <div class="px-6 py-4 border-b border-gray-200">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-3 sm:space-y-0">
            <h3 class="text-lg font-semibold text-gray-900">
                <i class="fas fa-list mr-2 text-blue-600"></i>
                All Students (<?php echo count($students); ?>)
            </h3>
            <div class="flex space-x-2">
                <input 
                    type="text" 
                    id="search-input"
                    placeholder="Search students..." 
                    class="px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                >
            </div>
        </div>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200" id="students-table">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Class</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Academic Year</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">PRN</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">10th %</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">12th %</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Diploma %</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">CGPA (FY/SY/TY/Final)</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Domain</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($students as $student): ?>
                <tr class="hover:bg-gray-50 student-row">
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                        <?php echo htmlspecialchars($student['name']); ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <?php echo htmlspecialchars($student['class_name']); ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                            <?php echo htmlspecialchars($student['academic_year_name']); ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <?php echo htmlspecialchars($student['prn']); ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <?php echo $student['marks_10th'] ? number_format($student['marks_10th'], 1) : '-'; ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <?php echo $student['marks_12th'] ? number_format($student['marks_12th'], 1) : '-'; ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <?php echo $student['marks_diploma'] ? number_format($student['marks_diploma'], 1) : '-'; ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <?php 
                        $cgpas = [];
                        if ($student['cgpa_fy']) $cgpas[] = number_format($student['cgpa_fy'], 1);
                        if ($student['cgpa_sy']) $cgpas[] = number_format($student['cgpa_sy'], 1);
                        if ($student['cgpa_ty']) $cgpas[] = number_format($student['cgpa_ty'], 1);
                        if ($student['cgpa_final']) $cgpas[] = number_format($student['cgpa_final'], 1);
                        echo !empty($cgpas) ? implode(' / ', $cgpas) : '-';
                        ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <?php echo htmlspecialchars($student['domain_name']); ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                        <button 
                            onclick="editStudent(<?php echo htmlspecialchars(json_encode($student)); ?>)" 
                            class="text-blue-600 hover:text-blue-900"
                            title="Edit Student"
                        >
                            <i class="fas fa-edit"></i>
                        </button>
                        <button 
                            onclick="deleteStudent(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['name']); ?>')" 
                            class="text-red-600 hover:text-red-900"
                            title="Delete Student"
                        >
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if (empty($students)): ?>
        <div class="text-center py-12">
            <i class="fas fa-users text-gray-300 text-4xl mb-4"></i>
            <p class="text-gray-500">No students found. Add your first student above.</p>
        </div>
        <?php endif; ?>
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
            <h3 class="text-lg font-medium text-gray-900 mt-2">Delete Student</h3>
            <div class="mt-2 px-7 py-3">
                <p class="text-sm text-gray-500">Are you sure you want to delete <strong id="delete-student-name"></strong>? This action cannot be undone.</p>
            </div>
            <div class="items-center px-4 py-3">
                <form method="POST" action="" id="deleteForm">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="student_id" id="delete-student-id">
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
// Search functionality
document.getElementById('search-input').addEventListener('keyup', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('.student-row');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(searchTerm)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// Edit student function
function editStudent(student) {
    document.getElementById('form-title').textContent = 'Edit Student';
    document.getElementById('form-action').value = 'edit';
    document.getElementById('student-id').value = student.id;
    document.getElementById('submit-text').textContent = 'Update Student';
    
    // Populate form fields
    document.getElementById('name').value = student.name;
    document.getElementById('class_id').value = student.class_id;
    document.getElementById('academic_year_id').value = student.academic_year_id;
    document.getElementById('prn').value = student.prn;
    document.getElementById('marks_10th').value = student.marks_10th || '';
    document.getElementById('marks_12th').value = student.marks_12th || '';
    document.getElementById('marks_diploma').value = student.marks_diploma || '';
    document.getElementById('cgpa_fy').value = student.cgpa_fy || '';
    document.getElementById('cgpa_sy').value = student.cgpa_sy || '';
    document.getElementById('cgpa_ty').value = student.cgpa_ty || '';
    document.getElementById('cgpa_final').value = student.cgpa_final || '';
    document.getElementById('domain_id').value = student.domain_id;
    
    // Scroll to form
    document.getElementById('studentForm').scrollIntoView({ behavior: 'smooth' });
}

// Reset form function
function resetForm() {
    document.getElementById('form-title').textContent = 'Add New Student';
    document.getElementById('form-action').value = 'add';
    document.getElementById('student-id').value = '';
    document.getElementById('submit-text').textContent = 'Add Student';
    document.getElementById('studentForm').reset();
}

// Delete student function
function deleteStudent(id, name) {
    document.getElementById('delete-student-id').value = id;
    document.getElementById('delete-student-name').textContent = name;
    document.getElementById('deleteModal').classList.remove('hidden');
}

// Close delete modal
function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
}

// Form validation
document.getElementById('studentForm').addEventListener('submit', function(e) {
    // Basic client-side validation is handled by HTML5 required attributes
    // Additional validation can be added here if needed
});
</script>

<?php include 'includes/footer.php'; ?>
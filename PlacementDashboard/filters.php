<?php
require_once 'auth.php';
$auth->requireLogin();
$page_title = 'Student Filters';
$show_nav = true;

$error_message = '';
$students = [];
$total_students = 0;

try {
    $db = getDB();
    $classes = $db->fetchAll("SELECT id, class_name FROM classes ORDER BY class_name");
    $domains = $db->fetchAll("SELECT id, domain_name FROM domains ORDER BY domain_name");
    
    $filters = [
        'class_id' => $_GET['class_id'] ?? '',
        'year' => $_GET['year'] ?? '',
        'domain_id' => $_GET['domain_id'] ?? '',
        'prn_search' => $_GET['prn_search'] ?? '',
        'name_search' => $_GET['name_search'] ?? '',
        'cgpa_min' => $_GET['cgpa_min'] ?? '',
        'cgpa_max' => $_GET['cgpa_max'] ?? '',
        'marks_10th_min' => $_GET['marks_10th_min'] ?? '',
        'marks_10th_max' => $_GET['marks_10th_max'] ?? '',
        'marks_12th_min' => $_GET['marks_12th_min'] ?? '',
        'marks_12th_max' => $_GET['marks_12th_max'] ?? '',
        'marks_diploma_min' => $_GET['marks_diploma_min'] ?? '',
        'marks_diploma_max' => $_GET['marks_diploma_max'] ?? ''
    ];
    
    $sql = "SELECT s.*, c.class_name, d.domain_name FROM students s 
            JOIN classes c ON s.class_id = c.id 
            JOIN domains d ON s.domain_id = d.id WHERE 1=1";
    $params = [];
    
    if (!empty($filters['class_id'])) {
        $sql .= " AND s.class_id = ?";
        $params[] = $filters['class_id'];
    }
    if (!empty($filters['year'])) {
        $sql .= " AND s.year = ?";
        $params[] = $filters['year'];
    }
    if (!empty($filters['domain_id'])) {
        $sql .= " AND s.domain_id = ?";
        $params[] = $filters['domain_id'];
    }
    if (!empty($filters['prn_search'])) {
        $sql .= " AND s.prn LIKE ?";
        $params[] = '%' . $filters['prn_search'] . '%';
    }
    if (!empty($filters['name_search'])) {
        $sql .= " AND s.name LIKE ?";
        $params[] = '%' . $filters['name_search'] . '%';
    }
    if (!empty($filters['cgpa_min'])) {
        $sql .= " AND (s.cgpa_fy >= ? OR s.cgpa_sy >= ? OR s.cgpa_ty >= ? OR s.cgpa_final >= ?)";
        $params = array_merge($params, [$filters['cgpa_min'], $filters['cgpa_min'], $filters['cgpa_min'], $filters['cgpa_min']]);
    }
    if (!empty($filters['cgpa_max'])) {
        $sql .= " AND (s.cgpa_fy <= ? OR s.cgpa_sy <= ? OR s.cgpa_ty <= ? OR s.cgpa_final <= ?)";
        $params = array_merge($params, [$filters['cgpa_max'], $filters['cgpa_max'], $filters['cgpa_max'], $filters['cgpa_max']]);
    }
    if (!empty($filters['marks_10th_min'])) {
        $sql .= " AND s.marks_10th >= ?";
        $params[] = $filters['marks_10th_min'];
    }
    if (!empty($filters['marks_10th_max'])) {
        $sql .= " AND s.marks_10th <= ?";
        $params[] = $filters['marks_10th_max'];
    }
    if (!empty($filters['marks_12th_min'])) {
        $sql .= " AND s.marks_12th >= ?";
        $params[] = $filters['marks_12th_min'];
    }
    if (!empty($filters['marks_12th_max'])) {
        $sql .= " AND s.marks_12th <= ?";
        $params[] = $filters['marks_12th_max'];
    }
    if (!empty($filters['marks_diploma_min'])) {
        $sql .= " AND s.marks_diploma >= ?";
        $params[] = $filters['marks_diploma_min'];
    }
    if (!empty($filters['marks_diploma_max'])) {
        $sql .= " AND s.marks_diploma <= ?";
        $params[] = $filters['marks_diploma_max'];
    }
    
    $sql .= " ORDER BY s.created_at DESC";
    
    $hasFilters = array_filter($filters, function($value) { return $value !== ''; });
    if (!empty($hasFilters)) {
        $students = $db->fetchAll($sql, $params);
        $total_students = count($students);
    }
    
} catch (Exception $e) {
    error_log("Filters page error: " . $e->getMessage());
    $error_message = "Error processing filters.";
}

include 'includes/header.php';
?>

<?php if ($error_message): ?>
<div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md">
    <i class="fas fa-exclamation-circle mr-2"></i><?php echo htmlspecialchars($error_message); ?>
</div>
<?php endif; ?>

<div class="bg-white rounded-lg card-shadow mb-8">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">
            <i class="fas fa-filter mr-2 text-blue-600"></i>Student Filters
        </h3>
    </div>
    
    <form method="GET" action="" class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Student Name</label>
                <input type="text" name="name_search" value="<?php echo htmlspecialchars($filters['name_search']); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md" placeholder="Search by name">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">PRN Number</label>
                <input type="text" name="prn_search" value="<?php echo htmlspecialchars($filters['prn_search']); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md" placeholder="Search by PRN">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Class</label>
                <select name="class_id" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?php echo $class['id']; ?>" <?php echo $filters['class_id'] == $class['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($class['class_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Year</label>
                <select name="year" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <option value="">All Years</option>
                    <option value="FY" <?php echo $filters['year'] == 'FY' ? 'selected' : ''; ?>>FY</option>
                    <option value="SY" <?php echo $filters['year'] == 'SY' ? 'selected' : ''; ?>>SY</option>
                    <option value="TY" <?php echo $filters['year'] == 'TY' ? 'selected' : ''; ?>>TY</option>
                    <option value="DSY" <?php echo $filters['year'] == 'DSY' ? 'selected' : ''; ?>>DSY</option>
                    <option value="Final Year" <?php echo $filters['year'] == 'Final Year' ? 'selected' : ''; ?>>Final Year</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Domain</label>
                <select name="domain_id" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <option value="">All Domains</option>
                    <?php foreach ($domains as $domain): ?>
                        <option value="<?php echo $domain['id']; ?>" <?php echo $filters['domain_id'] == $domain['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($domain['domain_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mt-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">CGPA Range</label>
                <div class="flex space-x-2">
                    <input type="number" name="cgpa_min" value="<?php echo htmlspecialchars($filters['cgpa_min']); ?>"
                           min="0" max="10" step="0.1" placeholder="Min" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <span class="flex items-center">-</span>
                    <input type="number" name="cgpa_max" value="<?php echo htmlspecialchars($filters['cgpa_max']); ?>"
                           min="0" max="10" step="0.1" placeholder="Max" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">10th Marks (%)</label>
                <div class="flex space-x-2">
                    <input type="number" name="marks_10th_min" value="<?php echo htmlspecialchars($filters['marks_10th_min']); ?>"
                           min="0" max="100" placeholder="Min" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <span class="flex items-center">-</span>
                    <input type="number" name="marks_10th_max" value="<?php echo htmlspecialchars($filters['marks_10th_max']); ?>"
                           min="0" max="100" placeholder="Max" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">12th Marks (%)</label>
                <div class="flex space-x-2">
                    <input type="number" name="marks_12th_min" value="<?php echo htmlspecialchars($filters['marks_12th_min']); ?>"
                           min="0" max="100" placeholder="Min" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <span class="flex items-center">-</span>
                    <input type="number" name="marks_12th_max" value="<?php echo htmlspecialchars($filters['marks_12th_max']); ?>"
                           min="0" max="100" placeholder="Max" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Diploma Marks (%)</label>
                <div class="flex space-x-2">
                    <input type="number" name="marks_diploma_min" value="<?php echo htmlspecialchars($filters['marks_diploma_min']); ?>"
                           min="0" max="100" placeholder="Min" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <span class="flex items-center">-</span>
                    <input type="number" name="marks_diploma_max" value="<?php echo htmlspecialchars($filters['marks_diploma_max']); ?>"
                           min="0" max="100" placeholder="Max" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
            </div>
        </div>
        
        <div class="mt-6 flex justify-end space-x-3">
            <a href="filters.php" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                <i class="fas fa-times mr-2"></i>Clear
            </a>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                <i class="fas fa-search mr-2"></i>Apply Filters
            </button>
        </div>
    </form>
</div>

<?php if (!empty($hasFilters)): ?>
<div class="bg-white rounded-lg card-shadow">
    <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
        <h3 class="text-lg font-semibold text-gray-900">
            <i class="fas fa-list-ul mr-2 text-green-600"></i>Results (<?php echo $total_students; ?> found)
        </h3>
        <?php if ($total_students > 0): ?>
        <button onclick="exportToExcel()" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors">
            <i class="fas fa-file-excel mr-2"></i>Export to Excel
        </button>
        <?php endif; ?>
    </div>
    
    <?php if ($total_students > 0): ?>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Class</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Year</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">PRN</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Marks</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">CGPA</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Domain</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($students as $student): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?php echo htmlspecialchars($student['name']); ?></td>
                    <td class="px-6 py-4 text-sm text-gray-500"><?php echo htmlspecialchars($student['class_name']); ?></td>
                    <td class="px-6 py-4 text-sm text-gray-500">
                        <span class="px-2 py-1 text-xs bg-blue-100 text-blue-800 rounded"><?php echo htmlspecialchars($student['year']); ?></span>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-500"><?php echo htmlspecialchars($student['prn']); ?></td>
                    <td class="px-6 py-4 text-sm text-gray-500">
                        <?php 
                        $marks = [];
                        if ($student['marks_10th']) $marks[] = '10th: ' . number_format($student['marks_10th'], 1) . '%';
                        if ($student['marks_12th']) $marks[] = '12th: ' . number_format($student['marks_12th'], 1) . '%';
                        if ($student['marks_diploma']) $marks[] = 'Diploma: ' . number_format($student['marks_diploma'], 1) . '%';
                        echo !empty($marks) ? implode('<br>', $marks) : '-';
                        ?>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-500">
                        <?php 
                        $cgpas = [];
                        if ($student['cgpa_fy']) $cgpas[] = 'FY: ' . number_format($student['cgpa_fy'], 1);
                        if ($student['cgpa_sy']) $cgpas[] = 'SY: ' . number_format($student['cgpa_sy'], 1);
                        if ($student['cgpa_ty']) $cgpas[] = 'TY: ' . number_format($student['cgpa_ty'], 1);
                        if ($student['cgpa_final']) $cgpas[] = 'Final: ' . number_format($student['cgpa_final'], 1);
                        echo !empty($cgpas) ? implode('<br>', $cgpas) : '-';
                        ?>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-500">
                        <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded"><?php echo htmlspecialchars($student['domain_name']); ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="text-center py-12">
        <i class="fas fa-search text-gray-300 text-4xl mb-4"></i>
        <p class="text-gray-500">No students match your criteria.</p>
    </div>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="bg-white rounded-lg card-shadow">
    <div class="text-center py-12">
        <i class="fas fa-filter text-gray-300 text-4xl mb-4"></i>
        <p class="text-gray-500">Apply filters above to search for students.</p>
    </div>
</div>
<?php endif; ?>

</main>
</div>

<script>
function exportToExcel() {
    // Collect current filter values
    const filters = {
        class_id: document.querySelector('select[name="class_id"]').value,
        year: document.querySelector('select[name="year"]').value,
        domain_id: document.querySelector('select[name="domain_id"]').value,
        prn_search: document.querySelector('input[name="prn_search"]').value,
        name_search: document.querySelector('input[name="name_search"]').value,
        cgpa_min: document.querySelector('input[name="cgpa_min"]').value,
        cgpa_max: document.querySelector('input[name="cgpa_max"]').value,
        marks_10th_min: document.querySelector('input[name="marks_10th_min"]').value,
        marks_10th_max: document.querySelector('input[name="marks_10th_max"]').value,
        marks_12th_min: document.querySelector('input[name="marks_12th_min"]').value,
        marks_12th_max: document.querySelector('input[name="marks_12th_max"]').value,
        marks_diploma_min: document.querySelector('input[name="marks_diploma_min"]').value,
        marks_diploma_max: document.querySelector('input[name="marks_diploma_max"]').value
    };
    
    // Remove empty filters
    Object.keys(filters).forEach(key => {
        if (filters[key] === '' || filters[key] === null) {
            delete filters[key];
        }
    });
    
    // Create download link
    const filtersParam = encodeURIComponent(JSON.stringify(filters));
    const exportUrl = `export_excel.php?filters=${filtersParam}`;
    
    // Show loading state
    const button = event.target.closest('button');
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Generating...';
    button.disabled = true;
    
    // Create invisible link and click it
    const link = document.createElement('a');
    link.href = exportUrl;
    link.download = `students_export_${new Date().toISOString().slice(0, 10)}.csv`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    // Reset button after a short delay
    setTimeout(() => {
        button.innerHTML = originalText;
        button.disabled = false;
    }, 2000);
}
</script>

<?php include 'includes/footer.php'; ?>
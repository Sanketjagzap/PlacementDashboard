<?php
require_once 'auth.php';

// Check authentication
$auth->requireLogin();

$page_title = 'Dashboard';
$show_nav = true;

// Get analytics data
try {
    $db = getDB();
    
    // Total students
    $totalStudents = $db->fetch("SELECT COUNT(*) as count FROM students")['count'];
    
    // Average CGPA across all years
    $avgCGPA = $db->fetch("
        SELECT 
            ROUND(AVG(CASE WHEN cgpa_fy IS NOT NULL THEN cgpa_fy END), 2) as avg_fy,
            ROUND(AVG(CASE WHEN cgpa_sy IS NOT NULL THEN cgpa_sy END), 2) as avg_sy,
            ROUND(AVG(CASE WHEN cgpa_ty IS NOT NULL THEN cgpa_ty END), 2) as avg_ty,
            ROUND(AVG(CASE WHEN cgpa_final IS NOT NULL THEN cgpa_final END), 2) as avg_final,
            ROUND(AVG((IFNULL(cgpa_fy, 0) + IFNULL(cgpa_sy, 0) + IFNULL(cgpa_ty, 0) + IFNULL(cgpa_final, 0)) / 
                (CASE WHEN cgpa_fy IS NOT NULL THEN 1 ELSE 0 END + 
                 CASE WHEN cgpa_sy IS NOT NULL THEN 1 ELSE 0 END + 
                 CASE WHEN cgpa_ty IS NOT NULL THEN 1 ELSE 0 END + 
                 CASE WHEN cgpa_final IS NOT NULL THEN 1 ELSE 0 END)), 2) as overall_avg
        FROM students
    ");
    
    // Average marks
    $avgMarks = $db->fetch("
        SELECT 
            ROUND(AVG(marks_10th), 2) as avg_10th,
            ROUND(AVG(marks_12th), 2) as avg_12th
        FROM students
    ");
    
    // Top domains by student count
    $topDomains = $db->fetchAll("
        SELECT d.domain_name, COUNT(s.id) as student_count 
        FROM domains d 
        LEFT JOIN students s ON d.id = s.domain_id 
        GROUP BY d.id, d.domain_name 
        ORDER BY student_count DESC 
        LIMIT 10
    ");
    
    // Class-wise distribution
    $classDistribution = $db->fetchAll("
        SELECT c.class_name, COUNT(s.id) as student_count 
        FROM classes c 
        LEFT JOIN students s ON c.id = s.class_id 
        GROUP BY c.id, c.class_name 
        ORDER BY student_count DESC
    ");
    
    // Year-wise distribution
    $yearDistribution = $db->fetchAll("
        SELECT year, COUNT(*) as student_count 
        FROM students 
        GROUP BY year 
        ORDER BY 
            CASE year 
                WHEN 'FY' THEN 1 
                WHEN 'SY' THEN 2 
                WHEN 'TY' THEN 3 
                WHEN 'Final Year' THEN 4 
                ELSE 5 
            END
    ");
    
    // CGPA trends by year
    $cgpaTrends = $db->fetchAll("
        SELECT 
            year,
            ROUND(AVG(CASE WHEN cgpa_fy IS NOT NULL THEN cgpa_fy END), 2) as avg_fy,
            ROUND(AVG(CASE WHEN cgpa_sy IS NOT NULL THEN cgpa_sy END), 2) as avg_sy,
            ROUND(AVG(CASE WHEN cgpa_ty IS NOT NULL THEN cgpa_ty END), 2) as avg_ty,
            ROUND(AVG(CASE WHEN cgpa_final IS NOT NULL THEN cgpa_final END), 2) as avg_final,
            COUNT(*) as student_count
        FROM students 
        GROUP BY year
        ORDER BY 
            CASE year 
                WHEN 'FY' THEN 1 
                WHEN 'SY' THEN 2 
                WHEN 'TY' THEN 3 
                WHEN 'Final Year' THEN 4 
                ELSE 5 
            END
    ");
    
    // Recent students (last 10)
    $recentStudents = $db->fetchAll("
        SELECT s.name, c.class_name, s.year, s.prn, s.created_at
        FROM students s 
        JOIN classes c ON s.class_id = c.id 
        ORDER BY s.created_at DESC 
        LIMIT 10
    ");

} catch (Exception $e) {
    error_log("Dashboard data error: " . $e->getMessage());
    $error_message = "Error loading dashboard data.";
}

include 'includes/header.php';
?>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Total Students -->
    <div class="bg-white rounded-lg p-6 card-shadow">
        <div class="flex items-center">
            <div class="p-2 bg-blue-100 rounded-lg">
                <i class="fas fa-users text-blue-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-500">Total Students</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo number_format($totalStudents); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Average Overall CGPA -->
    <div class="bg-white rounded-lg p-6 card-shadow">
        <div class="flex items-center">
            <div class="p-2 bg-green-100 rounded-lg">
                <i class="fas fa-chart-line text-green-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-500">Average CGPA</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $avgCGPA['overall_avg'] ?? 'N/A'; ?></p>
            </div>
        </div>
    </div>
    
    <!-- Average 10th Marks -->
    <div class="bg-white rounded-lg p-6 card-shadow">
        <div class="flex items-center">
            <div class="p-2 bg-yellow-100 rounded-lg">
                <i class="fas fa-percentage text-yellow-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-500">Avg 10th Marks</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $avgMarks['avg_10th'] ?? 'N/A'; ?>%</p>
            </div>
        </div>
    </div>
    
    <!-- Average 12th Marks -->
    <div class="bg-white rounded-lg p-6 card-shadow">
        <div class="flex items-center">
            <div class="p-2 bg-purple-100 rounded-lg">
                <i class="fas fa-graduation-cap text-purple-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-500">Avg 12th Marks</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $avgMarks['avg_12th'] ?? 'N/A'; ?>%</p>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
    <!-- Domain Distribution Pie Chart -->
    <div class="bg-white rounded-lg p-6 card-shadow">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <i class="fas fa-chart-pie mr-2 text-blue-600"></i>
            Domain Distribution
        </h3>
        <div class="relative h-64">
            <canvas id="domainChart"></canvas>
        </div>
    </div>
    
    <!-- Class Distribution Bar Chart -->
    <div class="bg-white rounded-lg p-6 card-shadow">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <i class="fas fa-chart-bar mr-2 text-green-600"></i>
            Class Distribution
        </h3>
        <div class="relative h-64">
            <canvas id="classChart"></canvas>
        </div>
    </div>
</div>

<!-- CGPA Trends and Year Distribution -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
    <!-- CGPA Trends -->
    <div class="bg-white rounded-lg p-6 card-shadow">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <i class="fas fa-chart-line mr-2 text-purple-600"></i>
            CGPA Trends by Year
        </h3>
        <div class="relative h-64">
            <canvas id="cgpaChart"></canvas>
        </div>
    </div>
    
    <!-- Year Distribution -->
    <div class="bg-white rounded-lg p-6 card-shadow">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <i class="fas fa-layer-group mr-2 text-red-600"></i>
            Year-wise Students
        </h3>
        <div class="relative h-64">
            <canvas id="yearChart"></canvas>
        </div>
    </div>
</div>

<!-- Recent Students Table -->
<div class="bg-white rounded-lg card-shadow">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">
            <i class="fas fa-clock mr-2 text-blue-600"></i>
            Recent Students
        </h3>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Class</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Year</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">PRN</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Added</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($recentStudents as $student): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                        <?php echo htmlspecialchars($student['name']); ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <?php echo htmlspecialchars($student['class_name']); ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                            <?php echo htmlspecialchars($student['year']); ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <?php echo htmlspecialchars($student['prn']); ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <?php echo date('M d, Y', strtotime($student['created_at'])); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</main>
</div>

<script>
// Chart configuration
const chartColors = [
    '#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6',
    '#06B6D4', '#84CC16', '#F97316', '#EC4899', '#6B7280'
];

// Domain Distribution Pie Chart
const domainCtx = document.getElementById('domainChart').getContext('2d');
const domainChart = new Chart(domainCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($topDomains, 'domain_name')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($topDomains, 'student_count')); ?>,
            backgroundColor: chartColors,
            borderWidth: 2,
            borderColor: '#ffffff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 20,
                    usePointStyle: true
                }
            }
        }
    }
});

// Class Distribution Bar Chart
const classCtx = document.getElementById('classChart').getContext('2d');
const classChart = new Chart(classCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($classDistribution, 'class_name')); ?>,
        datasets: [{
            label: 'Students',
            data: <?php echo json_encode(array_column($classDistribution, 'student_count')); ?>,
            backgroundColor: '#10B981',
            borderColor: '#059669',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }
    }
});

// CGPA Trends Line Chart
const cgpaCtx = document.getElementById('cgpaChart').getContext('2d');
const cgpaChart = new Chart(cgpaCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($cgpaTrends, 'year')); ?>,
        datasets: [
            {
                label: 'FY CGPA',
                data: <?php echo json_encode(array_column($cgpaTrends, 'avg_fy')); ?>,
                borderColor: '#3B82F6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4
            },
            {
                label: 'SY CGPA',
                data: <?php echo json_encode(array_column($cgpaTrends, 'avg_sy')); ?>,
                borderColor: '#10B981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.4
            },
            {
                label: 'TY CGPA',
                data: <?php echo json_encode(array_column($cgpaTrends, 'avg_ty')); ?>,
                borderColor: '#F59E0B',
                backgroundColor: 'rgba(245, 158, 11, 0.1)',
                tension: 0.4
            },
            {
                label: 'Final CGPA',
                data: <?php echo json_encode(array_column($cgpaTrends, 'avg_final')); ?>,
                borderColor: '#EF4444',
                backgroundColor: 'rgba(239, 68, 68, 0.1)',
                tension: 0.4
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                max: 10
            }
        }
    }
});

// Year Distribution Doughnut Chart
const yearCtx = document.getElementById('yearChart').getContext('2d');
const yearChart = new Chart(yearCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($yearDistribution, 'year')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($yearDistribution, 'student_count')); ?>,
            backgroundColor: ['#3B82F6', '#10B981', '#F59E0B', '#EF4444'],
            borderWidth: 2,
            borderColor: '#ffffff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 20,
                    usePointStyle: true
                }
            }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
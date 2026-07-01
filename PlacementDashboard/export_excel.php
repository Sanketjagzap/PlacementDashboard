<?php
require_once 'auth.php';
$auth->requireLogin();

// Check if we have the required parameters
if (!isset($_GET['filters'])) {
    http_response_code(400);
    die('No filters provided');
}

try {
    $db = getDB();
    
    // Decode the filters from JSON
    $filters = json_decode($_GET['filters'], true);
    
    // Build the same SQL query as in filters.php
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
    
    $students = $db->fetchAll($sql, $params);
    
    if (empty($students)) {
        http_response_code(404);
        die('No students found with the applied filters');
    }
    
    // Create Excel content using simple CSV format (Excel can open CSV files)
    $filename = 'students_export_' . date('Y-m-d_H-i-s') . '.csv';
    
    // Set headers for file download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Expires: 0');
    
    // Open output stream
    $output = fopen('php://output', 'w');
    
    // Add BOM for proper Excel UTF-8 support
    fwrite($output, "\xEF\xBB\xBF");
    
    // Write headers
    $headers = [
        'Name',
        'PRN',
        'Class',
        'Year', 
        'Domain',
        '10th Marks (%)',
        '12th Marks (%)',
        'Diploma Marks (%)',
        'CGPA FY',
        'CGPA SY', 
        'CGPA TY',
        'CGPA Final',
        'Created Date'
    ];
    fputcsv($output, $headers);
    
    // Write student data
    foreach ($students as $student) {
        $row = [
            $student['name'],
            $student['prn'],
            $student['class_name'],
            $student['year'],
            $student['domain_name'],
            $student['marks_10th'] ? number_format($student['marks_10th'], 2) : '',
            $student['marks_12th'] ? number_format($student['marks_12th'], 2) : '',
            $student['marks_diploma'] ? number_format($student['marks_diploma'], 2) : '',
            $student['cgpa_fy'] ? number_format($student['cgpa_fy'], 2) : '',
            $student['cgpa_sy'] ? number_format($student['cgpa_sy'], 2) : '',
            $student['cgpa_ty'] ? number_format($student['cgpa_ty'], 2) : '',
            $student['cgpa_final'] ? number_format($student['cgpa_final'], 2) : '',
            date('Y-m-d', strtotime($student['created_at']))
        ];
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
    
} catch (Exception $e) {
    error_log("Excel export error: " . $e->getMessage());
    http_response_code(500);
    die('Error generating Excel file: ' . $e->getMessage());
}
?>
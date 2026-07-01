<?php
require_once '../auth.php';

// Check authentication
$auth->requireLogin();

header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'data' => null];

try {
    $db = getDB();
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    
    switch ($action) {
        case 'get_classes':
            $classes = $db->fetchAll("SELECT id, class_name FROM classes ORDER BY class_name");
            $response['success'] = true;
            $response['data'] = $classes;
            break;
            
        case 'get_domains':
            $domains = $db->fetchAll("SELECT id, domain_name FROM domains ORDER BY domain_name");
            $response['success'] = true;
            $response['data'] = $domains;
            break;
            
        case 'get_student':
            $student_id = (int)($_GET['id'] ?? 0);
            if ($student_id > 0) {
                $student = $db->fetch("
                    SELECT s.*, c.class_name, d.domain_name 
                    FROM students s 
                    JOIN classes c ON s.class_id = c.id 
                    JOIN domains d ON s.domain_id = d.id 
                    WHERE s.id = ?
                ", [$student_id]);
                
                if ($student) {
                    $response['success'] = true;
                    $response['data'] = $student;
                } else {
                    $response['message'] = 'Student not found.';
                }
            } else {
                $response['message'] = 'Invalid student ID.';
            }
            break;
            
        case 'check_prn':
            $prn = trim($_GET['prn'] ?? '');
            $exclude_id = (int)($_GET['exclude_id'] ?? 0);
            
            if (!empty($prn)) {
                $sql = "SELECT id FROM students WHERE prn = ?";
                $params = [$prn];
                
                if ($exclude_id > 0) {
                    $sql .= " AND id != ?";
                    $params[] = $exclude_id;
                }
                
                $existing = $db->fetch($sql, $params);
                $response['success'] = true;
                $response['data'] = ['exists' => !empty($existing)];
            } else {
                $response['message'] = 'PRN is required.';
            }
            break;
            
        case 'dashboard_stats':
            $stats = [
                'total_students' => $db->fetch("SELECT COUNT(*) as count FROM students")['count'],
                'total_classes' => $db->fetch("SELECT COUNT(*) as count FROM classes")['count'],
                'total_domains' => $db->fetch("SELECT COUNT(*) as count FROM domains")['count'],
                'avg_cgpa' => $db->fetch("
                    SELECT ROUND(AVG((IFNULL(cgpa_fy, 0) + IFNULL(cgpa_sy, 0) + IFNULL(cgpa_ty, 0) + IFNULL(cgpa_final, 0)) / 
                        (CASE WHEN cgpa_fy IS NOT NULL THEN 1 ELSE 0 END + 
                         CASE WHEN cgpa_sy IS NOT NULL THEN 1 ELSE 0 END + 
                         CASE WHEN cgpa_ty IS NOT NULL THEN 1 ELSE 0 END + 
                         CASE WHEN cgpa_final IS NOT NULL THEN 1 ELSE 0 END)), 2) as avg_cgpa
                    FROM students
                ")['avg_cgpa']
            ];
            
            $response['success'] = true;
            $response['data'] = $stats;
            break;
            
        default:
            $response['message'] = 'Invalid action.';
            break;
    }
    
} catch (Exception $e) {
    error_log("API error: " . $e->getMessage());
    $response['message'] = 'Server error occurred.';
}

echo json_encode($response);
?>
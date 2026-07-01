<?php
require_once 'database.php';

try {
    $db = getDB();
    
    // Check if classes table has next_class_id column
    $columns = $db->fetchAll("SHOW COLUMNS FROM classes LIKE 'next_class_id'");
    
    if (!empty($columns)) {
        echo "SUCCESS: next_class_id column exists in classes table\n";
    } else {
        echo "ERROR: next_class_id column does not exist in classes table\n";
    }
    
    // Check if students table has marks_diploma column
    $columns = $db->fetchAll("SHOW COLUMNS FROM students LIKE 'marks_diploma'");
    
    if (!empty($columns)) {
        echo "SUCCESS: marks_diploma column exists in students table\n";
    } else {
        echo "ERROR: marks_diploma column does not exist in students table\n";
    }
    
    // Check classes data
    $classes = $db->fetchAll("
        SELECT c.id, c.class_name, c.next_class_id, nc.class_name as next_class_name
        FROM classes c 
        LEFT JOIN classes nc ON c.next_class_id = nc.id
        ORDER BY c.class_name
    ");
    
    echo "\nClasses with next class relationships:\n";
    foreach ($classes as $class) {
        $nextClass = $class['next_class_name'] ? $class['next_class_name'] : 'None';
        echo "- {$class['class_name']} -> $nextClass\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
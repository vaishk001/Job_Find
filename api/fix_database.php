<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

try {
    // Check if status column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'");
    $statusColumn = $stmt->fetch();
    
    if (!$statusColumn) {
        // Add the missing status column
        $pdo->exec("ALTER TABLE users ADD COLUMN status ENUM('active', 'inactive') NOT NULL DEFAULT 'inactive'");
        
        // Update existing users to be active
        $pdo->exec("UPDATE users SET status = 'active' WHERE status IS NULL OR status = ''");
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Database schema fixed successfully. Added status column to users table.',
            'action' => 'added_status_column'
        ]);
    } else {
        echo json_encode([
            'status' => 'success',
            'message' => 'Status column already exists in users table.',
            'action' => 'column_exists'
        ]);
    }
    
    // Verify the fix by checking table structure
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll();
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Database verification complete',
        'table_structure' => $columns
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database fix failed: ' . $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
?>

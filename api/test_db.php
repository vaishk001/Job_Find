<?php
// Test database connection
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', '1');

try {
    require_once __DIR__ . '/db.php';
    
    // Test basic connection
    $stmt = $pdo->query("SELECT 1 as test");
    $result = $stmt->fetch();
    
    // Test users table
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    $usersTable = $stmt->fetch();
    
    // Test notifications table
    $stmt = $pdo->query("SHOW TABLES LIKE 'notifications'");
    $notificationsTable = $stmt->fetch();
    
    echo json_encode([
        'status' => 'success',
        'database' => 'Connected',
        'users_table' => $usersTable ? 'exists' : 'missing',
        'notifications_table' => $notificationsTable ? 'exists' : 'missing',
        'test_query' => $result['test']
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
?>

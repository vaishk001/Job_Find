<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

try {
    // Get all users with status
    $stmt = $pdo->query("SELECT user_id, name, email, role, status FROM users ORDER BY user_id");
    $users = $stmt->fetchAll();
    
    echo json_encode([
        'status' => 'success',
        'count' => count($users),
        'users' => $users
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>

<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

try {
    // Check if admin already exists
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND role = 'admin'");
    $stmt->execute(['admin@jobfind.com']);
    $existing = $stmt->fetch();
    
    if ($existing) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Admin user already exists',
            'email' => 'admin@jobfind.com',
            'password' => 'admin123'
        ]);
    } else {
        // Create admin user
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['System Admin', 'admin@jobfind.com', $hash, 'admin', 'active']);
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Admin user created successfully',
            'email' => 'admin@jobfind.com',
            'password' => 'admin123'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>

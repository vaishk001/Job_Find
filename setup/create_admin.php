<?php
// create_admin.php - One-time script to create admin account
require_once 'api/db.php';

try {
    $name = "System Administrator";
    $email = "admin@jobfind.com";
    $password = "admin123"; // Change this to a secure password
    $role = "admin";
    
    $hash = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, 'active')");
    $stmt->execute([$name, $email, $hash, $role]);
    
    echo "Admin account created successfully!<br>";
    echo "Email: " . $email . "<br>";
    echo "Password: " . $password . "<br>";
    echo "<a href='admin_login.php'>Login here</a>";
    
    // Delete this file after use for security
    // unlink(__FILE__);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
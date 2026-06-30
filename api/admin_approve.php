<?php
// api/admin_approve.php

session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

// Debug logging
function log_debug($message) {
    $log_file = __DIR__ . '/admin_approve_debug.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] $message" . PHP_EOL;
    file_put_contents($log_file, $log_message, FILE_APPEND);
}

// Ensure user is logged in and is super admin
if (!is_logged_in()) {
    log_debug("Access denied - User not logged in. Session data: " . print_r($_SESSION, true));
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized: Please log in"]);
    exit;
}

// Get current user data
$user = get_current_user_data();

if (!isset($user['role']) || $user['role'] !== 'super_admin') {
    log_debug("Access denied - User is not super admin. User role: " . ($user['role'] ?? 'none'));
    http_response_code(403);
    echo json_encode(["error" => "Forbidden: super admin access required"]);
    exit;
}

log_debug("Super admin access granted for user: " . $user['email']);
$action = $_GET['action'] ?? '';

if ($action === 'pending_admins') {
    try {
        log_debug("Fetching pending admins");
        
        // First, check if the users table has the expected structure
        $tableCheck = $pdo->query("SHOW TABLES LIKE 'users'");
        if ($tableCheck->rowCount() === 0) {
            throw new Exception("Users table does not exist");
        }
        
        // Check if the query returns any results
        $testQuery = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin' AND status = 'pending'");
        $count = $testQuery->fetch(PDO::FETCH_ASSOC)['count'];
        log_debug("Found $count pending admins");
        
        // Fetch all admins with status = pending
        $stmt = $pdo->prepare("SELECT user_id, name, email, created_at, status 
                               FROM users 
                               WHERE role = 'admin' AND status = 'pending'
                               ORDER BY created_at ASC");
        $stmt->execute();
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Log the retrieved data for debugging
        log_debug("Retrieved admins: " . print_r($admins, true));

        echo json_encode(["ok" => true, "admins" => $admins]);
    } catch (Exception $e) {
        $errorMsg = "Server error: " . $e->getMessage();
        log_debug($errorMsg);
        log_debug("Error trace: " . $e->getTraceAsString());
        http_response_code(500);
        echo json_encode(["error" => $errorMsg]);
    }
    exit;
}

if ($action === 'approve' && isset($_POST['user_id'])) {
    try {
        $id = intval($_POST['user_id']);
        $stmt = $pdo->prepare("UPDATE users SET status='active' 
                               WHERE user_id=? AND role='admin' AND status='pending'");
        $stmt->execute([$id]);

        echo json_encode(["ok" => true, "message" => "Admin approved"]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["error" => "Server error: " . $e->getMessage()]);
    }
    exit;
}

if ($action === 'reject' && isset($_POST['user_id'])) {
    try {
        $id = intval($_POST['user_id']);
        $stmt = $pdo->prepare("DELETE FROM users 
                               WHERE user_id=? AND role='admin' AND status='pending'");
        $stmt->execute([$id]);

        echo json_encode(["ok" => true, "message" => "Admin rejected"]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["error" => "Server error: " . $e->getMessage()]);
    }
    exit;
}

// Default fallback
http_response_code(400);
echo json_encode(["error" => "Invalid action"]);

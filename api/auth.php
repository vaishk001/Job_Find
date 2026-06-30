<?php
// api/auth.php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/auth_errors.log');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Debug endpoint
if ($action === 'test') {
    echo json_encode([
        'status' => 'ok',
        'method' => $method,
        'action' => $action,
        'php_version' => PHP_VERSION,
        'pdo_available' => extension_loaded('pdo_mysql'),
        'session_active' => session_status() === PHP_SESSION_ACTIVE
    ]);
    exit;
}

// ================================
// Candidate Registration
// ================================
if ($method === 'POST' && $action === 'register') {
    $data = json_decode(file_get_contents('php://input'), true);
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $role = 'candidate'; // Default role

    if (!$name || !$email || !$password) {
        http_response_code(422);
        echo json_encode(['error' => 'Missing fields']);
        exit;
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['error' => 'Invalid email format']);
        exit;
    }

    // Validate password strength
    if (strlen($password) < 8) {
        http_response_code(422);
        echo json_encode(['error' => 'Password must be at least 8 characters long']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, 'active')");
    try {
        $stmt->execute([$name, $email, $hash, $role]);
        echo json_encode(['ok' => true, 'message' => 'Registered successfully']);
    } catch (PDOException $e) {
        http_response_code(409);
        echo json_encode(['error' => 'Email already exists']);
    }
    exit;
}

// ================================
// Admin Registration (Pending Approval)
// ================================
if ($method === 'POST' && $action === 'admin_register') {
    try {
        $raw_input = file_get_contents('php://input');
        error_log('Raw input: ' . $raw_input);
        
        $data = json_decode($raw_input, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON data: ' . json_last_error_msg());
        }
        
        error_log('Decoded data: ' . print_r($data, true));
        
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        $invite_code = trim($data['invite_code'] ?? '');
        $role = 'admin';

        if (!$name || !$email || !$password || !$invite_code) {
            http_response_code(422);
            echo json_encode(['error' => 'Missing fields']);
            exit;
        }

        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(422);
            echo json_encode(['error' => 'Invalid email format']);
            exit;
        }

        // Validate password strength
        if (strlen($password) < 8) {
            http_response_code(422);
            echo json_encode(['error' => 'Password must be at least 8 characters long']);
            exit;
        }

        // Check invitation code (in a real system, store in DB)
        $valid_invite_codes = ['ADMIN2025', 'JOBFINDADMIN', 'SECUREACCESS', 'SETUP123'];
        if (!in_array($invite_code, $valid_invite_codes)) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid invitation code']);
            exit;
        }
        
        $hash = password_hash($password, PASSWORD_DEFAULT);
        // ✅ New admins start with "pending" status until super admin approves
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmt->execute([$name, $email, $hash, $role]);
        
        // Notify super admins about new admin registration request
        try {
            $super_admins = $pdo->query("SELECT user_id AS id FROM users WHERE role='super_admin' AND status='active'")->fetchAll();
            if (!empty($super_admins)) {
                $title = "New Admin Registration Request";
                $message = "New admin registration request from: {$name} ({$email})";
                $notification_stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'alert')");
                
                foreach ($super_admins as $admin) {
                    $notification_stmt->execute([$admin['id'], $title, $message]);
                }
            }
        } catch (Exception $e) {
            // Ignore notification errors
            error_log('Notification error: ' . $e->getMessage());
        }
        
        echo json_encode(['ok' => true, 'message' => 'Admin registration request submitted. Waiting for approval.']);
        
    } catch (PDOException $e) {
        error_log('Database error in admin_register: ' . $e->getMessage());
        http_response_code(409);
        echo json_encode(['error' => 'Email already exists']);
    } catch (Exception $e) {
        error_log('General error in admin_register: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
    }
    exit;
}

// ================================
// Login
// ================================
if ($method === 'POST' && $action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $role = $data['role'] ?? ''; // 'candidate' or 'admin'

    if (!$email || !$password || !$role) {
        http_response_code(422);
        echo json_encode(['error' => 'Missing fields']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT user_id AS id, name, email, password, role, status FROM users WHERE email = ? AND role = ?");
    $stmt->execute([$email, $role]);
    $user = $stmt->fetch();

    if ($user) {
        // Check account status
        if ($user['role'] === 'admin' && $user['status'] === 'pending') {
            http_response_code(403);
            echo json_encode(['error' => 'Admin account pending approval']);
            exit;
        }
        if ($user['status'] !== 'active') {
            http_response_code(403);
            echo json_encode(['error' => 'Account not active']);
            exit;
        }
        
        if (password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];
            echo json_encode(['ok' => true, 'user' => $_SESSION['user']]);
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid credentials']);
        }
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
    }
    exit;
}

// ================================
// Get Current User
// ================================
if ($method === 'GET' && $action === 'me') {
    if (!empty($_SESSION['user'])) {
        $stmt = $pdo->prepare("SELECT user_id AS id, name, email, role, status FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user']['id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            echo json_encode(['user' => $user]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
        }
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Not authenticated']);
    }
    exit;
}

// ================================
// Logout
// ================================
if ($method === 'POST' && $action === 'logout') {
    session_destroy();
    echo json_encode(['ok' => true]);
    exit;
}

// Default
http_response_code(404);
echo json_encode(['error' => 'Unknown action']);

<?php
// includes/auth.php

require_once 'db.php';

/**
 * Session checks
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) || isset($_SESSION['user']);
}

function is_admin() {
    return (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
}

function is_super_admin() {
    return (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin');
}

function is_candidate() {
    return (isset($_SESSION['role']) && $_SESSION['role'] === 'candidate');
}

/**
 * Require login / role enforcement
 */
function require_login() {
    if (!is_logged_in()) {
        header('Location: admin_login.php');
        exit;
    }
}

function require_admin() {
    require_login();
    if (!is_admin()) {
        header('Location: candidate_dashboard.php');
        exit;
    }
}

function require_super_admin() {
    require_login();
    if (!is_super_admin()) {
        header('Location: admin_dashboard.php');
        exit;
    }
}

function require_candidate() {
    require_login();
    if (!is_candidate()) {
        header('Location: admin_dashboard.php');
        exit;
    }
}

/**
 * Login function for web pages (not API)
 */
function login_user($email, $password, $role) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT user_id, name, email, password, role, status FROM users WHERE email = ? AND role = ?");
    $stmt->bind_param("ss", $email, $role);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if ($user && password_verify($password, $user['password'])) {
        // Check if account is approved
        if ($user['status'] === 'pending') {
            return ['success' => false, 'error' => 'Account pending approval'];
        }
        if ($user['status'] !== 'active') {
            return ['success' => false, 'error' => 'Account not active'];
        }
        
        // Set session variables (old + new structure)
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['logged_in'] = true;
        
        $_SESSION['user'] = [
            'id' => $user['user_id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role']
        ];
        
        return ['success' => true, 'user' => $user];
    }
    
    return ['success' => false, 'error' => 'Invalid credentials'];
}

/**
 * Logout function
 */
function logout_user() {
    session_destroy();
    session_start(); // Start fresh session for messages
    $_SESSION['message'] = 'You have been logged out successfully';
    header('Location: admin_login.php');
    exit;
}

/**
 * Get current user data
 */
function get_current_user_data() {
    global $conn;
    
    if (!is_logged_in()) {
        return null;
    }
    
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT user_id, name, email, role, status FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

/**
 * Status check helper
 */
function user_has_status($status) {
    $user = get_current_user_data();
    return $user && $user['status'] === $status;
}

/**
 * Require specific status
 */
function require_status($status) {
    require_login();
    if (!user_has_status($status)) {
        header('Location: admin_login.php');
        exit;
    }
}
?>

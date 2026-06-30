<?php
// Utility functions for the application

/**
 * Sanitize input data
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Check if user is admin
 */
function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Check if user is candidate
 */
function is_candidate() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'candidate';
}

/**
 * Redirect if not logged in
 */
function require_login() {
    if (!is_logged_in()) {
        header('Location: ../auth/login.php');
        exit;
    }
}

/**
 * Redirect if not admin
 */
function require_admin() {
    require_login();
    if (!is_admin()) {
        header('Location: ../candidate/dashboard.php');
        exit;
    }
}

/**
 * Redirect if not candidate
 */
function require_candidate() {
    require_login();
    if (!is_candidate()) {
        header('Location: ../admin/dashboard.php');
        exit;
    }
}

/**
 * Generate random token
 */
function generate_token($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Format date
 */
function format_date($date, $format = 'F j, Y') {
    return date($format, strtotime($date));
}

/**
 * Get user IP address
 */
function get_client_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

/**
 * Upload file with validation
 */
function upload_file($file, $allowed_types, $max_size, $upload_path) {
    $errors = [];
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_error = $file['error'];
    
    // Check for errors
    if ($file_error !== UPLOAD_ERR_OK) {
        $errors[] = "File upload error: " . $file_error;
        return ['success' => false, 'errors' => $errors];
    }
    
    // Check file size
    if ($file_size > $max_size) {
        $errors[] = "File size exceeds maximum allowed size.";
    }
    
    // Check file type
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    if (!in_array($file_ext, $allowed_types)) {
        $errors[] = "File type not allowed. Allowed types: " . implode(', ', $allowed_types);
    }
    
    // If errors, return them
    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }
    
    // Generate unique filename
    $new_filename = uniqid() . '_' . time() . '.' . $file_ext;
    $destination = $upload_path . $new_filename;
    
    // Move uploaded file
    if (move_uploaded_file($file_tmp, $destination)) {
        return ['success' => true, 'filename' => $new_filename];
    } else {
        return ['success' => false, 'errors' => ['Failed to move uploaded file.']];
    }
}

/**
 * Send email notification
 */
function send_email($to, $subject, $message, $headers = '') {
    // Basic email headers if not provided
    if (empty($headers)) {
        $headers = "From: CareerHub <noreply@careerhub.com>\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    }
    
    // In a real application, you would use a proper email library
    // For now, we'll just log the email
    error_log("Email to: $to, Subject: $subject, Message: $message");
    
    // Simulate email sending (replace with actual mail() function in production)
    // return mail($to, $subject, $message, $headers);
    return true;
}

/**
 * Pagination helper
 */
function paginate($total_items, $per_page, $current_page, $url_pattern) {
    $total_pages = ceil($total_items / $per_page);
    $pagination = [
        'current_page' => $current_page,
        'total_pages' => $total_pages,
        'per_page' => $per_page,
        'total_items' => $total_items,
        'has_prev' => $current_page > 1,
        'has_next' => $current_page < $total_pages,
        'prev_page' => $current_page > 1 ? $current_page - 1 : null,
        'next_page' => $current_page < $total_pages ? $current_page + 1 : null,
        'pages' => []
    ];
    
    // Calculate page range to show
    $range = 2;
    $start = max(1, $current_page - $range);
    $end = min($total_pages, $current_page + $range);
    
    for ($i = $start; $i <= $end; $i++) {
        $pagination['pages'][] = [
            'number' => $i,
            'url' => str_replace('{page}', $i, $url_pattern),
            'current' => $i == $current_page
        ];
    }
    
    return $pagination;
}

/**
 * JSON response helper
 */
function json_response($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Validate CSRF token
 */
function validate_csrf() {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('CSRF token validation failed.');
    }
}

/**
 * Generate CSRF token
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
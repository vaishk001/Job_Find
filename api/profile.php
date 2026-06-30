<?php
// api/profile.php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required']);
    exit;
}

$user_id = $_SESSION['user']['id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'me') {
    $stmt = $pdo->prepare("
        SELECT id, name, email, skills, location, experience, resume_path, created_at 
        FROM users 
        WHERE id = ?
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Get application stats for candidates
        if ($_SESSION['user']['role'] === 'candidate') {
            $stats_stmt = $pdo->prepare("
                SELECT 
                    COUNT(*) as total_applications,
                    SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted,
                    SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) as under_review,
                    SUM(CASE WHEN status = 'shortlisted' THEN 1 ELSE 0 END) as shortlisted,
                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                    SUM(CASE WHEN status = 'hired' THEN 1 ELSE 0 END) as hired
                FROM applications 
                WHERE user_id = ?
            ");
            $stats_stmt->execute([$user_id]);
            $user['application_stats'] = $stats_stmt->fetch();
        }
        
        echo json_encode(['user' => $user]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'User not found']);
    }
    exit;
}

if ($method === 'POST' && $action === 'update') {
    $data = json_decode(file_get_contents('php://input'), true);
    $name = trim($data['name'] ?? '');
    $skills = trim($data['skills'] ?? '');
    $location = trim($data['location'] ?? '');
    $experience = isset($data['experience']) ? (int)$data['experience'] : null;

    // Validation
    if (!empty($name) && strlen($name) < 2) {
        http_response_code(422);
        echo json_encode(['error' => 'Name must be at least 2 characters long']);
        exit;
    }
    
    if (!empty($experience) && ($experience < 0 || $experience > 50)) {
        http_response_code(422);
        echo json_encode(['error' => 'Experience must be between 0 and 50 years']);
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE users 
        SET name = COALESCE(?, name), 
            skills = COALESCE(?, skills), 
            location = COALESCE(?, location), 
            experience = COALESCE(?, experience),
            updated_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$name, $skills, $location, $experience, $user_id]);

    // Refresh session data
    if (!empty($name)) {
        $_SESSION['user']['name'] = $name;
    }

    echo json_encode(['ok' => true, 'message' => 'Profile updated successfully']);
    exit;
}

if ($method === 'POST' && $action === 'set_resume') {
    $data = json_decode(file_get_contents('php://input'), true);
    $path = $data['path'] ?? null;
    
    if (!$path) {
        http_response_code(422);
        echo json_encode(['error' => 'Resume path is required']);
        exit;
    }

    // Validate path format (basic validation)
    if (!preg_match('/^uploads\/resumes\/[a-zA-Z0-9_\-\.]+$/', $path)) {
        http_response_code(422);
        echo json_encode(['error' => 'Invalid resume path format']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE users SET resume_path = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$path, $user_id]);
    
    echo json_encode(['ok' => true, 'path' => $path, 'message' => 'Resume updated successfully']);
    exit;
}

if ($method === 'POST' && $action === 'change_password') {
    $data = json_decode(file_get_contents('php://input'), true);
    $current_password = $data['current_password'] ?? '';
    $new_password = $data['new_password'] ?? '';
    $confirm_password = $data['confirm_password'] ?? '';

    if (!$current_password || !$new_password || !$confirm_password) {
        http_response_code(422);
        echo json_encode(['error' => 'All password fields are required']);
        exit;
    }

    if ($new_password !== $confirm_password) {
        http_response_code(422);
        echo json_encode(['error' => 'New passwords do not match']);
        exit;
    }

    if (strlen($new_password) < 8) {
        http_response_code(422);
        echo json_encode(['error' => 'New password must be at least 8 characters long']);
        exit;
    }

    // Verify current password
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($current_password, $user['password'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Current password is incorrect']);
        exit;
    }

    // Update password
    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
    $update_stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
    $update_stmt->execute([$new_hash, $user_id]);

    echo json_encode(['ok' => true, 'message' => 'Password changed successfully']);
    exit;
}

if ($method === 'GET' && $action === 'activity') {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 10;
    $offset = ($page - 1) * $limit;

    if ($_SESSION['user']['role'] === 'candidate') {
        // Get candidate activity (applications)
        $stmt = $pdo->prepare("
            SELECT a.*, j.title as job_title, j.company as company_name 
            FROM applications a 
            JOIN jobs j ON a.job_id = j.id 
            WHERE a.user_id = ? 
            ORDER BY a.applied_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$user_id, $limit, $offset]);
        $activities = $stmt->fetchAll();
    } else {
        // Get admin activity (job postings, application reviews)
        $stmt = $pdo->prepare("
            (SELECT 'job_created' as type, title as description, created_at as date 
             FROM jobs WHERE posted_by = ?)
            UNION ALL
            (SELECT 'application_reviewed' as type, CONCAT('Reviewed application #', id) as description, updated_at as date 
             FROM applications WHERE reviewed_by = ? AND status != 'submitted')
            ORDER BY date DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$user_id, $user_id, $limit, $offset]);
        $activities = $stmt->fetchAll();
    }

    echo json_encode(['activities' => $activities]);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Unknown action']);
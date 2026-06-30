<?php
// api/applications.php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function require_auth(){ 
    if (empty($_SESSION['user'])) { 
        http_response_code(401); 
        echo json_encode(['error'=>'Authentication required']); 
        exit; 
    } 
}

function require_candidate(){
    require_auth();
    if ($_SESSION['user']['role'] !== 'candidate') {
        http_response_code(403);
        echo json_encode(['error'=>'Candidate access only']);
        exit;
    }
}

function require_admin(){
    require_auth();
    if ($_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error'=>'Admin access only']);
        exit;
    }
}

if ($method === 'POST' && $action === 'apply') {
    require_candidate();
    
    $user_id = $_SESSION['user']['id'];
    $data = json_decode(file_get_contents('php://input'), true);
    $job_id = (int)($data['job_id'] ?? 0);
    $cover_letter = $data['cover_letter'] ?? null;
    $resume_path = $data['resume_path'] ?? null;

    if (!$job_id) {
        http_response_code(422);
        echo json_encode(['error' => 'Job ID is required']);
        exit;
    }

    // Check if job exists and is active
    $job_stmt = $pdo->prepare("SELECT id, title FROM jobs WHERE id = ? AND is_active = 1");
    $job_stmt->execute([$job_id]);
    $job = $job_stmt->fetch();
    
    if (!$job) {
        http_response_code(404);
        echo json_encode(['error' => 'Job not found or not active']);
        exit;
    }

    // Check if user already applied to this job
    $existing_application = $pdo->prepare("SELECT id FROM applications WHERE job_id = ? AND user_id = ?");
    $existing_application->execute([$job_id, $user_id]);
    
    if ($existing_application->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'You have already applied to this job']);
        exit;
    }

    // Check if user has a resume uploaded
    if (!$resume_path) {
        $user_stmt = $pdo->prepare("SELECT resume_path FROM users WHERE id = ?");
        $user_stmt->execute([$user_id]);
        $user = $user_stmt->fetch();
        $resume_path = $user['resume_path'] ?? null;
        
        if (!$resume_path) {
            http_response_code(422);
            echo json_encode(['error' => 'Please upload a resume before applying']);
            exit;
        }
    }

    $stmt = $pdo->prepare("INSERT INTO applications (job_id, user_id, resume_path, cover_letter, status) VALUES (?, ?, ?, ?, 'submitted')");
    $stmt->execute([$job_id, $user_id, $resume_path, $cover_letter]);
    $application_id = $pdo->lastInsertId();

    // Insert notification for admin(s)
    $admins = $pdo->query("SELECT id FROM users WHERE role='admin' AND status='active'")->fetchAll();
    $msg = "New application for {$job['title']} by {$_SESSION['user']['name']}";
    $stmtn = $pdo->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'application')");
    
    foreach ($admins as $a) {
        $stmtn->execute([$a['id'], $msg]);
    }

    echo json_encode([
        'ok' => true, 
        'application_id' => $application_id,
        'message' => 'Application submitted successfully'
    ]);
    exit;
}

if ($method === 'GET' && $action === 'list') {
    require_auth();
    
    $user = $_SESSION['user'];
    if ($user['role'] === 'candidate') {
        $stmt = $pdo->prepare("
            SELECT a.*, j.title, j.company, j.location 
            FROM applications a 
            JOIN jobs j ON j.id = a.job_id 
            WHERE a.user_id = ? 
            ORDER BY a.applied_at DESC
        ");
        $stmt->execute([$user['id']]);
        echo json_encode(['applications' => $stmt->fetchAll()]);
        exit;
    } elseif ($user['role'] === 'admin') {
        // Admin: list applications with filters
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        $status_filter = $_GET['status'] ?? '';
        $search = $_GET['search'] ?? '';
        
        $sql = "
            SELECT a.*, j.title, j.company, u.name as candidate_name, u.email as candidate_email 
            FROM applications a 
            JOIN jobs j ON j.id = a.job_id 
            JOIN users u ON u.id = a.user_id 
            WHERE 1=1
        ";
        $params = [];
        
        if ($status_filter) {
            $sql .= " AND a.status = ?";
            $params[] = $status_filter;
        }
        
        if ($search) {
            $sql .= " AND (j.title LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
            $search_term = "%$search%";
            $params = array_merge($params, [$search_term, $search_term, $search_term]);
        }
        
        $sql .= " ORDER BY a.applied_at DESC LIMIT ? OFFSET ?";
        $params = array_merge($params, [$limit, $offset]);
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        // Get total count for pagination
        $count_sql = "
            SELECT COUNT(*) as total 
            FROM applications a 
            JOIN jobs j ON j.id = a.job_id 
            JOIN users u ON u.id = a.user_id 
            WHERE 1=1
        ";
        $count_params = [];
        
        if ($status_filter) {
            $count_sql .= " AND a.status = ?";
            $count_params[] = $status_filter;
        }
        
        if ($search) {
            $count_sql .= " AND (j.title LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
            $search_term = "%$search%";
            $count_params = array_merge($count_params, [$search_term, $search_term, $search_term]);
        }
        
        $count_stmt = $pdo->prepare($count_sql);
        $count_stmt->execute($count_params);
        $total = $count_stmt->fetch()['total'];
        
        echo json_encode([
            'applications' => $stmt->fetchAll(),
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]);
        exit;
    }
}

if ($method === 'POST' && $action === 'update_status') {
    require_admin();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $app_id = (int)($data['app_id'] ?? 0);
    $status = $data['status'] ?? '';
    
    // Validate status
    $valid_statuses = ['submitted', 'under_review', 'shortlisted', 'rejected', 'hired'];
    if (!in_array($status, $valid_statuses)) {
        http_response_code(422);
        echo json_encode(['error' => 'Invalid status']);
        exit;
    }
    
    $stmt = $pdo->prepare("UPDATE applications SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $app_id]);

    // Notify candidate
    $stmt2 = $pdo->prepare("
        SELECT a.user_id, j.title as job_title, u.name as candidate_name, u.email as candidate_email 
        FROM applications a 
        JOIN jobs j ON j.id = a.job_id 
        JOIN users u ON u.id = a.user_id 
        WHERE a.id = ?
    ");
    $stmt2->execute([$app_id]);
    $application = $stmt2->fetch();
    
    if ($application) {
        $message = "Your application for '{$application['job_title']}' has been {$status}";
        $nt = $pdo->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'status')");
        $nt->execute([$application['user_id'], $message]);
        
        // TODO: Send email notification in production
    }

    echo json_encode(['ok' => true, 'message' => 'Application status updated']);
    exit;
}

if ($method === 'GET' && $action === 'stats') {
    require_auth();
    
    $user = $_SESSION['user'];
    if ($user['role'] === 'candidate') {
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted,
                SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) as under_review,
                SUM(CASE WHEN status = 'shortlisted' THEN 1 ELSE 0 END) as shortlisted,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                SUM(CASE WHEN status = 'hired' THEN 1 ELSE 0 END) as hired
            FROM applications 
            WHERE user_id = ?
        ");
        $stmt->execute([$user['id']]);
        echo json_encode(['stats' => $stmt->fetch()]);
        exit;
    }
}

http_response_code(404);
echo json_encode(['error' => 'Unknown action']);
<?php
// api/jobs.php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/pusher.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function require_admin(){
    if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin access required']);
        exit;
    }
}

function require_auth(){
    if (empty($_SESSION['user'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Authentication required']);
        exit;
    }
}

if ($method === 'GET' && $action === 'list') {
    $q = '%' . ($_GET['q'] ?? '') . '%';
    $category = $_GET['category'] ?? '';
    $location = $_GET['location'] ?? '';
    $minexp = isset($_GET['minexp']) ? (int)$_GET['minexp'] : null;
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 12;
    $offset = ($page - 1) * $limit;

    $sql = "SELECT j.*, u.name as posted_by_name FROM jobs j JOIN users u ON u.id = j.posted_by WHERE 1=1";
    $count_sql = "SELECT COUNT(*) as total FROM jobs j WHERE 1=1";
    $params = [];
    $count_params = [];
    
    // Only show active jobs to non-admin users
    if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        $sql .= " AND j.is_active = 1";
        $count_sql .= " AND j.is_active = 1";
    }
    
    if ($q !== '%%') {
        $sql .= " AND (j.title LIKE ? OR j.description LIKE ? OR j.company LIKE ?)";
        $count_sql .= " AND (j.title LIKE ? OR j.description LIKE ? OR j.company LIKE ?)";
        $params = array_merge($params, [$q, $q, $q]);
        $count_params = array_merge($count_params, [$q, $q, $q]);
    }
    
    if ($category) {
        $sql .= " AND j.category = ?";
        $count_sql .= " AND j.category = ?";
        $params[] = $category;
        $count_params[] = $category;
    }
    
    if ($location) {
        $sql .= " AND j.location = ?";
        $count_sql .= " AND j.location = ?";
        $params[] = $location;
        $count_params[] = $location;
    }
    
    if ($minexp !== null) {
        $sql .= " AND j.experience_required <= ?";
        $count_sql .= " AND j.experience_required <= ?";
        $params[] = $minexp;
        $count_params[] = $minexp;
    }
    
    $sql .= " ORDER BY j.created_at DESC LIMIT ? OFFSET ?";
    $params = array_merge($params, [$limit, $offset]);
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $jobs = $stmt->fetchAll();
    
    // Get total count for pagination
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($count_params);
    $total = $count_stmt->fetch()['total'];
    
    echo json_encode([
        'jobs' => $jobs,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => ceil($total / $limit)
        ]
    ]);
    exit;
}

if ($method === 'GET' && $action === 'get') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("
        SELECT j.*, u.name as posted_by_name 
        FROM jobs j 
        JOIN users u ON u.id = j.posted_by 
        WHERE j.id = ?
    ");
    $stmt->execute([$id]);
    $job = $stmt->fetch();
    
    if ($job) {
        // Check if job is active (unless admin is viewing)
        if ($job['is_active'] === 0 && (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin')) {
            http_response_code(404);
            echo json_encode(['error' => 'Job not found']);
            exit;
        }
        echo json_encode(['job' => $job]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Job not found']);
    }
    exit;
}

if ($method === 'POST' && $action === 'create') {
    require_admin();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $title = trim($data['title'] ?? '');
    $company = trim($data['company'] ?? '');
    $description = trim($data['description'] ?? '');
    $category = trim($data['category'] ?? '');
    $location = trim($data['location'] ?? '');
    $salary_min = isset($data['salary_min']) ? (float)$data['salary_min'] : null;
    $salary_max = isset($data['salary_max']) ? (float)$data['salary_max'] : null;
    $experience_required = isset($data['experience_required']) ? (int)$data['experience_required'] : 0;

    // Validation
    if (empty($title) || empty($company) || empty($description) || empty($category) || empty($location)) {
        http_response_code(422);
        echo json_encode(['error' => 'All fields are required']);
        exit;
    }
    
    if ($salary_min !== null && $salary_max !== null && $salary_min > $salary_max) {
        http_response_code(422);
        echo json_encode(['error' => 'Minimum salary cannot be greater than maximum salary']);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO jobs (title, company, description, category, location, salary_min, salary_max, experience_required, posted_by) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$title, $company, $description, $category, $location, $salary_min, $salary_max, $experience_required, $_SESSION['user']['id']]);
    $job_id = $pdo->lastInsertId();

    // Create announcement/notification to candidates
    $message = "New job posted: {$title} at {$company}";
    $pdo->prepare("
        INSERT INTO notifications (user_id, message, type) 
        SELECT id, ?, 'job' 
        FROM users 
        WHERE role = 'candidate'
    ")->execute([$message]);

    // Trigger Pusher event
    trigger_pusher_event(
        ['public-notifications'], 
        'job-created', 
        ['job_id' => $job_id, 'title' => $title, 'company' => $company]
    );

    echo json_encode(['ok' => true, 'job_id' => $job_id, 'message' => 'Job created successfully']);
    exit;
}

if ($method === 'POST' && $action === 'edit') {
    require_admin();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = (int)($data['id'] ?? 0);
    $title = trim($data['title'] ?? '');
    $company = trim($data['company'] ?? '');
    $description = trim($data['description'] ?? '');
    $category = trim($data['category'] ?? '');
    $location = trim($data['location'] ?? '');
    $salary_min = isset($data['salary_min']) ? (float)$data['salary_min'] : null;
    $salary_max = isset($data['salary_max']) ? (float)$data['salary_max'] : null;
    $experience_required = isset($data['experience_required']) ? (int)$data['experience_required'] : 0;

    // Validation
    if (empty($title) || empty($company) || empty($description) || empty($category) || empty($location)) {
        http_response_code(422);
        echo json_encode(['error' => 'All fields are required']);
        exit;
    }
    
    if ($salary_min !== null && $salary_max !== null && $salary_min > $salary_max) {
        http_response_code(422);
        echo json_encode(['error' => 'Minimum salary cannot be greater than maximum salary']);
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE jobs 
        SET title = ?, company = ?, description = ?, category = ?, location = ?, 
            salary_min = ?, salary_max = ?, experience_required = ?, updated_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$title, $company, $description, $category, $location, $salary_min, $salary_max, $experience_required, $id]);

    // Trigger Pusher event
    trigger_pusher_event(
        ['public-notifications'], 
        'job-updated', 
        ['job_id' => $id, 'title' => $title, 'company' => $company]
    );

    echo json_encode(['ok' => true, 'message' => 'Job updated successfully']);
    exit;
}

if ($method === 'POST' && $action === 'toggle') {
    require_admin();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $job_id = (int)($data['job_id'] ?? 0);
    $is_active = isset($data['is_active']) ? (int)$data['is_active'] : 0;
    
    $stmt = $pdo->prepare("UPDATE jobs SET is_active = ? WHERE id = ?");
    $stmt->execute([$is_active, $job_id]);

    trigger_pusher_event(
        ['public-notifications'], 
        'job-toggled', 
        ['job_id' => $job_id, 'is_active' => $is_active]
    );

    echo json_encode(['ok' => true, 'message' => 'Job status updated']);
    exit;
}

if ($method === 'POST' && $action === 'delete') {
    require_admin();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = (int)($data['id'] ?? 0);
    
    // Check if job has applications
    $app_stmt = $pdo->prepare("SELECT COUNT(*) as app_count FROM applications WHERE job_id = ?");
    $app_stmt->execute([$id]);
    $app_count = $app_stmt->fetch()['app_count'];
    
    if ($app_count > 0) {
        http_response_code(409);
        echo json_encode(['error' => 'Cannot delete job with existing applications']);
        exit;
    }
    
    $stmt = $pdo->prepare("DELETE FROM jobs WHERE id = ?");
    $stmt->execute([$id]);

    trigger_pusher_event(
        ['public-notifications'], 
        'job-deleted', 
        ['job_id' => $id]
    );

    echo json_encode(['ok' => true, 'message' => 'Job deleted successfully']);
    exit;
}

if ($method === 'GET' && $action === 'categories') {
    $stmt = $pdo->query("
        SELECT category, COUNT(*) as job_count 
        FROM jobs 
        WHERE is_active = 1 
        GROUP BY category 
        ORDER BY job_count DESC
    ");
    echo json_encode(['categories' => $stmt->fetchAll()]);
    exit;
}

if ($method === 'GET' && $action === 'locations') {
    $stmt = $pdo->query("
        SELECT location, COUNT(*) as job_count 
        FROM jobs 
        WHERE is_active = 1 
        GROUP BY location 
        ORDER BY job_count DESC
    ");
    echo json_encode(['locations' => $stmt->fetchAll()]);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Unknown action']);
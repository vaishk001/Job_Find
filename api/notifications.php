<?php
// api/notifications.php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required']);
    exit;
}

$user_id = $_SESSION['user']['id'];
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET' && $action === 'list') {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 20;
    $offset = ($page - 1) * $limit;
    $unread_only = isset($_GET['unread']) ? (bool)$_GET['unread'] : false;
    
    $sql = "SELECT * FROM notifications WHERE user_id = ?";
    $params = [$user_id];
    
    if ($unread_only) {
        $sql .= " AND is_read = 0";
    }
    
    $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $params = array_merge($params, [$limit, $offset]);
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $notifications = $stmt->fetchAll();
    
    // Get unread count
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND is_read = 0");
    $count_stmt->execute([$user_id]);
    $unread_count = $count_stmt->fetch()['unread_count'];
    
    echo json_encode([
        'notifications' => $notifications,
        'unread_count' => $unread_count,
        'pagination' => [
            'page' => $page,
            'limit' => $limit
        ]
    ]);
    exit;
}

if ($method === 'POST' && $action === 'mark_read') {
    $data = json_decode(file_get_contents('php://input'), true);
    $nid = (int)($data['id'] ?? 0);
    
    if ($nid === 0) {
        // Mark all as read
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
        echo json_encode(['ok' => true, 'message' => 'All notifications marked as read']);
    } else {
        // Mark specific notification as read
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$nid, $user_id]);
        echo json_encode(['ok' => true, 'message' => 'Notification marked as read']);
    }
    exit;
}

if ($method === 'POST' && $action === 'clear_all') {
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ?");
    $stmt->execute([$user_id]);
    echo json_encode(['ok' => true, 'message' => 'All notifications cleared']);
    exit;
}

if ($method === 'GET' && $action === 'count') {
    $unread_only = isset($_GET['unread']) ? (bool)$_GET['unread'] : false;
    
    $sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ?";
    $params = [$user_id];
    
    if ($unread_only) {
        $sql .= " AND is_read = 0";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $count = $stmt->fetch()['count'];
    
    echo json_encode(['count' => $count]);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Unknown action']);
<?php
// upload_resume.php - handle candidate resume uploads (multipart/form-data)
session_start();
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'candidate') {
    http_response_code(403);
    echo "Unauthorized";
    exit;
}
$target_dir = __DIR__ . "/uploads/resumes/";
if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);
if (!empty($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
    $tmp = $_FILES['resume']['tmp_name'];
    $name = basename($_FILES['resume']['name']);
    $ext = pathinfo($name, PATHINFO_EXTENSION);
    $allowed = ['pdf','doc','docx'];
    if (!in_array(strtolower($ext), $allowed)) {
        echo json_encode(['error'=>'Invalid file type']);
        exit;
    }
    $newname = uniqid('resume_') . '.' . $ext;
    if (move_uploaded_file($tmp, $target_dir . $newname)) {
        // update user's resume_path in DB
        require_once __DIR__ . '/../api/db.php';
        $stmt = $pdo->prepare("UPDATE users SET resume_path=? WHERE id=?");
        $stmt->execute(['public/uploads/resumes/'.$newname, $_SESSION['user']['id']]);
        echo json_encode(['ok'=>true, 'path'=>'public/uploads/resumes/'.$newname]);
    } else {
        echo json_encode(['error'=>'Upload failed']);
    }
} else {
    echo json_encode(['error'=>'No file']);
}
<?php
require_once '../includes/config.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trainer') {
    exit(json_encode(['success'=>false, 'error'=>'Unauthorized']));
}

$user_id = $_SESSION['user_id'];
$course_id = (int)$_POST['course_id'];
$title = mysqli_real_escape_string($conn, $_POST['title'] ?? '');
$description = mysqli_real_escape_string($conn, $_POST['description'] ?? '');

if (empty($title) || $course_id == 0) {
    exit(json_encode(['success'=>false, 'error'=>'Missing fields']));
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    exit(json_encode(['success'=>false, 'error'=>'File upload failed']));
}

$file = $_FILES['file'];
$allowed_types = ['pdf', 'doc', 'docx', 'jpg', 'png', 'zip', 'ppt', 'pptx', 'xls', 'xlsx', 'mp4'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowed_types)) {
    exit(json_encode(['success'=>false, 'error'=>'File type not allowed']));
}

$upload_dir = '../uploads/materials/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

$safe_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
$file_path = $upload_dir . $safe_name;

if (move_uploaded_file($file['tmp_name'], $file_path)) {
    $db_path = 'uploads/materials/' . $safe_name;
    $query = "INSERT INTO course_materials (course_id, uploaded_by, title, description, file_name, file_path, file_type, file_size) 
              VALUES ($course_id, $user_id, '$title', '$description', '{$file['name']}', '$db_path', '$ext', {$file['size']})";
    
    if (mysqli_query($conn, $query)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success'=>false, 'error'=>'Database error']);
    }
} else {
    echo json_encode(['success'=>false, 'error'=>'Failed to save file']);
}
?>
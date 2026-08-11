<?php
require_once '../includes/config.php';
session_start();
if (!isset($_SESSION['user_id'])) exit(json_encode(['materials'=>[]]));

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

if ($user_role === 'trainer') {
    $query = "SELECT cm.*, c.course_name 
              FROM course_materials cm
              JOIN courses c ON cm.course_id = c.course_id
              WHERE cm.uploaded_by = $user_id
              ORDER BY cm.created_at DESC";
} else {
    // Trainees see materials from courses they are enrolled in
    $query = "SELECT cm.*, c.course_name 
              FROM course_materials cm
              JOIN courses c ON cm.course_id = c.course_id
              JOIN registrations r ON r.course_id = c.course_id
              WHERE r.trainee_id = $user_id AND r.status = 'approved'
              ORDER BY cm.created_at DESC";
}

$result = mysqli_query($conn, $query);
$materials = [];
while($row = mysqli_fetch_assoc($result)) {
    $materials[] = $row;
}
echo json_encode(['materials' => $materials]);
?>
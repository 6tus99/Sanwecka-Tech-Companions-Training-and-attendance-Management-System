<?php
require_once '../includes/config.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trainer') {
    exit(json_encode(['courses'=>[]]));
}

$user_id = $_SESSION['user_id'];

$query = "SELECT DISTINCT c.course_id, c.course_name
          FROM courses c
          LEFT JOIN trainer_courses tc ON c.course_id = tc.course_id
          WHERE c.trainer_id = $user_id OR tc.trainer_id = $user_id";
$result = mysqli_query($conn, $query);
$courses = [];
while($row = mysqli_fetch_assoc($result)) {
    $courses[] = $row;
}
echo json_encode(['courses' => $courses]);
?>
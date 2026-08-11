<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

$course_id = (int)$_GET['course_id'];
$date = mysqli_real_escape_string($conn, $_GET['date']);

$result = mysqli_query($conn, "
    SELECT * FROM class_sessions 
    WHERE course_id = $course_id AND session_date = '$date'
    ORDER BY id DESC
");

$classes = [];
while ($row = mysqli_fetch_assoc($result)) {
    $classes[] = $row;
}

echo json_encode(['classes' => $classes]);
?>
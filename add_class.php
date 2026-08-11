<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainer')) {
    redirect('../login.php');
}

$trainer_id = $_SESSION['user_id'];
$course_id = (int)$_POST['course_id'];
$session_date = $_POST['session_date'];
$title = mysqli_real_escape_string($conn, $_POST['title']);
$class_type = $_POST['class_type'];
$description = mysqli_real_escape_string($conn, $_POST['description'] ?? '');

if ($class_type === 'virtual') {
    $meeting_link = mysqli_real_escape_string($conn, $_POST['meeting_link']);
    $video_url = '';
    $location = '';
} else {
    $video_url = mysqli_real_escape_string($conn, $_POST['video_url']);
    $meeting_link = '';
    $location = '';
}

$query = "INSERT INTO class_sessions (course_id, trainer_id, title, session_date, class_type, meeting_link, video_url, description, location) 
          VALUES ($course_id, $trainer_id, '$title', '$session_date', '$class_type', '$meeting_link', '$video_url', '$description', '$location')";

mysqli_query($conn, $query);

// Get month and year for redirect
$month = date('n', strtotime($session_date));
$year = date('Y', strtotime($session_date));

header("Location: class_calendar.php?course_id=$course_id&month=$month&year=$year");
exit();
?>
<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainer')) {
    redirect('../login.php');
}

$trainer_id = $_SESSION['user_id'];
$trainer_name = $_SESSION['name'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['start_live'])) {
    $course_id = (int)$_POST['course_id'];
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description'] ?? '');
    $session_date = date('Y-m-d');
    
    // IMPORTANT: This generates the room name
    $jitsi_room = 'sanwecka_' . uniqid() . '_' . $course_id;
    
    // IMPORTANT: meeting_link MUST be saved
    $insert = "INSERT INTO class_sessions (course_id, trainer_id, title, session_date, class_type, meeting_link, description, is_live) 
               VALUES ($course_id, $trainer_id, '$title', '$session_date', 'live', '$jitsi_room', '$description', 1)";
    
    if (mysqli_query($conn, $insert)) {
        $session_id = mysqli_insert_id($conn);
        header("Location: jitsi_start.php?room=$jitsi_room&session_id=$session_id&course_id=$course_id");
        exit();
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>
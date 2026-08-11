<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn() || !hasRole('trainer')) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$course_id = (int)$data['course_id'];
$attendance_date = mysqli_real_escape_string($conn, $data['date']);
$attendees = $data['attendees'];
$trainer_id = $_SESSION['user_id'];

$success_count = 0;
$error_count = 0;

foreach ($attendees as $attendee) {
    $trainee_id = (int)$attendee['trainee_id'];
    $status = mysqli_real_escape_string($conn, $attendee['status']);
    
    // Check if attendance already exists
    $check = mysqli_query($conn, "SELECT attendance_id FROM attendance WHERE trainee_id = $trainee_id AND course_id = $course_id AND attendance_date = '$attendance_date'");
    
    if (mysqli_num_rows($check) > 0) {
        $query = "UPDATE attendance SET status = '$status', marked_by = $trainer_id, marked_at = NOW() 
                  WHERE trainee_id = $trainee_id AND course_id = $course_id AND attendance_date = '$attendance_date'";
    } else {
        $query = "INSERT INTO attendance (trainee_id, course_id, attendance_date, status, marked_by) 
                  VALUES ($trainee_id, $course_id, '$attendance_date', '$status', $trainer_id)";
    }
    
    if (mysqli_query($conn, $query)) {
        $success_count++;
    } else {
        $error_count++;
    }
}

echo json_encode(['success' => true, 'updated' => $success_count, 'errors' => $error_count]);
?>
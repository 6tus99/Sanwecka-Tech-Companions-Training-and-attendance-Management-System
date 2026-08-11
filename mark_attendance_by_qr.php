<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn() || !hasRole('trainer')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$barcode = mysqli_real_escape_string($conn, $data['barcode']);
$course_id = (int)$data['course_id'];
$trainer_id = $_SESSION['user_id'];
$attendance_date = date('Y-m-d');

// Find trainee by barcode
$trainee_query = mysqli_query($conn, "SELECT user_id, full_name FROM users WHERE barcode = '$barcode' AND role = 'trainee'");

if (mysqli_num_rows($trainee_query) == 0) {
    echo json_encode(['success' => false, 'message' => 'Trainee not found with this barcode']);
    exit;
}

$trainee = mysqli_fetch_assoc($trainee_query);
$trainee_id = $trainee['user_id'];
$trainee_name = $trainee['full_name'];

// Check if trainee is enrolled in this course
$enroll_check = mysqli_query($conn, "
    SELECT 1 FROM registrations 
    WHERE trainee_id = $trainee_id AND course_id = $course_id AND status = 'approved'
");

if (mysqli_num_rows($enroll_check) == 0) {
    echo json_encode(['success' => false, 'message' => 'Trainee not enrolled in this course']);
    exit;
}

// Check if attendance already marked for today
$attendance_check = mysqli_query($conn, "
    SELECT attendance_id FROM attendance 
    WHERE trainee_id = $trainee_id AND course_id = $course_id AND attendance_date = '$attendance_date'
");

if (mysqli_num_rows($attendance_check) > 0) {
    echo json_encode(['success' => false, 'message' => 'Attendance already marked for ' . $trainee_name . ' today']);
    exit;
}

// Mark attendance
$insert = mysqli_query($conn, "
    INSERT INTO attendance (trainee_id, course_id, attendance_date, status, marked_by, marked_at) 
    VALUES ($trainee_id, $course_id, '$attendance_date', 'present', $trainer_id, NOW())
");

if ($insert) {
    echo json_encode(['success' => true, 'message' => 'Attendance marked for ' . $trainee_name]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
}
?>
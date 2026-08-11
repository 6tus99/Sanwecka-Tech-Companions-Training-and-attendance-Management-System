<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainee')) {
    redirect('../login.php');
}

$trainee_id = $_SESSION['user_id'];

$courses = mysqli_query($conn, "
    SELECT c.*, r.status as reg_status, r.reg_date
    FROM registrations r
    JOIN courses c ON r.course_id = c.course_id
    WHERE r.trainee_id = $trainee_id
");

// Redirect to dashboard which shows courses
header("Location: dashboard.php");
exit();
?>
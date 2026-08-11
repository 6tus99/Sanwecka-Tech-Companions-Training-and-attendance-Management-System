<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('manager')) redirect('../login.php');

if (!isset($_GET['id'], $_GET['action'])) {
    redirect('registrations.php');
}

$reg_id = (int) $_GET['id'];
$action = $_GET['action'];

if (!in_array($action, ['approve', 'reject'], true)) {
    $_SESSION['error'] = 'Invalid action.';
    redirect('registrations.php');
}

$new_status = $action === 'approve' ? 'approved' : 'rejected';
if ($new_status === 'approved') {
    $manager_id = (int) $_SESSION['user_id'];
    $token = bin2hex(random_bytes(16));
    $query = "UPDATE registrations SET status = '$new_status', attendance_token = '$token', approved_by = $manager_id, approved_date = NOW() WHERE reg_id = $reg_id";
} else {
    $query = "UPDATE registrations SET status = '$new_status', approved_by = NULL, approved_date = NULL WHERE reg_id = $reg_id";
}

if (mysqli_query($conn, $query)) {
    $_SESSION['success'] = 'Registration ' . $new_status . '.';
} else {
    $_SESSION['error'] = 'Database error: ' . mysqli_error($conn);
}

redirect('registrations.php');

<?php
require_once '../includes/config.php';
session_start();
header('Content-Type: application/json');

if (!isLoggedIn() || !hasRole('trainee')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$entered_barcode = mysqli_real_escape_string($conn, $data['barcode']);
$trainee_id = (int)$data['trainee_id'];

// Get user's actual barcode
$user_query = mysqli_query($conn, "SELECT barcode FROM users WHERE user_id = $trainee_id");
$user = mysqli_fetch_assoc($user_query);

if (!$user || empty($user['barcode'])) {
    echo json_encode(['success' => false, 'message' => 'No barcode found for your account. Contact manager.']);
    exit;
}

if ($entered_barcode !== $user['barcode']) {
    echo json_encode(['success' => false, 'message' => 'Invalid barcode. Please check and try again.']);
    exit;
}

// Create verification record for today
$today = date('Y-m-d');
$check = mysqli_query($conn, "SELECT * FROM barcode_verification WHERE trainee_id = $trainee_id AND verification_date = '$today'");

if (mysqli_num_rows($check) == 0) {
    mysqli_query($conn, "INSERT INTO barcode_verification (trainee_id, verification_date, verified_at) VALUES ($trainee_id, '$today', NOW())");
}

echo json_encode(['success' => true, 'message' => 'Verification successful']);
?>
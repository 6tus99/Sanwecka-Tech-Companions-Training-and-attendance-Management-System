<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 1;

// Test if we can query
$test_query = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM assignment_submissions WHERE session_id = $session_id");

if ($test_query) {
    $row = mysqli_fetch_assoc($test_query);
    echo json_encode([
        'success' => true,
        'message' => 'API is working',
        'session_id' => $session_id,
        'submission_count' => $row['cnt'],
        'table_columns' => array_keys(mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM assignment_submissions LIMIT 1")) ?: [])
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => mysqli_error($conn),
        'session_id' => $session_id
    ]);
}
?>
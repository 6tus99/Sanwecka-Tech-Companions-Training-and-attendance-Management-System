<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in', 'submissions' => []]);
    exit;
}

$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;

if ($session_id == 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid session ID', 'submissions' => []]);
    exit;
}

// Get submissions for this session
$submissions = [];
$query = mysqli_query($conn, "
    SELECT s.*, u.full_name, u.email, u.user_id
    FROM assignment_submissions s
    JOIN users u ON s.trainee_id = u.user_id
    WHERE s.session_id = $session_id
    ORDER BY s.submitted_at DESC
");

if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        $submissions[] = [
            'submission_id' => $row['submission_id'],
            'session_id' => $row['session_id'],
            'trainee_id' => $row['trainee_id'],
            'full_name' => $row['full_name'],
            'email' => $row['email'],
            'submission_text' => $row['submission_text'],
            'file_path' => $row['file_path'],
            'submitted_at' => $row['submitted_at'],
            'grade' => $row['grade'],
            'feedback' => $row['feedback'],
            'graded_by' => $row['graded_by'],
            'graded_at' => $row['graded_at']
        ];
    }
    echo json_encode(['success' => true, 'submissions' => $submissions]);
} else {
    echo json_encode(['success' => false, 'message' => mysqli_error($conn), 'submissions' => []]);
}
?>
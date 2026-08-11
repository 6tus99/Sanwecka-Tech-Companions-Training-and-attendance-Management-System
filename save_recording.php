<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainer')) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'save_recorded_video') {
    $course_id = (int)$_POST['course_id'];
    $trainer_id = $_SESSION['user_id'];
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description'] ?? '');
    $video_data = $_POST['video_data'];
    
    // Decode base64 video
    list($type, $video_data) = explode(';', $video_data);
    list(, $video_data) = explode(',', $video_data);
    $video_data = base64_decode($video_data);
    
    // Save to file
    $upload_dir = '../uploads/videos/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    $filename = 'recorded_' . time() . '_' . uniqid() . '.webm';
    $filepath = $upload_dir . $filename;
    
    if (file_put_contents($filepath, $video_data)) {
        $video_url = 'uploads/videos/' . $filename;
        $session_date = date('Y-m-d');
        
        $insert = "INSERT INTO class_sessions (course_id, trainer_id, title, session_date, class_type, video_url, description) 
                   VALUES ($course_id, $trainer_id, '$title', '$session_date', 'recorded', '$video_url', '$description')";
        
        if (mysqli_query($conn, $insert)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => mysqli_error($conn)]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to save file']);
    }
    exit;
}
?>
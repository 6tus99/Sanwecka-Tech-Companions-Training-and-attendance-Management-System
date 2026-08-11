<?php
require_once '../includes/config.php';
session_start();

if (!isLoggedIn() || !hasRole('manager')) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Create course groups for all courses
$courses = mysqli_query($conn, "SELECT course_id, course_name FROM courses");

while ($course = mysqli_fetch_assoc($courses)) {
    $group_name = $course['course_name'] . " Group";
    
    // Check if group already exists
    $check = mysqli_query($conn, "SELECT group_id FROM message_groups WHERE course_id = {$course['course_id']}");
    
    if (mysqli_num_rows($check) == 0) {
        // Create group
        mysqli_query($conn, "INSERT INTO message_groups (course_id, group_name, created_by) VALUES ({$course['course_id']}, '$group_name', 1)");
        $group_id = mysqli_insert_id($conn);
        
        // Add trainer to group
        $course_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT trainer_id FROM courses WHERE course_id = {$course['course_id']}"));
        if ($course_info['trainer_id']) {
            mysqli_query($conn, "INSERT INTO message_group_members (group_id, user_id) VALUES ($group_id, {$course_info['trainer_id']})");
        }
        
        // Add enrolled trainees to group
        $trainees = mysqli_query($conn, "SELECT trainee_id FROM registrations WHERE course_id = {$course['course_id']} AND status = 'approved'");
        while ($t = mysqli_fetch_assoc($trainees)) {
            mysqli_query($conn, "INSERT INTO message_group_members (group_id, user_id) VALUES ($group_id, {$t['trainee_id']})");
        }
    }
}

echo json_encode(['success' => true]);
?>
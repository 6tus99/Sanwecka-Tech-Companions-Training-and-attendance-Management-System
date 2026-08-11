<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$class_id = (int)($data['class_id'] ?? 0);
$trainee_id = (int)($data['trainee_id'] ?? 0);

if (!$class_id || !$trainee_id) {
    echo json_encode(['success' => false]);
    exit;
}

// Create table if not exists
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS class_watched (
    id INT PRIMARY KEY AUTO_INCREMENT,
    class_id INT NOT NULL,
    trainee_id INT NOT NULL,
    watched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_watch (class_id, trainee_id)
)");

$check = mysqli_query($conn, "SELECT * FROM class_watched WHERE class_id = $class_id AND trainee_id = $trainee_id");
if (mysqli_num_rows($check) == 0) {
    mysqli_query($conn, "INSERT INTO class_watched (class_id, trainee_id) VALUES ($class_id, $trainee_id)");
}

echo json_encode(['success' => true]);
?>
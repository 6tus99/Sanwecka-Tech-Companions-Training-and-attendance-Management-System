<?php
require_once '../includes/config.php';
session_start();

echo "<h1>API Test</h1>";
echo "Session user_id: " . ($_SESSION['user_id'] ?? 'NOT SET');
echo "<br>Connection: " . ($conn ? "OK" : "FAILED");

// Test query
$result = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM users");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<br>Users count: " . $row['cnt'];
} else {
    echo "<br>Database error: " . mysqli_error($conn);
}
?>
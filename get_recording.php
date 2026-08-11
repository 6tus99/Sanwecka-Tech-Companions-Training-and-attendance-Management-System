<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn() || !hasRole('trainer')) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$room_id = isset($_GET['room_id']) ? (int)$_GET['room_id'] : 0;

$room_query = mysqli_query($conn, "SELECT room_name, recording_url, status FROM live_rooms WHERE room_id = $room_id");
$room = mysqli_fetch_assoc($room_query);

if ($room['recording_url']) {
    echo json_encode(['recording_url' => $room['recording_url'], 'status' => 'ready']);
    exit;
}

// If no recording saved yet, try to fetch from Daily.co API
$api_key = "f4a64ef250915fd895e646d97d7c6c56b2042cedc766bf489a58a18c4ed3a325";
$room_name = $room['room_name'];

$ch = curl_init("https://api.daily.co/v1/rooms/$room_name");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer $api_key"]);
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);
if (isset($data['recording_urls']) && !empty($data['recording_urls'])) {
    $recording_url = $data['recording_urls'][0];
    mysqli_query($conn, "UPDATE live_rooms SET recording_url = '$recording_url' WHERE room_id = $room_id");
    echo json_encode(['recording_url' => $recording_url, 'status' => 'ready']);
} else {
    echo json_encode(['status' => 'processing']);
}
?>
<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainee')) {
    redirect('../login.php');
}

$room_id = isset($_GET['room']) ? (int)$_GET['room'] : 0;
$trainee_name = $_SESSION['name'];

$room_query = mysqli_query($conn, "
    SELECT lr.*, u.full_name as trainer_name, c.course_name
    FROM live_rooms lr
    JOIN users u ON lr.trainer_id = u.user_id
    JOIN courses c ON lr.course_id = c.course_id
    WHERE lr.room_id = $room_id AND lr.status = 'live'
");

if (mysqli_num_rows($room_query) == 0) {
    $_SESSION['error'] = "This live session has ended.";
    redirect('class_calendar.php');
}

$room = mysqli_fetch_assoc($room_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join Live Session - <?php echo htmlspecialchars($room['room_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://unpkg.com/@daily-co/daily-js"></script>
    <style>
        #call-frame {
            width: 100%;
            height: 70vh;
            border: none;
            border-radius: 12px;
        }
    </style>
</head>
<body class="bg-gray-900">

<div class="container mx-auto px-4 py-6 max-w-5xl">
    <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-xl p-4 mb-4">
        <h1 class="text-2xl font-bold text-white"><?php echo htmlspecialchars($room['room_name']); ?></h1>
        <p class="text-blue-200">Trainer: <?php echo htmlspecialchars($room['trainer_name']); ?> | <?php echo htmlspecialchars($room['course_name']); ?></p>
    </div>
    
    <div class="bg-gray-800 rounded-xl p-4">
        <iframe id="call-frame" src="<?php echo $room['room_url']; ?>" allow="camera; microphone; display-capture"></iframe>
    </div>
    
    <div class="mt-4 text-center">
        <a href="class_calendar.php" class="text-gray-400 hover:text-gray-300 text-sm">
            <i class="fas fa-arrow-left"></i> Back to Calendar
        </a>
    </div>
</div>
</body>
</html>
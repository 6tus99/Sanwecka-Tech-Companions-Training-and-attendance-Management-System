<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainer')) {
    redirect('../login.php');
}

$trainer_id = $_SESSION['user_id'];
$trainer_name = $_SESSION['name'];
$room_name = isset($_GET['room']) ? $_GET['room'] : '';
$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

if (empty($room_name)) {
    redirect("class.php?id=$course_id");
}

// Get session title
$session_query = mysqli_query($conn, "SELECT title FROM class_sessions WHERE session_id = $session_id");
$session = mysqli_fetch_assoc($session_query);

// Send notification to all trainees in this course
$notification_title = "🔴 LIVE SESSION STARTED";
$notification_message = "Trainer " . $trainer_name . " has started: " . ($session['title'] ?? 'Live Class');

// Get all enrolled trainees
$trainees_query = mysqli_query($conn, "
    SELECT DISTINCT u.user_id 
    FROM registrations r
    JOIN users u ON r.trainee_id = u.user_id
    WHERE r.course_id = $course_id AND r.status = 'approved'
");

while ($trainee = mysqli_fetch_assoc($trainees_query)) {
    $insert = "INSERT INTO notifications (sender_id, recipient_id, recipient_role, title, message, type, created_at) 
                VALUES ($trainer_id, {$trainee['user_id']}, 'trainee', '$notification_title', '$notification_message', 'live', NOW())";
    mysqli_query($conn, $insert);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Broadcast - Sanwecka</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        #jitsi-frame {
            width: 100%;
            height: 80vh;
            border: none;
            border-radius: 12px;
        }
    </style>
</head>
<body class="bg-gray-900">
    <div class="container mx-auto px-4 py-6">
        <div class="bg-gradient-to-r from-red-600 to-red-800 rounded-xl p-4 mb-4">
            <div class="flex justify-between items-center flex-wrap gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-white">🔴 LIVE BROADCAST</h1>
                    <p class="text-red-200 mt-1">Host: <?php echo htmlspecialchars($trainer_name); ?></p>
                </div>
                <div class="flex gap-2">
                    <button onclick="copyInviteLink()" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-copy"></i> Copy Invite Link
                    </button>
                    <a href="class.php?id=<?php echo $course_id; ?>" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-arrow-left"></i> Exit
                    </a>
                </div>
            </div>
        </div>

        <div class="bg-gray-800 rounded-xl p-2">
            <iframe id="jitsi-frame" 
                src="https://meet.jit.si/<?php echo urlencode($room_name); ?>#config.prejoinPageEnabled=false&userInfo.displayName=<?php echo urlencode($trainer_name . ' (Trainer)'); ?>"
                allow="camera; microphone; display-capture; fullscreen">
            </iframe>
        </div>

        <div class="mt-4 bg-gray-800 rounded-lg p-4">
            <p class="text-gray-300 mb-2"><i class="fas fa-link"></i> Share this link with trainees:</p>
            <div class="flex flex-col sm:flex-row gap-2">
                <input type="text" id="inviteLink" readonly value="<?php echo getAppBaseUrl(); ?>/trainee/jitsi_meet.php?room=<?php echo urlencode($room_name); ?>&session_id=<?php echo $session_id; ?>" class="flex-1 bg-gray-700 text-white px-3 py-2 rounded-lg text-sm">
                <button onclick="copyLink()" class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-lg">Copy Link</button>
            </div>
            <div class="mt-3 text-green-400 text-sm text-center">
                <i class="fas fa-check-circle"></i> Notification sent to all enrolled trainees!
            </div>
        </div>
    </div>
    <script>
        function copyLink() {
            const link = document.getElementById('inviteLink');
            link.select();
            document.execCommand('copy');
            alert('✅ Link copied! Share with your trainees.');
        }
    </script>
</body>
</html>
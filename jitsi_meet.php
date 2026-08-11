<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainee')) {
    redirect('../login.php');
}

$room_name = isset($_GET['room']) ? $_GET['room'] : '';
$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;
$trainee_name = $_SESSION['name'];

if (empty($room_name)) {
    $_SESSION['error'] = "Invalid live session. Please contact your trainer.";
    redirect('class_calendar.php');
}

// Get session details to verify it exists
$session_query = mysqli_query($conn, "
    SELECT cs.*, u.full_name as trainer_name, c.course_name
    FROM class_sessions cs
    JOIN users u ON cs.trainer_id = u.user_id
    JOIN courses c ON cs.course_id = c.course_id
    WHERE cs.session_id = $session_id
");

if (mysqli_num_rows($session_query) == 0) {
    // Try to find by room name instead
    $session_query = mysqli_query($conn, "
        SELECT cs.*, u.full_name as trainer_name, c.course_name
        FROM class_sessions cs
        JOIN users u ON cs.trainer_id = u.user_id
        JOIN courses c ON cs.course_id = c.course_id
        WHERE cs.meeting_link = '$room_name'
    ");
}

$session = mysqli_fetch_assoc($session_query);
$trainer_name = $session['trainer_name'] ?? 'Trainer';
$course_name = $session['course_name'] ?? 'Course';
$session_title = $session['title'] ?? 'Live Session';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join Live Class - <?php echo htmlspecialchars($session_title); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        #jitsi-frame {
            width: 100%;
            height: 80vh;
            border: none;
            border-radius: 12px;
        }
        .connecting {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            z-index: 1000;
        }
    </style>
</head>
<body class="bg-gray-900">
    <div class="connecting" id="connectingMsg">
        <div class="bg-gray-800 rounded-xl p-6 shadow-2xl">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-red-500 mx-auto mb-4"></div>
            <p class="text-white">Connecting to live session...</p>
            <p class="text-gray-400 text-sm mt-2">Please allow camera and microphone access</p>
        </div>
    </div>

    <div class="container mx-auto px-4 py-6" id="mainContent" style="display: none;">
        <div class="bg-gradient-to-r from-green-600 to-blue-600 rounded-xl p-4 mb-4">
            <div class="flex justify-between items-center flex-wrap gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-white"><?php echo htmlspecialchars($session_title); ?></h1>
                    <p class="text-green-200">Trainer: <?php echo htmlspecialchars($trainer_name); ?> | <?php echo htmlspecialchars($course_name); ?></p>
                </div>
                <div class="flex gap-2">
                    <div class="bg-red-500 text-white px-3 py-1 rounded-full text-sm flex items-center gap-1">
                        <i class="fas fa-circle text-[8px] animate-pulse"></i> LIVE
                    </div>
                    <a href="class_calendar.php" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-times"></i> Exit
                    </a>
                </div>
            </div>
        </div>

        <div class="bg-gray-800 rounded-xl p-2">
            <iframe id="jitsi-frame" 
                src="https://meet.jit.si/<?php echo urlencode($room_name); ?>#config.prejoinPageEnabled=false&userInfo.displayName=<?php echo urlencode($trainee_name); ?>"
                allow="camera; microphone; display-capture; fullscreen"
                onload="hideConnecting()">
            </iframe>
        </div>

        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-gray-800 rounded-lg p-4">
                <h3 class="text-white font-bold mb-2"><i class="fas fa-info-circle"></i> About This Session</h3>
                <p class="text-gray-300 text-sm"><?php echo nl2br(htmlspecialchars($session['description'] ?? 'No description provided.')); ?></p>
            </div>
            <div class="bg-gray-800 rounded-lg p-4">
                <h3 class="text-white font-bold mb-2"><i class="fas fa-lightbulb"></i> Tips</h3>
                <ul class="text-gray-300 text-sm space-y-2">
                    <li>🎤 Click the microphone icon to mute/unmute</li>
                    <li>📷 Click the camera icon to turn video on/off</li>
                    <li>💬 Use chat to ask questions</li>
                    <li>🔇 If you can't hear, check your volume settings</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        function hideConnecting() {
            document.getElementById('connectingMsg').style.display = 'none';
            document.getElementById('mainContent').style.display = 'block';
        }
        
        // Show main content after 3 seconds even if iframe doesn't fire onload
        setTimeout(function() {
            hideConnecting();
        }, 3000);
    </script>
</body>
</html>
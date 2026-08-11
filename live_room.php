<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainer')) redirect('../login.php');

$trainer_id = $_SESSION['user_id'];
$room_id = isset($_GET['room_id']) ? (int)$_GET['room_id'] : 0;

$room_query = mysqli_query($conn, "
    SELECT lr.*, c.course_name 
    FROM live_rooms lr
    JOIN courses c ON lr.course_id = c.course_id
    WHERE lr.room_id = $room_id AND lr.trainer_id = $trainer_id
");

if (mysqli_num_rows($room_query) == 0) {
    header("Location: start_live.php");
    exit();
}

$room = mysqli_fetch_assoc($room_query);
$room_url = $room['room_url'];
$share_url = getAppBaseUrl() . "/trainee/join_live.php?room=" . $room['room_id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live: <?php echo htmlspecialchars($room['room_name']); ?> - Sanwecka</title>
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

<div class="container mx-auto px-4 py-6 max-w-6xl">
    <div class="bg-gradient-to-r from-green-600 to-blue-600 rounded-xl p-4 mb-4">
        <div class="flex justify-between items-center flex-wrap gap-3">
            <div>
                <h1 class="text-2xl font-bold text-white"><?php echo htmlspecialchars($room['room_name']); ?></h1>
                <p class="text-green-200">Course: <?php echo htmlspecialchars($room['course_name']); ?></p>
            </div>
            <div class="flex gap-2">
                <button onclick="copyShareLink()" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg text-sm">
                    <i class="fas fa-copy"></i> Copy Invite Link
                </button>
                <a href="class.php?id=<?php echo $room['course_id']; ?>" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg text-sm">
                    <i class="fas fa-arrow-left"></i> Exit
                </a>
            </div>
        </div>
    </div>
    
    <div class="bg-gray-800 rounded-xl p-4">
        <iframe id="call-frame" src="<?php echo $room_url; ?>" allow="camera; microphone; display-capture"></iframe>
    </div>
    
    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-gray-800 rounded-lg p-4">
            <h3 class="text-white font-bold mb-2"><i class="fas fa-link"></i> Share with Trainees</h3>
            <div class="flex flex-col sm:flex-row gap-2">
                <input type="text" id="shareLink" readonly value="<?php echo $share_url; ?>" class="flex-1 bg-gray-700 text-white px-3 py-2 rounded-lg text-sm">
                <button onclick="copyShareLink()" class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-lg text-sm">
                    <i class="fas fa-copy"></i> Copy Link
                </button>
            </div>
            <p class="text-gray-400 text-xs mt-2">Send this link to trainees so they can join</p>
        </div>
        
        <div class="bg-gray-800 rounded-lg p-4">
            <h3 class="text-white font-bold mb-2"><i class="fas fa-info-circle"></i> Recording Info</h3>
            <p class="text-gray-300 text-sm">Daily.co automatically records your session to the cloud. After ending the call, the recording URL will be available in about 5-10 minutes.</p>
            <button onclick="checkRecording()" class="mt-2 bg-purple-600 hover:bg-purple-700 px-3 py-1 rounded text-sm">
                <i class="fas fa-refresh"></i> Check Recording
            </button>
            <div id="recordingStatus" class="mt-2 text-xs text-gray-400"></div>
        </div>
    </div>
</div>

<script>
const roomId = <?php echo $room_id; ?>;
const shareUrl = "<?php echo $share_url; ?>";

function copyShareLink() {
    const link = document.getElementById('shareLink');
    link.select();
    document.execCommand('copy');
    alert('Link copied! Share with your trainees.');
}

function checkRecording() {
    fetch('get_recording.php?room_id=' + roomId)
        .then(res => res.json())
        .then(data => {
            const statusDiv = document.getElementById('recordingStatus');
            if (data.recording_url) {
                statusDiv.innerHTML = '<i class="fas fa-check-circle text-green-400"></i> Recording ready: <a href="' + data.recording_url + '" target="_blank" class="text-blue-400">View Recording</a>';
            } else if (data.status === 'processing') {
                statusDiv.innerHTML = '<i class="fas fa-spinner fa-pulse"></i> Recording is processing... Check back in a few minutes.';
            } else {
                statusDiv.innerHTML = '<i class="fas fa-clock"></i> No recording yet. Make sure you ended the call properly.';
            }
        });
}
</script>
</body>
</html>
<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainee')) {
    redirect('../login.php');
}

$trainee_id = $_SESSION['user_id'];
$class_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($class_id == 0) {
    redirect('class_calendar.php');
}

// Check if this is from class_sessions or training_videos
$class = null;
$source_table = '';

// First try class_sessions
$class_query = mysqli_query($conn, "
    SELECT 
        cs.session_id as id,
        cs.title,
        cs.session_date as class_date,
        cs.class_type,
        cs.video_url as recording_url,
        cs.meeting_link,
        cs.description,
        cs.course_id,
        'class_sessions' as source,
        NULL as start_time,
        'completed' as status,
        (SELECT full_name FROM users WHERE user_id = cs.trainer_id) as trainer_name,
        (SELECT course_name FROM courses WHERE course_id = cs.course_id) as course_name
    FROM class_sessions cs
    WHERE cs.session_id = $class_id
");

if ($class_query && mysqli_num_rows($class_query) > 0) {
    $class = mysqli_fetch_assoc($class_query);
    $source_table = 'class_sessions';
} else {
    // Try training_videos
    $video_query = mysqli_query($conn, "
        SELECT 
            tv.video_id as id,
            tv.title,
            DATE(tv.uploaded_at) as class_date,
            'recorded' as class_type,
            IF(tv.video_url IS NOT NULL AND tv.video_url != '', tv.video_url, CONCAT('../', tv.video_path)) as recording_url,
            NULL as meeting_link,
            tv.description,
            tv.course_id,
            'training_videos' as source,
            NULL as start_time,
            'completed' as status,
            (SELECT full_name FROM users WHERE user_id = tv.trainer_id) as trainer_name,
            (SELECT course_name FROM courses WHERE course_id = tv.course_id) as course_name
        FROM training_videos tv
        WHERE tv.video_id = $class_id
    ");
    
    if ($video_query && mysqli_num_rows($video_query) > 0) {
        $class = mysqli_fetch_assoc($video_query);
        $source_table = 'training_videos';
    }
}

if (!$class) {
    $_SESSION['error'] = "Class not found.";
    redirect('class_calendar.php');
}

$today = date('Y-m-d');
$is_live = ($class['class_type'] == 'virtual' && $class['class_date'] == $today);
$has_recording = (!empty($class['recording_url']));
$is_available = ($is_live && $class['meeting_link']) || $has_recording;

// Check if trainee has already watched this class
$attended_query = mysqli_query($conn, "
    SELECT * FROM class_watched 
    WHERE class_id = $class_id AND trainee_id = $trainee_id
");

$has_attended = ($attended_query && mysqli_num_rows($attended_query) > 0);

// Mark as attended if not already
if (!$has_attended && isset($_GET['mark_attended'])) {
    mysqli_query($conn, "
        INSERT INTO class_watched (class_id, trainee_id, watched_at) 
        VALUES ($class_id, $trainee_id, NOW())
    ");
    header("Location: class_detail.php?id=$class_id&attended=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo htmlspecialchars($class['title']); ?> - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .video-container {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            border-radius: 12px;
        }
        .video-container iframe,
        .video-container video {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }
    </style>
</head>
<body class="bg-gray-50">

<button class="mobile-menu-btn" onclick="toggleSidebar()"><i class="fas fa-bars text-xl"></i></button>
<div class="sidebar-overlay" onclick="closeSidebar()"></div>

<div class="flex min-h-screen">
    <aside class="sidebar shadow-2xl flex-shrink-0 overflow-y-auto">
        <div class="px-6 py-7 border-b border-blue-900/50">
            <div class="flex items-center space-x-3">
                <div class="logo-metallic w-10 h-10 rounded-xl flex items-center justify-center text-blue-900 font-bold text-xl shadow-md">S</div>
                <div>
                    <span class="text-xl font-bold text-white">Sanwecka <span class="text-cyan-300">TMS</span></span>
                    <p class="text-xs text-blue-300 mt-0.5">Trainee Portal</p>
                </div>
            </div>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-tachometer-alt w-5 h-5"></i><span>Dashboard</span></a>
            <a href="class_calendar.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-calendar-alt w-5 h-5"></i><span>Class Calendar</span></a>
            <a href="my_attendance.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-calendar-check w-5 h-5"></i><span>My Attendance</span></a>
            <a href="payments.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-credit-card w-5 h-5"></i><span>Payments</span></a>
            <a href="messages.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-comments w-5 h-5"></i><span>Messages</span></a>
            <div class="pt-6 mt-6 border-t border-blue-700/50"><a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-red-300 hover:bg-red-800/30"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a></div>
        </nav>
        <div class="p-5 border-t border-blue-700/50 text-xs text-blue-400"><i class="fas fa-shield-alt mr-1"></i> Secure Trainee Portal</div>
    </aside>

    <main class="main-content flex-1 overflow-y-auto bg-gray-50 p-4 md:p-6">
        <div class="mb-4">
            <a href="class_calendar.php" class="inline-flex items-center gap-2 text-blue-600 hover:text-blue-800">
                <i class="fas fa-arrow-left"></i> Back to Calendar
            </a>
        </div>

        <?php if (isset($_GET['attended'])): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-lg mb-4">
                <i class="fas fa-check-circle mr-2"></i> Class marked as attended! You have completed this session.
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="bg-gradient-to-r from-blue-600 to-blue-800 px-6 py-4">
                <div class="flex justify-between items-center flex-wrap gap-2">
                    <h1 class="text-2xl font-bold text-white"><?php echo htmlspecialchars($class['title']); ?></h1>
                    <?php if ($is_live): ?>
                        <span class="bg-red-500 text-white px-3 py-1 rounded-full text-sm animate-pulse"><i class="fas fa-circle text-xs mr-1"></i> LIVE NOW</span>
                    <?php elseif ($has_attended): ?>
                        <span class="bg-green-500 text-white px-3 py-1 rounded-full text-sm"><i class="fas fa-check-circle mr-1"></i> Completed</span>
                    <?php elseif ($has_recording && !$has_attended): ?>
                        <span class="bg-yellow-500 text-white px-3 py-1 rounded-full text-sm"><i class="fas fa-clock mr-1"></i> Ready to Watch</span>
                    <?php endif; ?>
                </div>
                <p class="text-blue-200 text-sm mt-2">
                    <i class="far fa-calendar-alt mr-1"></i> <?php echo date('l, d F Y', strtotime($class['class_date'])); ?>
                    • <i class="fas fa-chalkboard-user mr-1"></i> Trainer: <?php echo htmlspecialchars($class['trainer_name']); ?>
                    • <i class="fas fa-book mr-1"></i> Course: <?php echo htmlspecialchars($class['course_name']); ?>
                </p>
            </div>
        </div>

        <?php if ($has_recording): ?>
            <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
                <div class="bg-blue-50 px-6 py-3 border-b border-blue-200">
                    <h2 class="font-semibold text-blue-700"><i class="fas fa-play-circle mr-2"></i> Recorded Session</h2>
                </div>
                <div class="p-6">
                    <?php
                    $video_url = $class['recording_url'];
                    $youtube_id = '';
                    if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $video_url, $matches)) {
                        $youtube_id = $matches[1];
                    }
                    ?>
                    
                    <?php if ($youtube_id): ?>
                        <div class="video-container">
                            <iframe src="https://www.youtube.com/embed/<?php echo $youtube_id; ?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                        </div>
                    <?php elseif (strpos($video_url, 'uploads/') !== false || strpos($video_url, '../uploads/') !== false): ?>
                        <div class="video-container">
                            <video controls class="w-full h-full">
                                <source src="<?php echo $video_url; ?>" type="video/mp4">
                                Your browser does not support the video tag.
                            </video>
                        </div>
                    elseif (filter_var($video_url, FILTER_VALIDATE_URL)): ?>
                        <div class="video-container">
                            <iframe src="<?php echo $video_url; ?>" frameborder="0" allowfullscreen></iframe>
                        </div>
                    <?php else: ?>
                        <div class="bg-yellow-50 rounded-lg p-4 text-center">
                            <p class="text-yellow-700">Video URL: <?php echo htmlspecialchars($video_url); ?></p>
                            <a href="<?php echo $video_url; ?>" target="_blank" class="inline-block mt-2 text-blue-600 hover:underline">Open video in new tab</a>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!$has_attended): ?>
                        <div class="mt-6 text-center">
                            <button onclick="markAsAttended()" class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg transition">
                                <i class="fas fa-check-circle"></i> Mark as Completed (I watched this video)
                            </button>
                            <p class="text-xs text-gray-500 mt-2">After watching the video, click this button to confirm attendance.</p>
                        </div>
                    <?php else: ?>
                        <div class="mt-6 text-center">
                            <div class="bg-green-50 rounded-lg p-4">
                                <i class="fas fa-check-circle text-green-600 text-2xl mb-2"></i>
                                <p class="text-green-700 font-medium">You have already completed this session!</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif ($is_live && $class['meeting_link']): ?>
            <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
                <div class="bg-red-50 px-6 py-3 border-b border-red-200">
                    <h2 class="font-semibold text-red-700"><i class="fas fa-video mr-2"></i> Live Session</h2>
                </div>
                <div class="p-6">
                    <div class="video-container">
                        <iframe src="<?php echo $class['meeting_link']; ?>" allow="camera; microphone; fullscreen"></iframe>
                    </div>
                    <div class="mt-4 text-center">
                        <a href="<?php echo $class['meeting_link']; ?>" target="_blank" class="inline-flex items-center gap-2 bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-lg transition">
                            <i class="fas fa-external-link-alt"></i> Open in New Window
                        </a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-yellow-50 rounded-xl p-6 text-center">
                <i class="fas fa-clock text-yellow-600 text-3xl mb-3"></i>
                <p class="text-yellow-700">This class content is not yet available. Please check back later.</p>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="bg-gray-50 px-6 py-3 border-b border-gray-200">
                <h2 class="font-semibold text-gray-700"><i class="fas fa-info-circle mr-2"></i> About This Session</h2>
            </div>
            <div class="p-6">
                <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($class['description'] ?? 'No description provided for this session.')); ?></p>
            </div>
        </div>
    </main>
</div>

<script>
function markAsAttended() {
    if (confirm('Have you watched the entire video? Click OK to confirm your attendance.')) {
        window.location.href = 'class_detail.php?id=<?php echo $class_id; ?>&mark_attended=1';
    }
}

function toggleSidebar() { 
    document.querySelector('.sidebar').classList.toggle('open'); 
    document.querySelector('.sidebar-overlay').classList.toggle('active'); 
}
function closeSidebar() { 
    document.querySelector('.sidebar').classList.remove('open'); 
    document.querySelector('.sidebar-overlay').classList.remove('active'); 
}
window.addEventListener('resize', function() { 
    if (window.innerWidth > 768) closeSidebar(); 
});
</script>

<button onclick="history.back()" class="fixed bottom-3 left-3 z-50 bg-blue-700 text-white px-3 py-2 rounded-lg shadow-lg text-sm">
    <i class="fas fa-arrow-left mr-1"></i> Back
</button>
</body>
</html>
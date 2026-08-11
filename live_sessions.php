<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainer')) redirect('../login.php');

$trainer_id = $_SESSION['user_id'];
$trainer_name = $_SESSION['name'];
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$message = '';
$message_type = '';

// Get courses
$my_courses = mysqli_query($conn, "
    SELECT DISTINCT c.* FROM courses c
    LEFT JOIN trainer_courses tc ON c.course_id = tc.course_id
    WHERE c.trainer_id = $trainer_id OR tc.trainer_id = $trainer_id
    ORDER BY c.course_name
");

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action == 'start_session') {
        $course_id = (int)($_POST['course_id'] ?? 0);
        $session_title = mysqli_real_escape_string($conn, trim($_POST['session_title']));
        $description = mysqli_real_escape_string($conn, trim($_POST['description'] ?? ''));
        $meeting_link = trim($_POST['meeting_link'] ?? '');
        
        if ($course_id == 0) {
            $message = "Please select a course.";
            $message_type = 'error';
        } elseif (empty($session_title)) {
            $message = "Please enter a session title.";
            $message_type = 'error';
        } elseif (empty($meeting_link)) {
            $message = "Please enter the meeting link (Google Meet, Zoom, etc.).";
            $message_type = 'error';
        } else {
            $session_date = date('Y-m-d');
            
            $query = "INSERT INTO class_sessions (
                course_id, trainer_id, title, session_date, class_type, meeting_link, description, is_live
            ) VALUES (
                $course_id, $trainer_id, '$session_title', '$session_date', 'live', '$meeting_link', '$description', 1
            )";
            
            if (mysqli_query($conn, $query)) {
                $class_session_id = mysqli_insert_id($conn);
                $_SESSION['current_live_session'] = $class_session_id;
                $_SESSION['current_course_id'] = $course_id;
                $_SESSION['live_meeting_link'] = $meeting_link;
                
                header("Location: live_sessions.php?session_id=$class_session_id");
                exit();
            } else {
                $message = "Error: " . mysqli_error($conn);
                $message_type = 'error';
            }
        }
    }
    
    elseif ($action == 'end_session') {
        $class_session_id = (int)($_POST['class_session_id'] ?? 0);
        mysqli_query($conn, "UPDATE class_sessions SET is_live = 0 WHERE session_id = $class_session_id");
        
        unset($_SESSION['current_live_session']);
        unset($_SESSION['live_meeting_link']);
        
        // Redirect to course page immediately
        $course_id = (int)($_POST['course_id'] ?? 0);
        header("Location: class.php?id=$course_id&msg=session_ended");
        exit();
    }
}

// Get active session
$active_session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : ($_SESSION['current_live_session'] ?? 0);
$current_session = null;
if ($active_session_id > 0) {
    $active_query = mysqli_query($conn, "
        SELECT cs.* 
        FROM class_sessions cs
        WHERE cs.session_id = $active_session_id AND cs.trainer_id = $trainer_id AND cs.is_live = 1
    ");
    $current_session = mysqli_fetch_assoc($active_query);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $current_session ? 'Live Session Active' : 'Start Live Session'; ?> - Sanwecka</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-900">

<div class="container mx-auto px-4 py-6 max-w-3xl">
    <!-- Header -->
    <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-xl p-5 mb-6">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-bold text-white">
                <i class="fas fa-broadcast-tower"></i> 
                <?php echo $current_session ? 'Live Session Active' : 'Start Live Session'; ?>
            </h1>
            <a href="class.php?id=<?php echo $course_id; ?>" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg text-sm">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
        <p class="text-blue-200 text-sm mt-2"><i class="fas fa-user"></i> <?php echo htmlspecialchars($trainer_name); ?></p>
    </div>

    <!-- Messages -->
    <?php if (!empty($message)): ?>
        <div class="mb-4 p-4 rounded-lg <?php echo $message_type === 'success' ? 'bg-green-900/50 border border-green-500 text-green-200' : 'bg-red-900/50 border border-red-500 text-red-200'; ?>">
            <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?> mr-2"></i> 
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Start Session Form -->
    <?php if (!$current_session): ?>
        <div class="bg-gray-800 rounded-xl p-6 border border-gray-700">
            <form method="POST">
                <input type="hidden" name="action" value="start_session">
                
                <div class="mb-4">
                    <label class="block text-gray-300 mb-2">Select Course *</label>
                    <select name="course_id" required class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 text-white">
                        <option value="">-- Choose a Course --</option>
                        <?php while ($course = mysqli_fetch_assoc($my_courses)): ?>
                            <option value="<?php echo $course['course_id']; ?>"><?php echo htmlspecialchars($course['course_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-300 mb-2">Session Title *</label>
                    <input type="text" name="session_title" placeholder="e.g., Week 1: Introduction" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 text-white" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-300 mb-2">Meeting Link *</label>
                    <input type="url" name="meeting_link" placeholder="https://meet.google.com/... or https://zoom.us/..." class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 text-white" required>
                    <p class="text-xs text-gray-500 mt-1">Google Meet, Zoom, or any video conferencing link</p>
                </div>
                
                <div class="mb-5">
                    <label class="block text-gray-300 mb-2">Description (Optional)</label>
                    <textarea name="description" rows="2" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 text-white"></textarea>
                </div>
                
                <button type="submit" class="w-full bg-green-600 hover:bg-green-700 py-3 rounded-lg font-bold transition">
                    <i class="fas fa-play-circle"></i> Start Live Session
                </button>
            </form>
        </div>
    <?php endif; ?>

    <!-- Active Session -->
    <?php if ($current_session): ?>
        <div class="bg-gradient-to-r from-green-900/30 to-blue-900/30 border-2 border-green-500 rounded-xl p-6">
            <div class="text-center mb-5">
                <div class="inline-flex items-center gap-2 bg-red-600 text-white px-4 py-1 rounded-full text-sm mb-3">
                    <i class="fas fa-circle text-[8px] animate-pulse"></i> LIVE NOW
                </div>
                <h2 class="text-xl font-bold text-white"><?php echo htmlspecialchars($current_session['title']); ?></h2>
            </div>
            
            <!-- Meeting Link -->
            <div class="bg-gray-800 rounded-lg p-4 mb-5">
                <p class="text-gray-400 text-sm mb-2">Your Meeting Link:</p>
                <div class="bg-gray-900 rounded p-2 mb-3">
                    <code class="text-blue-400 text-sm break-all"><?php echo htmlspecialchars($current_session['meeting_link']); ?></code>
                </div>
                <a href="<?php echo htmlspecialchars($current_session['meeting_link']); ?>" target="_blank" class="block w-full bg-blue-600 hover:bg-blue-700 text-white text-center py-3 rounded-lg font-semibold transition">
                    <i class="fas fa-external-link-alt"></i> Open Meeting (Start Broadcasting)
                </a>
            </div>
            
            <!-- Share Link -->
            <div class="bg-gray-800 rounded-lg p-4 mb-5">
                <p class="text-gray-400 text-sm mb-2">Share this link with trainees:</p>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="text" readonly value="<?php echo getAppBaseUrl(); ?>/trainee/join_live.php?session=<?php echo $current_session['session_id']; ?>" class="text-sm bg-gray-900 text-green-400 p-2 rounded flex-1">
                    <button onclick="copyToClipboard('<?php echo getAppBaseUrl(); ?>/trainee/join_live.php?session=<?php echo $current_session['session_id']; ?>')" class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-lg transition">
                        <i class="fas fa-copy"></i> Copy Link
                    </button>
                </div>
                <p class="text-xs text-gray-500 text-center mt-2">Share this link so trainees can join the session</p>
            </div>
            
            <!-- End Session -->
            <form method="POST" onsubmit="return confirm('End this live session?');">
                <input type="hidden" name="action" value="end_session">
                <input type="hidden" name="class_session_id" value="<?php echo $current_session['session_id']; ?>">
                <input type="hidden" name="course_id" value="<?php echo $current_session['course_id']; ?>">
                <button type="submit" class="w-full bg-red-600 hover:bg-red-700 py-3 rounded-lg font-semibold transition">
                    <i class="fas fa-stop-circle"></i> End Session
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        alert('Link copied! Share with your trainees.');
    });
}
</script>
</body>
</html>
<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('manager')) {
    redirect('../login.php');
}

$manager_id = $_SESSION['user_id'];
$manager_name = $_SESSION['name'];

// Handle sending announcement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    $target_type = $_POST['target_type'];
    $target_id = isset($_POST['target_id']) ? (int)$_POST['target_id'] : null;
    
    if ($target_type == 'course' && $target_id <= 0) {
        $error = "Please select a course";
    } elseif (empty($title) || empty($message)) {
        $error = "Please fill in all fields";
    } else {
        $query = "INSERT INTO announcements (title, message, target_type, target_id, created_by) 
                  VALUES ('$title', '$message', '$target_type', " . ($target_id ?? 'NULL') . ", $manager_id)";
        
        if (mysqli_query($conn, $query)) {
            $announcement_id = mysqli_insert_id($conn);
            
            // Post to message groups if target is course or all
            if ($target_type == 'course' && $target_id > 0) {
                // Get the group for this course
                $group_query = mysqli_query($conn, "SELECT group_id FROM message_groups WHERE course_id = $target_id");
                if ($group_query && mysqli_num_rows($group_query) > 0) {
                    $group = mysqli_fetch_assoc($group_query);
                    $group_id = $group['group_id'];
                    
                    // Insert as a message in the group
                    $announcement_text = "📢 ANNOUNCEMENT: " . $title . "\n\n" . $message;
                    mysqli_query($conn, "INSERT INTO messages (group_id, sender_id, message, created_at) 
                                        VALUES ($group_id, $manager_id, '" . mysqli_real_escape_string($conn, $announcement_text) . "', NOW())");
                }
            } elseif ($target_type == 'all') {
                // Post to all course groups
                $all_groups = mysqli_query($conn, "SELECT group_id FROM message_groups");
                while ($group = mysqli_fetch_assoc($all_groups)) {
                    $announcement_text = "📢 ANNOUNCEMENT: " . $title . "\n\n" . $message;
                    mysqli_query($conn, "INSERT INTO messages (group_id, sender_id, message, created_at) 
                                        VALUES ({$group['group_id']}, $manager_id, '" . mysqli_real_escape_string($conn, $announcement_text) . "', NOW())");
                }
            }
            
            $success = "Announcement sent successfully!";
        } else {
            $error = "Error sending announcement: " . mysqli_error($conn);
        }
    }
}

// Get all courses for dropdown
$courses = mysqli_query($conn, "SELECT course_id, course_name FROM courses ORDER BY course_name");

// Get recent announcements
$recent_announcements = mysqli_query($conn, "
    SELECT a.*, u.full_name as sender_name,
           (SELECT COUNT(*) FROM announcement_reads WHERE announcement_id = a.announcement_id) as read_count,
           (SELECT COUNT(*) FROM users WHERE role = 'trainee') as total_trainees
    FROM announcements a
    JOIN users u ON a.created_by = u.user_id
    ORDER BY a.created_at DESC
    LIMIT 20
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Announcements - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .sidebar { background: linear-gradient(135deg, #0a2b4e 0%, #1a3a6e 50%, #0a2b4e 100%); width: 280px; transition: transform 0.3s ease; }
        .sidebar a.active { background: linear-gradient(90deg, #2c5aa0 0%, #1e4a8a 100%); color: white; border-left: 3px solid #60a5fa; }
        .sidebar a:not(.active):hover { background: linear-gradient(90deg, #1e3a5f 0%, #153054 100%); color: white; border-left: 3px solid #93c5fd; }
        .logo-metallic { background: linear-gradient(135deg, #e8e8e8 0%, #c0c0c0 25%, #f0f0f0 50%, #a0a0a0 75%, #d0d0d0 100%); }
        .mobile-menu-btn { display: none; }
        @media (max-width: 768px) { .mobile-menu-btn { display: block; position: fixed; top: 15px; left: 15px; z-index: 1001; background: #1e40af; color: white; border: none; border-radius: 10px; padding: 12px; cursor: pointer; } .sidebar { position: fixed; left: -280px; top: 0; height: 100%; z-index: 1000; transition: transform 0.3s ease; } .sidebar.open { left: 0; } .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; } .sidebar-overlay.active { display: block; } .main-content { width: 100%; padding: 70px 12px 12px 12px; } }
        @media (min-width: 769px) { .sidebar { position: relative !important; left: 0 !important; width: 280px !important; } .main-content { width: calc(100% - 280px) !important; padding: 20px !important; } }
        .toast-message { position: fixed; bottom: 20px; right: 20px; background: #1f2937; color: white; padding: 12px 20px; border-radius: 8px; z-index: 2000; animation: slideIn 0.3s ease; }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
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
                <div><span class="text-xl font-bold text-white">Sanwecka <span class="text-cyan-300">TMS</span></span><p class="text-xs text-blue-300 mt-0.5">Manager Portal</p></div>
            </div>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-tachometer-alt w-5 h-5"></i><span>Dashboard</span></a>
            <a href="courses.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-book-open w-5 h-5"></i><span>Courses</span></a>
            <a href="users.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-users w-5 h-5"></i><span>Users</span></a>
            <a href="announcements.php" class="active flex items-center space-x-3 px-4 py-3 rounded-lg text-white font-medium"><i class="fas fa-bullhorn w-5 h-5"></i><span>Announcements</span></a>
            <a href="reports.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-chart-bar w-5 h-5"></i><span>Reports</span></a>
            <div class="pt-6 mt-6 border-t border-blue-700/50"><a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-red-300 hover:bg-red-800/30"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a></div>
        </nav>
    </aside>

    <main class="main-content flex-1 overflow-y-auto">
        <div class="bg-white border-b sticky top-0 z-10 shadow-sm">
            <div class="px-4 md:px-8 py-4">
                <h1 class="text-xl md:text-2xl font-bold"><i class="fas fa-bullhorn text-blue-600 mr-2"></i> Send Announcements</h1>
                <p class="text-gray-500 text-sm">Create announcements that will appear in course group chats</p>
            </div>
        </div>
        
        <div class="p-4 md:p-8">
            <?php if (isset($success)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4 flex justify-between items-center">
                    <span><i class="fas fa-check-circle mr-2"></i> <?php echo $success; ?></span>
                    <button onclick="this.parentElement.remove()" class="text-green-700">&times;</button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 flex justify-between items-center">
                    <span><i class="fas fa-exclamation-triangle mr-2"></i> <?php echo $error; ?></span>
                    <button onclick="this.parentElement.remove()" class="text-red-700">&times;</button>
                </div>
            <?php endif; ?>
            
            <!-- Send Announcement Form -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-8">
                <div class="bg-gradient-to-r from-purple-600 to-pink-600 px-6 py-4">
                    <h2 class="text-white font-semibold text-lg"><i class="fas fa-plus-circle mr-2"></i> Create New Announcement</h2>
                </div>
                <form method="POST" class="p-6">
                    <div class="mb-4">
                        <label class="block text-gray-700 font-medium mb-2">Announcement Title</label>
                        <input type="text" name="title" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent" placeholder="e.g., Important Update, Holiday Notice, etc.">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 font-medium mb-2">Target Audience</label>
                        <select name="target_type" id="targetType" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500" onchange="toggleTargetOptions()">
                            <option value="all">All Trainees (All Course Groups)</option>
                            <option value="course">Specific Course Group</option>
                        </select>
                    </div>
                    
                    <div class="mb-4" id="courseSelectDiv" style="display: none;">
                        <label class="block text-gray-700 font-medium mb-2">Select Course</label>
                        <select name="target_id" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500">
                            <option value="">-- Select Course --</option>
                            <?php while($course = mysqli_fetch_assoc($courses)): ?>
                                <option value="<?php echo $course['course_id']; ?>"><?php echo htmlspecialchars($course['course_name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 font-medium mb-2">Announcement Message</label>
                        <textarea name="message" rows="5" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500" placeholder="Type your announcement here..."></textarea>
                    </div>
                    
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-info-circle text-yellow-600 mt-1"></i>
                            <div class="text-sm text-yellow-800">
                                <p class="font-medium">What will happen?</p>
                                <ul class="list-disc list-inside mt-1 space-y-1">
                                    <li>Your announcement will be sent as a message to the selected course group(s)</li>
                                    <li>Trainees and trainers in those groups will see it in their messages</li>
                                    <li>It will appear with a 📢 announcement icon</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" name="action" value="send" class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-3 rounded-lg transition flex items-center gap-2">
                        <i class="fas fa-paper-plane"></i> Send Announcement
                    </button>
                </form>
            </div>
            
            <!-- Recent Announcements -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-4">
                    <h2 class="text-white font-semibold text-lg"><i class="fas fa-history mr-2"></i> Recent Announcements</h2>
                </div>
                <div class="divide-y">
                    <?php if (mysqli_num_rows($recent_announcements) > 0): ?>
                        <?php while($ann = mysqli_fetch_assoc($recent_announcements)): ?>
                            <div class="p-5 hover:bg-gray-50 transition">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <h3 class="font-bold text-gray-800 text-lg"><?php echo htmlspecialchars($ann['title']); ?></h3>
                                        <div class="flex items-center gap-3 mt-1">
                                            <span class="text-xs text-gray-500"><i class="fas fa-user mr-1"></i> <?php echo htmlspecialchars($ann['sender_name']); ?></span>
                                            <span class="text-xs text-gray-500"><i class="fas fa-clock mr-1"></i> <?php echo date('d M Y, h:i A', strtotime($ann['created_at'])); ?></span>
                                            <span class="text-xs px-2 py-1 rounded-full <?php echo $ann['target_type'] == 'all' ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700'; ?>">
                                                <i class="fas fa-<?php echo $ann['target_type'] == 'all' ? 'globe' : 'book'; ?> mr-1"></i>
                                                <?php echo $ann['target_type'] == 'all' ? 'All Courses' : 'Specific Course'; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-sm text-gray-600"><i class="fas fa-eye mr-1"></i> <?php echo $ann['read_count']; ?>/<?php echo $ann['total_trainees']; ?> read</span>
                                    </div>
                                </div>
                                <p class="text-gray-600 mt-2 whitespace-pre-wrap"><?php echo nl2br(htmlspecialchars($ann['message'])); ?></p>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="p-8 text-center text-gray-500">
                            <i class="fas fa-bullhorn text-4xl mb-3 opacity-50"></i>
                            <p>No announcements sent yet</p>
                            <p class="text-sm">Create your first announcement above</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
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

function toggleTargetOptions() {
    const targetType = document.getElementById('targetType').value;
    const courseDiv = document.getElementById('courseSelectDiv');
    if (targetType === 'course') {
        courseDiv.style.display = 'block';
    } else {
        courseDiv.style.display = 'none';
    }
}
</script>
</body>
</html>
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainer')) redirect('../login.php');

$trainer_id = $_SESSION['user_id'];
$trainer_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Trainer';

// Initialize variables
$course_count = 0;
$trainee_count = 0;
$class_count = 0;
$courses_array = [];

// Get courses assigned to this trainer
$my_courses = mysqli_query($conn, "
    SELECT c.course_id, c.course_name, c.duration, c.fees,
           (SELECT COUNT(*) FROM registrations r WHERE r.course_id = c.course_id AND r.status = 'approved') as enrolled_count
    FROM courses c
    WHERE c.trainer_id = $trainer_id
    ORDER BY c.course_name
");

if ($my_courses && mysqli_num_rows($my_courses) > 0) {
    $courses_array = mysqli_fetch_all($my_courses, MYSQLI_ASSOC);
    $course_count = count($courses_array);
}

if ($course_count == 0) {
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'trainer_courses'");
    if ($table_check && mysqli_num_rows($table_check) > 0) {
        $my_courses = mysqli_query($conn, "
            SELECT c.course_id, c.course_name, c.duration, c.fees,
                   (SELECT COUNT(*) FROM registrations r WHERE r.course_id = c.course_id AND r.status = 'approved') as enrolled_count
            FROM courses c
            INNER JOIN trainer_courses tc ON c.course_id = tc.course_id
            WHERE tc.trainer_id = $trainer_id
            ORDER BY c.course_name
        ");
        if ($my_courses && mysqli_num_rows($my_courses) > 0) {
            $courses_array = mysqli_fetch_all($my_courses, MYSQLI_ASSOC);
            $course_count = count($courses_array);
        }
    }
}

$trainee_result = mysqli_query($conn, "
    SELECT COUNT(DISTINCT r.trainee_id) as total
    FROM registrations r
    INNER JOIN courses c ON r.course_id = c.course_id
    WHERE r.status = 'approved' AND c.trainer_id = $trainer_id
");

if ($trainee_result && mysqli_num_rows($trainee_result) > 0) {
    $row = mysqli_fetch_assoc($trainee_result);
    $trainee_count = (int)($row['total'] ?? 0);
}

if ($trainee_count == 0) {
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'trainer_courses'");
    if ($table_check && mysqli_num_rows($table_check) > 0) {
        $trainee_result = mysqli_query($conn, "
            SELECT COUNT(DISTINCT r.trainee_id) as total
            FROM registrations r
            INNER JOIN courses c ON r.course_id = c.course_id
            INNER JOIN trainer_courses tc ON c.course_id = tc.course_id
            WHERE r.status = 'approved' AND tc.trainer_id = $trainer_id
        ");
        if ($trainee_result && mysqli_num_rows($trainee_result) > 0) {
            $row = mysqli_fetch_assoc($trainee_result);
            $trainee_count = (int)($row['total'] ?? 0);
        }
    }
}

$class_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM class_sessions WHERE trainer_id = $trainer_id");
if ($class_result && mysqli_num_rows($class_result) > 0) {
    $row = mysqli_fetch_assoc($class_result);
    $class_count = (int)($row['total'] ?? 0);
}

$assigned_courses = mysqli_query($conn, "
    SELECT c.course_id, c.course_name
    FROM courses c
    WHERE c.trainer_id = $trainer_id
");
if ($assigned_courses && mysqli_num_rows($assigned_courses) == 0) {
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'trainer_courses'");
    if ($table_check && mysqli_num_rows($table_check) > 0) {
        $assigned_courses = mysqli_query($conn, "
            SELECT c.course_id, c.course_name
            FROM courses c
            INNER JOIN trainer_courses tc ON c.course_id = tc.course_id
            WHERE tc.trainer_id = $trainer_id
        ");
    }
}
$assigned_count = ($assigned_courses) ? mysqli_num_rows($assigned_courses) : 0;

$enrolled_trainees = mysqli_query($conn, "
    SELECT COUNT(DISTINCT r.trainee_id) as total
    FROM registrations r
    INNER JOIN courses c ON r.course_id = c.course_id
    WHERE r.status = 'approved' AND c.trainer_id = $trainer_id
");
$enrolled_count = ($enrolled_trainees && mysqli_num_rows($enrolled_trainees) > 0) ? (int)mysqli_fetch_assoc($enrolled_trainees)['total'] : 0;

// Get unread message count
$unread_query = mysqli_query($conn, "
    SELECT COUNT(*) as unread FROM messages 
    WHERE ((recipient_id = $trainer_id AND group_id IS NULL) 
           OR (group_id IN (SELECT group_id FROM message_group_members WHERE user_id = $trainer_id)))
    AND is_read = 0 AND sender_id != $trainer_id
");
$unread_count = ($unread_query && mysqli_num_rows($unread_query) > 0) ? (int)mysqli_fetch_assoc($unread_query)['unread'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Trainer Dashboard - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .sidebar { background: linear-gradient(135deg, #0a2b4e 0%, #1a3a6e 50%, #0a2b4e 100%); width: 280px; transition: transform 0.3s ease; }
        .sidebar a.active { background: linear-gradient(90deg, #2c5aa0 0%, #1e4a8a 100%); color: white; border-left: 3px solid #60a5fa; }
        .sidebar a:not(.active):hover { background: linear-gradient(90deg, #1e3a5f 0%, #153054 100%); color: white; border-left: 3px solid #93c5fd; }
        .logo-metallic { background: linear-gradient(135deg, #e8e8e8 0%, #c0c0c0 25%, #f0f0f0 50%, #a0a0a0 75%, #d0d0d0 100%); }
        .mobile-menu-btn { display: none; position: fixed; top: 15px; left: 15px; z-index: 1001; background: #1e40af; color: white; border: none; border-radius: 10px; padding: 12px; cursor: pointer; }
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; }
        @media (max-width: 768px) { .mobile-menu-btn { display: block; } .sidebar { position: fixed; left: -280px; top: 0; height: 100%; z-index: 1000; } .sidebar.open { left: 0; } .sidebar-overlay.active { display: block; } .main-content { width: 100%; padding: 70px 12px 12px 12px; } }
        @media (min-width: 769px) { .sidebar { position: relative !important; left: 0 !important; width: 280px !important; } .main-content { width: calc(100% - 280px) !important; padding: 20px !important; } }
        .stat-card:hover, .course-card:hover { transform: translateY(-3px); transition: all 0.2s; }
        .stat-card, .course-card { transition: all 0.2s; }
        .toast-message { position: fixed; bottom: 20px; right: 20px; background: #1f2937; color: white; padding: 12px 20px; border-radius: 8px; z-index: 2000; animation: slideIn 0.3s ease; box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .message-badge { position: absolute; top: -5px; right: -5px; background-color: #ef4444; color: white; font-size: 10px; border-radius: 50%; min-width: 18px; height: 18px; display: flex; align-items: center; justify-content: center; }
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
                <div><span class="text-xl font-bold text-white">Sanwecka <span class="text-cyan-300">TMS</span></span><p class="text-xs text-blue-300 mt-0.5">Trainer Portal</p></div>
            </div>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="dashboard.php" class="active flex items-center space-x-3 px-4 py-3 rounded-lg text-white font-medium"><i class="fas fa-tachometer-alt w-5 h-5"></i><span>Dashboard</span></a>
            <a href="my_trainees.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-users w-5 h-5"></i><span>My Trainees</span></a>
            <a href="class.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-calendar-alt w-5 h-5"></i><span>Class Calendar</span></a>
            <a href="scan_qr.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-qrcode w-5 h-5"></i><span>QR Scanner</span></a>
            <a href="messages.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white relative">
                <i class="fas fa-comments w-5 h-5"></i><span>Messages</span>
                <span id="messageBadge" class="message-badge <?php echo $unread_count > 0 ? '' : 'hidden'; ?>"><?php echo $unread_count > 9 ? '9+' : $unread_count; ?></span>
            </a>
            <a href="reports.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-chart-line w-5 h-5"></i><span>Reports</span></a>
            <div class="pt-6 mt-6 border-t border-blue-700/50"><a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-red-300 hover:bg-red-800/30"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a></div>
        </nav>
        <div class="p-5 border-t border-blue-700/50 text-xs text-blue-400"><i class="fas fa-shield-alt mr-1"></i> Secure Trainer Portal</div>
    </aside>

    <main class="main-content flex-1 overflow-y-auto bg-gray-50">
        <div class="bg-white border-b sticky top-0 z-10 shadow-sm">
            <div class="px-4 md:px-8 py-4">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-xl md:text-2xl font-bold"><i class="fas fa-chalkboard-user text-blue-600 mr-2"></i> Trainer Dashboard</h1>
                        <p class="text-gray-500 text-sm">Welcome back, <strong><?php echo htmlspecialchars($trainer_name); ?></strong></p>
                    </div>
                    <div>
                        <i class="fas fa-bell text-xl text-gray-400"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="p-4 md:p-8">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                <div class="stat-card bg-white rounded-2xl shadow-sm p-4 border-l-4 border-blue-600"><p class="text-gray-500 text-xs uppercase">My Courses</p><p class="text-3xl font-bold text-blue-600"><?php echo $assigned_count; ?></p><p class="text-xs text-gray-400 mt-1">Assigned to you</p></div>
                <div class="stat-card bg-white rounded-2xl shadow-sm p-4 border-l-4 border-green-600"><p class="text-gray-500 text-xs uppercase">Total Classes</p><p class="text-3xl font-bold text-green-600"><?php echo $class_count; ?></p><p class="text-xs text-gray-400 mt-1">Sessions created</p></div>
                <div class="stat-card bg-white rounded-2xl shadow-sm p-4 border-l-4 border-purple-600"><p class="text-gray-500 text-xs uppercase">My Trainees</p><p class="text-3xl font-bold text-purple-600"><?php echo $enrolled_count; ?></p><p class="text-xs text-gray-400 mt-1">Active students</p></div>
            </div>
            
            <div class="flex justify-between items-center mb-4"><h2 class="text-lg font-semibold">My Assigned Courses</h2><span class="text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded-full"><?php echo $assigned_count; ?> courses</span></div>
            
            <?php if ($assigned_count > 0 && count($courses_array) > 0): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach($courses_array as $c): ?>
                        <div class="course-card bg-white rounded-xl shadow-md overflow-hidden hover:shadow-xl transition-all">
                            <div class="bg-gradient-to-r from-blue-500 to-blue-700 px-4 py-3"><div class="flex justify-between items-center"><i class="fas fa-graduation-cap text-white text-2xl"></i><span class="bg-white/20 text-white text-xs px-2 py-1 rounded-full"><?php echo htmlspecialchars($c['duration'] ?? 'N/A'); ?></span></div></div>
                            <div class="p-4"><h3 class="font-bold text-gray-800 text-lg mb-1"><?php echo htmlspecialchars($c['course_name']); ?></h3><p class="text-sm text-gray-500 mb-2"><i class="fas fa-users mr-1"></i> <?php echo $c['enrolled_count'] ?? 0; ?> enrolled</p>
                            <div class="flex gap-2 mt-3"><a href="my_trainees.php?course_id=<?php echo $c['course_id']; ?>" class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-lg text-sm text-center transition"><i class="fas fa-users"></i> Trainees</a><a href="class.php?id=<?php echo $c['course_id']; ?>" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 rounded-lg text-sm text-center transition"><i class="fas fa-calendar-alt"></i> Classes</a></div></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-xl shadow-sm p-8 text-center"><i class="fas fa-book-open text-5xl text-gray-300 mb-3"></i><p class="text-gray-500">No courses assigned to you yet.</p><p class="text-gray-400 text-sm mt-1">Contact the administrator to assign courses.</p></div>
            <?php endif; ?>
            
            <div class="mt-8"><h2 class="text-lg font-semibold mb-4">Quick Actions</h2>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <a href="my_trainees.php" class="bg-gradient-to-r from-emerald-500 to-emerald-700 hover:from-emerald-600 hover:to-emerald-800 text-white rounded-xl p-4 text-center transition"><i class="fas fa-users text-2xl mb-2"></i><p class="font-medium">View Trainees</p><p class="text-xs text-emerald-200">Manage your students</p></a>
                    <a href="class.php?id=<?php echo $courses_array[0]['course_id'] ?? 0; ?>" class="bg-gradient-to-r from-blue-500 to-blue-700 hover:from-blue-600 hover:to-blue-800 text-white rounded-xl p-4 text-center transition"><i class="fas fa-calendar-alt text-2xl mb-2"></i><p class="font-medium">Class Calendar</p><p class="text-xs text-blue-200">Manage sessions</p></a>
                    <a href="scan_qr.php" class="bg-gradient-to-r from-purple-500 to-purple-700 hover:from-purple-600 hover:to-purple-800 text-white rounded-xl p-4 text-center transition"><i class="fas fa-qrcode text-2xl mb-2"></i><p class="font-medium">QR Scanner</p><p class="text-xs text-purple-200">Mark attendance</p></a>
                    <a href="reports.php" class="bg-gradient-to-r from-amber-500 to-amber-700 hover:from-amber-600 hover:to-amber-800 text-white rounded-xl p-4 text-center transition"><i class="fas fa-chart-line text-2xl mb-2"></i><p class="font-medium">Reports</p><p class="text-xs text-amber-200">View analytics</p></a>
                </div>
            </div>
        </div>
    </main>
</div>

<button onclick="history.back()" class="fixed bottom-3 left-3 z-50 bg-blue-700 text-white px-3 py-2 rounded-lg shadow-lg text-sm"><i class="fas fa-arrow-left mr-1"></i> Back</button>

<script>
function toggleSidebar() { document.querySelector('.sidebar').classList.toggle('open'); document.querySelector('.sidebar-overlay').classList.toggle('active'); }
function closeSidebar() { document.querySelector('.sidebar').classList.remove('open'); document.querySelector('.sidebar-overlay').classList.remove('active'); }
window.addEventListener('resize', function() { if (window.innerWidth > 768) closeSidebar(); });
document.querySelectorAll('.sidebar a').forEach(link => { link.addEventListener('click', function() { if (window.innerWidth < 768) closeSidebar(); }); });

function showToast(message, type = 'info') {
    let toast = document.getElementById('customToast');
    if (toast) toast.remove();
    toast = document.createElement('div');
    toast.id = 'customToast';
    toast.className = 'toast-message';
    const icon = type === 'message' ? '💬 ' : '🔔 ';
    toast.innerHTML = icon + message;
    document.body.appendChild(toast);
    setTimeout(() => { if (toast) toast.remove(); }, 4000);
}

let messageInterval;
let lastCheckTimestamp = Date.now();

function checkNewMessages() {
    fetch('../api/check_new_messages.php?last_check=' + lastCheckTimestamp + '&t=' + Date.now())
        .then(res => res.json())
        .then(data => {
            const messageBadge = document.getElementById('messageBadge');
            if (data.unread_count > 0) {
                messageBadge.classList.remove('hidden');
                messageBadge.innerText = data.unread_count > 9 ? '9+' : data.unread_count;
            } else {
                messageBadge.classList.add('hidden');
            }
            
            if (data.new_messages && data.new_messages.length > 0) {
                lastCheckTimestamp = Date.now();
                const showMessages = data.new_messages.slice(0, 3);
                showMessages.forEach(msg => {
                    let preview = msg.message.substring(0, 50);
                    if (msg.message.length > 50) preview += '...';
                    showToast(`New message from ${msg.sender_name}: ${preview}`, 'message');
                });
                if (data.new_messages.length > 3) {
                    showToast(`And ${data.new_messages.length - 3} more new messages`, 'message');
                }
            }
        })
        .catch(err => console.error('Error checking messages:', err));
}

function startMessageCheck() {
    if (messageInterval) clearInterval(messageInterval);
    messageInterval = setInterval(checkNewMessages, 10000);
}

startMessageCheck();
</script>
</body>
</html>
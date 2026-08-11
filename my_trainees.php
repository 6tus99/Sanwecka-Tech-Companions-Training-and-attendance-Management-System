<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainer')) {
    redirect('../login.php');
}

$trainer_id = $_SESSION['user_id'];
$trainer_name = $_SESSION['name'] ?? 'Trainer';

// Get assigned courses
$assigned_courses = mysqli_query($conn, "
    SELECT DISTINCT c.*, 
           (SELECT COUNT(*) FROM registrations r WHERE r.course_id = c.course_id AND r.status = 'approved') as enrolled_count
    FROM courses c
    LEFT JOIN trainer_courses tc ON c.course_id = tc.course_id
    WHERE c.trainer_id = $trainer_id OR tc.trainer_id = $trainer_id
    ORDER BY c.course_name
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>My Courses - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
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
                    <p class="text-xs text-blue-300 mt-0.5">Trainer Portal</p>
                </div>
            </div>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-tachometer-alt w-5 h-5"></i><span>Dashboard</span></a>
            <a href="my_trainees.php" class="active flex items-center space-x-3 px-4 py-3 rounded-lg text-white font-medium"><i class="fas fa-users w-5 h-5"></i><span>My Courses</span></a>
            <a href="qr_scanner.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-qrcode w-5 h-5"></i><span>Scan Attendance</span></a>
            <a href="upload_video.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-cloud-upload-alt w-5 h-5"></i><span>Upload Video</span></a>
            <div class="pt-6 mt-6 border-t border-blue-700/50"><a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-red-300 hover:bg-red-800/30"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a></div>
        </nav>
        <div class="p-5 border-t border-blue-700/50 text-xs text-blue-400"><i class="fas fa-shield-alt mr-1"></i> Secure Trainer Portal</div>
    </aside>

    <main class="main-content flex-1 overflow-y-auto bg-gray-50 p-6">
        <div class="bg-white rounded-xl shadow-sm p-5 mb-6">
            <h1 class="text-2xl font-bold text-gray-800"><i class="fas fa-chalkboard-user text-blue-600 mr-2"></i> My Assigned Courses</h1>
            <p class="text-gray-500">Select a course to manage trainees, classes, and attendance</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php while($course = mysqli_fetch_assoc($assigned_courses)): ?>
                <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-xl transition-all cursor-pointer border border-gray-100">
                    <div class="bg-gradient-to-r from-blue-500 to-blue-700 px-4 py-3">
                        <div class="flex justify-between items-center">
                            <i class="fas fa-graduation-cap text-white text-2xl"></i>
                            <span class="bg-white/20 text-white text-xs px-2 py-1 rounded-full"><?php echo $course['duration']; ?></span>
                        </div>
                    </div>
                    <div class="p-4">
                        <h3 class="font-bold text-gray-800 text-lg mb-1"><?php echo htmlspecialchars($course['course_name']); ?></h3>
                        <p class="text-sm text-gray-500 mb-3">
                            <i class="fas fa-users mr-1"></i> <?php echo $course['enrolled_count']; ?> enrolled
                        </p>
                        <a href="class.php?id=<?php echo $course['course_id']; ?>" class="block text-center bg-blue-600 hover:bg-blue-700 text-white py-2 rounded-lg transition">
                            <i class="fas fa-calendar-alt mr-1"></i> Manage Course
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </main>
</div>

<script>
function toggleSidebar() { document.querySelector('.sidebar').classList.toggle('open'); document.querySelector('.sidebar-overlay').classList.toggle('active'); }
function closeSidebar() { document.querySelector('.sidebar').classList.remove('open'); document.querySelector('.sidebar-overlay').classList.remove('active'); }
window.addEventListener('resize', function() { if (window.innerWidth > 768) closeSidebar(); });
</script>
<button onclick="history.back()" class="fixed bottom-3 left-3 z-50 bg-blue-700 text-white px-2 py-1 rounded-lg shadow-lg text-xs"><i class="fas fa-arrow-left mr-1"></i> Back</button>
</body>
</html>
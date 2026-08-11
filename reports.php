<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainer')) {
    redirect('../login.php');
}

$trainer_id = $_SESSION['user_id'];

// Get trainer's courses
$courses = mysqli_query($conn, "
    SELECT c.course_id, c.course_name, c.duration,
           COUNT(DISTINCT r.trainee_id) as enrolled_count,
           COUNT(DISTINCT a.assignment_id) as assignments_count,
           (SELECT AVG(sub.grade) FROM assignment_submissions sub 
            WHERE sub.assignment_id IN (SELECT assignment_id FROM assignments WHERE course_id = c.course_id)) as avg_grade
    FROM courses c
    LEFT JOIN registrations r ON c.course_id = r.course_id AND r.status = 'approved'
    LEFT JOIN assignments a ON c.course_id = a.course_id
    WHERE c.trainer_id = $trainer_id
    GROUP BY c.course_id
");

$course_count = mysqli_num_rows($courses);

// Get all trainees under this trainer
$trainees = mysqli_query($conn, "
    SELECT DISTINCT u.user_id, u.full_name, u.email, u.gender,
           (SELECT COUNT(*) FROM attendance WHERE trainee_id = u.user_id AND status = 'present') as total_present,
           (SELECT COUNT(*) FROM attendance WHERE trainee_id = u.user_id) as total_attendance,
           (SELECT ROUND(AVG(grade), 1) FROM assignment_submissions WHERE trainee_id = u.user_id) as avg_grade,
           (SELECT COUNT(*) FROM assignment_submissions WHERE trainee_id = u.user_id) as assignments_done
    FROM users u
    JOIN registrations r ON u.user_id = r.trainee_id
    JOIN courses c ON r.course_id = c.course_id
    WHERE c.trainer_id = $trainer_id AND r.status = 'approved'
");

// Overall attendance stats
$attendance_stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT 
        COUNT(DISTINCT a.trainee_id) as trainees_attended,
        COUNT(CASE WHEN a.status = 'present' THEN 1 END) as total_present,
        COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as total_absent,
        ROUND((COUNT(CASE WHEN a.status = 'present' THEN 1 END) / COUNT(*)) * 100, 1) as overall_percentage
    FROM attendance a
    JOIN registrations r ON a.trainee_id = r.trainee_id
    JOIN courses c ON r.course_id = c.course_id
    WHERE c.trainer_id = $trainer_id
"));

// Assignment submission stats
$assignment_stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT 
        COUNT(DISTINCT a.assignment_id) as total_assignments,
        COUNT(DISTINCT sub.submission_id) as total_submissions,
        ROUND(AVG(sub.grade), 1) as avg_grade
    FROM assignments a
    LEFT JOIN assignment_submissions sub ON a.assignment_id = sub.assignment_id
    WHERE a.trainer_id = $trainer_id
"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainer Reports - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .sidebar { background: linear-gradient(135deg, #0a2b4e 0%, #1a3a6e 50%, #0a2b4e 100%); width: 280px; transition: transform 0.3s ease; }
        .sidebar a.active { background: linear-gradient(90deg, #2c5aa0 0%, #1e4a8a 100%); color: white; border-left: 3px solid #60a5fa; }
        .sidebar a:not(.active):hover { background: linear-gradient(90deg, #1e3a5f 0%, #153054 100%); color: white; border-left: 3px solid #93c5fd; }
        .logo-metallic { background: linear-gradient(135deg, #e8e8e8 0%, #c0c0c0 25%, #f0f0f0 50%, #a0a0a0 75%, #d0d0d0 100%); }
        .mobile-menu-btn { display: none; position: fixed; top: 15px; left: 15px; z-index: 1001; background: #1e40af; color: white; border: none; border-radius: 10px; padding: 12px; cursor: pointer; }
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; }
        @media (max-width: 768px) { .mobile-menu-btn { display: block; } .sidebar { position: fixed; left: -280px; top: 0; height: 100%; z-index: 1000; } .sidebar.open { left: 0; } .sidebar-overlay.active { display: block; } .main-content { width: 100%; padding: 70px 12px 12px 12px; } }
        @media (min-width: 769px) { .sidebar { position: relative !important; left: 0 !important; width: 280px !important; } .main-content { width: calc(100% - 280px) !important; padding: 20px !important; } }
        @media print { .sidebar, .mobile-menu-btn, .no-print { display: none !important; } .main-content { width: 100% !important; } }
    </style>
</head>
<body class="bg-gray-50">

<button class="mobile-menu-btn" onclick="toggleSidebar()"><i class="fas fa-bars text-xl"></i></button>
<div class="sidebar-overlay" onclick="closeSidebar()"></div>

<div class="flex min-h-screen">
    <aside class="sidebar shadow-2xl flex-shrink-0 overflow-y-auto">
        <div class="px-6 py-7 border-b border-blue-700">
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center text-blue-800 font-bold text-xl">S</div>
                <span class="text-2xl font-bold text-white">Sanwecka <span class="text-yellow-400">TMS</span></span>
            </div>
            <p class="text-xs text-blue-200 mt-2">Trainer Portal</p>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-home w-5 h-5"></i><span>Dashboard</span></a>
            <a href="my_trainees.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-users w-5 h-5"></i><span>My Trainees</span></a>
            <a href="assignments.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-tasks w-5 h-5"></i><span>Assignments</span></a>
            <a href="reports.php" class="active flex items-center space-x-3 px-4 py-3 rounded-xl text-white font-medium"><i class="fas fa-chart-line w-5 h-5"></i><span>Reports</span></a>
            <a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-red-200 hover:bg-red-800 hover:text-white mt-8"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a>
        </nav>
    </aside>

    <main class="main-content flex-1 overflow-y-auto">
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold text-gray-800"><i class="fas fa-chart-line text-blue-600 mr-2"></i> Training Reports</h1>
                <p class="text-gray-500">Your course performance and trainee progress</p>
            </div>
            <button onclick="window.print()" class="no-print bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition flex items-center gap-2">
                <i class="fas fa-print"></i> Print Report
            </button>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-blue-100 rounded-xl p-4">
                <div class="flex justify-between"><i class="fas fa-book-open text-blue-600 text-2xl"></i><span class="text-2xl font-bold text-blue-700"><?php echo $course_count; ?></span></div>
                <p class="text-blue-600 mt-2">Your Courses</p>
            </div>
            <div class="bg-green-100 rounded-xl p-4">
                <div class="flex justify-between"><i class="fas fa-users text-green-600 text-2xl"></i><span class="text-2xl font-bold text-green-700"><?php echo mysqli_num_rows($trainees); ?></span></div>
                <p class="text-green-600 mt-2">Total Trainees</p>
            </div>
            <div class="bg-purple-100 rounded-xl p-4">
                <div class="flex justify-between"><i class="fas fa-tasks text-purple-600 text-2xl"></i><span class="text-2xl font-bold text-purple-700"><?php echo $assignment_stats['total_assignments'] ?? 0; ?></span></div>
                <p class="text-purple-600 mt-2">Assignments Created</p>
            </div>
            <div class="bg-yellow-100 rounded-xl p-4">
                <div class="flex justify-between"><i class="fas fa-percent text-yellow-600 text-2xl"></i><span class="text-2xl font-bold text-yellow-700"><?php echo $attendance_stats['overall_percentage'] ?? 0; ?>%</span></div>
                <p class="text-yellow-600 mt-2">Overall Attendance</p>
            </div>
        </div>

        <!-- Your Courses -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="bg-gray-50 px-6 py-3 border-b">
                <h3 class="font-semibold text-gray-800"><i class="fas fa-graduation-cap text-blue-600 mr-2"></i> Your Courses</h3>
            </div>
            <div class="divide-y">
                <?php while($course = mysqli_fetch_assoc($courses)): ?>
                <div class="p-4 hover:bg-gray-50">
                    <div class="flex justify-between items-start mb-2">
                        <div>
                            <h4 class="font-semibold text-gray-800"><?php echo htmlspecialchars($course['course_name']); ?></h4>
                            <p class="text-sm text-gray-500">Duration: <?php echo $course['duration']; ?></p>
                        </div>
                        <div class="text-right">
                            <span class="text-sm text-gray-600">Enrolled: <?php echo $course['enrolled_count']; ?></span>
                            <span class="text-sm text-gray-600 ml-3">Assignments: <?php echo $course['assignments_count']; ?></span>
                        </div>
                    </div>
                    <div class="flex items-center gap-4 mt-2">
                        <div class="flex-1">
                            <div class="flex justify-between text-xs text-gray-500 mb-1">
                                <span>Course Progress</span>
                                <span><?php echo min(100, round(($course['enrolled_count'] / 30) * 100)); ?>%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-600 rounded-full h-2" style="width: <?php echo min(100, round(($course['enrolled_count'] / 30) * 100)); ?>%"></div>
                            </div>
                        </div>
                        <?php if($course['avg_grade']): ?>
                        <div class="text-center">
                            <span class="text-sm font-semibold text-green-600">Avg Grade: <?php echo $course['avg_grade']; ?>%</span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Trainee Progress Table -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="bg-gray-50 px-6 py-3 border-b">
                <h3 class="font-semibold text-gray-800"><i class="fas fa-users text-green-600 mr-2"></i> Trainee Progress Report</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Trainee Name</th>
                            <th class="px-4 py-3 text-center">Attendance</th>
                            <th class="px-4 py-3 text-center">Assignments Done</th>
                            <th class="px-4 py-3 text-center">Avg Grade</th>
                            <th class="px-4 py-3 text-center">Progress Bar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php while($trainee = mysqli_fetch_assoc($trainees)): 
                            $attendance_percent = $trainee['total_attendance'] > 0 ? round(($trainee['total_present'] / $trainee['total_attendance']) * 100) : 0;
                            $grade_color = $trainee['avg_grade'] >= 70 ? 'text-green-600' : ($trainee['avg_grade'] >= 50 ? 'text-yellow-600' : 'text-red-600');
                        ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium">
                                <?php echo htmlspecialchars($trainee['full_name']); ?>
                                <div class="text-xs text-gray-400"><?php echo $trainee['email']; ?></div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="<?php echo $attendance_percent >= 80 ? 'text-green-600' : ($attendance_percent >= 60 ? 'text-yellow-600' : 'text-red-600'); ?> font-semibold">
                                    <?php echo $attendance_percent; ?>%
                                </span>
                                <div class="text-xs text-gray-400">(<?php echo $trainee['total_present']; ?>/<?php echo $trainee['total_attendance']; ?> days)</div>
                            </td>
                            <td class="px-4 py-3 text-center"><?php echo $trainee['assignments_done']; ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="<?php echo $grade_color; ?> font-semibold">
                                    <?php echo $trainee['avg_grade'] ? $trainee['avg_grade'] . '%' : 'N/A'; ?>
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-blue-600 rounded-full h-2" style="width: <?php echo $attendance_percent; ?>%"></div>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script>
function toggleSidebar() { document.querySelector('.sidebar').classList.toggle('open'); document.querySelector('.sidebar-overlay').classList.toggle('active'); }
function closeSidebar() { document.querySelector('.sidebar').classList.remove('open'); document.querySelector('.sidebar-overlay').classList.remove('active'); }
</script>
</body>
</html>
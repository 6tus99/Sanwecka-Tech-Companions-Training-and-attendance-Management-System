<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainee')) {
    redirect('../login.php');
}

$trainee_id = $_SESSION['user_id'];
$display_name = htmlspecialchars($_SESSION['name'] ?? 'Trainee', ENT_QUOTES, 'UTF-8');

// Get attendance summary
$summary_query = mysqli_query($conn, "
    SELECT 
        COUNT(*) as total_days,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
        ROUND((SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) as percentage
    FROM attendance 
    WHERE trainee_id = $trainee_id
");

$summary = mysqli_fetch_assoc($summary_query);

// Get attendance records with proper join
$attendance_records = mysqli_query($conn, "
    SELECT a.attendance_id, a.attendance_date, a.status, a.marked_at,
           c.course_name, 
           u.full_name as trainer_name
    FROM attendance a
    JOIN courses c ON a.course_id = c.course_id
    JOIN users u ON a.marked_by = u.user_id
    WHERE a.trainee_id = $trainee_id
    ORDER BY a.attendance_date DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-100">

<div class="flex min-h-screen">
    <!-- Sidebar -->
    <aside class="w-72 bg-blue-800 shadow-lg flex-shrink-0 overflow-y-auto">
        <div class="px-6 py-7 border-b border-blue-700">
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center text-blue-800 font-bold text-xl">S</div>
                <span class="text-2xl font-bold text-white">Sanwecka <span class="text-yellow-400">TMS</span></span>
            </div>
            <p class="text-xs text-blue-200 mt-2">Trainee Portal</p>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-home w-5 h-5"></i><span>Dashboard</span></a>
            <a href="class_calendar.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-calendar-alt w-5 h-5"></i><span>Class Calendar</span></a>
            <a href="my_attendance.php" class="active flex items-center space-x-3 px-4 py-3 rounded-xl text-white bg-blue-700"><i class="fas fa-calendar-check w-5 h-5"></i><span>My Attendance</span></a>
            <a href="payments.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-credit-card w-5 h-5"></i><span>Payments</span></a>
            <a href="messages.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-comments w-5 h-5"></i><span>Messages</span></a>
            <a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-red-200 hover:bg-red-800 hover:text-white mt-8"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a>
        </nav>
        <div class="p-5 border-t border-blue-700 text-xs text-blue-300"><i class="fas fa-shield-alt mr-1"></i> Secure Trainee Portal</div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto p-8">
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
                <h1 class="text-2xl font-bold text-gray-800"><i class="fas fa-calendar-check text-blue-600 mr-2"></i> My Attendance</h1>
                <p class="text-gray-500 text-sm mt-1">Welcome, <?php echo $display_name; ?></p>
            </div>

            <!-- Attendance Summary Stats -->
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
                <div class="bg-white rounded-xl shadow-sm p-4 text-center border-l-4 border-blue-500">
                    <p class="text-2xl font-bold text-blue-600"><?php echo $summary['total_days'] ?? 0; ?></p>
                    <p class="text-xs text-gray-500">Total Days</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm p-4 text-center border-l-4 border-green-500">
                    <p class="text-2xl font-bold text-green-600"><?php echo $summary['present_days'] ?? 0; ?></p>
                    <p class="text-xs text-gray-500">Present</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm p-4 text-center border-l-4 border-red-500">
                    <p class="text-2xl font-bold text-red-600"><?php echo $summary['absent_days'] ?? 0; ?></p>
                    <p class="text-xs text-gray-500">Absent</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm p-4 text-center border-l-4 border-yellow-500">
                    <p class="text-2xl font-bold text-yellow-600"><?php echo $summary['late_days'] ?? 0; ?></p>
                    <p class="text-xs text-gray-500">Late</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm p-4 text-center border-l-4 border-purple-500">
                    <p class="text-2xl font-bold text-purple-600"><?php echo $summary['percentage'] ?? 0; ?>%</p>
                    <p class="text-xs text-gray-500">Attendance Rate</p>
                </div>
            </div>

            <!-- Attendance Records Table -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b">
                    <h3 class="font-semibold text-gray-700"><i class="fas fa-list mr-2"></i> Attendance Records</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-sm">Date</th>
                                <th class="px-4 py-3 text-left text-sm">Course</th>
                                <th class="px-4 py-3 text-left text-sm">Status</th>
                                <th class="px-4 py-3 text-left text-sm">Marked By</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (mysqli_num_rows($attendance_records) > 0): ?>
                                <?php while($record = mysqli_fetch_assoc($attendance_records)): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm"><?php echo date('M d, Y', strtotime($record['attendance_date'])); ?></td>
                                    <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($record['course_name']); ?></td>
                                    <td class="px-4 py-3">
                                        <?php if($record['status'] == 'present'): ?>
                                            <span class="bg-green-100 text-green-700 px-2 py-1 rounded-full text-xs">✅ Present</span>
                                        <?php elseif($record['status'] == 'absent'): ?>
                                            <span class="bg-red-100 text-red-700 px-2 py-1 rounded-full text-xs">❌ Absent</span>
                                        <?php elseif($record['status'] == 'late'): ?>
                                            <span class="bg-yellow-100 text-yellow-700 px-2 py-1 rounded-full text-xs">⏰ Late</span>
                                        <?php else: ?>
                                            <span class="bg-blue-100 text-blue-700 px-2 py-1 rounded-full text-xs">📝 Excused</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-500"><?php echo htmlspecialchars($record['trainer_name']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-gray-500">No attendance records found.</table>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="mt-6 text-center">
                <a href="dashboard.php" class="text-blue-600 hover:underline"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            </div>
        </div>
    </main>
</div>

<button onclick="history.back()" class="fixed bottom-5 left-5 z-50 bg-blue-700 hover:bg-blue-800 text-white px-4 py-2 rounded-xl shadow-lg text-sm font-medium">
    <i class="fas fa-arrow-left mr-2"></i>Back
</button>
</body>
</html>
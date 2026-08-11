<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('manager')) redirect('../login.php');

$segmentation = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        SUM(CASE WHEN COALESCE(u.trainee_type, 'physical') = 'remote' THEN 1 ELSE 0 END) AS remote_count,
        SUM(CASE WHEN COALESCE(u.trainee_type, 'physical') <> 'remote' THEN 1 ELSE 0 END) AS on_campus_count,
        SUM(CASE WHEN COALESCE(pay.total_paid, 0) >= COALESCE(fee.total_fee, 0) AND COALESCE(fee.total_fee, 0) > 0 THEN 1 ELSE 0 END) AS fully_paid_count,
        SUM(CASE WHEN COALESCE(pay.total_paid, 0) < COALESCE(fee.total_fee, 0) THEN 1 ELSE 0 END) AS pending_payment_count,
        SUM(CASE WHEN COALESCE(att.present_days, 0) >= 5 THEN 1 ELSE 0 END) AS regular_attendance_count,
        SUM(CASE WHEN COALESCE(att.present_days, 0) < 5 THEN 1 ELSE 0 END) AS at_risk_count
    FROM users u
    LEFT JOIN (
        SELECT r.trainee_id, SUM(c.fees) AS total_fee
        FROM registrations r
        JOIN courses c ON c.course_id = r.course_id
        WHERE r.status = 'approved'
        GROUP BY r.trainee_id
    ) fee ON fee.trainee_id = u.user_id
    LEFT JOIN (
        SELECT trainee_id, SUM(amount) AS total_paid
        FROM payments
        WHERE status = 'verified'
        GROUP BY trainee_id
    ) pay ON pay.trainee_id = u.user_id
    LEFT JOIN (
        SELECT trainee_id, COUNT(*) AS present_days
        FROM attendance
        WHERE status = 'present'
        GROUP BY trainee_id
    ) att ON att.trainee_id = u.user_id
    WHERE u.role = 'trainee' AND u.status = 'active'
"));

$course_stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_courses,
        SUM(CASE WHEN trainer_id IS NOT NULL THEN 1 ELSE 0 END) AS assigned_courses
    FROM courses
"));

$payment_stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        SUM(CASE WHEN status = 'verified' THEN amount ELSE 0 END) AS verified_total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count
    FROM payments
"));

$attendance_stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        SUM(CASE WHEN attendance_date = CURDATE() THEN 1 ELSE 0 END) AS today_physical,
        COUNT(*) AS physical_total
    FROM attendance
"));

$virtual_stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS virtual_total FROM virtual_attendance"));

$notification_stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_notifications,
        SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) AS unread_notifications
    FROM notifications
"));

$report_stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*) AS tracked_courses,
        COUNT(DISTINCT DATE_FORMAT(payment_date, '%Y-%m')) AS tracked_months
    FROM courses c
    LEFT JOIN payments p ON 1 = 1
"));

$modules = [
    [
        'title' => 'Automatic Segmentation',
        'icon' => 'fa-layer-group',
        'description' => 'Trainees are segmented by mode, payment status, and attendance risk.',
        'metric' => (int)($segmentation['remote_count'] ?? 0) . ' remote, ' . (int)($segmentation['on_campus_count'] ?? 0) . ' on-campus',
        'extra' => (int)($segmentation['at_risk_count'] ?? 0) . ' at-risk attendance, ' . (int)($segmentation['fully_paid_count'] ?? 0) . ' fully paid',
        'link' => 'registrations.php'
    ],
    [
        'title' => 'Course Management',
        'icon' => 'fa-book-open',
        'description' => 'Courses can be created and assigned to trainers.',
        'metric' => (int)($course_stats['total_courses'] ?? 0) . ' total courses',
        'extra' => (int)($course_stats['assigned_courses'] ?? 0) . ' with assigned trainers',
        'link' => 'assignments.php'
    ],
    [
        'title' => 'Payment Management',
        'icon' => 'fa-credit-card',
        'description' => 'Payment submissions are captured and tracked for approval.',
        'metric' => 'MK ' . number_format((float)($payment_stats['verified_total'] ?? 0), 0) . ' verified',
        'extra' => (int)($payment_stats['pending_count'] ?? 0) . ' pending verifications',
        'link' => 'reports.php'
    ],
    [
        'title' => 'Attendance Tracking',
        'icon' => 'fa-calendar-check',
        'description' => 'Both physical and virtual attendance are captured.',
        'metric' => (int)($attendance_stats['today_physical'] ?? 0) . ' physical records today',
        'extra' => (int)($virtual_stats['virtual_total'] ?? 0) . ' virtual watch records total',
        'link' => '../trainer/scan_attendance.php'
    ],
    [
        'title' => 'Notifications',
        'icon' => 'fa-bell',
        'description' => 'System events can be routed as internal notifications.',
        'metric' => (int)($notification_stats['total_notifications'] ?? 0) . ' total notifications',
        'extra' => (int)($notification_stats['unread_notifications'] ?? 0) . ' unread alerts',
        'link' => 'notifications.php'
    ],
    [
        'title' => 'Reporting System',
        'icon' => 'fa-chart-line',
        'description' => 'Manager analytics are available for enrollment and revenue.',
        'metric' => (int)($report_stats['tracked_courses'] ?? 0) . ' courses tracked',
        'extra' => (int)($report_stats['tracked_months'] ?? 0) . ' revenue month buckets',
        'link' => 'reports.php'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Operations - Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="bg-gray-50 portal-manager page-manager-operations">
<div class="flex h-screen overflow-hidden">
    <aside class="w-72 bg-blue-800 shadow-lg flex-shrink-0 overflow-y-auto">
        <div class="px-6 py-7 border-b border-blue-700">
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center text-blue-800 font-bold text-xl">S</div>
                <span class="text-2xl font-bold text-white">Sanwecka <span class="text-yellow-400">TMS</span></span>
            </div>
            <p class="text-xs text-blue-200 mt-2">Manager Portal</p>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-home w-5 h-5"></i><span>Home</span></a>
            <a href="registrations.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-clipboard-list w-5 h-5"></i><span>Registrations</span></a>
            <a href="assignments.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-user-check w-5 h-5"></i><span>Assignments</span></a>
            <a href="reports.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-chart-line w-5 h-5"></i><span>Reports</span></a>
            <a href="notifications.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-bell w-5 h-5"></i><span>Notifications</span></a>
            <a href="operations.php" class="active flex items-center space-x-3 px-4 py-3 rounded-xl text-white font-medium"><i class="fas fa-gears w-5 h-5"></i><span>Operations</span></a>
            <a href="email_queue.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-envelope w-5 h-5"></i><span>Email Queue</span></a>
            <a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-red-200 hover:bg-red-800 hover:text-white mt-8"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a>
        </nav>
    </aside>

    <main class="flex-1 overflow-y-auto p-8">
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
            <h1 class="text-2xl font-bold text-gray-800"><i class="fas fa-gears mr-2 text-blue-600"></i>System Operations Checklist</h1>
            <p class="text-gray-500">Live status for segmentation, courses, payments, attendance, notifications, and reporting.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <?php foreach ($modules as $module): ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <div class="w-11 h-11 rounded-lg bg-blue-50 text-blue-700 flex items-center justify-center">
                                <i class="fas <?php echo $module['icon']; ?>"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($module['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($module['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-3 py-1 text-xs rounded-full bg-green-100 text-green-700 font-medium">Active</span>
                    </div>
                    <div class="mt-4 bg-gray-50 rounded-lg p-4">
                        <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($module['metric'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($module['extra'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <a href="<?php echo htmlspecialchars($module['link'], ENT_QUOTES, 'UTF-8'); ?>" class="inline-flex items-center gap-2 mt-4 text-sm text-blue-700 hover:text-blue-900 font-medium">
                        Open module <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>
<button id="globalBackBtn" onclick="history.back()" class="fixed bottom-5 left-5 z-50 bg-blue-700 hover:bg-blue-800 text-white px-4 py-2 rounded-xl shadow-lg text-sm font-medium">
    <i class="fas fa-arrow-left mr-2"></i>Back
</button>
</body>
</html>

<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$admin_name = $_SESSION['name'] ?? 'Administrator';
$report_type = isset($_GET['type']) ? $_GET['type'] : 'dashboard';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-t');

// Get statistics
$total_trainees = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'trainee' AND status = 'active'"))['total'];
$total_trainers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'trainer' AND status = 'active'"))['total'];
$total_courses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM courses"))['total'];
$total_payments = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM payments WHERE status = 'verified'"))['total'];
$total_payments_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM payments WHERE status = 'verified'"))['total'];

// Get course enrollment counts
$course_enrollments = mysqli_query($conn, "
    SELECT c.course_name, COUNT(r.trainee_id) as enrolled
    FROM courses c
    LEFT JOIN registrations r ON c.course_id = r.course_id AND r.status = 'approved'
    GROUP BY c.course_id
    ORDER BY enrolled DESC
");

// Get recent payments
$recent_payments = mysqli_query($conn, "
    SELECT p.*, u.full_name, c.course_name
    FROM payments p
    JOIN users u ON p.trainee_id = u.user_id
    JOIN registrations r ON r.trainee_id = u.user_id
    JOIN courses c ON r.course_id = c.course_id
    WHERE p.status = 'verified'
    ORDER BY p.payment_date DESC
    LIMIT 20
");

// Get monthly payment summary
$monthly_payments = mysqli_query($conn, "
    SELECT 
        DATE_FORMAT(payment_date, '%Y-%m') as month,
        COUNT(*) as payment_count,
        SUM(amount) as total_amount
    FROM payments
    WHERE status = 'verified'
    GROUP BY DATE_FORMAT(payment_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");

// Get attendance summary
$attendance_summary = mysqli_query($conn, "
    SELECT 
        COUNT(*) as total_attendance,
        COUNT(DISTINCT trainee_id) as unique_trainees,
        COUNT(DISTINCT course_id) as courses_with_attendance
    FROM attendance
    WHERE attendance_date BETWEEN '$date_from' AND '$date_to'
");

// Get registration summary
$registration_summary = mysqli_query($conn, "
    SELECT 
        DATE_FORMAT(reg_date, '%Y-%m') as month,
        COUNT(*) as registrations
    FROM registrations
    WHERE status = 'approved'
    GROUP BY DATE_FORMAT(reg_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Admin Reports - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .sidebar { background: linear-gradient(135deg, #0a2b4e 0%, #1a3a6e 50%, #0a2b4e 100%); }
        .sidebar a.active { background: linear-gradient(90deg, #2c5aa0 0%, #1e4a8a 100%); color: white; border-left: 3px solid #60a5fa; }
        .sidebar a:not(.active):hover { background: linear-gradient(90deg, #1e3a5f 0%, #153054 100%); color: white; border-left: 3px solid #93c5fd; }
        .logo-metallic { background: linear-gradient(135deg, #e8e8e8 0%, #c0c0c0 25%, #f0f0f0 50%, #a0a0a0 75%, #d0d0d0 100%); }
        .stat-card { transition: all 0.2s ease; background: white; border-radius: 1rem; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
        @media (max-width: 768px) {
            .sidebar { position: fixed; left: -280px; top: 0; height: 100%; z-index: 1000; transition: left 0.3s ease; width: 280px; }
            .sidebar.open { left: 0; }
            .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; }
            .sidebar-overlay.active { display: block; }
            .mobile-menu-btn { display: block; position: fixed; top: 15px; left: 15px; z-index: 1001; background: #1e40af; color: white; border: none; border-radius: 10px; padding: 12px; cursor: pointer; }
            .main-content { width: 100%; padding: 70px 12px 12px 12px; }
        }
        @media (min-width: 769px) {
            .mobile-menu-btn, .sidebar-overlay { display: none !important; }
            .sidebar { position: relative !important; left: 0 !important; width: 280px !important; }
            .main-content { width: calc(100% - 280px) !important; padding: 20px !important; }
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
                    <p class="text-xs text-blue-300 mt-0.5">Admin Portal</p>
                </div>
            </div>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white">
                <i class="fas fa-tachometer-alt w-5 h-5"></i><span>Dashboard</span>
            </a>
            <a href="users.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white">
                <i class="fas fa-users w-5 h-5"></i><span>Manage Users</span>
            </a>
            <a href="courses.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white">
                <i class="fas fa-book w-5 h-5"></i><span>Manage Courses</span>
            </a>
            <a href="reports.php" class="active flex items-center space-x-3 px-4 py-3 rounded-lg text-white font-medium">
                <i class="fas fa-chart-line w-5 h-5"></i><span>Reports</span>
            </a>
            <a href="../trainee/messages.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white">
                <i class="fas fa-comments w-5 h-5"></i><span>Messages</span>
            </a>
            <div class="pt-6 mt-6 border-t border-blue-700/50">
                <a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-red-300 hover:bg-red-800/30">
                    <i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span>
                </a>
            </div>
        </nav>
        <div class="p-5 border-t border-blue-700/50 text-xs text-blue-400">
            <i class="fas fa-shield-alt mr-1"></i> Secure Admin Portal
        </div>
    </aside>

    <main class="main-content flex-1 overflow-y-auto bg-gray-50">
        <div class="bg-white border-b sticky top-0 z-10 shadow-sm">
            <div class="px-4 md:px-8 py-4">
                <h1 class="text-xl md:text-2xl font-bold">
                    <i class="fas fa-chart-line text-blue-600 mr-2"></i> Reports & Analytics
                </h1>
                <p class="text-gray-500 text-sm">Welcome back, <strong><?php echo htmlspecialchars($admin_name); ?></strong></p>
            </div>
        </div>

        <div class="p-4 md:p-8">
            <!-- Stat Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div class="stat-card p-4 border-l-4 border-blue-600">
                    <p class="text-gray-500 text-xs uppercase">Total Trainees</p>
                    <p class="text-3xl font-bold text-blue-600"><?php echo $total_trainees; ?></p>
                </div>
                <div class="stat-card p-4 border-l-4 border-green-600">
                    <p class="text-gray-500 text-xs uppercase">Total Trainers</p>
                    <p class="text-3xl font-bold text-green-600"><?php echo $total_trainers; ?></p>
                </div>
                <div class="stat-card p-4 border-l-4 border-purple-600">
                    <p class="text-gray-500 text-xs uppercase">Total Courses</p>
                    <p class="text-3xl font-bold text-purple-600"><?php echo $total_courses; ?></p>
                </div>
                <div class="stat-card p-4 border-l-4 border-amber-600">
                    <p class="text-gray-500 text-xs uppercase">Total Revenue</p>
                    <p class="text-3xl font-bold text-amber-600">MK <?php echo number_format($total_payments, 0); ?></p>
                </div>
            </div>

            <!-- Report Type Tabs -->
            <div class="flex flex-wrap gap-2 mb-6 border-b border-gray-200">
                <a href="?type=dashboard" class="px-4 py-2 <?php echo $report_type == 'dashboard' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> rounded-t-lg transition">
                    <i class="fas fa-chart-pie mr-1"></i> Dashboard
                </a>
                <a href="?type=payments" class="px-4 py-2 <?php echo $report_type == 'payments' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> rounded-t-lg transition">
                    <i class="fas fa-credit-card mr-1"></i> Payments
                </a>
                <a href="?type=attendance" class="px-4 py-2 <?php echo $report_type == 'attendance' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> rounded-t-lg transition">
                    <i class="fas fa-calendar-check mr-1"></i> Attendance
                </a>
                <a href="?type=courses" class="px-4 py-2 <?php echo $report_type == 'courses' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> rounded-t-lg transition">
                    <i class="fas fa-graduation-cap mr-1"></i> Courses
                </a>
                <a href="?type=teveta" class="px-4 py-2 <?php echo $report_type == 'teveta' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> rounded-t-lg transition">
                    <i class="fas fa-file-alt mr-1"></i> TEVETA Report
                </a>
            </div>

            <!-- Date Filter -->
            <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
                <form method="GET" class="flex flex-wrap gap-4 items-end">
                    <input type="hidden" name="type" value="<?php echo $report_type; ?>">
                    <div>
                        <label class="block text-gray-600 text-sm mb-1">From Date</label>
                        <input type="date" name="date_from" value="<?php echo $date_from; ?>" class="px-3 py-2 border rounded-lg">
                    </div>
                    <div>
                        <label class="block text-gray-600 text-sm mb-1">To Date</label>
                        <input type="date" name="date_to" value="<?php echo $date_to; ?>" class="px-3 py-2 border rounded-lg">
                    </div>
                    <div>
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                            <i class="fas fa-filter mr-1"></i> Apply Filter
                        </button>
                    </div>
                    <div>
                        <button type="button" onclick="window.location.href='?type=<?php echo $report_type; ?>'" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-400">
                            <i class="fas fa-undo mr-1"></i> Reset
                        </button>
                    </div>
                </form>
            </div>

            <!-- Course Enrollment Chart -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
                <div class="px-5 py-4 bg-gray-50 border-b border-gray-200">
                    <h3 class="font-semibold text-gray-800">
                        <i class="fas fa-chart-bar text-blue-500 mr-2"></i> Course Enrollment Distribution
                    </h3>
                </div>
                <div class="p-5">
                    <div class="space-y-3">
                        <?php while($course = mysqli_fetch_assoc($course_enrollments)): ?>
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span><?php echo htmlspecialchars($course['course_name']); ?></span>
                                    <span class="font-semibold"><?php echo $course['enrolled']; ?> trainees</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <?php $percent = ($total_trainees > 0) ? ($course['enrolled'] / $total_trainees) * 100 : 0; ?>
                                    <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo $percent; ?>%"></div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Payments Table -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
                <div class="px-5 py-4 bg-gray-50 border-b border-gray-200 flex justify-between items-center">
                    <h3 class="font-semibold text-gray-800">
                        <i class="fas fa-credit-card text-green-500 mr-2"></i> Recent Payments
                    </h3>
                    <a href="?type=payments" class="text-blue-600 text-sm hover:underline">View all →</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left">Trainee</th>
                                <th class="px-4 py-3 text-left">Course</th>
                                <th class="px-4 py-3 text-left">Amount</th>
                                <th class="px-4 py-3 text-left">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (mysqli_num_rows($recent_payments) > 0): ?>
                                <?php while($pay = mysqli_fetch_assoc($recent_payments)): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3"><?php echo htmlspecialchars($pay['full_name']); ?></td>
                                        <td class="px-4 py-3"><?php echo htmlspecialchars($pay['course_name']); ?></td>
                                        <td class="px-4 py-3 font-semibold text-green-600">MK <?php echo number_format($pay['amount'], 0); ?></td>
                                        <td class="px-4 py-3 text-gray-500"><?php echo date('d M Y', strtotime($pay['payment_date'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-8 text-gray-400">No payments recorded</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Monthly Payment Summary -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 bg-gray-50 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-800">
                            <i class="fas fa-chart-line text-amber-500 mr-2"></i> Monthly Payments
                        </h3>
                    </div>
                    <div class="p-5">
                        <div class="space-y-3">
                            <?php while($month = mysqli_fetch_assoc($monthly_payments)): ?>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600"><?php echo date('F Y', strtotime($month['month'] . '-01')); ?></span>
                                    <div class="flex gap-4">
                                        <span class="text-gray-500 text-sm"><?php echo $month['payment_count']; ?> payments</span>
                                        <span class="font-semibold text-green-600">MK <?php echo number_format($month['total_amount'], 0); ?></span>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>

                <!-- Export Buttons -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 bg-gray-50 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-800">
                            <i class="fas fa-download text-purple-500 mr-2"></i> Export Reports
                        </h3>
                    </div>
                    <div class="p-5 space-y-3">
                        <button onclick="exportReport('csv')" class="w-full bg-green-600 hover:bg-green-700 text-white py-2 rounded-lg transition flex items-center justify-center gap-2">
                            <i class="fas fa-file-csv"></i> Export as CSV
                        </button>
                        <button onclick="exportReport('excel')" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded-lg transition flex items-center justify-center gap-2">
                            <i class="fas fa-file-excel"></i> Export as Excel
                        </button>
                        <button onclick="window.print()" class="w-full bg-purple-600 hover:bg-purple-700 text-white py-2 rounded-lg transition flex items-center justify-center gap-2">
                            <i class="fas fa-print"></i> Print Report
                        </button>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="mt-6 text-center text-xs text-gray-400 border-t border-gray-200 pt-4">
                <i class="fas fa-copyright mr-1"></i> <?php echo date('Y'); ?> Sanwecka Tech Companions - Training Management System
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

function exportReport(format) {
    alert('Export to ' + format.toUpperCase() + ' - This feature will download the report in ' + format.toUpperCase() + ' format.');
    // Implementation for actual export can be added here
}
</script>

<button onclick="history.back()" class="fixed bottom-3 left-3 z-50 bg-blue-700 text-white px-3 py-2 rounded-lg shadow-lg text-sm">
    <i class="fas fa-arrow-left mr-1"></i> Back
</button>
</body>
</html>
<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainee')) {
    redirect('../login.php');
}

$trainee_id = (int) $_SESSION['user_id'];
if (!hasApprovedRegistration($trainee_id)) {
    redirect('pending_registration.php');
}

$is_remote = !empty($_SESSION['is_remote']);
if (!$is_remote) {
    redirect('dashboard.php');
}

$display_name = htmlspecialchars($_SESSION['name'] ?? 'Trainee', ENT_QUOTES, 'UTF-8');
$registration = getApprovedRegistration($trainee_id);
$attendance_token = $registration['attendance_token'] ?? '';
$attendance_qr = $attendance_token ? getQrCodeUrl(getAppBaseUrl() . '/trainer/scan_attendance.php?token=' . $attendance_token) : '';

$my_courses = mysqli_query($conn, "
    SELECT c.course_id, c.course_name, c.duration, c.fees, r.reg_date, r.status
    FROM registrations r
    JOIN courses c ON r.course_id = c.course_id
    WHERE r.trainee_id = $trainee_id AND r.status = 'approved'
");

$course_count = mysqli_num_rows($my_courses);
$attendance_stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        (SELECT COUNT(*) FROM attendance WHERE trainee_id = $trainee_id AND status = 'present') AS physical_present,
        (SELECT COUNT(*)
         FROM virtual_attendance va
         JOIN class_sessions cs ON va.session_id = cs.session_id
         WHERE va.trainee_id = $trainee_id) AS virtual_watched
"));

$payments_summary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) AS total_paid FROM payments WHERE trainee_id = $trainee_id AND status = 'verified'"));
$fees_summary = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(c.fees), 0) AS total_fees
    FROM registrations r
    JOIN courses c ON r.course_id = c.course_id
    WHERE r.trainee_id = $trainee_id AND r.status = 'approved'
"));

$balance = (float) ($fees_summary['total_fees'] ?? 0) - (float) ($payments_summary['total_paid'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Remote Home - Sanwecka</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="bg-gray-50 portal-trainee page-trainee-remote-dashboard">
<div class="flex h-screen overflow-hidden">
    <aside class="w-72 bg-blue-800 shadow-lg flex-shrink-0 overflow-y-auto sidebar">
        <div class="px-6 py-7 border-b border-blue-700">
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center text-blue-800 font-bold text-xl">S</div>
                <span class="text-2xl font-bold text-white">Sanwecka <span class="text-yellow-400">TMS</span></span>
            </div>
            <p class="text-xs text-blue-200 mt-2">Remote Portal</p>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="remote_dashboard.php" class="active flex items-center space-x-3 px-4 py-3 rounded-xl text-white font-medium"><i class="fas fa-home w-5 h-5"></i><span>Home</span></a>
            <a href="virtual_classes.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-video w-5 h-5"></i><span>Virtual Classes</span></a>
            <a href="my_attendance.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-calendar-check w-5 h-5"></i><span>My Attendance</span></a>
            <a href="payments.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-credit-card w-5 h-5"></i><span>Payments</span></a>
            <a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-red-200 hover:bg-red-800 hover:text-white mt-8"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a>
        </nav>
    </aside>

    <main class="flex-1 overflow-y-auto p-8">
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
            <h1 class="text-2xl font-bold text-gray-800"><i class="fas fa-home mr-2 text-blue-600"></i>Remote Home</h1>
            <p class="text-gray-500">Welcome, <strong class="text-blue-700"><?php echo $display_name; ?></strong></p>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8">
            <a href="remote_dashboard.php" class="bg-white rounded-xl shadow-sm p-4 border border-gray-100 hover:bg-blue-50 transition text-center"><i class="fas fa-home text-blue-600"></i><div class="text-sm font-medium mt-2 text-gray-700">Home</div></a>
            <a href="virtual_classes.php" class="bg-white rounded-xl shadow-sm p-4 border border-gray-100 hover:bg-blue-50 transition text-center"><i class="fas fa-video text-blue-600"></i><div class="text-sm font-medium mt-2 text-gray-700">Classes</div></a>
            <a href="my_attendance.php" class="bg-white rounded-xl shadow-sm p-4 border border-gray-100 hover:bg-blue-50 transition text-center"><i class="fas fa-calendar-check text-blue-600"></i><div class="text-sm font-medium mt-2 text-gray-700">Attendance</div></a>
            <a href="payments.php" class="bg-white rounded-xl shadow-sm p-4 border border-gray-100 hover:bg-blue-50 transition text-center"><i class="fas fa-credit-card text-blue-600"></i><div class="text-sm font-medium mt-2 text-gray-700">Payments</div></a>
            <a href="../logout.php" class="bg-white rounded-xl shadow-sm p-4 border border-gray-100 hover:bg-red-50 transition text-center"><i class="fas fa-sign-out-alt text-red-600"></i><div class="text-sm font-medium mt-2 text-gray-700">Logout</div></a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm p-6 border-l-4 border-blue-600">
                <p class="text-gray-500 text-sm">Approved Courses</p>
                <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo (int)$course_count; ?></p>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-6 border-l-4 border-indigo-600">
                <p class="text-gray-500 text-sm">Virtual Classes Watched</p>
                <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo (int)($attendance_stats['virtual_watched'] ?? 0); ?></p>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-6 border-l-4 border-emerald-600">
                <p class="text-gray-500 text-sm">Attendance Records</p>
                <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo (int)($attendance_stats['physical_present'] ?? 0); ?></p>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-6 border-l-4 border-amber-600">
                <p class="text-gray-500 text-sm">Balance Due</p>
                <p class="text-3xl font-bold text-gray-800 mt-1">MK <?php echo number_format(max($balance, 0), 0); ?></p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <div class="lg:col-span-2 bg-white rounded-xl shadow-sm p-6">
                <h3 class="font-semibold text-lg text-gray-800 mb-2"><i class="fas fa-bolt mr-2 text-yellow-500"></i>Quick Actions</h3>
                <p class="text-gray-600 mb-4">Join classes, monitor attendance, and track your fees from one place.</p>
                <div class="flex flex-wrap gap-3">
                    <a href="virtual_classes.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">Open Virtual Classes</a>
                    <a href="my_attendance.php" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm">View Attendance</a>
                    <a href="payments.php" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm">Review Payments</a>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h3 class="font-semibold text-lg text-gray-800 mb-3"><i class="fas fa-qrcode mr-2 text-blue-600"></i>Attendance QR</h3>
                <?php if ($attendance_qr): ?>
                    <img src="<?php echo htmlspecialchars($attendance_qr, ENT_QUOTES, 'UTF-8'); ?>" alt="Attendance QR" class="w-full max-w-[220px] mx-auto mb-3">
                    <p class="text-sm text-gray-500 text-center">Show this QR when trainer verification is needed.</p>
                <?php else: ?>
                    <p class="text-sm text-gray-500">Waiting for your approved registration QR code.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-200 font-semibold bg-gray-50">
                <i class="fas fa-graduation-cap mr-2 text-blue-600"></i>My Enrolled Courses
            </div>
            <div class="divide-y divide-gray-200">
                <?php if ($course_count > 0): ?>
                    <?php while ($course = mysqli_fetch_assoc($my_courses)): ?>
                        <div class="p-4 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
                            <div>
                                <div class="font-medium text-gray-800"><?php echo htmlspecialchars($course['course_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($course['duration'], ENT_QUOTES, 'UTF-8'); ?> | MK <?php echo number_format((float)$course['fees'], 0); ?></div>
                            </div>
                            <a href="virtual_classes.php?course=<?php echo (int)$course['course_id']; ?>" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-50 text-blue-700 rounded-lg text-sm hover:bg-blue-100 transition">Open Course</a>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="p-6 text-gray-500">You are not enrolled in any approved courses yet.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6">
            <h3 class="font-semibold text-lg text-gray-800 mb-3"><i class="fas fa-circle-info mr-2 text-blue-600"></i>Remote Notes</h3>
            <ul class="list-disc pl-6 text-sm text-gray-600 space-y-1">
                <li>Virtual attendance is recorded when you complete watched sessions.</li>
                <li>If verification is required in class, trainer can scan your QR code.</li>
                <li>If QR is missing, contact manager to confirm your registration approval.</li>
            </ul>
        </div>
    </main>
</div>

<script src="../assets/chatbot.js?v=3"></script>
<button id="globalBackBtn" onclick="history.back()" class="fixed bottom-5 left-5 z-50 bg-blue-700 hover:bg-blue-800 text-white px-4 py-2 rounded-xl shadow-lg text-sm font-medium">
    <i class="fas fa-arrow-left mr-2"></i>Back
</button>
</body>
</html>



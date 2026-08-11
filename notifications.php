<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainer')) redirect('../login.php');

$trainer_id = (int)$_SESSION['user_id'];

mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE recipient_id = $trainer_id AND is_read = 0");

$notifications = mysqli_query($conn, "
    SELECT notification_id, title, message, type, created_at
    FROM notifications
    WHERE recipient_id = $trainer_id
    ORDER BY created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Trainer</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="bg-gray-50 portal-trainer page-trainer-notifications">
<div class="flex h-screen overflow-hidden">
    <aside class="w-72 bg-blue-800 shadow-lg flex-shrink-0 overflow-y-auto sidebar">
        <div class="px-6 py-7 border-b border-blue-700">
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center text-blue-800 font-bold text-xl">S</div>
                <span class="text-2xl font-bold text-white">Sanwecka <span class="text-yellow-400">TMS</span></span>
            </div>
            <p class="text-xs text-blue-200 mt-2">Trainer Portal</p>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-home w-5 h-5"></i><span>Home</span></a>
            <a href="classes.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-chalkboard-teacher w-5 h-5"></i><span>Classes</span></a>
            <a href="scan_attendance.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-qrcode w-5 h-5"></i><span>Scan Attendance</span></a>
            <a href="my_trainees.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-users w-5 h-5"></i><span>My Trainees</span></a>
            <a href="notifications.php" class="active flex items-center space-x-3 px-4 py-3 rounded-xl text-white font-medium"><i class="fas fa-bell w-5 h-5"></i><span>Notifications</span></a>
            <a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-red-200 hover:bg-red-800 hover:text-white mt-8"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a>
        </nav>
    </aside>

    <main class="flex-1 overflow-y-auto p-8">
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
            <h1 class="text-2xl font-bold text-gray-800">Notifications</h1>
            <p class="text-gray-500">Welcome, <strong class="text-blue-700"><?php echo htmlspecialchars($_SESSION['name'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 font-semibold bg-gray-50">
                <i class="fas fa-inbox mr-2 text-blue-600"></i> Recent Notifications
            </div>
            <div class="p-6 space-y-4">
                <?php if (mysqli_num_rows($notifications) > 0): ?>
                    <?php while($n = mysqli_fetch_assoc($notifications)): ?>
                        <div class="border border-gray-200 rounded-xl p-4 border-l-4 border-l-blue-500">
                            <div class="flex items-start justify-between gap-4 mb-2">
                                <h3 class="font-semibold text-gray-800"><?php echo htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <span class="text-xs text-gray-500 whitespace-nowrap"><?php echo date('d M Y, h:i A', strtotime($n['created_at'])); ?></span>
                            </div>
                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($n['message'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center py-10 text-gray-500">
                        <i class="fas fa-bell-slash text-3xl mb-2 block"></i>
                        No notifications at the moment.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<script src="../assets/chatbot.js?v=3"></script>
<button id="globalBackBtn" onclick="history.back()" class="fixed bottom-5 left-5 z-50 bg-blue-700 hover:bg-blue-800 text-white px-4 py-2 rounded-xl shadow-lg text-sm font-medium">
    <i class="fas fa-arrow-left mr-2"></i>Back
</button>
</body>
</html>



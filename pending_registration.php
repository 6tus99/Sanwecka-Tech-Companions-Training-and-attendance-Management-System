<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainee')) {
    redirect('../login.php');
}

$trainee_id = (int) $_SESSION['user_id'];
if (hasApprovedRegistration($trainee_id)) {
    redirect(isRemoteUser() ? 'remote_dashboard.php' : 'dashboard.php');
}

$display_name = htmlspecialchars($_SESSION['name'] ?? 'Trainee', ENT_QUOTES, 'UTF-8');
$registration_status = getTraineeRegistrationStatus($trainee_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Pending - Sanwecka</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-900 via-blue-800 to-indigo-900 flex items-center justify-center p-6 portal-trainee page-trainee-pending-registration">
    <div class="w-full max-w-xl bg-white rounded-2xl shadow-2xl overflow-hidden">
        <div class="px-8 py-6 bg-blue-700 text-white">
            <h1 class="text-2xl font-bold">Registration Request Sent</h1>
            <p class="text-blue-100 text-sm mt-1">Sanwecka TMS</p>
        </div>

        <div class="p-8">
            <div class="flex items-center gap-3 mb-5">
                <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center">
                    <i class="fas fa-user-clock"></i>
                </div>
                <p class="text-gray-700">Welcome, <strong><?php echo $display_name; ?></strong></p>
            </div>

            <?php if ($registration_status === 'pending'): ?>
                <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-xl p-4 mb-4">
                    Your registration request is waiting for manager approval.
                </div>
            <?php elseif ($registration_status === 'rejected'): ?>
                <div class="bg-red-50 border border-red-200 text-red-800 rounded-xl p-4 mb-4">
                    Your registration was rejected. Please contact the manager for support.
                </div>
            <?php else: ?>
                <div class="bg-gray-50 border border-gray-200 text-gray-700 rounded-xl p-4 mb-4">
                    No registration request was found for this account yet.
                </div>
            <?php endif; ?>

            <p class="text-sm text-gray-500 mb-6">Once approved, you will be redirected to your dashboard automatically at next login.</p>

            <div class="flex gap-3">
                <a href="../login.php" class="flex-1 text-center px-4 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-medium transition">Back to Login</a>
                <a href="../logout.php" class="flex-1 text-center px-4 py-3 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium transition">Logout</a>
            </div>
        </div>
    </div>
<button id="globalBackBtn" onclick="history.back()" class="fixed bottom-5 left-5 z-50 bg-blue-700 hover:bg-blue-800 text-white px-4 py-2 rounded-xl shadow-lg text-sm font-medium">
    <i class="fas fa-arrow-left mr-2"></i>Back
</button>
</body>
</html>


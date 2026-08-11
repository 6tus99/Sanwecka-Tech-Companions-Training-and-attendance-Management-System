<?php
require_once '../includes/config.php';
require_once '../includes/email_config.php';

if (!isLoggedIn() || !hasRole('manager')) redirect('../login.php');

// Handle Approve
if (isset($_GET['approve'])) {
    $user_id = (int)$_GET['approve'];
    
    // Get user details
    $user_result = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
    $user = mysqli_fetch_assoc($user_result);
    
    if ($user && $user['status'] == 'pending') {
        // Generate unique barcode
        $barcode = 'SWK' . str_pad($user_id, 6, '0', STR_PAD_LEFT) . date('ymd');
        
        // Update user status
        $update = mysqli_query($conn, "UPDATE users SET status = 'active', barcode = '$barcode', approval_token = NULL WHERE user_id = $user_id");
        
        if ($update) {
            // Send approval email
            $subject = "Registration Approved - Welcome to Sanwecka!";
            $login_url = getAppBaseUrl() . '/login.php';
            $message = "Dear " . $user['full_name'] . ",\n\n"
                     . "Congratulations! Your registration has been APPROVED.\n\n"
                     . "You can now login to your dashboard using:\n"
                     . "Email: " . $user['email'] . "\n"
                     . "Password: [the password you set during registration]\n\n"
                     . "Login URL: $login_url\n\n"
                     . "Your unique barcode: $barcode\n\n"
                     . "Welcome to Sanwecka Tech Companions!\n\n"
                     . "Best regards,\nSanwecka Management";
            
            sendEmailNotification($user['email'], $user['full_name'], $subject, $message);
            $_SESSION['success'] = "Trainee approved successfully! Barcode generated: $barcode";
        } else {
            $_SESSION['error'] = "Failed to approve trainee.";
        }
    }
    redirect('registrations.php');
}

// Handle Reject
if (isset($_GET['reject'])) {
    $user_id = (int)$_GET['reject'];
    
    // Get user details
    $user_result = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
    $user = mysqli_fetch_assoc($user_result);
    
    if ($user && $user['status'] == 'pending') {
        $update = mysqli_query($conn, "UPDATE users SET status = 'rejected', approval_token = NULL WHERE user_id = $user_id");
        
        if ($update) {
            // Send rejection email
            $subject = "Registration Update - Sanwecka";
            $message = "Dear " . $user['full_name'] . ",\n\n"
                     . "We regret to inform you that your registration has been REJECTED.\n\n"
                     . "Please contact Sanwecka administration for more information.\n\n"
                     . "Phone: 0999 48 49 49\n"
                     . "Email: info@sanwecka.com\n\n"
                     . "Thank you for your interest.\n\n"
                     . "Best regards,\nSanwecka Management";
            
            sendEmailNotification($user['email'], $user['full_name'], $subject, $message);
            $_SESSION['success'] = "Trainee registration rejected.";
        } else {
            $_SESSION['error'] = "Failed to reject trainee.";
        }
    }
    redirect('registrations.php');
}

// Get all registrations by status
$pending = mysqli_query($conn, "SELECT * FROM users WHERE role = 'trainee' AND status = 'pending' ORDER BY created_at DESC");
$approved = mysqli_query($conn, "SELECT * FROM users WHERE role = 'trainee' AND status = 'active' ORDER BY created_at DESC");
$rejected = mysqli_query($conn, "SELECT * FROM users WHERE role = 'trainee' AND status = 'rejected' ORDER BY created_at DESC");

$pending_count = mysqli_num_rows($pending);
$approved_count = mysqli_num_rows($approved);
$rejected_count = mysqli_num_rows($rejected);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Registrations - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="bg-gray-50 portal-manager page-manager-registrations">

<div class="flex h-screen overflow-hidden">
    <!-- Sidebar -->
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
            <a href="registrations.php" class="active flex items-center space-x-3 px-4 py-3 rounded-xl text-white font-medium"><i class="fas fa-clipboard-list w-5 h-5"></i><span>Registrations</span></a>
            <a href="assignments.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-user-check w-5 h-5"></i><span>Assignments</span></a>
            <a href="reports.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-chart-line w-5 h-5"></i><span>Reports</span></a>
            <a href="email_queue.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-envelope w-5 h-5"></i><span>Email Queue</span></a>
            <a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-red-200 hover:bg-red-800 hover:text-white mt-8"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto bg-gray-50">
        <div class="p-8">
            <!-- Header -->
            <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
                <h1 class="text-2xl font-bold text-gray-800">Manage Trainee Registrations</h1>
                <p class="text-gray-500">Review, approve, or reject trainee registration requests</p>
            </div>

            <!-- Stats Summary -->
            <div class="grid grid-cols-3 gap-6 mb-6">
                <div class="bg-yellow-50 rounded-xl p-4 border border-yellow-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-yellow-600 text-sm">Pending Approvals</p>
                            <p class="text-3xl font-bold text-yellow-700"><?php echo $pending_count; ?></p>
                        </div>
                        <i class="fas fa-clock text-yellow-500 text-4xl"></i>
                    </div>
                </div>
                <div class="bg-green-50 rounded-xl p-4 border border-green-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-600 text-sm">Approved Trainees</p>
                            <p class="text-3xl font-bold text-green-700"><?php echo $approved_count; ?></p>
                        </div>
                        <i class="fas fa-check-circle text-green-500 text-4xl"></i>
                    </div>
                </div>
                <div class="bg-red-50 rounded-xl p-4 border border-red-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-red-600 text-sm">Rejected Trainees</p>
                            <p class="text-3xl font-bold text-red-700"><?php echo $rejected_count; ?></p>
                        </div>
                        <i class="fas fa-times-circle text-red-500 text-4xl"></i>
                    </div>
                </div>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-50 text-green-600 p-3 rounded-lg mb-4">✅ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-50 text-red-600 p-3 rounded-lg mb-4">❌ <?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>

            <!-- Tabs -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="border-b border-gray-200">
                    <div class="flex">
                        <button onclick="showTab('pending')" id="tab-pending" class="px-6 py-3 text-sm font-medium text-orange-600 border-b-2 border-orange-500">Pending (<?php echo $pending_count; ?>)</button>
                        <button onclick="showTab('approved')" id="tab-approved" class="px-6 py-3 text-sm font-medium text-gray-500 hover:text-gray-700">Approved (<?php echo $approved_count; ?>)</button>
                        <button onclick="showTab('rejected')" id="tab-rejected" class="px-6 py-3 text-sm font-medium text-gray-500 hover:text-gray-700">Rejected (<?php echo $rejected_count; ?>)</button>
                    </div>
                </div>

                <!-- Pending Registrations Tab -->
                <div id="pending-tab" class="p-6">
                    <h3 class="font-semibold text-lg mb-4"><i class="fas fa-clock mr-2 text-yellow-500"></i> Pending Approvals</h3>
                    <?php if ($pending_count > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Name</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Email</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Course</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Guardian</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Document</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Registered</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php while($row = mysqli_fetch_assoc($pending)): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                        <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($row['email']); ?></td>
                                        <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($row['course_type'] ?? 'Not specified'); ?></td>
                                        <td class="px-4 py-3 text-sm">
                                            <div class="font-medium"><?php echo htmlspecialchars($row['guardian_name'] ?? 'N/A'); ?></div>
                                            <div class="text-xs text-gray-500"><?php echo htmlspecialchars($row['guardian_phone'] ?? 'No phone'); ?></div>
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            <?php if (!empty($row['document_path'])): ?>
                                                <a href="../<?php echo htmlspecialchars($row['document_path']); ?>" target="_blank" class="text-blue-600 hover:underline">View Doc</a>
                                            <?php else: ?>
                                                <span class="text-gray-400">No doc</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3 text-sm"><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                                        <td class="px-4 py-3">
                                            <a href="?approve=<?php echo $row['user_id']; ?>" class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700 mr-2" onclick="return confirm('Approve this trainee?')">
                                                <i class="fas fa-check mr-1"></i> Approve
                                            </a>
                                            <a href="?reject=<?php echo $row['user_id']; ?>" class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700" onclick="return confirm('Reject this trainee?')">
                                                <i class="fas fa-times mr-1"></i> Reject
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-check-circle text-4xl mb-2 text-green-400"></i>
                            <p>No pending registrations. All trainees have been processed.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Approved Registrations Tab -->
                <div id="approved-tab" class="p-6 hidden">
                    <h3 class="font-semibold text-lg mb-4"><i class="fas fa-check-circle mr-2 text-green-500"></i> Approved Trainees</h3>
                    <?php if ($approved_count > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Name</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Email</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Phone</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Barcode</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Approved Date</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php while($row = mysqli_fetch_assoc($approved)): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                        <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($row['email']); ?></td>
                                        <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($row['phone']); ?></td>
                                        <td class="px-4 py-3">
                                            <span class="font-mono text-xs bg-gray-100 px-2 py-1 rounded"><?php echo $row['barcode'] ?? 'N/A'; ?></span>
                                        </td>
                                        <td class="px-4 py-3 text-sm"><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-users text-4xl mb-2 text-gray-400"></i>
                            <p>No approved trainees yet.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Rejected Registrations Tab -->
                <div id="rejected-tab" class="p-6 hidden">
                    <h3 class="font-semibold text-lg mb-4"><i class="fas fa-times-circle mr-2 text-red-500"></i> Rejected Trainees</h3>
                    <?php if ($rejected_count > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Name</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Email</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Phone</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Rejected Date</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php while($row = mysqli_fetch_assoc($rejected)): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                        <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($row['email']); ?></td>
                                        <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($row['phone']); ?></td>
                                        <td class="px-4 py-3 text-sm"><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-check-circle text-4xl mb-2 text-green-400"></i>
                            <p>No rejected registrations.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
    function showTab(tab) {
        // Hide all tabs
        document.getElementById('pending-tab').classList.add('hidden');
        document.getElementById('approved-tab').classList.add('hidden');
        document.getElementById('rejected-tab').classList.add('hidden');
        
        // Remove active styles from all tab buttons
        document.getElementById('tab-pending').classList.remove('text-orange-600', 'border-orange-500');
        document.getElementById('tab-pending').classList.add('text-gray-500');
        document.getElementById('tab-approved').classList.remove('text-orange-600', 'border-orange-500');
        document.getElementById('tab-approved').classList.add('text-gray-500');
        document.getElementById('tab-rejected').classList.remove('text-orange-600', 'border-orange-500');
        document.getElementById('tab-rejected').classList.add('text-gray-500');
        
        // Show selected tab
        document.getElementById(tab + '-tab').classList.remove('hidden');
        
        // Add active style to clicked button
        document.getElementById('tab-' + tab).classList.add('text-orange-600', 'border-orange-500');
        document.getElementById('tab-' + tab).classList.remove('text-gray-500');
    }
</script>
<button id="globalBackBtn" onclick="history.back()" class="fixed bottom-5 left-5 z-50 bg-blue-700 hover:bg-blue-800 text-white px-4 py-2 rounded-xl shadow-lg text-sm font-medium">
    <i class="fas fa-arrow-left mr-2"></i>Back
</button>
</body>
</html>


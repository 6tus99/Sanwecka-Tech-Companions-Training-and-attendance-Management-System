<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('admin')) redirect('../login.php');

$payments = mysqli_query($conn, "SELECT p.*, u.full_name as trainee_name, c.course_name FROM payments p JOIN users u ON p.trainee_id = u.user_id JOIN registrations r ON p.reg_id = r.reg_id JOIN courses c ON r.course_id = c.course_id ORDER BY p.payment_date DESC");
$total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM payments WHERE status='verified'"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="bg-gray-50 portal-admin page-admin-payments-view">

<div class="flex h-screen overflow-hidden">
    <aside class="w-72 bg-blue-800 shadow-lg flex-shrink-0 overflow-y-auto">
        <div class="px-6 py-7 border-b border-blue-700"><div class="flex items-center space-x-2"><div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center text-blue-800 font-bold text-xl">S</div><span class="text-2xl font-bold text-white">Sanwecka <span class="text-yellow-400">TMS</span></span></div><p class="text-xs text-blue-200 mt-2">Admin Portal</p></div>
        <nav class="px-4 py-6 space-y-1"><a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-home w-5 h-5"></i><span>Home</span></a><a href="users.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-users w-5 h-5"></i><span>Manage Users</span></a><a href="courses.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-book w-5 h-5"></i><span>Manage Courses</span></a><a href="payments.php" class="active flex items-center space-x-3 px-4 py-3 rounded-xl text-white font-medium"><i class="fas fa-credit-card w-5 h-5"></i><span>Payments</span></a><a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-red-200 hover:bg-red-800 hover:text-white mt-8"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a></nav>
    </aside>

    <main class="flex-1 overflow-y-auto p-8">
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">Payment Transactions</h1>
            <div class="text-lg font-semibold">Total Revenue: <span class="text-green-600">MK <?php echo number_format($total['total'], 0); ?></span></div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50"><tr><th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Trainee</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Course</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Amount</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Method</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Reference</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Status</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Date</th></tr></thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while($p = mysqli_fetch_assoc($payments)): ?>
                        <tr><td class="px-4 py-3 font-medium"><?php echo $p['trainee_name']; ?></td><td class="px-4 py-3"><?php echo $p['course_name']; ?></td><td class="px-4 py-3 text-orange-600 font-semibold">MK <?php echo number_format($p['amount'], 0); ?></td><td class="px-4 py-3"><?php echo $p['method']; ?></td><td class="px-4 py-3"><?php echo $p['reference']; ?></td><td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $p['status']=='verified'?'bg-green-100 text-green-700':'bg-yellow-100 text-yellow-700'; ?>"><?php echo $p['status']; ?></span></td><td class="px-4 py-3 text-gray-500"><?php echo date('d M Y', strtotime($p['payment_date'])); ?></td></tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<button id="globalBackBtn" onclick="history.back()" class="fixed bottom-5 left-5 z-50 bg-blue-700 hover:bg-blue-800 text-white px-4 py-2 rounded-xl shadow-lg text-sm font-medium">
    <i class="fas fa-arrow-left mr-2"></i>Back
</button>
</body>
</html>


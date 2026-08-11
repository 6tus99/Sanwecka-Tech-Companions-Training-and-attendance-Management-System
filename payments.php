<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainee')) {
    redirect('../login.php');
}

$trainee_id = $_SESSION['user_id'];
$display_name = htmlspecialchars($_SESSION['name'] ?? 'Trainee', ENT_QUOTES, 'UTF-8');

// Get trainee details
$trainee_query = mysqli_query($conn, "SELECT email, phone FROM users WHERE user_id = $trainee_id");
$trainee = mysqli_fetch_assoc($trainee_query);

// Get enrolled course and fees
$course_query = mysqli_query($conn, "
    SELECT c.course_id, c.course_name, c.fees, 
           COALESCE(SUM(p.amount), 0) as paid_amount
    FROM courses c
    JOIN registrations r ON c.course_id = r.course_id
    LEFT JOIN payments p ON p.trainee_id = r.trainee_id AND p.status = 'verified'
    WHERE r.trainee_id = $trainee_id AND r.status = 'approved'
    GROUP BY c.course_id
");

$course = mysqli_fetch_assoc($course_query);
$balance = $course['fees'] - $course['paid_amount'];
$message = '';
$error = '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Pay Fees - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .sidebar { background: linear-gradient(135deg, #0a2b4e 0%, #1a3a6e 50%, #0a2b4e 100%); }
        .sidebar a.active { background: linear-gradient(90deg, #2c5aa0 0%, #1e4a8a 100%); color: white; border-left: 3px solid #60a5fa; }
        .sidebar a:not(.active):hover { background: linear-gradient(90deg, #1e3a5f 0%, #153054 100%); color: white; border-left: 3px solid #93c5fd; }
        .logo-metallic { background: linear-gradient(135deg, #e8e8e8 0%, #c0c0c0 25%, #f0f0f0 50%, #a0a0a0 75%, #d0d0d0 100%); }
        .payment-card { transition: all 0.3s ease; }
        .payment-card:hover { transform: translateY(-3px); box-shadow: 0 20px 25px -12px rgba(0,0,0,0.2); }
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
                    <p class="text-xs text-blue-300 mt-0.5">Trainee Portal</p>
                </div>
            </div>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-tachometer-alt w-5 h-5"></i><span>Dashboard</span></a>
            <a href="class_calendar.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-calendar-alt w-5 h-5"></i><span>Class Calendar</span></a>
            <a href="my_attendance.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-calendar-check w-5 h-5"></i><span>My Attendance</span></a>
            <a href="pay_fees.php" class="active flex items-center space-x-3 px-4 py-3 rounded-lg text-white font-medium"><i class="fas fa-credit-card w-5 h-5"></i><span>Pay Fees</span></a>
            <a href="messages.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-comments w-5 h-5"></i><span>Messages</span></a>
            <div class="pt-6 mt-6 border-t border-blue-700/50"><a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-red-300 hover:bg-red-800/30"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a></div>
        </nav>
        <div class="p-5 border-t border-blue-700/50 text-xs text-blue-400"><i class="fas fa-shield-alt mr-1"></i> Secure Trainee Portal</div>
    </aside>

    <main class="main-content flex-1 overflow-y-auto bg-gray-50 p-6">
        <!-- Header -->
        <div class="bg-white rounded-xl shadow-sm p-5 mb-6">
            <h1 class="text-2xl font-bold text-gray-800"><i class="fas fa-credit-card text-green-600 mr-2"></i> Pay Course Fees</h1>
            <p class="text-gray-500">Make secure payments using PayChangu - Airtel Money, TNM Mpamba, or Bank Card</p>
        </div>

        <?php if ($message): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-lg mb-4">
                <i class="fas fa-check-circle mr-2"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-4">
                <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Payment Form - Left Column -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="bg-gradient-to-r from-green-600 to-green-700 px-5 py-4">
                        <h2 class="text-white font-semibold"><i class="fas fa-lock mr-2"></i> PayChangu Secure Payment</h2>
                    </div>
                    
                    <div class="p-6">
                        <!-- Payment Summary Card -->
                        <div class="bg-gray-50 rounded-xl p-5 mb-6">
                            <h3 class="font-semibold text-gray-700 mb-3 flex items-center gap-2"><i class="fas fa-receipt"></i> Payment Summary</h3>
                            <div class="space-y-3">
                                <div class="flex justify-between pb-2 border-b border-gray-200">
                                    <span class="text-gray-600">Course:</span>
                                    <span class="font-medium text-gray-800"><?php echo htmlspecialchars($course['course_name']); ?></span>
                                </div>
                                <div class="flex justify-between pb-2 border-b border-gray-200">
                                    <span class="text-gray-600">Total Fees:</span>
                                    <span class="font-medium">MK <?php echo number_format($course['fees'], 0); ?></span>
                                </div>
                                <div class="flex justify-between pb-2 border-b border-gray-200">
                                    <span class="text-gray-600">Amount Paid:</span>
                                    <span class="font-medium text-green-600">MK <?php echo number_format($course['paid_amount'], 0); ?></span>
                                </div>
                                <div class="flex justify-between pt-2">
                                    <span class="font-semibold text-gray-800">Outstanding Balance:</span>
                                    <span class="font-bold text-xl text-blue-600">MK <?php echo number_format($balance, 0); ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($balance > 0): ?>
                        <form method="POST" id="paymentForm">
                            <div class="mb-5">
                                <label class="block text-gray-700 font-medium mb-2">Amount to Pay (MK)</label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-500 font-bold">MK</span>
                                    <input type="number" name="amount" id="amount" class="w-full pl-12 pr-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" 
                                           placeholder="0.00" min="1000" max="<?php echo $balance; ?>" step="1000" required oninput="updateDisplay()">
                                </div>
                                <p class="text-xs text-gray-500 mt-2">Minimum payment: MK 1,000 | Maximum: MK <?php echo number_format($balance, 0); ?></p>
                            </div>
                            
                            <div class="bg-green-50 rounded-xl p-4 mb-6">
                                <div class="flex items-center gap-3">
                                    <i class="fas fa-shield-alt text-green-600 text-2xl"></i>
                                    <div>
                                        <p class="text-sm text-green-800 font-medium">Secured by PayChangu</p>
                                        <p class="text-xs text-green-600">Your payment information is encrypted and secure</p>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="button" onclick="processPayment()" class="w-full bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white py-3 rounded-xl font-semibold transition flex items-center justify-center gap-2">
                                <i class="fas fa-credit-card"></i> Pay with PayChangu
                            </button>
                        </form>
                        <?php else: ?>
                            <div class="bg-green-50 rounded-xl p-6 text-center">
                                <i class="fas fa-check-circle text-green-600 text-5xl mb-3"></i>
                                <p class="text-green-700 font-medium text-lg">Fully Paid!</p>
                                <p class="text-green-600 text-sm">You have completed all fee payments for this course.</p>
                                <a href="dashboard.php" class="inline-block mt-4 text-blue-600 hover:underline">Back to Dashboard</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Payment Methods - Right Column -->
            <div>
                <div class="bg-white rounded-xl shadow-sm overflow-hidden payment-card">
                    <div class="bg-gray-50 px-5 py-4 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-700"><i class="fas fa-credit-card mr-2"></i> Accepted Methods</h3>
                    </div>
                    <div class="p-5 space-y-4">
                        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                            <i class="fas fa-mobile-alt text-2xl text-blue-600 w-8"></i>
                            <div>
                                <p class="font-medium">Airtel Money</p>
                                <p class="text-xs text-gray-500">Pay using your Airtel Money wallet</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                            <i class="fas fa-mobile-alt text-2xl text-green-600 w-8"></i>
                            <div>
                                <p class="font-medium">TNM Mpamba</p>
                                <p class="text-xs text-gray-500">Pay using your TNM Mpamba wallet</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                            <i class="fab fa-cc-visa text-2xl text-blue-800 w-8"></i>
                            <div>
                                <p class="font-medium">Visa Card</p>
                                <p class="text-xs text-gray-500">Debit or Credit Card</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                            <i class="fab fa-cc-mastercard text-2xl text-orange-600 w-8"></i>
                            <div>
                                <p class="font-medium">Mastercard</p>
                                <p class="text-xs text-gray-500">Debit or Credit Card</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Demo Payment Modal (for demonstration purposes) -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden mt-5 payment-card">
                    <div class="bg-gray-50 px-5 py-4 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-700"><i class="fas fa-info-circle mr-2"></i> Demo Payment</h3>
                    </div>
                    <div class="p-5">
                        <p class="text-sm text-gray-600 mb-3">This is a demonstration of the PayChangu payment flow.</p>
                        <div class="bg-yellow-50 rounded-lg p-3 text-xs text-yellow-800">
                            <i class="fas fa-flask mr-1"></i> Demo Mode - No real charges will be made
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Payment Confirmation Modal -->
<div id="paymentModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl max-w-md w-full">
        <div class="bg-gradient-to-r from-green-600 to-green-700 p-4 rounded-t-xl">
            <h3 class="text-white font-bold text-lg">Confirm Payment</h3>
        </div>
        <div class="p-6">
            <div class="text-center mb-4">
                <i class="fas fa-credit-card text-green-600 text-5xl mb-3"></i>
                <p class="text-gray-600">You are about to pay:</p>
                <p class="text-3xl font-bold text-green-600" id="modalAmount">MK 0</p>
            </div>
            <div class="bg-gray-50 rounded-lg p-4 mb-5 text-sm">
                <p class="text-gray-600"><i class="fas fa-building mr-2"></i> PayChangu Secure Gateway</p>
                <p class="text-gray-600 mt-1"><i class="fas fa-shield-alt mr-2"></i> SSL Encrypted Transaction</p>
            </div>
            <div class="flex gap-3">
                <button onclick="closeModal()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-800 py-2 rounded-lg transition">Cancel</button>
                <button onclick="completePayment()" class="flex-1 bg-green-600 hover:bg-green-700 text-white py-2 rounded-lg transition">Confirm Payment</button>
            </div>
        </div>
    </div>
</div>

<!-- Payment Success Modal -->
<div id="successModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl max-w-md w-full text-center">
        <div class="bg-gradient-to-r from-green-600 to-green-700 p-6 rounded-t-xl">
            <i class="fas fa-check-circle text-white text-5xl"></i>
        </div>
        <div class="p-6">
            <h3 class="text-2xl font-bold text-gray-800 mb-2">Payment Successful!</h3>
            <p class="text-gray-600 mb-4">Your payment has been processed successfully.</p>
            <div class="bg-gray-50 rounded-lg p-3 mb-4 text-left">
                <p class="text-sm"><strong>Transaction Reference:</strong> <span id="txRef" class="font-mono">TXN_123456</span></p>
                <p class="text-sm mt-1"><strong>Amount Paid:</strong> <span id="paidAmount" class="text-green-600 font-bold">MK 0</span></p>
            </div>
            <button onclick="closeSuccessModal()" class="w-full bg-green-600 hover:bg-green-700 text-white py-2 rounded-lg transition">Continue</button>
        </div>
    </div>
</div>

<script>
    let currentAmount = 0;
    
    function updateDisplay() {
        const amount = document.getElementById('amount').value;
        document.getElementById('modalAmount').innerHTML = 'MK ' + parseFloat(amount).toLocaleString();
    }
    
    function processPayment() {
        const amount = document.getElementById('amount').value;
        
        if (!amount || amount < 1000) {
            alert('Please enter a valid amount (minimum MK 1,000)');
            return;
        }
        
        currentAmount = amount;
        document.getElementById('modalAmount').innerHTML = 'MK ' + parseFloat(amount).toLocaleString();
        document.getElementById('paymentModal').classList.remove('hidden');
        document.getElementById('paymentModal').style.display = 'flex';
    }
    
    function closeModal() {
        document.getElementById('paymentModal').classList.add('hidden');
        document.getElementById('paymentModal').style.display = 'none';
    }
    
    function completePayment() {
        // Close confirmation modal
        closeModal();
        
        // Generate demo transaction reference
        const reference = 'PAYCHANGU_' + Date.now() + '_' + Math.floor(Math.random() * 10000);
        document.getElementById('txRef').innerHTML = reference;
        document.getElementById('paidAmount').innerHTML = 'MK ' + parseFloat(currentAmount).toLocaleString();
        
        // Show success modal
        document.getElementById('successModal').classList.remove('hidden');
        document.getElementById('successModal').style.display = 'flex';
        
        // Optional: AJAX call to record payment in database
        fetch('record_payment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ amount: currentAmount, reference: reference })
        }).catch(err => console.error('Error:', err));
    }
    
    function closeSuccessModal() {
        document.getElementById('successModal').classList.add('hidden');
        document.getElementById('successModal').style.display = 'none';
        window.location.href = 'pay_fees.php?success=1';
    }
    
    function toggleSidebar() { 
        document.querySelector('.sidebar').classList.toggle('open'); 
        document.querySelector('.sidebar-overlay').classList.toggle('active'); 
    }
    function closeSidebar() { 
        document.querySelector(' .sidebar').classList.remove('open'); 
        document.querySelector('.sidebar-overlay').classList.remove('active'); 
    }
    window.addEventListener('resize', function() { 
        if (window.innerWidth > 768) closeSidebar(); 
    });
</script>

<button onclick="history.back()" class="fixed bottom-3 left-3 z-50 bg-blue-700 text-white px-2 py-1 rounded-lg shadow-lg text-xs">
    <i class="fas fa-arrow-left mr-1"></i> Back
</button>
</body>
</html>
<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainer')) {
    redirect('../login.php');
}

$trainer_id = $_SESSION['user_id'];
$trainer_name = $_SESSION['name'];
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$message = '';
$error = '';

// Get courses for this trainer
$courses = mysqli_query($conn, "
    SELECT DISTINCT c.course_id, c.course_name
    FROM courses c
    LEFT JOIN trainer_courses tc ON c.course_id = tc.course_id
    WHERE c.trainer_id = $trainer_id OR tc.trainer_id = $trainer_id
    ORDER BY c.course_name
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Scanner - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <style>
        #qr-reader { width: 100%; max-width: 500px; margin: 0 auto; }
        #qr-reader__scan_region { background: #000; border-radius: 16px; overflow: hidden; }
    </style>
</head>
<body class="bg-gray-100">

<div class="container mx-auto px-4 py-8 max-w-4xl">
    <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-xl p-6 mb-6">
        <h1 class="text-2xl font-bold text-white"><i class="fas fa-qrcode mr-2"></i> QR Attendance Scanner</h1>
        <p class="text-blue-200">Scan trainee QR codes to mark attendance</p>
    </div>

    <?php if ($message): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4 rounded">✅ <?php echo $message; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4 rounded">❌ <?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Course Selection -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
        <h3 class="font-semibold text-gray-800 mb-4">Select Course</h3>
        <select id="courseSelect" class="w-full md:w-96 px-4 py-2 border rounded-lg" onchange="updateCourse()">
            <option value="">-- Select Course --</option>
            <?php while($c = mysqli_fetch_assoc($courses)): ?>
                <option value="<?php echo $c['course_id']; ?>"><?php echo htmlspecialchars($c['course_name']); ?></option>
            <?php endwhile; ?>
        </select>
        <input type="hidden" id="courseId" value="">
    </div>

    <!-- Camera Scanner -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h3 class="font-semibold text-gray-800 mb-4"><i class="fas fa-camera mr-2"></i> Scan QR Code</h3>
        <div id="qr-reader"></div>
        
        <div class="mt-4 flex justify-center gap-3">
            <button id="startBtn" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition" onclick="startScanner()">
                <i class="fas fa-play mr-2"></i> Start Camera
            </button>
            <button id="stopBtn" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg transition hidden" onclick="stopScanner()">
                <i class="fas fa-stop mr-2"></i> Stop Camera
            </button>
        </div>
        
        <div id="scanResult" class="mt-4 hidden">
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 rounded">
                <p id="resultMessage" class="text-yellow-700"></p>
            </div>
        </div>
    </div>

    <!-- Manual Entry -->
    <div class="bg-white rounded-xl shadow-lg p-6 mt-6">
        <h3 class="font-semibold text-gray-800 mb-4"><i class="fas fa-keyboard mr-2"></i> Or Enter Barcode Manually</h3>
        <div class="flex gap-3">
            <input type="text" id="manualBarcode" placeholder="Enter barcode (e.g., SWK000001250506)" class="flex-1 px-4 py-2 border rounded-lg">
            <button onclick="markByBarcode()" class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-2 rounded-lg transition">
                <i class="fas fa-check mr-2"></i> Mark Attendance
            </button>
        </div>
    </div>
</div>

<script>
let html5QrCode;
let scannerActive = false;
let currentCourseId = 0;

function updateCourse() {
    currentCourseId = document.getElementById('courseSelect').value;
    document.getElementById('courseId').value = currentCourseId;
    if (!currentCourseId) {
        alert('Please select a course first');
    }
}

async function startScanner() {
    if (!currentCourseId) {
        alert('Please select a course first');
        return;
    }
    
    try {
        html5QrCode = new Html5Qrcode("qr-reader");
        const config = { fps: 10, qrbox: { width: 250, height: 250 } };
        
        await html5QrCode.start({ facingMode: "environment" }, config, onScanSuccess, onScanError);
        
        scannerActive = true;
        document.getElementById('startBtn').classList.add('hidden');
        document.getElementById('stopBtn').classList.remove('hidden');
        
    } catch(err) {
        console.error("Error starting scanner:", err);
        alert("Could not start camera. Please check permissions.");
    }
}

function stopScanner() {
    if (html5QrCode && scannerActive) {
        html5QrCode.stop().then(() => {
            scannerActive = false;
            document.getElementById('startBtn').classList.remove('hidden');
            document.getElementById('stopBtn').classList.add('hidden');
        }).catch(err => console.error(err));
    }
}

function onScanSuccess(decodedText, decodedResult) {
    console.log("Scanned:", decodedText);
    
    // Extract barcode from URL if needed
    let barcode = decodedText;
    if (decodedText.includes('barcode=')) {
        let match = decodedText.match(/barcode=([A-Z0-9]+)/);
        if (match) barcode = match[1];
    }
    
    // Stop scanner briefly
    stopScanner();
    
    // Send to server
    markAttendance(barcode);
}

function onScanError(errorMessage) {
    // Silent error - don't show every failed scan
    console.log("Scan error:", errorMessage);
}

function markAttendance(barcode) {
    if (!currentCourseId) {
        showResult('Please select a course first', 'error');
        return;
    }
    
    fetch('mark_attendance_by_qr.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            barcode: barcode,
            course_id: currentCourseId
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showResult('✅ ' + data.message, 'success');
            // Optional: play success sound
        } else {
            showResult('❌ ' + data.message, 'error');
        }
        
        // Restart scanner after 3 seconds
        setTimeout(() => {
            startScanner();
        }, 3000);
    })
    .catch(err => {
        showResult('Error: ' + err.message, 'error');
        setTimeout(() => startScanner(), 3000);
    });
}

function markByBarcode() {
    const barcode = document.getElementById('manualBarcode').value.trim();
    if (!barcode) {
        alert('Please enter a barcode');
        return;
    }
    if (!currentCourseId) {
        alert('Please select a course first');
        return;
    }
    
    fetch('mark_attendance_by_qr.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            barcode: barcode,
            course_id: currentCourseId
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showResult('✅ ' + data.message, 'success');
            document.getElementById('manualBarcode').value = '';
        } else {
            showResult('❌ ' + data.message, 'error');
        }
    });
}

function showResult(message, type) {
    const resultDiv = document.getElementById('scanResult');
    const resultMsg = document.getElementById('resultMessage');
    resultMsg.innerHTML = message;
    resultMsg.className = type === 'success' ? 'text-green-700' : 'text-red-700';
    resultDiv.classList.remove('hidden');
    
    setTimeout(() => {
        resultDiv.classList.add('hidden');
    }, 4000);
}

// Clean up on page unload
window.addEventListener('beforeunload', function() {
    if (html5QrCode && scannerActive) {
        html5QrCode.stop();
    }
});
</script>
</body>
</html>
<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainer')) {
    redirect('../login.php');
}

$trainer_id = $_SESSION['user_id'];
$trainer_name = $_SESSION['name'] ?? 'Trainer';
$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get course details
$course_query = mysqli_query($conn, "
    SELECT c.*, 
           (SELECT COUNT(*) FROM registrations r WHERE r.course_id = c.course_id AND r.status = 'approved') as enrolled_count
    FROM courses c
    LEFT JOIN trainer_courses tc ON c.course_id = tc.course_id
    WHERE c.course_id = $course_id AND (c.trainer_id = $trainer_id OR tc.trainer_id = $trainer_id)
");

if (mysqli_num_rows($course_query) == 0) {
    header("Location: my_trainees.php");
    exit();
}

$course = mysqli_fetch_assoc($course_query);
$selected_month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$today = date('Y-m-d');

// ========== HANDLE GRADING SUBMISSION ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['grade_submission'])) {
    $submission_id = (int)$_POST['submission_id'];
    $grade = (float)$_POST['grade'];
    $feedback = mysqli_real_escape_string($conn, $_POST['feedback']);
    
    $update = mysqli_query($conn, "UPDATE assignment_submissions SET grade = $grade, feedback = '$feedback', graded_by = $trainer_id, graded_at = NOW() WHERE submission_id = $submission_id");
    
    if ($update) {
        $_SESSION['success'] = "Grade submitted successfully!";
    } else {
        $_SESSION['error'] = "Error: " . mysqli_error($conn);
    }
    header("Location: class.php?id=$course_id&month=$selected_month&year=$selected_year");
    exit();
}

// ========== HANDLE VIDEO UPLOAD (YouTube Link) ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_video'])) {
    $session_date = mysqli_real_escape_string($conn, $_POST['session_date']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description'] ?? '');
    $video_url = mysqli_real_escape_string($conn, $_POST['video_url'] ?? '');
    
    if (empty($video_url)) {
        $_SESSION['error'] = "Please provide a YouTube URL";
        header("Location: class.php?id=$course_id&month=" . date('n', strtotime($session_date)) . "&year=" . date('Y', strtotime($session_date)));
        exit();
    }
    
    $insert_sql = "INSERT INTO class_sessions (course_id, trainer_id, title, session_date, class_type, video_url, description) 
                   VALUES ($course_id, $trainer_id, '$title', '$session_date', 'recorded', '$video_url', '$description')";
    
    if (mysqli_query($conn, $insert_sql)) {
        $_SESSION['success'] = "Video uploaded successfully!";
    } else {
        $_SESSION['error'] = "Error: " . mysqli_error($conn);
    }
    header("Location: class.php?id=$course_id&month=" . date('n', strtotime($session_date)) . "&year=" . date('Y', strtotime($session_date)));
    exit();
}

// ========== HANDLE WRITTEN MATERIALS UPLOAD ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_material'])) {
    $session_date = mysqli_real_escape_string($conn, $_POST['session_date']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description'] ?? '');
    $material_url = mysqli_real_escape_string($conn, $_POST['material_url'] ?? '');
    $material_path = '';
    
    if (isset($_FILES['material_file']) && $_FILES['material_file']['error'] == 0) {
        $upload_dir = '../uploads/materials/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file = $_FILES['material_file'];
        $original_name = $file['name'];
        $file_ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'jpg', 'jpeg', 'png', 'zip', 'xls', 'xlsx'];
        
        if (in_array($file_ext, $allowed)) {
            $safe_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $original_name);
            $file_path = $upload_dir . $safe_name;
            if (move_uploaded_file($file['tmp_name'], $file_path)) {
                $material_path = 'uploads/materials/' . $safe_name;
            } else {
                $_SESSION['error'] = "Failed to upload file.";
                header("Location: class.php?id=$course_id&month=" . date('n', strtotime($session_date)) . "&year=" . date('Y', strtotime($session_date)));
                exit();
            }
        } else {
            $_SESSION['error'] = "Invalid file type. Allowed: " . implode(', ', $allowed);
            header("Location: class.php?id=$course_id&month=" . date('n', strtotime($session_date)) . "&year=" . date('Y', strtotime($session_date)));
            exit();
        }
    }
    
    $final_url = !empty($material_path) ? $material_path : $material_url;
    if (empty($final_url)) {
        $_SESSION['error'] = "Please select a file or provide a URL.";
        header("Location: class.php?id=$course_id&month=" . date('n', strtotime($session_date)) . "&year=" . date('Y', strtotime($session_date)));
        exit();
    }
    
    $insert_sql = "INSERT INTO class_sessions (course_id, trainer_id, title, session_date, class_type, video_url, description) 
                   VALUES ($course_id, $trainer_id, '$title', '$session_date', 'material', '$final_url', '$description')";
    
    if (mysqli_query($conn, $insert_sql)) {
        $_SESSION['success'] = "Material uploaded successfully!";
    } else {
        $_SESSION['error'] = "Database error: " . mysqli_error($conn);
    }
    header("Location: class.php?id=$course_id&month=" . date('n', strtotime($session_date)) . "&year=" . date('Y', strtotime($session_date)));
    exit();
}

// ========== HANDLE DELETE CLASS ==========
if (isset($_GET['delete_class'])) {
    $delete_id = (int)$_GET['delete_class'];
    $session_date = mysqli_fetch_assoc(mysqli_query($conn, "SELECT session_date FROM class_sessions WHERE session_id = $delete_id"))['session_date'];
    mysqli_query($conn, "DELETE FROM class_sessions WHERE session_id = $delete_id AND trainer_id = $trainer_id");
    $_SESSION['success'] = "Content deleted successfully!";
    header("Location: class.php?id=$course_id&month=" . date('n', strtotime($session_date)) . "&year=" . date('Y', strtotime($session_date)));
    exit();
}

// Get enrolled trainees
$enrolled_trainees = mysqli_query($conn, "
    SELECT u.user_id, u.full_name, u.email
    FROM registrations r
    JOIN users u ON r.trainee_id = u.user_id
    WHERE r.course_id = $course_id AND r.status = 'approved'
");

// Build calendar
function buildCalendar($year, $month, $conn, $course_id, $today) {
    $firstDay = mktime(0, 0, 0, $month, 1, $year);
    $daysInMonth = date('t', $firstDay);
    $startDayOfWeek = date('N', $firstDay);
    
    $calendar = [];
    $week = [];
    
    for ($i = 1; $i < $startDayOfWeek; $i++) {
        $week[] = null;
    }
    
    $classData = [];
    $classQuery = mysqli_query($conn, "
        SELECT cs.*, DAY(cs.session_date) as day_num,
               (SELECT COUNT(*) FROM assignment_submissions WHERE session_id = cs.session_id) as submission_count,
               (SELECT COUNT(*) FROM assignment_submissions WHERE session_id = cs.session_id AND grade IS NOT NULL) as graded_count
        FROM class_sessions cs
        WHERE cs.course_id = $course_id 
        AND MONTH(cs.session_date) = $month 
        AND YEAR(cs.session_date) = $year
        ORDER BY cs.session_date ASC
    ");
    
    if ($classQuery) {
        while ($row = mysqli_fetch_assoc($classQuery)) {
            $classData[(int)$row['day_num']][] = $row;
        }
    }
    
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $hasClass = isset($classData[$day]);
        $isToday = ($day == date('j') && $month == date('n') && $year == date('Y'));
        $isWeekend = (date('N', strtotime($date)) >= 6);
        
        $week[] = [
            'day' => $day,
            'date' => $date,
            'has_class' => $hasClass,
            'class_count' => $hasClass ? count($classData[$day]) : 0,
            'is_today' => $isToday,
            'is_weekend' => $isWeekend,
            'classes' => $classData[$day] ?? []
        ];
        
        if (count($week) == 7) {
            $calendar[] = $week;
            $week = [];
        }
    }
    
    if (!empty($week)) {
        while (count($week) < 7) {
            $week[] = null;
        }
        $calendar[] = $week;
    }
    
    return $calendar;
}

$calendar = buildCalendar($selected_year, $selected_month, $conn, $course_id, $today);
$monthNames = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

// Get all sessions with submissions for quick lookup
$all_sessions = [];
$sess_query = mysqli_query($conn, "
    SELECT cs.*, 
           (SELECT COUNT(*) FROM assignment_submissions WHERE session_id = cs.session_id) as submission_count,
           (SELECT COUNT(*) FROM assignment_submissions WHERE session_id = cs.session_id AND grade IS NOT NULL) as graded_count
    FROM class_sessions cs
    WHERE cs.course_id = $course_id 
    ORDER BY cs.session_date DESC
");
if ($sess_query) {
    while ($row = mysqli_fetch_assoc($sess_query)) {
        $all_sessions[$row['session_date']][] = $row;
    }
}

// Get total content count
$total_content = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM class_sessions WHERE course_id = $course_id"))['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['course_name']); ?> - Trainer</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .calendar-day { transition: all 0.2s ease; cursor: pointer; min-height: 100px; border-radius: 12px; }
        .calendar-day:hover { transform: scale(1.02); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .day-number { font-size: 1.5rem; font-weight: bold; }
        .day-has-class { background: #3b82f6; color: white; }
        .day-no-class { background: #f3f4f6; color: #6b7280; }
        .day-weekend { background: #e5e7eb; color: #9ca3af; }
        .day-today { border: 3px solid #f59e0b; }
        @media (max-width: 768px) { .calendar-day { min-height: 70px; } .day-number { font-size: 1rem; } }
        .submission-card { transition: all 0.2s; }
        .submission-card:hover { background: #f8fafc; }
    </style>
</head>
<body class="bg-gray-100">

<div class="container mx-auto px-4 py-6 max-w-6xl">
    <!-- Header -->
    <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-xl shadow-lg p-5 mb-6">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold text-white"><i class="fas fa-chalkboard-user"></i> <?php echo htmlspecialchars($course['course_name']); ?></h1>
                <p class="text-blue-200 text-sm mt-1"><i class="fas fa-users"></i> <?php echo $course['enrolled_count']; ?> enrolled trainees</p>
                <p class="text-blue-200 text-xs"><i class="fas fa-video"></i> <?php echo $total_content; ?> content items uploaded</p>
            </div>
            <a href="my_trainees.php" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg text-sm"><i class="fas fa-arrow-left"></i> Back to Courses</a>
        </div>
    </div>

    <!-- Calendar Navigation -->
    <div class="bg-white rounded-xl shadow-sm p-4 mb-4 flex justify-between items-center flex-wrap gap-3">
        <div class="flex gap-2">
            <a href="?id=<?php echo $course_id; ?>&month=<?php echo $selected_month-1 <= 0 ? 12 : $selected_month-1; ?>&year=<?php echo $selected_month-1 <= 0 ? $selected_year-1 : $selected_year; ?>" class="bg-gray-200 hover:bg-gray-300 px-4 py-2 rounded-lg text-sm"><i class="fas fa-chevron-left"></i> Prev</a>
            <a href="?id=<?php echo $course_id; ?>&month=<?php echo date('n'); ?>&year=<?php echo date('Y'); ?>" class="bg-blue-600 text-white hover:bg-blue-700 px-4 py-2 rounded-lg text-sm">Today</a>
            <a href="?id=<?php echo $course_id; ?>&month=<?php echo $selected_month+1 > 12 ? 1 : $selected_month+1; ?>&year=<?php echo $selected_month+1 > 12 ? $selected_year+1 : $selected_year; ?>" class="bg-gray-200 hover:bg-gray-300 px-4 py-2 rounded-lg text-sm">Next <i class="fas fa-chevron-right"></i></a>
        </div>
        <h2 class="text-xl font-bold"><i class="fas fa-calendar-alt text-blue-500"></i> <?php echo $monthNames[$selected_month] . ' ' . $selected_year; ?></h2>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-500 text-white px-4 py-2 rounded-lg mb-4 text-center">✅ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-500 text-white px-4 py-2 rounded-lg mb-4 text-center">❌ <?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <!-- Calendar Grid -->
    <div class="bg-white rounded-xl shadow-sm p-4 mb-6 overflow-x-auto">
        <div class="grid grid-cols-7 gap-2 mb-3 min-w-[600px]">
            <div class="text-center font-bold py-2 bg-gray-100 rounded">Mon</div>
            <div class="text-center font-bold py-2 bg-gray-100 rounded">Tue</div>
            <div class="text-center font-bold py-2 bg-gray-100 rounded">Wed</div>
            <div class="text-center font-bold py-2 bg-gray-100 rounded">Thu</div>
            <div class="text-center font-bold py-2 bg-gray-100 rounded">Fri</div>
            <div class="text-center font-bold py-2 bg-gray-100 rounded">Sat</div>
            <div class="text-center font-bold py-2 bg-gray-100 rounded">Sun</div>
        </div>
        
        <div class="grid grid-cols-7 gap-2 min-w-[600px]">
            <?php foreach($calendar as $week): ?>
                <?php foreach($week as $day): ?>
                    <?php if ($day === null): ?>
                        <div class="bg-gray-100 p-3 text-center opacity-50 rounded-lg"></div>
                    <?php else: ?>
                        <div class="calendar-day p-3 text-center cursor-pointer shadow-sm <?php echo $day['has_class'] ? 'day-has-class' : ($day['is_weekend'] ? 'day-weekend' : 'day-no-class'); ?> <?php echo $day['is_today'] ? 'day-today' : ''; ?>"
                             onclick="openDayModal('<?php echo $day['date']; ?>')">
                            <div class="day-number"><?php echo $day['day']; ?></div>
                            <?php if ($day['has_class']): ?>
                                <div class="text-xs mt-1">
                                    <?php 
                                    foreach($day['classes'] as $cls) {
                                        if($cls['class_type'] == 'recorded') echo '<i class="fas fa-play-circle text-green-200"></i> ';
                                        elseif($cls['class_type'] == 'material') echo '<i class="fas fa-file-alt text-yellow-200"></i> ';
                                    }
                                    ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Add Content Buttons -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <button onclick="openModal('uploadModal')" class="bg-green-600 hover:bg-green-700 text-white py-3 rounded-xl font-semibold transition flex items-center justify-center gap-2">
            <i class="fab fa-youtube"></i> Add YouTube Video
        </button>
        <button onclick="openModal('materialModal')" class="bg-amber-600 hover:bg-amber-700 text-white py-3 rounded-xl font-semibold transition flex items-center justify-center gap-2">
            <i class="fas fa-file-alt"></i> Upload Document
        </button>
    </div>

    <!-- Two Column Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="bg-gradient-to-r from-purple-600 to-purple-700 px-4 py-3">
                <h3 class="text-white font-bold"><i class="fas fa-users"></i> Enrolled Trainees</h3>
            </div>
            <div class="p-4 max-h-96 overflow-y-auto">
                <?php if(mysqli_num_rows($enrolled_trainees) > 0): ?>
                    <?php while($trainee = mysqli_fetch_assoc($enrolled_trainees)): ?>
                        <div class="p-3 bg-gray-50 rounded-lg mb-2">
                            <p class="font-medium"><i class="fas fa-user-graduate text-purple-500"></i> <?php echo htmlspecialchars($trainee['full_name']); ?></p>
                            <p class="text-xs text-gray-500"><i class="fas fa-envelope"></i> <?php echo $trainee['email']; ?></p>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center py-8 text-gray-500">No trainees enrolled yet.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-3">
                <h3 class="text-white font-bold"><i class="fas fa-lightbulb"></i> Quick Tips</h3>
            </div>
            <div class="p-4">
                <ul class="space-y-2 text-gray-600">
                    <li><i class="fas fa-calendar-day text-blue-500"></i> Click on any day to view/add content</li>
                    <li><i class="fab fa-youtube text-red-500"></i> Share YouTube video links</li>
                    <li><i class="fas fa-file-pdf text-orange-500"></i> Upload PDFs, Word docs, or images</li>
                    <li><i class="fas fa-trash-alt text-red-500"></i> Click delete to remove content</li>
                    <li><i class="fas fa-star text-purple-500"></i> Grade student submissions</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Legend -->
    <div class="bg-white rounded-xl shadow-sm p-4 mt-6 flex flex-wrap gap-4 text-sm">
        <div class="flex items-center gap-2"><div class="w-4 h-4 bg-blue-600 rounded"></div><span>Has Content</span></div>
        <div class="flex items-center gap-2"><div class="w-4 h-4 border-2 border-orange-500 rounded"></div><span>Today</span></div>
        <div class="flex items-center gap-2"><div class="w-4 h-4 bg-gray-200 rounded"></div><span>No Content</span></div>
        <div class="flex items-center gap-2"><i class="fas fa-play-circle text-green-500"></i><span>Video</span></div>
        <div class="flex items-center gap-2"><i class="fas fa-file-alt text-amber-500"></i><span>Document</span></div>
    </div>
</div>

<!-- Day Modal -->
<div id="dayModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
        <div class="bg-gradient-to-r from-blue-600 to-blue-800 p-5 rounded-t-2xl sticky top-0 flex justify-between">
            <h3 class="text-white font-bold text-xl">Content for <span id="selectedDateDisplay" class="text-yellow-300"></span></h3>
            <button onclick="closeModal('dayModal')" class="text-white text-2xl">&times;</button>
        </div>
        <div id="modalContent" class="p-6">
            <div id="existingContent" class="mb-6"></div>
            <div class="border-t pt-4">
                <h4 class="font-semibold mb-3"><i class="fas fa-plus-circle text-green-500"></i> Add New Content</h4>
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-green-50 border border-green-200 rounded-xl p-3 cursor-pointer text-center hover:shadow-md" onclick="closeModal('dayModal'); setTimeout(() => openModal('uploadModal'), 100)">
                        <i class="fab fa-youtube text-green-500 text-2xl"></i>
                        <div class="text-sm font-medium text-green-700">YouTube Link</div>
                    </div>
                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 cursor-pointer text-center hover:shadow-md" onclick="closeModal('dayModal'); setTimeout(() => openModal('materialModal'), 100)">
                        <i class="fas fa-file-alt text-amber-500 text-2xl"></i>
                        <div class="text-sm font-medium text-amber-700">Upload File</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="p-4 border-t"><button onclick="closeModal('dayModal')" class="w-full bg-gray-200 py-2 rounded-xl">Close</button></div>
    </div>
</div>

<!-- Upload YouTube Link Modal -->
<div id="uploadModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full">
        <div class="bg-green-600 p-4 rounded-t-2xl flex justify-between">
            <h3 class="text-white font-bold text-xl"><i class="fab fa-youtube"></i> Add YouTube Video</h3>
            <button onclick="closeModal('uploadModal')" class="text-white text-2xl">&times;</button>
        </div>
        <form method="POST" class="p-5">
            <input type="hidden" name="session_date" id="upload_session_date">
            <input type="text" name="title" placeholder="Video Title" class="w-full p-3 border rounded-xl mb-3" required>
            <textarea name="description" rows="3" placeholder="Description" class="w-full p-3 border rounded-xl mb-3"></textarea>
            <input type="url" name="video_url" placeholder="YouTube URL" class="w-full p-3 border rounded-xl mb-3" required>
            <button type="submit" name="upload_video" class="w-full bg-green-600 text-white py-3 rounded-xl font-semibold">Add Video</button>
        </form>
    </div>
</div>

<!-- Upload Material Modal -->
<div id="materialModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full">
        <div class="bg-amber-600 p-4 rounded-t-2xl flex justify-between">
            <h3 class="text-white font-bold text-xl"><i class="fas fa-file-alt"></i> Upload Material</h3>
            <button onclick="closeModal('materialModal')" class="text-white text-2xl">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data" class="p-5">
            <input type="hidden" name="session_date" id="material_session_date">
            <input type="text" name="title" placeholder="Material Title" class="w-full p-3 border rounded-xl mb-3" required>
            <textarea name="description" rows="3" placeholder="Description" class="w-full p-3 border rounded-xl mb-3"></textarea>
            
            <div class="mb-3">
                <label class="block text-gray-700 font-medium mb-2">Upload File from Device</label>
                <input type="file" name="material_file" accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.jpg,.jpeg,.png,.zip,.xls,.xlsx" class="w-full p-2 border rounded-xl">
                <p class="text-xs text-gray-500 mt-1">Allowed: PDF, DOC, DOCX, PPT, PPTX, TXT, JPG, PNG, ZIP, XLS, XLSX</p>
            </div>
            
            <div class="relative my-3">
                <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-300"></div></div>
                <div class="relative flex justify-center text-sm"><span class="px-2 bg-white text-gray-500">OR</span></div>
            </div>
            
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Or Enter Document URL</label>
                <input type="url" name="material_url" placeholder="https://drive.google.com/..." class="w-full p-3 border rounded-xl">
            </div>
            
            <button type="submit" name="upload_material" class="w-full bg-amber-600 hover:bg-amber-700 text-white py-3 rounded-xl font-semibold transition">Upload Material</button>
        </form>
    </div>
</div>

<script>
// All sessions data
const allSessions = <?php echo json_encode($all_sessions); ?>;
let currentDate = '';

function openDayModal(date) {
    currentDate = date;
    document.getElementById('selectedDateDisplay').innerText = date;
    document.getElementById('dayModal').style.display = 'flex';
    
    document.getElementById('upload_session_date').value = date;
    document.getElementById('material_session_date').value = date;
    
    const classes = allSessions[date] || [];
    const container = document.getElementById('existingContent');
    
    if (classes.length === 0) {
        container.innerHTML = '<div class="text-center py-8 bg-gray-50 rounded-lg"><i class="fas fa-calendar-day text-4xl text-gray-300 mb-2"></i><p class="text-gray-500">No content scheduled for this day. Use the buttons below to add content.</p></div>';
        return;
    }
    
    let html = '<h4 class="font-semibold mb-3"><i class="fas fa-list"></i> Existing Content (' + classes.length + ')</h4><div class="space-y-4">';
    
    for (const cls of classes) {
        let icon = '', bg = '', type = '', action = '';
        
        if (cls.class_type === 'recorded') {
            icon = '<i class="fas fa-play-circle text-green-500"></i>';
            bg = 'bg-green-50 border-green-200';
            type = 'Video';
            let url = cls.video_url;
            if (url && !url.startsWith('http')) url = '../' + url;
            if (url) action = '<a href="' + url + '" target="_blank" class="inline-block mt-2 text-white bg-green-600 px-3 py-1 rounded-lg text-xs">Watch →</a>';
        } else if (cls.class_type === 'material') {
            icon = '<i class="fas fa-file-alt text-amber-500"></i>';
            bg = 'bg-amber-50 border-amber-200';
            type = 'Document';
            let url = cls.video_url;
            if (url && !url.startsWith('http')) url = '../' + url;
            if (url) action = '<a href="' + url + '" target="_blank" class="inline-block mt-2 text-white bg-amber-600 px-3 py-1 rounded-lg text-xs">View →</a>';
        }
        
        html += '<div class="border ' + bg + ' rounded-lg p-4" id="content_wrapper_' + cls.session_id + '">' +
            '<div class="flex justify-between">' +
                '<div class="flex-1">' +
                    '<div class="flex items-center gap-2 flex-wrap">' + icon + '<span class="font-medium">' + escapeHtml(cls.title) + '</span><span class="text-xs px-2 py-0.5 rounded-full bg-gray-200">' + type + '</span>' +
                    (cls.submission_count > 0 ? '<span class="text-xs bg-purple-100 text-purple-700 px-2 py-0.5 rounded-full ml-2"><i class="fas fa-star"></i> ' + cls.submission_count + ' submissions</span>' : '') +
                    (cls.graded_count > 0 ? '<span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded-full ml-2"><i class="fas fa-check-circle"></i> ' + cls.graded_count + ' graded</span>' : '') +
                    '</div>' +
                    (cls.description ? '<p class="text-sm text-gray-600 mt-1">' + escapeHtml(cls.description) + '</p>' : '') +
                    action +
                    '<div id="submissions_' + cls.session_id + '" class="mt-3"></div>' +
                '</div>' +
                '<div class="text-right ml-2">' +
                    '<a href="?id=<?php echo $course_id; ?>&month=<?php echo $selected_month; ?>&year=<?php echo $selected_year; ?>&delete_class=' + cls.session_id + '" class="text-red-500" onclick="return confirm(\'Delete this item?\')"><i class="fas fa-trash-alt"></i></a>' +
                '</div>' +
            '</div>' +
        '</div>';
    }
    
    html += '</div>';
    container.innerHTML = html;
    
    // Load submissions for each session
    for (const cls of classes) {
        loadSubmissions(cls.session_id);
    }
}

function loadSubmissions(sessionId) {
    const container = document.getElementById('submissions_' + sessionId);
    if (!container) return;
    
    fetch('../api/get_submissions.php?session_id=' + sessionId + '&t=' + Date.now())
        .then(res => res.json())
        .then(data => {
            if (!data.success || !data.submissions || data.submissions.length === 0) {
                container.innerHTML = '<div class="mt-3 text-center text-gray-500 text-sm py-2">No submissions yet.</div>';
                return;
            }
            
            let html = '<div class="mt-3 border-t pt-3"><h5 class="font-medium text-gray-700 mb-2">Student Submissions (' + data.submissions.length + ')</h5>';
            
            for (const sub of data.submissions) {
                let gradeColor = sub.grade >= 70 ? 'text-green-600' : (sub.grade >= 50 ? 'text-yellow-600' : 'text-red-600');
                
                html += '<div class="submission-card bg-white rounded-lg p-3 mb-2 border">';
                html += '<div class="flex justify-between flex-wrap">';
                html += '<strong><i class="fas fa-user-graduate text-purple-500"></i> ' + escapeHtml(sub.full_name) + '</strong>';
                html += '<span class="text-xs text-gray-500">Submitted: ' + new Date(sub.submitted_at).toLocaleString() + '</span>';
                html += '</div>';
                
                if (sub.submission_text) {
                    html += '<p class="text-sm text-gray-600 mt-2"><strong>Note:</strong> ' + escapeHtml(sub.submission_text) + '</p>';
                }
                
                if (sub.file_path) {
                    let fileUrl = '../' + sub.file_path;
                    let fileName = sub.file_path.split('/').pop();
                    html += '<a href="' + fileUrl + '" target="_blank" class="text-blue-600 text-sm mt-2 inline-block"><i class="fas fa-download"></i> Download: ' + escapeHtml(fileName) + '</a>';
                }
                
                if (sub.grade) {
                    html += '<div class="mt-2 pt-2 border-t">';
                    html += '<span class="text-sm font-medium"><i class="fas fa-star text-purple-500"></i> Grade: <span class="' + gradeColor + ' font-bold">' + sub.grade + '%</span></span>';
                    if (sub.feedback) {
                        html += '<p class="text-sm text-gray-600 mt-1"><strong>Feedback:</strong> ' + escapeHtml(sub.feedback) + '</p>';
                    }
                    html += '</div>';
                } else {
                    html += '<form method="POST" class="mt-2 pt-2 border-t" onsubmit="submitGrade(this, ' + sub.submission_id + '); return false;">';
                    html += '<input type="hidden" name="grade_submission" value="1">';
                    html += '<input type="hidden" name="submission_id" value="' + sub.submission_id + '">';
                    html += '<div class="flex flex-wrap gap-2 items-center">';
                    html += '<input type="number" name="grade" step="1" min="0" max="100" placeholder="Grade %" class="w-24 p-2 border rounded text-sm" required>';
                    html += '<input type="text" name="feedback" placeholder="Feedback" class="flex-1 p-2 border rounded text-sm">';
                    html += '<button type="submit" class="bg-purple-600 hover:bg-purple-700 text-white px-3 py-2 rounded text-sm"><i class="fas fa-save"></i> Save</button>';
                    html += '</div></form>';
                }
                html += '</div>';
            }
            html += '</div>';
            container.innerHTML = html;
        })
        .catch(err => {
            console.error('Error:', err);
            container.innerHTML = '<div class="mt-3 text-red-500 text-sm">Error loading submissions.</div>';
        });
}

function submitGrade(form, submissionId) {
    const formData = new FormData(form);
    const grade = formData.get('grade');
    
    if (!grade) {
        alert('Please enter a grade');
        return false;
    }
    
    fetch(window.location.href, {
        method: 'POST',
        body: new URLSearchParams(new FormData(form))
    })
    .then(() => location.reload())
    .catch(err => {
        console.error('Error:', err);
        alert('Error saving grade');
    });
    
    return false;
}

function openModal(modalId) {
    document.getElementById(modalId).style.display = 'flex';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>]/g, function(m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        return m;
    });
}

window.onclick = function(e) {
    if (e.target.classList && e.target.classList.contains('fixed')) {
        e.target.style.display = 'none';
    }
}
</script>

<button onclick="history.back()" class="fixed bottom-5 left-5 z-50 bg-blue-700 hover:bg-blue-800 text-white px-4 py-2 rounded-xl shadow-lg text-sm">
    <i class="fas fa-arrow-left mr-2"></i>Back
</button>
</body>
</html>
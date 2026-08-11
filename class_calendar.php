<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainee')) {
    redirect('../login.php');
}

$trainee_id = $_SESSION['user_id'];
$display_name = htmlspecialchars($_SESSION['name'] ?? 'Trainee', ENT_QUOTES, 'UTF-8');

// Check if assignment_submissions table exists
$submissions_table_exists = mysqli_query($conn, "SHOW TABLES LIKE 'assignment_submissions'");
$has_submissions_table = mysqli_num_rows($submissions_table_exists) > 0;

// Handle assignment submission
if ($has_submissions_table && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_assignment'])) {
    $session_id = (int)$_POST['session_id'];
    $submission_text = mysqli_real_escape_string($conn, $_POST['submission_text'] ?? '');
    $file_path = '';
    
    if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] == 0) {
        $upload_dir = '../uploads/submissions/';
        if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $file = $_FILES['submission_file'];
        $original_name = $file['name'];
        $file_ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'jpg', 'jpeg', 'png', 'zip', 'xls', 'xlsx'];
        
        if (in_array($file_ext, $allowed)) {
            $safe_name = time() . '_' . $trainee_id . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $original_name);
            $file_path = $upload_dir . $safe_name;
            if (move_uploaded_file($file['tmp_name'], $file_path)) {
                $file_path = 'uploads/submissions/' . $safe_name;
            }
        }
    }
    
    $check = mysqli_query($conn, "SELECT * FROM assignment_submissions WHERE session_id = $session_id AND trainee_id = $trainee_id");
    if (mysqli_num_rows($check) > 0) {
        mysqli_query($conn, "UPDATE assignment_submissions SET submission_text = '$submission_text', file_path = '$file_path', submitted_at = NOW() WHERE session_id = $session_id AND trainee_id = $trainee_id");
        $_SESSION['success'] = "Assignment updated successfully!";
    } else {
        mysqli_query($conn, "INSERT INTO assignment_submissions (session_id, trainee_id, submission_text, file_path) VALUES ($session_id, $trainee_id, '$submission_text', '$file_path')");
        $_SESSION['success'] = "Assignment submitted successfully!";
    }
    header("Location: class_calendar.php?date=" . urlencode($_POST['submission_date']));
    exit();
}

// Get user barcode
$user_query = mysqli_query($conn, "SELECT barcode FROM users WHERE user_id = $trainee_id");
$user_data = mysqli_fetch_assoc($user_query);
$user_barcode = $user_data['barcode'] ?? '';

// Get the trainee's enrolled course
$enrolled_course = mysqli_query($conn, "
    SELECT c.course_id, c.course_name, c.duration
    FROM registrations r
    JOIN courses c ON r.course_id = c.course_id
    WHERE r.trainee_id = $trainee_id AND r.status = 'approved'
    LIMIT 1
");

$selected_course = 0;
$course_name = '';
$course_duration = '';

if (mysqli_num_rows($enrolled_course) > 0) {
    $course = mysqli_fetch_assoc($enrolled_course);
    $selected_course = $course['course_id'];
    $course_name = $course['course_name'];
    $course_duration = $course['duration'] ?? '';
}

$selected_month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$today = date('Y-m-d');

// Generate calendar with all class sessions
function getCalendarDays($year, $month, $conn, $course_id, $today, $trainee_id, $has_submissions_table) {
    $firstDay = mktime(0, 0, 0, $month, 1, $year);
    $daysInMonth = date('t', $firstDay);
    $startDayOfWeek = date('N', $firstDay);
    
    $calendar = [];
    $week = [];
    
    for ($i = 1; $i < $startDayOfWeek; $i++) {
        $week[] = null;
    }
    
    $classes = [];
    if ($course_id > 0) {
        $class_query = mysqli_query($conn, "
            SELECT cs.*, 
                   DAY(cs.session_date) as day_num,
                   DATE(cs.session_date) as session_date_only
            FROM class_sessions cs
            WHERE cs.course_id = $course_id 
            AND MONTH(cs.session_date) = $month 
            AND YEAR(cs.session_date) = $year
            ORDER BY cs.session_date ASC
        ");
        
        if ($class_query && mysqli_num_rows($class_query) > 0) {
            while ($row = mysqli_fetch_assoc($class_query)) {
                $dayNum = (int)$row['day_num'];
                if (!isset($classes[$dayNum])) {
                    $classes[$dayNum] = [];
                }
                
                if ($has_submissions_table) {
                    $sub_check = mysqli_query($conn, "SELECT submission_id, grade FROM assignment_submissions WHERE session_id = {$row['session_id']} AND trainee_id = $trainee_id");
                    if ($sub_check && mysqli_num_rows($sub_check) > 0) {
                        $sub_data = mysqli_fetch_assoc($sub_check);
                        $row['has_submitted'] = true;
                        $row['grade'] = $sub_data['grade'] ?? null;
                    } else {
                        $row['has_submitted'] = false;
                        $row['grade'] = null;
                    }
                } else {
                    $row['has_submitted'] = false;
                    $row['grade'] = null;
                }
                
                $classes[$dayNum][] = $row;
            }
        }
    }
    
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $hasClass = isset($classes[$day]);
        $classCount = $hasClass ? count($classes[$day]) : 0;
        $isToday = ($day == date('j') && $month == date('n') && $year == date('Y'));
        
        if ($hasClass) {
            $bgColor = '#2563eb';
            $textColor = 'white';
        } else {
            if ($isToday) {
                $bgColor = '#f59e0b';
                $textColor = 'white';
            } else {
                $bgColor = '#f3f4f6';
                $textColor = '#6b7280';
            }
        }
        
        $week[] = [
            'day' => $day,
            'date' => $date,
            'has_class' => $hasClass,
            'class_count' => $classCount,
            'is_today' => $isToday,
            'classes' => $classes[$day] ?? [],
            'bgColor' => $bgColor,
            'textColor' => $textColor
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

$calendar = getCalendarDays($selected_year, $selected_month, $conn, $selected_course, $today, $trainee_id, $has_submissions_table);
$monthNames = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

// Get selected date content
$selected_date = isset($_GET['date']) ? $_GET['date'] : '';
$selected_date_classes = [];
if ($selected_date && $selected_course > 0) {
    $date_query = mysqli_query($conn, "
        SELECT cs.* 
        FROM class_sessions cs
        WHERE cs.course_id = $selected_course AND cs.session_date = '$selected_date'
        ORDER BY cs.created_at ASC
    ");
    while ($row = mysqli_fetch_assoc($date_query)) {
        if ($has_submissions_table) {
            $sub_check = mysqli_query($conn, "SELECT submission_id, submission_text, file_path, grade, feedback FROM assignment_submissions WHERE session_id = {$row['session_id']} AND trainee_id = $trainee_id");
            if ($sub_check && mysqli_num_rows($sub_check) > 0) {
                $sub_data = mysqli_fetch_assoc($sub_check);
                $row['has_submitted'] = true;
                $row['submission_text'] = $sub_data['submission_text'];
                $row['file_path'] = $sub_data['file_path'];
                $row['grade'] = $sub_data['grade'];
                $row['feedback'] = $sub_data['feedback'];
            } else {
                $row['has_submitted'] = false;
                $row['submission_text'] = '';
                $row['file_path'] = '';
                $row['grade'] = null;
                $row['feedback'] = '';
            }
        }
        $selected_date_classes[] = $row;
    }
}

// Check total classes for this course
$total_classes = 0;
if ($selected_course > 0) {
    $class_count_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM class_sessions WHERE course_id = $selected_course");
    if ($class_count_query) {
        $total_classes = mysqli_fetch_assoc($class_count_query)['count'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Class Calendar - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .calendar-day { transition: all 0.2s ease; cursor: pointer; min-height: 95px; display: flex; flex-direction: column; align-items: center; justify-content: center; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .calendar-day:hover { transform: scale(1.02); box-shadow: 0 10px 20px rgba(0,0,0,0.15); }
        .day-number { font-size: 1.5rem; font-weight: bold; }
        @media (max-width: 768px) { .calendar-day { min-height: 70px; } .day-number { font-size: 1.2rem; } }
        
        .sidebar { background: linear-gradient(135deg, #0a2b4e 0%, #1a3a6e 50%, #0a2b4e 100%); width: 280px; transition: transform 0.3s ease; }
        .sidebar a.active { background: linear-gradient(90deg, #2c5aa0 0%, #1e4a8a 100%); color: white; border-left: 3px solid #60a5fa; }
        .sidebar a:not(.active):hover { background: linear-gradient(90deg, #1e3a5f 0%, #153054 100%); color: white; border-left: 3px solid #93c5fd; }
        .logo-metallic { background: linear-gradient(135deg, #e8e8e8 0%, #c0c0c0 25%, #f0f0f0 50%, #a0a0a0 75%, #d0d0d0 100%); }
        
        .mobile-menu-btn { display: none; position: fixed; top: 15px; left: 15px; z-index: 1001; background: #1e40af; color: white; border: none; border-radius: 10px; padding: 12px; cursor: pointer; }
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; }
        
        @media (max-width: 768px) { .mobile-menu-btn { display: block; } .sidebar { position: fixed; left: -280px; top: 0; height: 100%; z-index: 1000; transition: left 0.3s ease; width: 280px; } .sidebar.open { left: 0; } .sidebar-overlay.active { display: block; } .main-content { width: 100%; padding: 70px 12px 12px 12px; } }
        @media (min-width: 769px) { .sidebar { position: relative !important; left: 0 !important; width: 280px !important; } .main-content { width: calc(100% - 280px) !important; padding: 20px !important; } }
        
        video { max-width: 100%; border-radius: 8px; margin-top: 10px; }
        .submitted-badge { background: #10b981; color: white; font-size: 10px; padding: 2px 6px; border-radius: 20px; }
        .graded-badge { background: #8b5cf6; color: white; font-size: 10px; padding: 2px 6px; border-radius: 20px; }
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
                <div><span class="text-xl font-bold text-white">Sanwecka <span class="text-cyan-300">TMS</span></span><p class="text-xs text-blue-300 mt-0.5">Trainee Portal</p></div>
            </div>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-tachometer-alt w-5 h-5"></i><span>Dashboard</span></a>
            <a href="class_calendar.php" class="active flex items-center space-x-3 px-4 py-3 rounded-lg text-white font-medium"><i class="fas fa-calendar-alt w-5 h-5"></i><span>Class Calendar</span></a>
            <a href="my_attendance.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-calendar-check w-5 h-5"></i><span>My Attendance</span></a>
            <a href="payments.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-credit-card w-5 h-5"></i><span>Payments</span></a>
            <a href="messages.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-comments w-5 h-5"></i><span>Messages</span></a>
            <div class="pt-6 mt-6 border-t border-blue-700/50"><a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-red-300 hover:bg-red-800/30"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a></div>
        </nav>
        <div class="p-5 border-t border-blue-700/50 text-xs text-blue-400"><i class="fas fa-shield-alt mr-1"></i> Secure Trainee Portal</div>
    </aside>

    <main class="main-content flex-1 overflow-y-auto bg-gray-50">
        <div class="p-4 md:p-6">
            <div class="bg-white rounded-xl shadow-sm p-4 mb-4">
                <h1 class="text-xl font-bold"><i class="fas fa-calendar-alt text-blue-600 mr-2"></i> Class Calendar</h1>
                <p class="text-gray-500 text-sm">Viewing schedule for: <strong class="text-blue-600"><?php echo htmlspecialchars($course_name); ?></strong></p>
                <?php if($total_classes > 0): ?>
                <p class="text-xs text-green-600 mt-1"><i class="fas fa-check-circle"></i> <?php echo $total_classes; ?> lesson(s) available in this course</p>
                <?php else: ?>
                <p class="text-xs text-yellow-600 mt-1"><i class="fas fa-info-circle"></i> No lessons uploaded yet. Check back later.</p>
                <?php endif; ?>
                <p class="text-gray-400 text-xs mt-1">Welcome, <?php echo $display_name; ?></p>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg mb-4">✅ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>

            <!-- Calendar Navigation -->
            <div class="bg-white rounded-xl shadow-sm p-4 mb-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex gap-2">
                        <a href="?month=<?php echo $selected_month-1 <= 0 ? 12 : $selected_month-1; ?>&year=<?php echo $selected_month-1 <= 0 ? $selected_year-1 : $selected_year; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm"><i class="fas fa-chevron-left"></i> Prev</a>
                        <a href="?month=<?php echo date('n'); ?>&year=<?php echo date('Y'); ?>" class="bg-blue-600 text-white hover:bg-blue-700 px-4 py-2 rounded-lg text-sm">Today</a>
                        <a href="?month=<?php echo $selected_month+1 > 12 ? 1 : $selected_month+1; ?>&year=<?php echo $selected_month+1 > 12 ? $selected_year+1 : $selected_year; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm">Next <i class="fas fa-chevron-right"></i></a>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800"><?php echo $monthNames[$selected_month] . ' ' . $selected_year; ?></h2>
                </div>
            </div>

            <!-- Calendar Grid -->
            <div class="bg-white rounded-xl shadow-sm p-4 mb-6 overflow-x-auto">
                <div class="grid grid-cols-7 gap-2 mb-3 min-w-[600px]">
                    <div class="text-center font-bold text-gray-600 py-2 bg-gray-100 rounded-lg">Mon</div>
                    <div class="text-center font-bold text-gray-600 py-2 bg-gray-100 rounded-lg">Tue</div>
                    <div class="text-center font-bold text-gray-600 py-2 bg-gray-100 rounded-lg">Wed</div>
                    <div class="text-center font-bold text-gray-600 py-2 bg-gray-100 rounded-lg">Thu</div>
                    <div class="text-center font-bold text-gray-600 py-2 bg-gray-100 rounded-lg">Fri</div>
                    <div class="text-center font-bold text-gray-600 py-2 bg-gray-100 rounded-lg">Sat</div>
                    <div class="text-center font-bold text-gray-600 py-2 bg-gray-100 rounded-lg">Sun</div>
                </div>
                
                <div class="grid grid-cols-7 gap-2 min-w-[600px]">
                    <?php foreach($calendar as $week): ?>
                        <?php foreach($week as $day): ?>
                            <?php if ($day === null): ?>
                                <div class="bg-gray-100 p-3 text-center rounded-lg opacity-50" style="min-height: 95px;"></div>
                            <?php else: ?>
                                <div onclick="window.location.href='?date=<?php echo $day['date']; ?>&month=<?php echo $selected_month; ?>&year=<?php echo $selected_year; ?>'" 
                                     class="calendar-day p-2 text-center cursor-pointer shadow-sm"
                                     style="background-color: <?php echo $day['bgColor']; ?>; color: <?php echo $day['textColor']; ?>; min-height: 95px;">
                                    <div class="day-number"><?php echo $day['day']; ?></div>
                                    <?php if ($day['has_class']): ?>
                                        <div class="text-xs mt-1 font-normal"><i class="fas fa-play-circle"></i> <?php echo $day['class_count']; ?></div>
                                    <?php endif; ?>
                                    <?php if ($day['is_today'] && !$day['has_class']): ?>
                                        <div class="text-xs mt-1 font-normal">Today</div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Selected Date Content & Submission Form -->
            <?php if ($selected_date): ?>
                <?php if (!empty($selected_date_classes)): ?>
                <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
                    <div class="bg-gradient-to-r from-blue-600 to-purple-600 px-5 py-3">
                        <h3 class="text-white font-semibold"><i class="fas fa-calendar-day mr-2"></i> Content for <?php echo date('F j, Y', strtotime($selected_date)); ?></h3>
                    </div>
                    <div class="p-5 space-y-4">
                        <?php foreach($selected_date_classes as $class): ?>
                            <div class="border rounded-lg p-4 <?php echo $class['has_submitted'] ? 'bg-green-50 border-green-200' : 'bg-white'; ?>">
                                <div class="flex justify-between items-start mb-2 flex-wrap gap-2">
                                    <div>
                                        <h4 class="font-bold text-gray-800">
                                            <?php echo htmlspecialchars($class['title']); ?>
                                            <?php if($class['class_type'] == 'recorded'): ?>
                                                <span class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded-full ml-2">Video</span>
                                            <?php elseif($class['class_type'] == 'material'): ?>
                                                <span class="text-xs bg-amber-100 text-amber-700 px-2 py-1 rounded-full ml-2">Material</span>
                                            <?php endif; ?>
                                        </h4>
                                        <?php if($class['description']): ?>
                                            <p class="text-sm text-gray-600 mt-1"><?php echo nl2br(htmlspecialchars($class['description'])); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <?php if($class['has_submitted']): ?>
                                        <span class="submitted-badge"><i class="fas fa-check-circle"></i> Submitted</span>
                                    <?php endif; ?>
                                    <?php if($class['grade']): ?>
                                        <span class="graded-badge"><i class="fas fa-star"></i> Grade: <?php echo $class['grade']; ?>%</span>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Content Display -->
                                <?php if($class['video_url']): 
                                    $url = $class['video_url'];
                                    if (!preg_match('/^https?:\/\//', $url)) $url = '../' . $url;
                                    
                                    if(strpos($url, 'youtube.com') !== false || strpos($url, 'youtu.be') !== false):
                                        $video_id = '';
                                        if(preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&]+)/', $url, $matches)) {
                                            $video_id = $matches[1];
                                            echo '<div class="mt-3 aspect-video"><iframe class="w-full h-full rounded-lg" src="https://www.youtube.com/embed/' . $video_id . '" frameborder="0" allowfullscreen></iframe></div>';
                                        } else {
                                            echo '<a href="' . $url . '" target="_blank" class="inline-block mt-3 bg-blue-600 text-white px-4 py-2 rounded-lg text-center">View Content →</a>';
                                        }
                                    elseif(preg_match('/\.(mp4|webm|mov)$/i', $url)):
                                        echo '<video controls class="mt-3 w-full rounded-lg"><source src="' . $url . '"></video>';
                                    else:
                                        echo '<a href="' . $url . '" target="_blank" class="inline-block mt-3 bg-amber-600 text-white px-4 py-2 rounded-lg text-center"><i class="fas fa-download"></i> Download Material</a>';
                                    endif;
                                endif; ?>
                                
                                <!-- Assignment Submission Form -->
                                <?php if($has_submissions_table): ?>
                                <div class="mt-4 pt-3 border-t">
                                    <h5 class="font-medium text-gray-700 mb-2"><i class="fas fa-paper-plane text-blue-500"></i> Submit Your Work</h5>
                                    <form method="POST" enctype="multipart/form-data" class="space-y-3">
                                        <input type="hidden" name="submit_assignment" value="1">
                                        <input type="hidden" name="session_id" value="<?php echo $class['session_id']; ?>">
                                        <input type="hidden" name="submission_date" value="<?php echo $selected_date; ?>">
                                        
                                        <textarea name="submission_text" rows="3" class="w-full p-3 border rounded-lg focus:ring-2 focus:ring-blue-500" placeholder="Add your comments or notes about this assignment..."><?php echo htmlspecialchars($class['submission_text'] ?? ''); ?></textarea>
                                        
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Upload File (Optional)</label>
                                            <input type="file" name="submission_file" accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.jpg,.jpeg,.png,.zip" class="w-full p-2 border rounded-lg">
                                            <p class="text-xs text-gray-500 mt-1">Supported: PDF, DOC, DOCX, PPT, PPTX, TXT, JPG, PNG, ZIP (Max 20MB)</p>
                                        </div>
                                        
                                        <?php if($class['feedback']): ?>
                                        <div class="bg-purple-50 border border-purple-200 rounded-lg p-3">
                                            <p class="text-sm font-medium text-purple-700"><i class="fas fa-comment-dots"></i> Trainer Feedback:</p>
                                            <p class="text-sm text-gray-700 mt-1"><?php echo nl2br(htmlspecialchars($class['feedback'])); ?></p>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition">
                                            <i class="fas fa-upload"></i> <?php echo $class['has_submitted'] ? 'Update Submission' : 'Submit Assignment'; ?>
                                        </button>
                                    </form>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="bg-white rounded-xl shadow-sm p-8 text-center">
                    <i class="fas fa-calendar-day text-5xl text-gray-300 mb-3"></i>
                    <p class="text-gray-500">No content scheduled for <?php echo date('F j, Y', strtotime($selected_date)); ?></p>
                    <p class="text-gray-400 text-sm mt-1">Check back later for updates from your trainer.</p>
                </div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Legend -->
            <div class="bg-white rounded-xl shadow-sm p-4">
                <h3 class="font-semibold text-gray-800 mb-2 text-sm">Legend</h3>
                <div class="flex flex-wrap gap-4 text-sm">
                    <div class="flex items-center gap-2"><div class="w-5 h-5 rounded" style="background-color: #2563eb;"></div><span>Has Content</span></div>
                    <div class="flex items-center gap-2"><div class="w-5 h-5 bg-gray-200 border rounded"></div><span>No Content</span></div>
                    <div class="flex items-center gap-2"><div class="w-5 h-5 border-2 border-orange-500 rounded"></div><span>Today</span></div>
                    <?php if($has_submissions_table): ?>
                    <div class="flex items-center gap-2"><i class="fas fa-check-circle text-green-600"></i><span>Submitted</span></div>
                    <div class="flex items-center gap-2"><i class="fas fa-star text-purple-600"></i><span>Graded</span></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
function toggleSidebar() { document.querySelector('.sidebar').classList.toggle('open'); document.querySelector('.sidebar-overlay').classList.toggle('active'); }
function closeSidebar() { document.querySelector('.sidebar').classList.remove('open'); document.querySelector('.sidebar-overlay').classList.remove('active'); }
window.addEventListener('resize', function() { if (window.innerWidth > 768) closeSidebar(); });
</script>
<button onclick="history.back()" class="fixed bottom-3 left-3 z-50 bg-blue-700 text-white px-2 py-1 rounded-lg shadow-lg text-xs">← Back</button>
</body>
</html>
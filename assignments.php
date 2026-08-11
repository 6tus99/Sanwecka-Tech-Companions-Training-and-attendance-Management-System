<?php
require_once '../includes/config.php';
require_once '../includes/email_config.php';

if (!isLoggedIn() || !hasRole('manager')) redirect('../login.php');

// ========== ADD NEW TRAINER ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_trainer'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $specialization = mysqli_real_escape_string($conn, $_POST['specialization']);
    
    // Check if email already exists
    $check = mysqli_query($conn, "SELECT user_id FROM users WHERE email = '$email'");
    if (mysqli_num_rows($check) > 0) {
        $_SESSION['error'] = "❌ Email already registered!";
    } else {
        // Generate temporary password
        $temp_password = bin2hex(random_bytes(4));
        $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);
        
        // Insert user as TRAINER
        $query = "INSERT INTO users (full_name, email, password, role, phone, status, first_login) 
                  VALUES ('$full_name', '$email', '$hashed_password', 'trainer', '$phone', 'active', 1)";
        
        if (mysqli_query($conn, $query)) {
            $user_id = mysqli_insert_id($conn);
            
            // Store specialization
            $spec_query = "INSERT INTO trainer_profiles (trainer_id, specialization) VALUES ('$user_id', '$specialization')";
            mysqli_query($conn, $spec_query);
            
            // Send email to trainer
            $login_url = getAppBaseUrl() . '/login.php';
            $subject = "Your Sanwecka Trainer Account";
            $message = "Dear $full_name,\n\n"
                     . "Your trainer account has been created.\n\n"
                     . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                     . "  LOGIN CREDENTIALS\n"
                     . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n"
                     . "📧 Email: $email\n"
                     . "🔑 Temporary Password: $temp_password\n"
                     . "🔗 Login URL: $login_url\n\n"
                     . "📚 Specialization: $specialization\n\n"
                     . "Please login and change your password immediately.\n\n"
                     . "Best regards,\nSanwecka Management";
            
            sendEmailNotification($email, $full_name, $subject, $message);
            
            $_SESSION['success'] = "✅ Trainer added successfully!<br>
                                    📧 Email: $email<br>
                                    🔑 Temporary Password: <strong>$temp_password</strong><br>
                                    📚 Specialization: $specialization";
        } else {
            $_SESSION['error'] = "❌ Failed to add trainer: " . mysqli_error($conn);
        }
    }
    redirect('assignments.php');
}

// ========== ASSIGN TRAINER TO COURSE ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_trainer'])) {
    $course_id = (int)$_POST['course_id'];
    $trainer_id = trim($_POST['trainer_id']); 
    
    $trainer_id = ($trainer_id === '') ? null : (int)$trainer_id;
    $trainer_sql = is_null($trainer_id) ? "NULL" : $trainer_id;

    mysqli_begin_transaction($conn);

    $update_course_ok = mysqli_query($conn, "UPDATE courses SET trainer_id = $trainer_sql WHERE course_id = $course_id");
    $clear_mapping_ok = mysqli_query($conn, "DELETE FROM trainer_courses WHERE course_id = $course_id");
    $set_mapping_ok = true;

    if (!is_null($trainer_id)) {
        $set_mapping_ok = mysqli_query($conn, "INSERT INTO trainer_courses (trainer_id, course_id) VALUES ($trainer_id, $course_id)");
    }

    if ($update_course_ok && $clear_mapping_ok && $set_mapping_ok) {
        mysqli_commit($conn);
        $_SESSION['success'] = is_null($trainer_id) ? "Trainer unassigned successfully!" : "Trainer assigned successfully!";

        // Send notification to the trainer if assigned
        if (!is_null($trainer_id)) {
            $course_name = mysqli_fetch_assoc(mysqli_query($conn, "SELECT course_name FROM courses WHERE course_id = $course_id"))['course_name'] ?? 'a course';
            $sender_id = (int)$_SESSION['user_id'];
            $title = "Course Assignment";
            $message = "You have been assigned to teach the course: $course_name.";
            $type = "Info";

            mysqli_query($conn, "INSERT INTO notifications (sender_id, recipient_id, recipient_role, title, message, type) 
                                 VALUES ($sender_id, $trainer_id, 'trainer', '$title', '$message', '$type')");
        }
    } else {
        mysqli_rollback($conn);
        $_SESSION['error'] = "Failed to assign trainer: " . mysqli_error($conn);
    }
    redirect('assignments.php');
}

// Delete trainer
if (isset($_GET['delete_trainer'])) {
    $trainer_id = (int)$_GET['delete_trainer'];
    mysqli_query($conn, "DELETE FROM trainer_profiles WHERE trainer_id = $trainer_id");
    mysqli_query($conn, "DELETE FROM trainer_courses WHERE trainer_id = $trainer_id");
    mysqli_query($conn, "DELETE FROM users WHERE user_id = $trainer_id AND role = 'trainer'");
    $_SESSION['success'] = "Trainer deleted successfully!";
    redirect('assignments.php');
}

// Fetch all trainers
$trainers_result = mysqli_query($conn, "
    SELECT u.*, tp.specialization 
    FROM users u 
    LEFT JOIN trainer_profiles tp ON u.user_id = tp.trainer_id 
    WHERE u.role = 'trainer' 
    ORDER BY u.full_name
");
$trainers = [];
while($t = mysqli_fetch_assoc($trainers_result)) {
    $trainers[] = $t;
}

// Fetch all courses with their assigned trainer
$courses = mysqli_query($conn, "
    SELECT c.*,
           COALESCE(
               (SELECT tc.trainer_id FROM trainer_courses tc WHERE tc.course_id = c.course_id ORDER BY tc.id DESC LIMIT 1),
               c.trainer_id
           ) AS assigned_trainer_id,
           u.full_name as trainer_name
    FROM courses c 
    LEFT JOIN users u ON u.user_id = COALESCE(
        (SELECT tc2.trainer_id FROM trainer_courses tc2 WHERE tc2.course_id = c.course_id ORDER BY tc2.id DESC LIMIT 1),
        c.trainer_id
    )
    ORDER BY c.course_name
");

// Create trainer_profiles table if not exists
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS trainer_profiles (
    profile_id INT AUTO_INCREMENT PRIMARY KEY,
    trainer_id INT NOT NULL,
    specialization VARCHAR(255),
    FOREIGN KEY (trainer_id) REFERENCES users(user_id) ON DELETE CASCADE
)");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainers & Assignments - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="bg-gray-50 portal-manager page-manager-assignments">
<div class="flex h-screen overflow-hidden">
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
            <a href="registrations.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-clipboard-list w-5 h-5"></i><span>Registrations</span></a>
            <a href="assignments.php" class="active flex items-center space-x-3 px-4 py-3 rounded-xl text-white font-medium"><i class="fas fa-chalkboard-user w-5 h-5"></i><span>Trainers & Assignments</span></a>
            <a href="reports.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-chart-line w-5 h-5"></i><span>Reports</span></a>
            <a href="email_queue.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-envelope w-5 h-5"></i><span>Email Queue</span></a>
            <a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-red-200 hover:bg-red-800 hover:text-white mt-8"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a>
        </nav>
    </aside>

    <main class="flex-1 overflow-y-auto p-8">
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
            <h1 class="text-2xl font-bold text-gray-800">Trainers & Course Assignments</h1>
            <p class="text-gray-500">Welcome, <strong class="text-blue-700"><?php echo htmlspecialchars($_SESSION['name'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-lg mb-4">✅ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-4">❌ <?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            <!-- ========== ADD NEW TRAINER SECTION ========== -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-100 form-card">
                <div class="bg-gradient-to-r from-purple-600 to-indigo-700 px-6 py-4">
                    <h3 class="font-bold text-white text-lg flex items-center gap-2">
                        <i class="fas fa-user-plus"></i> Add New Trainer
                    </h3>
                    <p class="text-purple-200 text-sm mt-1">Create a trainer account</p>
                </div>
                
                <div class="p-6">
                    <form method="POST">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="mb-3">
                                <label class="block text-gray-700 font-medium mb-2 ml-2">Full Name *</label>
                                <input type="text" name="full_name" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-purple-500" placeholder="John Doe" required>
                            </div>
                            <div class="mb-3">
                                <label class="block text-gray-700 font-medium mb-2 ml-2">Email Address *</label>
                                <input type="email" name="email" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-purple-500" placeholder="trainer@email.com" required>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div class="mb-3">
                                <label class="block text-gray-700 font-medium mb-2 ml-2">Phone Number</label>
                                <input type="tel" name="phone" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-purple-500" placeholder="0999 123 456">
                            </div>
                            <div class="mb-3">
                                <label class="block text-gray-700 font-medium mb-2 ml-2">Specialization *</label>
                                <select name="specialization" class="w-full px-4 py-2 border rounded-xl" required>
                                    <option value="">-- Select Specialization --</option>
                                    <option value="Mobile Phone Repair">Mobile Phone Repair</option>
                                    <option value="Computer Repair">Computer Repair</option>
                                    <option value="Solar Installation">Solar Installation</option>
                                    <option value="Electrical Installation">Electrical Installation</option>
                                    <option value="Motorcycle Repair">Motorcycle Repair</option>
                                    <option value="Refrigeration & AC">Refrigeration & AC</option>
                                    <option value="ICT & Programming">ICT & Programming</option>
                                    <option value="Video Production">Video Production</option>
                                    <option value="Graphic Design">Graphic Design</option>
                                </select>
                            </div>
                        </div>
                        
                        <button type="submit" name="add_trainer" class="w-full bg-purple-600 hover:bg-purple-700 text-white font-bold py-3 rounded-xl transition shadow-md flex items-center justify-center gap-2">
                            <i class="fas fa-save"></i> Create Trainer & Send Email
                        </button>
                    </form>
                    
                    <div class="mt-4 p-3 bg-purple-50 rounded-xl">
                        <p class="text-xs text-purple-700 flex items-center gap-2">
                            <i class="fas fa-info-circle"></i> 
                            A temporary password will be generated and emailed to the trainer automatically.
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- ========== TRAINERS LIST ========== -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-100">
                <div class="bg-gradient-to-r from-purple-500 to-indigo-600 px-6 py-4">
                    <h3 class="font-bold text-white text-lg flex items-center gap-2">
                        <i class="fas fa-users"></i> Registered Trainers
                    </h3>
                    <p class="text-purple-100 text-sm mt-1"><?php echo count($trainers); ?> trainer(s) in the system</p>
                </div>
                <div class="overflow-x-auto">
                    <?php if (count($trainers) > 0): ?>
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600">Name</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600">Email</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600">Specialization</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($trainers as $trainer): ?>
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars($trainer['full_name']); ?></td>
                                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($trainer['email']); ?></td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-1 bg-purple-100 text-purple-700 rounded-full text-xs"><?php echo htmlspecialchars($trainer['specialization'] ?? 'Not set'); ?></span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <a href="?delete_trainer=<?php echo $trainer['user_id']; ?>" class="text-red-600 hover:text-red-800 text-sm" onclick="return confirm('Delete this trainer? This will also remove all course assignments.')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="text-center py-12 text-gray-400">
                            <i class="fas fa-chalkboard-user text-5xl mb-3 opacity-30"></i>
                            <p class="text-lg">No trainers added yet</p>
                            <p class="text-sm">Use the form on the left to add trainers</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- ========== COURSE ASSIGNMENTS TABLE ========== -->
        <div class="mt-8 bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-100">
            <div class="bg-gradient-to-r from-blue-600 to-blue-800 px-6 py-4">
                <h3 class="font-bold text-white text-lg flex items-center gap-2">
                    <i class="fas fa-chalkboard-teacher"></i> Assign Trainers to Courses
                </h3>
                <p class="text-blue-200 text-sm mt-1">Select a trainer for each course</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600">Course Name</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600">Duration</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600">Current Trainer</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600">Assign Trainer</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while($c = mysqli_fetch_assoc($courses)): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars($c['course_name'] ?? ''); ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($c['duration'] ?? ''); ?></td>
                            <td class="px-4 py-3">
                                <?php if (!empty($c['trainer_name'])): ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">
                                        <i class="fas fa-user-check mr-1"></i> <?php echo htmlspecialchars($c['trainer_name']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-700">
                                        <i class="fas fa-user-clock mr-1"></i> Unassigned
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <form method="POST" class="flex flex-wrap gap-2 items-center">
                                    <input type="hidden" name="course_id" value="<?php echo htmlspecialchars($c['course_id'] ?? ''); ?>">
                                    <select name="trainer_id" class="w-64 px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                                        <option value="">-- No Trainer --</option>
                                        <?php foreach ($trainers as $t): ?>
                                            <option value="<?php echo htmlspecialchars($t['user_id'] ?? ''); ?>" <?php echo ((int)($c['assigned_trainer_id'] ?? 0) == (int)$t['user_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($t['full_name'] ?? ''); ?> (<?php echo htmlspecialchars($t['specialization'] ?? 'General'); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="assign_trainer" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition">
                                        <i class="fas fa-save"></i> Save
                                    </button>
                                </form>
                             </td>
                         </tr>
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

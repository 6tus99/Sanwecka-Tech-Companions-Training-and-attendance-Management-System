<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('admin')) redirect('../login.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_course'])) {
    $name = mysqli_real_escape_string($conn, $_POST['course_name']);
    $duration = $_POST['duration'];
    $fees = $_POST['fees'];
    $category = $_POST['category'];
    $desc = mysqli_real_escape_string($conn, $_POST['description']);
    
    $query = "INSERT INTO courses (course_name, duration, fees, category, description) VALUES ('$name', '$duration', $fees, '$category', '$desc')";
    if (mysqli_query($conn, $query)) $success = "Course added!";
    else $error = "Failed to add course";
}

if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM courses WHERE course_id=" . $_GET['delete']);
    redirect('courses.php');
}

$courses = mysqli_query($conn, "SELECT * FROM courses ORDER BY category, course_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courses - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="bg-gray-50 portal-admin page-admin-courses">

<div class="flex h-screen overflow-hidden">
    <aside class="w-72 bg-blue-800 shadow-lg flex-shrink-0 overflow-y-auto">
        <div class="px-6 py-7 border-b border-blue-700"><div class="flex items-center space-x-2"><div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center text-blue-800 font-bold text-xl">S</div><span class="text-2xl font-bold text-white">Sanwecka <span class="text-yellow-400">TMS</span></span></div><p class="text-xs text-blue-200 mt-2">Admin Portal</p></div>
        <nav class="px-4 py-6 space-y-1"><a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-home w-5 h-5"></i><span>Home</span></a><a href="users.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-users w-5 h-5"></i><span>Manage Users</span></a><a href="courses.php" class="active flex items-center space-x-3 px-4 py-3 rounded-xl text-white font-medium"><i class="fas fa-book w-5 h-5"></i><span>Manage Courses</span></a><a href="payments.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-credit-card w-5 h-5"></i><span>Payments</span></a><a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-red-200 hover:bg-red-800 hover:text-white mt-8"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a></nav>
    </aside>

    <main class="flex-1 overflow-y-auto p-8">
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6"><h1 class="text-2xl font-bold text-gray-800">Manage Courses</h1></div>
        
        <?php if (isset($success)): ?><div class="bg-green-50 text-green-600 p-3 rounded-lg mb-4">✅ <?php echo $success; ?></div><?php endif; ?>
        <?php if (isset($error)): ?><div class="bg-red-50 text-red-600 p-3 rounded-lg mb-4">❌ <?php echo $error; ?></div><?php endif; ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h3 class="font-semibold text-lg mb-4"><i class="fas fa-plus-circle mr-2 text-blue-600"></i> Add New Course</h3>
                <form method="POST">
                    <div class="mb-3"><input type="text" name="course_name" class="w-full px-4 py-2 border rounded-lg" placeholder="Course Name" required></div>
                    <div class="mb-3"><input type="text" name="duration" class="w-full px-4 py-2 border rounded-lg" placeholder="Duration (e.g., 5 weeks)" required></div>
                    <div class="mb-3"><input type="number" name="fees" class="w-full px-4 py-2 border rounded-lg" placeholder="Fees (MK)" required></div>
                    <div class="mb-3"><select name="category" class="w-full px-4 py-2 border rounded-lg"><option value="5-weeks">5 Weeks</option><option value="6-weeks">6 Weeks</option><option value="4-months">4 Months</option></select></div>
                    <div class="mb-3"><textarea name="description" class="w-full px-4 py-2 border rounded-lg" rows="3" placeholder="Description"></textarea></div>
                    <button type="submit" name="add_course" class="bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-lg transition">Add Course</button>
                </form>
            </div>
            
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <h3 class="font-semibold text-lg p-4 border-b"><i class="fas fa-list mr-2 text-blue-600"></i> All Courses</h3>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50"><tr><th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Course Name</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Duration</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Fees</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Category</th><th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Action</th></tr></thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php while($c = mysqli_fetch_assoc($courses)): ?>
                            <tr><td class="px-4 py-3 font-medium"><?php echo $c['course_name']; ?></td><td class="px-4 py-3"><?php echo $c['duration']; ?></td><td class="px-4 py-3 text-orange-600 font-semibold">MK <?php echo number_format($c['fees'], 0); ?></td><td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full bg-gray-100"><?php echo $c['category']; ?></span></td><td class="px-4 py-3"><a href="?delete=<?php echo $c['course_id']; ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Delete?')">Delete</a></td></tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>
<button id="globalBackBtn" onclick="history.back()" class="fixed bottom-5 left-5 z-50 bg-blue-700 hover:bg-blue-800 text-white px-4 py-2 rounded-xl shadow-lg text-sm font-medium">
    <i class="fas fa-arrow-left mr-2"></i>Back
</button>
</body>
</html>


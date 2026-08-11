<?php
require_once '../includes/config.php';
require_once '../includes/email_config.php';

if (!isLoggedIn() || !hasRole('admin')) redirect('../login.php');

$error = '';
$success = '';

// Add user with temporary password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $is_remote = isset($_POST['is_remote']) ? 1 : 0;
    
    $check = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");
    if (mysqli_num_rows($check) > 0) {
        $error = "Email already exists!";
    } else {
        // Generate temporary password (user will change on first login)
        $temp_password = bin2hex(random_bytes(4));
        $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);
        
        // FIXED: Changed 'phone_number' to 'phone' (your database column name)
        $query = "INSERT INTO users (full_name, email, password, role, phone, is_remote, status, first_login) 
                  VALUES ('$name', '$email', '$hashed_password', '$role', '$phone', '$is_remote', 'active', 1)";
        
        if (mysqli_query($conn, $query)) {
            // Send email with temporary password
            $email_sent = sendAccountCreatedEmail($email, $name, $temp_password, $role);
            
            if ($email_sent) {
                $success = "User created successfully!<br>
                            <strong>Temporary Password: $temp_password</strong><br>
                            An email has been sent to <strong>$email</strong> with login instructions.";
            } else {
                $success = "User created successfully!<br>
                            <strong>Temporary Password: $temp_password</strong><br>
                            <span class='text-yellow-600'>⚠️ Email could not be sent. Please share the password manually.</span>";
            }
        } else {
            $error = "Failed to add user: " . mysqli_error($conn);
        }
    }
}

// Delete user
if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM users WHERE user_id=" . $_GET['delete']);
    redirect('users.php');
}

$users = mysqli_query($conn, "SELECT * FROM users ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="bg-gray-50 portal-admin page-admin-users">

<div class="flex h-screen overflow-hidden">
    <aside class="w-72 bg-blue-800 shadow-lg flex-shrink-0 overflow-y-auto">
        <div class="px-6 py-7 border-b border-blue-700">
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center text-blue-800 font-bold text-xl">S</div>
                <span class="text-2xl font-bold text-white">Sanwecka <span class="text-yellow-400">TMS</span></span>
            </div>
            <p class="text-xs text-blue-200 mt-2">Admin Portal</p>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-home w-5 h-5"></i><span>Home</span></a>
            <a href="users.php" class="active flex items-center space-x-3 px-4 py-3 rounded-xl text-white font-medium"><i class="fas fa-users w-5 h-5"></i><span>Manage Users</span></a>
            <a href="courses.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-book w-5 h-5"></i><span>Manage Courses</span></a>
            <a href="payments.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-blue-100 hover:bg-blue-700"><i class="fas fa-credit-card w-5 h-5"></i><span>Payments</span></a>
            <a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-red-200 hover:bg-red-800 hover:text-white mt-8"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a>
        </nav>
    </aside>

    <main class="flex-1 overflow-y-auto p-8">
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
            <h1 class="text-2xl font-bold text-gray-800">Manage Users</h1>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="bg-green-50 text-green-600 p-3 rounded-lg mb-4">✅ <?php echo $success; ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="bg-red-50 text-red-600 p-3 rounded-lg mb-4">❌ <?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Add User Form -->
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h3 class="font-semibold text-lg mb-4"><i class="fas fa-user-plus mr-2 text-blue-600"></i> Add New Staff</h3>
                <p class="text-sm text-gray-500 mb-4">Create accounts for Managers and Trainers (they will set their own password on first login)</p>
                
                <form method="POST">
                    <div class="mb-3">
                        <input type="text" name="full_name" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" placeholder="Full Name" required>
                    </div>
                    <div class="mb-3">
                        <input type="email" name="email" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" placeholder="Email" required>
                    </div>
                    <div class="mb-3">
                        <input type="text" name="phone" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500" placeholder="Phone">
                    </div>
                    <div class="mb-3">
                        <select name="role" class="w-full px-4 py-2 border rounded-lg">
                            <option value="trainer">Trainer</option>
                            <option value="manager">Manager</option>
                        </select>
                        <p class="text-xs text-gray-400 mt-1">Admins can only be created via database for security</p>
                    </div>
                    <div class="mb-3">
                        <label><input type="checkbox" name="is_remote" value="1"> Remote Worker</label>
                    </div>
                    <button type="submit" name="add_user" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg transition">Create Account & Send Email</button>
                </form>
                
                <div class="mt-4 p-3 bg-blue-50 rounded-lg">
                    <p class="text-xs text-blue-700"><i class="fas fa-info-circle mr-1"></i> 
                        When you create an account, a temporary password will be generated automatically. 
                        An email will be sent to the user with login instructions.
                    </p>
                </div>
            </div>
            
            <!-- Users List -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <h3 class="font-semibold text-lg p-4 border-b"><i class="fas fa-list mr-2 text-blue-600"></i> All Users</h3>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Name</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Email</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Role</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Status</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php while($u = mysqli_fetch_assoc($users)): ?>
                            <tr>
                                <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars($u['full_name']); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars($u['email']); ?></td>
                                <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php 
                                    echo $u['role'] == 'admin' ? 'bg-purple-100 text-purple-700' : 
                                        ($u['role'] == 'manager' ? 'bg-blue-100 text-blue-700' : 
                                        ($u['role'] == 'trainer' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700')); 
                                ?>"><?php echo $u['role']; ?></span></td>
                                <td class="px-4 py-3">
                                    <?php if($u['first_login'] == 1 && $u['role'] != 'trainee'): ?>
                                        <span class="text-xs text-yellow-600">Awaiting password change</span>
                                    <?php else: ?>
                                        <span class="text-xs text-green-600">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <a href="?delete=<?php echo $u['user_id']; ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Delete this user?')">Delete</a>
                                </td>
                            </tr>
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

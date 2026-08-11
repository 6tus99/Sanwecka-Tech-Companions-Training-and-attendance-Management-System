<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainer')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'];

// Fetch announcements for this trainer (announcements relevant to their courses)
$announcements = mysqli_query($conn, "
    SELECT a.*, u.full_name as sender_name,
           CASE WHEN ar.read_id IS NOT NULL THEN 1 ELSE 0 END as is_read
    FROM announcements a
    LEFT JOIN users u ON a.created_by = u.user_id
    LEFT JOIN announcement_reads ar ON a.announcement_id = ar.announcement_id AND ar.user_id = $user_id
    WHERE a.target_type = 'all' 
       OR (a.target_type = 'course' AND a.target_id IN (
           SELECT course_id FROM courses WHERE trainer_id = $user_id
           UNION
           SELECT course_id FROM trainer_courses WHERE trainer_id = $user_id
       ))
    ORDER BY a.created_at DESC
    LIMIT 10
");

// Get courses assigned to this trainer
$assigned_courses = mysqli_query($conn, "
    SELECT c.course_id, c.course_name, c.trainer_id
    FROM courses c
    WHERE c.trainer_id = $user_id
    UNION
    SELECT c.course_id, c.course_name, c.trainer_id
    FROM trainer_courses tc
    JOIN courses c ON tc.course_id = c.course_id
    WHERE tc.trainer_id = $user_id
");

// Create groups ONLY for assigned courses
if ($assigned_courses) {
    while ($course = mysqli_fetch_assoc($assigned_courses)) {
        mysqli_query($conn, "
            INSERT INTO message_groups (course_id, group_name, created_by)
            SELECT {$course['course_id']}, CONCAT('{$course['course_name']}', ' Group'), {$course['trainer_id']}
            WHERE NOT EXISTS (SELECT 1 FROM message_groups WHERE course_id = {$course['course_id']})
        ");
        
        $group_check = mysqli_query($conn, "SELECT group_id FROM message_groups WHERE course_id = {$course['course_id']}");
        if ($group_check && mysqli_num_rows($group_check) > 0) {
            $group = mysqli_fetch_assoc($group_check);
            $group_id = $group['group_id'];
            
            mysqli_query($conn, "INSERT IGNORE INTO message_group_members (group_id, user_id) VALUES ($group_id, $user_id)");
            
            mysqli_query($conn, "
                INSERT IGNORE INTO message_group_members (group_id, user_id)
                SELECT $group_id, r.trainee_id
                FROM registrations r
                WHERE r.course_id = {$course['course_id']} AND r.status = 'approved'
            ");
        }
    }
}

// Get all course groups
$my_groups = mysqli_query($conn, "
    SELECT mg.group_id, mg.group_name, mg.course_id, c.course_name,
           (SELECT COUNT(*) FROM message_group_members WHERE group_id = mg.group_id) as member_count,
           (SELECT message FROM messages WHERE group_id = mg.group_id ORDER BY created_at DESC LIMIT 1) as last_message,
           (SELECT created_at FROM messages WHERE group_id = mg.group_id ORDER BY created_at DESC LIMIT 1) as last_time,
           (SELECT COUNT(*) FROM messages WHERE group_id = mg.group_id AND is_read = 0 AND sender_id != $user_id) as unread_count
    FROM message_groups mg
    JOIN message_group_members mgm ON mg.group_id = mgm.group_id
    JOIN courses c ON mg.course_id = c.course_id
    WHERE mgm.user_id = $user_id
    GROUP BY mg.group_id
    ORDER BY last_time DESC
");

// Get direct conversations with trainees
$direct_chats = mysqli_query($conn, "
    SELECT DISTINCT 
        u.user_id,
        u.full_name,
        u.role,
        (SELECT message FROM messages 
         WHERE ((sender_id = u.user_id AND recipient_id = $user_id) OR (sender_id = $user_id AND recipient_id = u.user_id))
         AND group_id IS NULL
         ORDER BY created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM messages 
         WHERE ((sender_id = u.user_id AND recipient_id = $user_id) OR (sender_id = $user_id AND recipient_id = u.user_id))
         AND group_id IS NULL
         ORDER BY created_at DESC LIMIT 1) as last_time,
        (SELECT COUNT(*) FROM messages 
         WHERE sender_id = u.user_id AND recipient_id = $user_id AND group_id IS NULL AND is_read = 0) as unread_count
    FROM messages m
    JOIN users u ON (u.user_id = m.sender_id OR u.user_id = m.recipient_id)
    WHERE (m.sender_id = $user_id OR m.recipient_id = $user_id)
    AND u.user_id != $user_id
    AND m.group_id IS NULL
    AND u.role = 'trainee'
    ORDER BY last_time DESC
");

// Get all trainees for new message modal
$trainees = mysqli_query($conn, "
    SELECT DISTINCT u.user_id, u.full_name
    FROM registrations r
    JOIN users u ON r.trainee_id = u.user_id
    WHERE r.status = 'approved'
    ORDER BY u.full_name
");

$selected_chat_type = isset($_GET['type']) ? $_GET['type'] : '';
$selected_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$messages = [];
$chat_title = '';
$chat_info = '';
$group_members = [];

if ($selected_chat_type == 'group' && $selected_id > 0) {
    $group_query = mysqli_query($conn, "
        SELECT mg.*, c.course_name 
        FROM message_groups mg
        JOIN courses c ON mg.course_id = c.course_id
        WHERE mg.group_id = $selected_id
    ");
    if ($group_query && mysqli_num_rows($group_query) > 0) {
        $group = mysqli_fetch_assoc($group_query);
        $chat_title = $group['group_name'];
        $chat_info = $group['course_name'];
        
        $members_query = mysqli_query($conn, "
            SELECT u.user_id, u.full_name, u.role
            FROM message_group_members mgm
            JOIN users u ON mgm.user_id = u.user_id
            WHERE mgm.group_id = $selected_id
            ORDER BY u.role DESC, u.full_name
        ");
        while ($member = mysqli_fetch_assoc($members_query)) {
            $group_members[] = $member;
        }
        
        $messages_query = mysqli_query($conn, "
            SELECT m.*, u.full_name as sender_name
            FROM messages m
            JOIN users u ON m.sender_id = u.user_id
            WHERE m.group_id = $selected_id
            ORDER BY m.created_at ASC
        ");
        while ($row = mysqli_fetch_assoc($messages_query)) {
            $messages[] = $row;
        }
        
        mysqli_query($conn, "UPDATE messages SET is_read = 1 WHERE group_id = $selected_id AND sender_id != $user_id");
    }
    
} elseif ($selected_chat_type == 'direct' && $selected_id > 0) {
    $recipient_query = mysqli_query($conn, "SELECT full_name, role FROM users WHERE user_id = $selected_id");
    if ($recipient_query && mysqli_num_rows($recipient_query) > 0) {
        $recipient = mysqli_fetch_assoc($recipient_query);
        $chat_title = $recipient['full_name'];
        $chat_info = 'Trainee';
        
        $messages_query = mysqli_query($conn, "
            SELECT m.*, u.full_name as sender_name
            FROM messages m
            JOIN users u ON m.sender_id = u.user_id
            WHERE ((m.sender_id = $user_id AND m.recipient_id = $selected_id) OR (m.sender_id = $selected_id AND m.recipient_id = $user_id))
            AND m.group_id IS NULL
            ORDER BY m.created_at ASC
        ");
        while ($row = mysqli_fetch_assoc($messages_query)) {
            $messages[] = $row;
        }
        
        mysqli_query($conn, "UPDATE messages SET is_read = 1 WHERE sender_id = $selected_id AND recipient_id = $user_id");
    }
}

// Get total unread count for sidebar badge
$total_unread = 0;
$unread_query = mysqli_query($conn, "
    SELECT COUNT(*) as total FROM (
        SELECT group_id FROM messages WHERE group_id IN (SELECT group_id FROM message_group_members WHERE user_id = $user_id) AND is_read = 0 AND sender_id != $user_id
        UNION ALL
        SELECT message_id FROM messages WHERE recipient_id = $user_id AND group_id IS NULL AND is_read = 0 AND sender_id != $user_id
    ) as unread
");
if ($unread_query && mysqli_num_rows($unread_query) > 0) {
    $total_unread = (int)mysqli_fetch_assoc($unread_query)['total'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Sanwecka TMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .sidebar { background: linear-gradient(135deg, #0a2b4e 0%, #1a3a6e 50%, #0a2b4e 100%); width: 280px; transition: transform 0.3s ease; }
        .sidebar a.active { background: linear-gradient(90deg, #2c5aa0 0%, #1e4a8a 100%); color: white; border-left: 3px solid #60a5fa; }
        .sidebar a:not(.active):hover { background: linear-gradient(90deg, #1e3a5f 0%, #153054 100%); color: white; border-left: 3px solid #93c5fd; }
        .logo-metallic { background: linear-gradient(135deg, #e8e8e8 0%, #c0c0c0 25%, #f0f0f0 50%, #a0a0a0 75%, #d0d0d0 100%); }
        .mobile-menu-btn { display: none; position: fixed; top: 15px; left: 15px; z-index: 1001; background: #1e40af; color: white; border: none; border-radius: 10px; padding: 12px; cursor: pointer; }
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; }
        @media (max-width: 768px) { .mobile-menu-btn { display: block; } .sidebar { position: fixed; left: -280px; top: 0; height: 100%; z-index: 1000; } .sidebar.open { left: 0; } .sidebar-overlay.active { display: block; } .main-content { width: 100%; padding: 70px 12px 12px 12px; } }
        @media (min-width: 769px) { .sidebar { position: relative !important; left: 0 !important; width: 280px !important; } .main-content { width: calc(100% - 280px) !important; padding: 20px !important; } }
        
        .chat-list-item { transition: all 0.2s; cursor: pointer; }
        .chat-list-item:hover { background-color: #f3f4f6; }
        .chat-list-item.active { background-color: #dbeafe; border-left: 3px solid #3b82f6; }
        .message-bubble { max-width: 70%; padding: 10px 15px; border-radius: 18px; margin-bottom: 4px; }
        .message-sent { background-color: #3b82f6; color: white; margin-left: auto; border-bottom-right-radius: 4px; }
        .message-received { background-color: #e5e7eb; color: #1f2937; margin-right: auto; border-bottom-left-radius: 4px; }
        .message-time { font-size: 10px; margin-top: 4px; opacity: 0.7; }
        .unread-badge { background-color: #ef4444; color: white; font-size: 10px; border-radius: 10px; padding: 2px 6px; min-width: 18px; text-align: center; }
        .messages-container { scroll-behavior: smooth; }
        .announcement-item { transition: all 0.2s; cursor: pointer; }
        .announcement-item:hover { background-color: #f3e8ff; }
        .animate-fade-in { animation: fadeIn 0.3s ease; }
        .animate-slide-in { animation: slideIn 0.3s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .message-badge { position: absolute; top: -5px; right: -5px; background-color: #ef4444; color: white; font-size: 10px; border-radius: 50%; min-width: 18px; height: 18px; display: flex; align-items: center; justify-content: center; }
    </style>
</head>
<body class="bg-gray-100">

<button class="mobile-menu-btn" onclick="toggleSidebar()"><i class="fas fa-bars text-xl"></i></button>
<div class="sidebar-overlay" onclick="closeSidebar()"></div>

<div class="flex min-h-screen">
    <aside class="sidebar shadow-2xl flex-shrink-0 overflow-y-auto">
        <div class="px-6 py-7 border-b border-blue-900/50">
            <div class="flex items-center space-x-3">
                <div class="logo-metallic w-10 h-10 rounded-xl flex items-center justify-center text-blue-900 font-bold text-xl shadow-md">S</div>
                <div><span class="text-xl font-bold text-white">Sanwecka <span class="text-cyan-300">TMS</span></span><p class="text-xs text-blue-300 mt-0.5">Trainer Portal</p></div>
            </div>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-home w-5 h-5"></i><span>Dashboard</span></a>
            <a href="my_trainees.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-users w-5 h-5"></i><span>My Trainees</span></a>
            <a href="class.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-calendar-alt w-5 h-5"></i><span>Class Calendar</span></a>
            <a href="scan_qr.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-blue-200 hover:text-white"><i class="fas fa-qrcode w-5 h-5"></i><span>QR Scanner</span></a>
            <a href="messages.php" class="active flex items-center space-x-3 px-4 py-3 rounded-lg text-white font-medium relative">
                <i class="fas fa-comments w-5 h-5"></i><span>Messages</span>
                <span id="sidebarMessageBadge" class="message-badge <?php echo $total_unread > 0 ? '' : 'hidden'; ?>"><?php echo $total_unread > 9 ? '9+' : $total_unread; ?></span>
            </a>
            <div class="pt-6 mt-6 border-t border-blue-700/50"><a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-red-300 hover:bg-red-800/30"><i class="fas fa-sign-out-alt w-5 h-5"></i><span>Logout</span></a></div>
        </nav>
        <div class="p-5 border-t border-blue-700/50 text-xs text-blue-400"><i class="fas fa-shield-alt mr-1"></i> Secure Trainer Portal</div>
    </aside>

    <main class="main-content flex-1 overflow-y-auto">
        <div class="flex h-full">
            <!-- Chat List Sidebar -->
            <div class="w-96 bg-white border-r flex flex-col">
                <div class="p-4 border-b bg-gray-50">
                    <h2 class="text-xl font-semibold text-gray-800">My Chats</h2>
                    <p class="text-xs text-gray-500">Your assigned courses & trainees</p>
                </div>
                
                <div class="p-3 border-b">
                    <button onclick="openNewMessageModal()" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded-xl transition flex items-center justify-center gap-2">
                        <i class="fas fa-plus-circle"></i> New Conversation
                    </button>
                </div>
                
                <!-- Announcements Section -->
                <div class="px-3 py-2 bg-gradient-to-r from-purple-50 to-pink-50 border-b">
                    <h3 class="text-sm font-semibold text-purple-700"><i class="fas fa-bullhorn mr-1"></i> Announcements</h3>
                </div>
                <div class="max-h-48 overflow-y-auto border-b">
                    <?php if (isset($announcements) && mysqli_num_rows($announcements) > 0): ?>
                        <?php while($ann = mysqli_fetch_assoc($announcements)): ?>
                            <div class="announcement-item p-3 border-b hover:bg-purple-50 transition <?php echo $ann['is_read'] ? 'opacity-75' : 'bg-purple-50'; ?>" onclick="showAnnouncementModal(<?php echo $ann['announcement_id']; ?>, '<?php echo addslashes($ann['title']); ?>', '<?php echo addslashes($ann['message']); ?>')">
                                <div class="flex items-start gap-2">
                                    <i class="fas fa-bullhorn text-purple-500 mt-1"></i>
                                    <div class="flex-1 min-w-0">
                                        <p class="font-semibold text-gray-800 text-sm truncate"><?php echo htmlspecialchars($ann['title']); ?></p>
                                        <p class="text-xs text-gray-500 truncate"><?php echo htmlspecialchars(substr($ann['message'], 0, 50)); ?></p>
                                        <p class="text-xs text-gray-400 mt-1"><?php echo date('d M', strtotime($ann['created_at'])); ?></p>
                                    </div>
                                    <?php if(!$ann['is_read']): ?>
                                        <div class="w-2 h-2 bg-purple-500 rounded-full"></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="p-4 text-center text-gray-400 text-sm">
                            <i class="fas fa-bullhorn text-2xl mb-1 opacity-50"></i>
                            <p>No announcements yet</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Course Groups Section -->
                <div class="px-3 py-2 bg-gray-50 border-b">
                    <h3 class="text-sm font-semibold text-gray-600"><i class="fas fa-users mr-1"></i> Course Groups (<?php echo mysqli_num_rows($my_groups); ?>)</h3>
                </div>
                <div class="max-h-80 overflow-y-auto">
                    <?php if (mysqli_num_rows($my_groups) > 0): ?>
                        <?php while($group = mysqli_fetch_assoc($my_groups)): ?>
                            <a href="?type=group&id=<?php echo $group['group_id']; ?>" class="chat-list-item block p-3 border-b <?php echo ($selected_chat_type == 'group' && $selected_id == $group['group_id']) ? 'active' : ''; ?>">
                                <div class="flex items-center gap-3">
                                    <div class="w-12 h-12 rounded-full bg-blue-500 flex items-center justify-center">
                                        <i class="fas fa-users text-white text-xl"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex justify-between items-baseline">
                                            <p class="font-semibold text-gray-800 truncate"><?php echo htmlspecialchars($group['group_name']); ?></p>
                                            <?php if($group['last_time']): ?>
                                                <span class="text-xs text-gray-400 ml-2"><?php echo date('H:i', strtotime($group['last_time'])); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-sm text-gray-500 truncate"><?php echo htmlspecialchars(substr($group['last_message'] ?? 'No messages yet', 0, 40)); ?></p>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="text-xs text-gray-400"><?php echo $group['member_count']; ?> members</span>
                                            <span class="text-xs text-gray-300">•</span>
                                            <span class="text-xs text-gray-400"><?php echo htmlspecialchars($group['course_name']); ?></span>
                                        </div>
                                    </div>
                                    <?php if($group['unread_count'] > 0): ?>
                                        <div class="unread-badge"><?php echo $group['unread_count']; ?></div>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="p-6 text-center text-gray-400 text-sm">
                            <i class="fas fa-users text-3xl mb-2 opacity-50"></i>
                            <p>No course groups yet</p>
                            <p class="text-xs mt-1">Groups appear when you have assigned courses</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Direct Messages Section -->
                <div class="px-3 py-2 bg-gray-50 border-t border-b">
                    <h3 class="text-sm font-semibold text-gray-600"><i class="fas fa-user-friends mr-1"></i> Direct Messages (<?php echo mysqli_num_rows($direct_chats); ?>)</h3>
                </div>
                <div class="max-h-64 overflow-y-auto">
                    <?php if (mysqli_num_rows($direct_chats) > 0): ?>
                        <?php while($chat = mysqli_fetch_assoc($direct_chats)): ?>
                            <a href="?type=direct&id=<?php echo $chat['user_id']; ?>" class="chat-list-item block p-3 border-b <?php echo ($selected_chat_type == 'direct' && $selected_id == $chat['user_id']) ? 'active' : ''; ?>">
                                <div class="flex items-center gap-3">
                                    <div class="w-12 h-12 rounded-full bg-emerald-500 flex items-center justify-center">
                                        <i class="fas fa-user-graduate text-white text-xl"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex justify-between items-baseline">
                                            <p class="font-semibold text-gray-800 truncate"><?php echo htmlspecialchars($chat['full_name']); ?></p>
                                            <?php if($chat['last_time']): ?>
                                                <span class="text-xs text-gray-400 ml-2"><?php echo date('H:i', strtotime($chat['last_time'])); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-sm text-gray-500 truncate"><?php echo htmlspecialchars(substr($chat['last_message'] ?? 'No messages yet', 0, 40)); ?></p>
                                        <p class="text-xs text-gray-400 mt-1">Trainee</p>
                                    </div>
                                    <?php if($chat['unread_count'] > 0): ?>
                                        <div class="unread-badge"><?php echo $chat['unread_count']; ?></div>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="p-6 text-center text-gray-400 text-sm">
                            <i class="fas fa-comment-dots text-3xl mb-2 opacity-50"></i>
                            <p>No direct messages yet</p>
                            <p class="text-xs mt-1">Start a conversation with a trainee</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Chat Area -->
            <div class="flex-1 flex flex-col bg-gray-50">
                <?php if (!empty($selected_chat_type) && $selected_id > 0): ?>
                    <div class="bg-white border-b px-5 py-3 flex items-center justify-between shadow-sm">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full <?php echo $selected_chat_type == 'group' ? 'bg-blue-500' : 'bg-emerald-500'; ?> flex items-center justify-center">
                                <i class="fas <?php echo $selected_chat_type == 'group' ? 'fa-users' : 'fa-user-graduate'; ?> text-white text-lg"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-800 text-lg"><?php echo htmlspecialchars($chat_title); ?></h3>
                                <p class="text-xs text-gray-500"><?php echo $selected_chat_type == 'group' ? $chat_info . ' • ' . count($group_members) . ' members' : $chat_info; ?></p>
                            </div>
                        </div>
                        <?php if($selected_chat_type == 'group' && count($group_members) > 0): ?>
                            <button onclick="toggleMembersModal()" class="text-gray-500 hover:text-gray-700">
                                <i class="fas fa-users text-xl"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                    
                    <div id="messagesArea" class="flex-1 overflow-y-auto p-4 space-y-2 messages-container">
                        <?php foreach($messages as $msg): ?>
                            <div class="flex <?php echo $msg['sender_id'] == $user_id ? 'justify-end' : 'justify-start'; ?>">
                                <div class="message-bubble <?php echo $msg['sender_id'] == $user_id ? 'message-sent' : 'message-received'; ?>">
                                    <?php if($msg['sender_id'] != $user_id && $selected_chat_type != 'group'): ?>
                                        <div class="text-xs font-medium mb-1"><?php echo htmlspecialchars($msg['sender_name']); ?></div>
                                    <?php endif; ?>
                                    <div class="text-sm break-words"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                                    <div class="message-time text-right"><?php echo date('h:i A', strtotime($msg['created_at'])); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="bg-white border-t p-4">
                        <div class="flex gap-2">
                            <textarea id="messageInput" rows="1" placeholder="Type a message..." class="flex-1 px-4 py-3 border rounded-xl resize-none focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                            <button id="sendBtn" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-xl transition">
                                <i class="fas fa-paper-plane text-lg"></i>
                            </button>
                        </div>
                        <p class="text-xs text-gray-400 mt-2 text-center">Press Enter to send, Shift+Enter for new line</p>
                    </div>
                <?php else: ?>
                    <div class="flex-1 flex items-center justify-center">
                        <div class="text-center text-gray-400">
                            <i class="fas fa-comments text-6xl mb-4 opacity-30"></i>
                            <p class="text-lg">Select a conversation</p>
                            <p class="text-sm">or click "New Conversation" to start chatting</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<!-- Announcement Modal -->
<div id="announcementModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full max-h-[80vh] overflow-hidden">
        <div class="bg-gradient-to-r from-purple-600 to-pink-600 p-4 rounded-t-2xl flex justify-between items-center">
            <h3 class="text-white font-bold text-xl"><i class="fas fa-bullhorn mr-2"></i> Announcement</h3>
            <button onclick="closeAnnouncementModal()" class="text-white text-2xl hover:text-gray-200">&times;</button>
        </div>
        <div class="p-5 overflow-y-auto">
            <h4 id="announcementTitle" class="font-bold text-gray-800 text-xl mb-3"></h4>
            <p id="announcementMessage" class="text-gray-600 whitespace-pre-wrap"></p>
        </div>
        <div class="p-3 border-t">
            <button onclick="closeAnnouncementModal()" class="w-full bg-purple-600 hover:bg-purple-700 text-white py-2 rounded-lg">Close</button>
        </div>
    </div>
</div>

<!-- Members Modal -->
<div id="membersModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full max-h-[80vh] overflow-hidden">
        <div class="bg-gradient-to-r from-blue-600 to-blue-800 p-4 rounded-t-2xl flex justify-between items-center">
            <h3 class="text-white font-bold text-xl">Group Members</h3>
            <button onclick="closeMembersModal()" class="text-white text-2xl hover:text-gray-200">&times;</button>
        </div>
        <div class="p-4 overflow-y-auto max-h-96">
            <?php if(!empty($group_members)): ?>
                <?php foreach($group_members as $member): ?>
                    <div class="flex items-center gap-3 p-3 border-b">
                        <div class="w-10 h-10 rounded-full <?php echo $member['role'] == 'trainer' ? 'bg-purple-500' : 'bg-emerald-500'; ?> flex items-center justify-center">
                            <i class="fas <?php echo $member['role'] == 'trainer' ? 'fa-chalkboard-user' : 'fa-user-graduate'; ?> text-white text-sm"></i>
                        </div>
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($member['full_name']); ?></p>
                            <p class="text-xs text-gray-500"><?php echo ucfirst($member['role']); ?></p>
                        </div>
                        <?php if($member['user_id'] == $user_id): ?>
                            <span class="ml-auto text-xs bg-blue-100 text-blue-600 px-2 py-1 rounded-full">You</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="p-3 border-t"><button onclick="closeMembersModal()" class="w-full bg-gray-200 hover:bg-gray-300 py-2 rounded-lg">Close</button></div>
    </div>
</div>

<!-- New Message Modal -->
<div id="newMessageModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full">
        <div class="bg-gradient-to-r from-blue-600 to-blue-800 p-4 rounded-t-2xl flex justify-between items-center">
            <h3 class="text-white font-bold text-xl">New Conversation</h3>
            <button onclick="closeNewMessageModal()" class="text-white text-2xl hover:text-gray-200">&times;</button>
        </div>
        <div class="p-5">
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Message to</label>
                <select id="messageType" class="w-full p-3 border rounded-xl mb-3" onchange="toggleRecipientOptions()">
                    <option value="group">Course Group</option>
                    <option value="trainee">Individual Trainee</option>
                </select>
                <div id="groupOption" class="recipient-option">
                    <select id="groupSelect" class="w-full p-3 border rounded-xl">
                        <option value="">-- Select Course Group --</option>
                        <?php 
                        $groups_query = mysqli_query($conn, "
                            SELECT mg.group_id, mg.group_name, c.course_name
                            FROM message_groups mg
                            JOIN courses c ON mg.course_id = c.course_id
                            WHERE mg.course_id IN (SELECT course_id FROM courses WHERE trainer_id = $user_id)
                            OR mg.course_id IN (SELECT course_id FROM trainer_courses WHERE trainer_id = $user_id)
                        ");
                        if ($groups_query) {
                            while($g = mysqli_fetch_assoc($groups_query)): ?>
                                <option value="group_<?php echo $g['group_id']; ?>"><?php echo htmlspecialchars($g['group_name']); ?> (<?php echo htmlspecialchars($g['course_name']); ?>)</option>
                            <?php endwhile;
                        } ?>
                    </select>
                </div>
                <div id="traineeOption" class="recipient-option hidden">
                    <select id="traineeSelect" class="w-full p-3 border rounded-xl">
                        <option value="">-- Select Trainee --</option>
                        <?php if ($trainees) {
                            mysqli_data_seek($trainees, 0);
                            while($t = mysqli_fetch_assoc($trainees)): ?>
                                <option value="trainee_<?php echo $t['user_id']; ?>"><?php echo htmlspecialchars($t['full_name']); ?></option>
                            <?php endwhile;
                        } ?>
                    </select>
                </div>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Message</label>
                <textarea id="newMessageText" rows="4" class="w-full p-3 border rounded-xl focus:ring-2 focus:ring-blue-500" placeholder="Type your message..."></textarea>
            </div>
            <div class="flex gap-3">
                <button onclick="closeNewMessageModal()" class="flex-1 bg-gray-200 hover:bg-gray-300 py-3 rounded-xl transition">Cancel</button>
                <button onclick="sendNewMessage()" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-xl transition">Send</button>
            </div>
        </div>
    </div>
</div>

<script>
let currentType = '<?php echo $selected_chat_type; ?>';
let currentId = <?php echo $selected_id; ?>;
let messageInterval;
let lastMessageId = 0;
let isUserScrolling = false;

function showAnnouncementModal(id, title, message) {
    document.getElementById('announcementTitle').innerText = title;
    document.getElementById('announcementMessage').innerHTML = message.replace(/\n/g, '<br>');
    document.getElementById('announcementModal').style.display = 'flex';
    
    fetch('../api/mark_announcement_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'announcement_id=' + id
    }).catch(err => console.error('Error marking announcement read:', err));
}

function closeAnnouncementModal() {
    document.getElementById('announcementModal').style.display = 'none';
}

function toggleRecipientOptions() {
    const type = document.getElementById('messageType').value;
    const groupOption = document.getElementById('groupOption');
    const traineeOption = document.getElementById('traineeOption');
    
    if (groupOption) groupOption.classList.add('hidden');
    if (traineeOption) traineeOption.classList.add('hidden');
    
    if (type === 'group') {
        if (groupOption) groupOption.classList.remove('hidden');
    } else if (type === 'trainee') {
        if (traineeOption) traineeOption.classList.remove('hidden');
    }
}

function sendMessage() {
    const messageInput = document.getElementById('messageInput');
    const message = messageInput.value.trim();
    
    if (!message) {
        showToast('Please enter a message', 'warning');
        return;
    }
    if (!currentId) {
        showToast('Please select a conversation', 'warning');
        return;
    }
    
    const sendBtn = document.getElementById('sendBtn');
    sendBtn.disabled = true;
    sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    messageInput.value = '';
    
    fetch('../api/send_message.php', { 
        method: 'POST', 
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, 
        body: 'type=' + currentType + '&id=' + currentId + '&message=' + encodeURIComponent(message) 
    })
    .then(res => res.json())
    .then(data => { 
        sendBtn.disabled = false;
        sendBtn.innerHTML = '<i class="fas fa-paper-plane text-lg"></i>';
        
        if (data.success) { 
            appendMessageLocally(message);
            setTimeout(() => loadNewMessages(), 100);
        } else { 
            showToast('Error: ' + (data.error || 'Unknown error'), 'error');
            messageInput.value = message;
        } 
    })
    .catch(err => {
        sendBtn.disabled = false;
        sendBtn.innerHTML = '<i class="fas fa-paper-plane text-lg"></i>';
        showToast('Error sending message. Check connection.', 'error');
        messageInput.value = message;
    });
}

function appendMessageLocally(message) {
    const messagesArea = document.getElementById('messagesArea');
    const messageHtml = `
        <div class="flex justify-end animate-fade-in">
            <div class="message-bubble message-sent">
                <div class="text-sm break-words">${escapeHtml(message)}</div>
                <div class="message-time text-right">Just now</div>
            </div>
        </div>
    `;
    messagesArea.insertAdjacentHTML('beforeend', messageHtml);
    scrollToBottom();
}

function loadNewMessages() {
    if (!currentId) return;
    
    fetch('../api/get_messages.php?type=' + currentType + '&id=' + currentId + '&t=' + Date.now())
        .then(res => res.json())
        .then(data => {
            if (data.messages && data.messages.length > 0) {
                const messagesArea = document.getElementById('messagesArea');
                let newMessagesHtml = '';
                let hasNewMessages = false;
                
                data.messages.forEach(msg => {
                    if (msg.message_id > lastMessageId) {
                        const isSent = msg.sender_id == <?php echo $user_id; ?>;
                        const messageHtml = `
                            <div class="flex ${isSent ? 'justify-end' : 'justify-start'} animate-fade-in" data-message-id="${msg.message_id}">
                                <div class="message-bubble ${isSent ? 'message-sent' : 'message-received'}">
                                    ${!isSent && currentType != 'group' ? `<div class="text-xs font-medium mb-1">${escapeHtml(msg.sender_name)}</div>` : ''}
                                    <div class="text-sm break-words">${escapeHtml(msg.message)}</div>
                                    <div class="message-time text-right">${new Date(msg.created_at).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})}</div>
                                </div>
                            </div>
                        `;
                        newMessagesHtml += messageHtml;
                        hasNewMessages = true;
                        if (msg.message_id > lastMessageId) lastMessageId = msg.message_id;
                        
                        if (!isSent && msg.sender_id != <?php echo $user_id; ?>) {
                            showToast(`📩 New message from ${msg.sender_name}`, 'message');
                        }
                    }
                });
                
                if (hasNewMessages) {
                    messagesArea.insertAdjacentHTML('beforeend', newMessagesHtml);
                    scrollToBottom();
                }
                
                updateUnreadBadge();
            }
        })
        .catch(err => console.error('Error loading messages:', err));
}

function loadInitialMessages() {
    if (!currentId) return;
    
    fetch('../api/get_messages.php?type=' + currentType + '&id=' + currentId + '&t=' + Date.now())
        .then(res => res.json())
        .then(data => {
            const messagesArea = document.getElementById('messagesArea');
            
            if (data.messages && data.messages.length > 0) {
                messagesArea.innerHTML = '';
                
                if (data.messages.length > 0) {
                    lastMessageId = data.messages[data.messages.length - 1].message_id;
                }
                
                data.messages.forEach(msg => {
                    const isSent = msg.sender_id == <?php echo $user_id; ?>;
                    const messageHtml = `
                        <div class="flex ${isSent ? 'justify-end' : 'justify-start'} animate-fade-in" data-message-id="${msg.message_id}">
                            <div class="message-bubble ${isSent ? 'message-sent' : 'message-received'}">
                                ${!isSent && currentType != 'group' ? `<div class="text-xs font-medium mb-1">${escapeHtml(msg.sender_name)}</div>` : ''}
                                <div class="text-sm break-words">${escapeHtml(msg.message)}</div>
                                <div class="message-time text-right">${new Date(msg.created_at).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})}</div>
                            </div>
                        </div>
                    `;
                    messagesArea.insertAdjacentHTML('beforeend', messageHtml);
                });
                
                scrollToBottom();
            }
        })
        .catch(err => console.error('Error loading messages:', err));
}

function scrollToBottom() {
    setTimeout(() => {
        const messagesArea = document.getElementById('messagesArea');
        if (messagesArea && !isUserScrolling) {
            messagesArea.scrollTop = messagesArea.scrollHeight;
        }
    }, 50);
}

function setupScrollDetection() {
    const messagesArea = document.getElementById('messagesArea');
    if (!messagesArea) return;
    
    let scrollTimeout;
    messagesArea.addEventListener('scroll', function() {
        isUserScrolling = true;
        clearTimeout(scrollTimeout);
        scrollTimeout = setTimeout(() => {
            isUserScrolling = false;
        }, 3000);
    });
}

function updateUnreadBadge() {
    fetch('../api/check_new_messages.php?t=' + Date.now())
        .then(res => res.json())
        .then(data => {
            const badge = document.getElementById('sidebarMessageBadge');
            if (badge) {
                if (data.unread_count > 0) {
                    badge.classList.remove('hidden');
                    badge.innerText = data.unread_count > 9 ? '9+' : data.unread_count;
                } else {
                    badge.classList.add('hidden');
                }
            }
        })
        .catch(err => console.error('Error updating badge:', err));
}

function showToast(message, type) {
    let toast = document.getElementById('messageToast');
    if (toast) toast.remove();
    
    toast = document.createElement('div');
    toast.id = 'messageToast';
    toast.className = 'fixed bottom-20 right-4 bg-gray-800 text-white px-4 py-2 rounded-lg shadow-lg z-50 animate-slide-in';
    toast.innerHTML = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        if (toast) toast.remove();
    }, 3000);
}

function openNewMessageModal() { 
    const modal = document.getElementById('newMessageModal');
    if (modal) modal.style.display = 'flex'; 
    toggleRecipientOptions(); 
}

function closeNewMessageModal() { 
    const modal = document.getElementById('newMessageModal');
    if (modal) modal.style.display = 'none'; 
    const messageType = document.getElementById('messageType');
    if (messageType) messageType.value = 'group'; 
    const newMessageText = document.getElementById('newMessageText');
    if (newMessageText) newMessageText.value = ''; 
    toggleRecipientOptions(); 
}

function sendNewMessage() {
    const type = document.getElementById('messageType').value;
    let recipientId = '';
    
    if (type === 'group') {
        const groupSelect = document.getElementById('groupSelect');
        if (groupSelect) recipientId = groupSelect.value;
    } else if (type === 'trainee') {
        const traineeSelect = document.getElementById('traineeSelect');
        if (traineeSelect) recipientId = traineeSelect.value;
    }
    
    const message = document.getElementById('newMessageText').value.trim();
    
    if (!recipientId) { showToast('Please select a recipient', 'warning'); return; }
    if (!message) { showToast('Please enter a message', 'warning'); return; }
    
    const sendBtn = event.target;
    const originalHtml = sendBtn.innerHTML;
    sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    sendBtn.disabled = true;
    
    fetch('../api/send_message.php', { 
        method: 'POST', 
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, 
        body: 'type=' + (type === 'group' ? 'group' : 'direct') + '&id=' + recipientId.split('_')[1] + '&message=' + encodeURIComponent(message) 
    })
    .then(res => res.json())
    .then(data => { 
        sendBtn.innerHTML = originalHtml;
        sendBtn.disabled = false;
        
        if (data.success) { 
            closeNewMessageModal(); 
            window.location.href = 'messages.php?type=' + (type === 'group' ? 'group' : 'direct') + '&id=' + recipientId.split('_')[1]; 
        } else { 
            showToast('Error: ' + (data.error || 'Unknown error'), 'error');
        } 
    })
    .catch(err => {
        sendBtn.innerHTML = originalHtml;
        sendBtn.disabled = false;
        showToast('Error sending message', 'error');
    });
}

function toggleMembersModal() { 
    const modal = document.getElementById('membersModal');
    if (modal) modal.style.display = 'flex'; 
}
function closeMembersModal() { 
    const modal = document.getElementById('membersModal');
    if (modal) modal.style.display = 'none'; 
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

function toggleSidebar() { 
    document.querySelector('.sidebar').classList.toggle('open'); 
    document.querySelector('.sidebar-overlay').classList.toggle('active'); 
}
function closeSidebar() { 
    document.querySelector('.sidebar').classList.remove('open'); 
    document.querySelector('.sidebar-overlay').classList.remove('active'); 
}
window.addEventListener('resize', function() { 
    if (window.innerWidth > 768) closeSidebar(); 
});

function focusMessageInput() {
    const input = document.getElementById('messageInput');
    if (input) {
        setTimeout(() => {
            input.focus();
        }, 100);
    }
}

const sendBtn = document.getElementById('sendBtn');
if (sendBtn) {
    sendBtn.addEventListener('click', sendMessage);
}

const messageInput = document.getElementById('messageInput');
if (messageInput) {
    messageInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });
}

if (currentId) { 
    loadInitialMessages(); 
    setupScrollDetection();
    focusMessageInput();
    
    if (messageInterval) clearInterval(messageInterval);
    messageInterval = setInterval(() => loadNewMessages(), 1500); 
}

window.addEventListener('beforeunload', function() {
    if (messageInterval) clearInterval(messageInterval);
});
</script>
<button onclick="history.back()" class="fixed bottom-3 left-3 z-50 bg-blue-700 text-white px-2 py-1 rounded-lg shadow-lg text-xs">← Back</button>
</body>
</html>
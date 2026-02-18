<?php
session_start();
include('inc/connection.php');

// تأكد من أن الأدمن مسجل دخول
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../Register/login.php");
    exit();
}

// جلب المستخدمين الذين لديهم رسائل جديدة (غير مقروءة)
$new_messages_query = mysqli_query($conn, "
    SELECT u.id, u.username, u.profile_picture, COUNT(m.id) AS unread_count
    FROM messages m
    JOIN users u ON m.user_id = u.id
    WHERE m.sender = 'user' AND m.is_read = 0
    GROUP BY m.user_id
    ORDER BY MAX(m.sent_at) DESC
");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Inbox - Messages</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: hsla(210, 4%, 9%, 1);
            color: hsl(38, 61%, 73%);
            font-family: 'DM Sans', sans-serif;
            overflow-x: hidden;
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            padding: 0;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s ease;
            z-index: 1000;
        }

        .sidebar.collapsed {
            transform: translateX(-280px);
        }

        .sidebar-header {
            padding: 30px 25px;
            border-bottom: 1px solid hsla(210, 4%, 25%, 1);
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
        }

        .sidebar-header h2 {
            font-size: 1.5em;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar-header .admin-badge {
            background: hsla(210, 4%, 9%, 0.2);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7em;
            font-weight: 500;
        }

        .nav-menu {
            padding: 20px 0;
        }

        .nav-item {
            margin: 5px 15px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 15px;
            color: hsl(38, 61%, 73%);
            text-decoration: none;
            padding: 15px 20px;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        .nav-link::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            width: 0;
            height: 100%;
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            transition: width 0.3s ease;
            z-index: -1;
        }

        .nav-link:hover::before {
            width: 100%;
        }

        .nav-link:hover {
            color: hsla(210, 4%, 9%, 1);
            transform: translateX(8px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .nav-link.active {
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
        }

        .nav-link i {
            font-size: 1.1em;
            width: 20px;
            text-align: center;
        }

        .logout-section {
            position: absolute;
            bottom: 20px;
            left: 15px;
            right: 15px;
        }

        .logout-link {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white !important;
            justify-content: center;
        }

        .logout-link:hover {
            background: linear-gradient(135deg, #c82333, #bd2130);
            transform: translateY(-2px);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
            transition: margin-left 0.3s ease;
        }

        .main-content.expanded {
            margin-left: 0;
        }

        /* Header */
        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .welcome-section h1 {
            font-size: 2.5em;
            font-weight: 700;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
        }

        .welcome-section p {
            opacity: 0.8;
            font-size: 1.1em;
        }

        .header-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .toggle-sidebar {
            background: hsla(210, 4%, 15%, 1);
            border: 1px solid hsl(38, 61%, 73%);
            color: hsl(38, 61%, 73%);
            padding: 12px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: none;
        }

        .toggle-sidebar:hover {
            background: hsl(38, 61%, 73%);
            color: hsla(210, 4%, 9%, 1);
        }

        .time-display {
            background: hsla(210, 4%, 15%, 1);
            padding: 12px 20px;
            border-radius: 8px;
            border: 1px solid hsl(38, 61%, 73%);
            font-weight: 500;
        }

        /* Inbox Container */
        .inbox-container {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 30px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            position: relative;
            overflow: hidden;
        }

        .inbox-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
        }

        .inbox-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid hsla(210, 4%, 25%, 1);
        }

        .inbox-header h2 {
            font-size: 1.8em;
            font-weight: 600;
            color: hsl(38, 61%, 73%);
        }

        .inbox-header .message-count {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }

        /* User Row */
        .user-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: hsla(210, 4%, 18%, 1);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 15px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .user-row::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
        }

        .user-row:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            border-color: hsl(38, 61%, 73%);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid hsl(38, 61%, 73%);
            transition: all 0.3s ease;
        }

        .user-row:hover .user-avatar {
            transform: scale(1.1);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        .user-details h3 {
            font-size: 1.1em;
            font-weight: 600;
            color: hsl(38, 61%, 73%);
            margin-bottom: 5px;
        }

        .user-details .unread-count {
            font-size: 0.9em;
            color: #28a745;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-message {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }

        .btn-message::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s ease;
        }

        .btn-message:hover::before {
            left: 100%;
        }

        .btn-message:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: hsla(210, 4%, 50%, 1);
        }

        .empty-state i {
            font-size: 4em;
            margin-bottom: 20px;
            color: hsl(38, 61%, 73%);
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.5em;
            margin-bottom: 10px;
            color: hsl(38, 61%, 73%);
        }

        .empty-state p {
            font-size: 1.1em;
            line-height: 1.6;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .toggle-sidebar {
                display: block;
            }

            .sidebar {
                transform: translateX(-280px);
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 20px;
            }

            .main-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .welcome-section h1 {
                font-size: 2em;
            }

            .user-row {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .user-info {
                flex-direction: column;
                text-align: center;
            }

            .inbox-container {
                padding: 20px;
            }
        }

        /* Overlay for mobile sidebar */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .sidebar-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeInUp 0.6s ease forwards;
        }

        .fade-in:nth-child(1) { animation-delay: 0.1s; }
        .fade-in:nth-child(2) { animation-delay: 0.2s; }
        .fade-in:nth-child(3) { animation-delay: 0.3s; }
        .fade-in:nth-child(4) { animation-delay: 0.4s; }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar Overlay for Mobile -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2>
                    <i class="fas fa-crown"></i>
                    Admin Panel
                    <span class="admin-badge">PRO</span>
                </h2>
            </div>

            <nav class="nav-menu">
                <div class="nav-item">
                    <a href="admin_dashboard.php" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="admin_inbox.php" class="nav-link active">
                        <i class="fas fa-inbox"></i>
                        <span>Messages Inbox</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="users_list_chat.php" class="nav-link">
                        <i class="fas fa-users"></i>
                        <span>All Users Chat</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="add_item.php" class="nav-link">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Product</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="edit_items.php" class="nav-link">
                        <i class="fas fa-edit"></i>
                        <span>Edit Products</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_orders.php" class="nav-link">
                        <i class="fas fa-receipt"></i>
                        <span>View Orders</span>
                    </a>
                </div>
            </nav>

            <div class="logout-section">
                <a href="/Finalproject/restaurantproject/Register/login.php" class="nav-link logout-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <header class="main-header">
                <div class="welcome-section">
                    <h1>Messages Inbox</h1>
                    <p>Manage customer messages and communications</p>
                </div>
                <div class="header-actions">
                    <button class="toggle-sidebar" id="toggleSidebar">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="time-display" id="currentTime">
                        <i class="fas fa-clock"></i>
                        <span id="timeText">Loading...</span>
                    </div>
                </div>
            </header>

            <div class="inbox-container fade-in">
                <div class="inbox-header">
                    <i class="fas fa-envelope"></i>
                    <h2>New Messages</h2>
                    <?php if (mysqli_num_rows($new_messages_query) > 0): ?>
                        <span class="message-count"><?= mysqli_num_rows($new_messages_query) ?> unread</span>
                    <?php endif; ?>
                </div>

                <?php if (mysqli_num_rows($new_messages_query) > 0): ?>
                    <?php while ($user = mysqli_fetch_assoc($new_messages_query)): ?>
                        <div class="user-row fade-in">
                            <div class="user-info">
                                <img src="../uploads/<?= $user['profile_picture'] ?: 'default-avatar.png' ?>" 
                                     alt="Profile" class="user-avatar">
                                <div class="user-details">
                                    <h3><?= htmlspecialchars($user['username']) ?></h3>
                                    <div class="unread-count">
                                        <i class="fas fa-circle"></i>
                                        <?= $user['unread_count'] ?> unread message(s)
                                    </div>
                                </div>
                            </div>
                            <a class="btn-message" href="admin_messages.php?user_id=<?= $user['id'] ?>">
                                <i class="fas fa-comments"></i>
                                View Chat
                            </a>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>No New Messages</h3>
                        <p>All messages have been read. Check back later for new customer communications.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Sidebar Toggle Functionality
        const toggleSidebar = document.getElementById('toggleSidebar');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        toggleSidebar.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            sidebarOverlay.classList.toggle('active');
        });

        sidebarOverlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            sidebarOverlay.classList.remove('active');
        });

        // Real-time Clock
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', {
                hour12: true,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            const dateString = now.toLocaleDateString('en-US', {
                weekday: 'short',
                month: 'short',
                day: 'numeric'
            });
            
            document.getElementById('timeText').textContent = `${dateString} ${timeString}`;
        }

        // Update time immediately and then every second
        updateTime();
        setInterval(updateTime, 1000);

        // Auto-refresh inbox every 30 seconds
        setInterval(() => {
            window.location.reload();
        }, 30000);

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Alt + M to toggle sidebar
            if (e.altKey && e.key === 'm') {
                e.preventDefault();
                toggleSidebar.click();
            }
            
            // Escape to close sidebar on mobile
            if (e.key === 'Escape') {
                sidebar.classList.remove('open');
                sidebarOverlay.classList.remove('active');
            }
        });
    </script>
</body>
</html>

<?php mysqli_close($conn); ?>
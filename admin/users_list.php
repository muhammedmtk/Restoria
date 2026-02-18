<?php
session_start();
include('inc/connection.php');

// التأكد أن المستخدم أدمن فقط
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Register/login.php");
    exit();
}

$message = "";
$messageType = "success";

// حذف مستخدم
if (isset($_GET['delete'])) {
    $user_id = intval($_GET['delete']);
    
    // حذف جميع البيانات المرتبطة بالمستخدم
    mysqli_query($conn, "DELETE FROM order_items WHERE order_id IN (SELECT order_id FROM orders WHERE user_id = $user_id)");
    mysqli_query($conn, "DELETE FROM orders WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM user_points WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM user_levels WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM reviews WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM coupons WHERE user_id = $user_id");
    
    // حذف المستخدم
    $delete = mysqli_query($conn, "DELETE FROM users WHERE id = $user_id AND role != 'admin'");
    
    if ($delete) {
        $message = "User deleted successfully! 🗑️";
        $messageType = "success";
    } else {
        $message = "Error deleting user or cannot delete admin users.";
        $messageType = "error";
    }
}

// تحديث حالة المستخدم
if (isset($_POST['update_status'])) {
    $user_id = intval($_POST['user_id']);
    $new_status = mysqli_real_escape_string($conn, $_POST['status']);
    
    $update = mysqli_query($conn, "UPDATE users SET status = '$new_status' WHERE id = $user_id");
    
    if ($update) {
        $message = "User status updated successfully! ✅";
        $messageType = "success";
    } else {
        $message = "Error updating user status.";
        $messageType = "error";
    }
}

// فلترة المستخدمين
$role_filter = isset($_GET['role']) ? mysqli_real_escape_string($conn, $_GET['role']) : '';
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// بناء الاستعلام مع الفلاتر
$where_conditions = [];
if (!empty($role_filter)) {
    $where_conditions[] = "role = '$role_filter'";
}
if (!empty($status_filter)) {
    $where_conditions[] = "status = '$status_filter'";
}
if (!empty($search)) {
    $where_conditions[] = "(username LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%')";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$query = "
SELECT u.*, 
    COUNT(o.order_id) as total_orders,
    COALESCE(SUM(o.total_price), 0) as total_spent,
    (SELECT COUNT(*) FROM reviews WHERE user_id = u.id) as total_reviews
FROM users u
LEFT JOIN orders o ON u.id = o.user_id
$where_clause
GROUP BY u.id
ORDER BY u.id DESC
";

$result = mysqli_query($conn, $query);

// إحصائيات سريعة
$stats_query = "
SELECT 
    COUNT(*) as total_users,
    SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) as regular_users,
    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_users,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users,
    SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END) as blocked_users,
    SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as new_today
FROM users
";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            line-height: 1.6;
            overflow-x: hidden;
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 30px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header h1 {
            font-size: 2.5em;
            font-weight: 700;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .back-btn {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 25px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
            border-color: hsl(38, 61%, 73%);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
        }

        .stat-card .icon {
            font-size: 2.5em;
            margin-bottom: 15px;
            opacity: 0.8;
        }

        .stat-card .number {
            font-size: 2em;
            font-weight: 700;
            color: hsl(38, 61%, 73%);
            margin-bottom: 5px;
        }

        .stat-card .label {
            color: hsl(38, 61%, 65%);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9em;
        }

        /* Filters */
        .filters {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid hsla(210, 4%, 25%, 1);
        }

        .filters h3 {
            color: hsl(38, 61%, 73%);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-row {
            display: flex;
            gap: 20px;
            align-items: end;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-group label {
            color: hsl(38, 61%, 73%);
            font-weight: 500;
            font-size: 0.9em;
        }

        .filter-group select,
        .filter-group input {
            padding: 12px 15px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            border-radius: 8px;
            background: hsla(210, 4%, 20%, 1);
            color: hsl(38, 61%, 73%);
            font-family: inherit;
            transition: all 0.3s ease;
            min-width: 150px;
        }

        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 0 0 3px rgba(245, 215, 162, 0.1);
        }

        .filter-btn {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .clear-btn {
            background: hsla(210, 4%, 25%, 1);
            color: hsl(38, 61%, 73%);
            border: 1px solid hsla(210, 4%, 35%, 1);
        }

        /* Message Styles */
        .message {
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideInDown 0.5s ease;
            position: relative;
            overflow: hidden;
        }

        .message.success {
            background: linear-gradient(135deg, hsla(120, 50%, 25%, 1), hsla(120, 50%, 20%, 1));
            border: 1px solid hsl(120, 50%, 45%);
            color: hsl(120, 50%, 75%);
        }

        .message.error {
            background: linear-gradient(135deg, hsla(0, 50%, 25%, 1), hsla(0, 50%, 20%, 1));
            border: 1px solid hsl(0, 50%, 45%);
            color: hsl(0, 50%, 75%);
        }

        .message::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
        }

        /* Table Styles */
        .table-container {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            overflow: hidden;
            border: 1px solid hsla(210, 4%, 25%, 1);
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .table-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
            border-color: hsl(38, 61%, 73%);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid hsla(210, 4%, 25%, 1);
            vertical-align: middle;
        }

        th {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9em;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        tr:hover {
            background: hsla(210, 4%, 18%, 1);
            transition: background 0.3s ease;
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
            border: 2px solid hsla(210, 4%, 25%, 1);
        }

        .user-avatar-placeholder {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: hsla(210, 4%, 9%, 1);
            font-size: 18px;
        }

        .user-details h4 {
            color: hsl(38, 61%, 73%);
            margin-bottom: 5px;
            font-size: 1.1em;
        }

        .user-details p {
            color: hsl(38, 61%, 65%);
            font-size: 0.9em;
            margin: 0;
        }

        .role-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .role-admin {
            background: linear-gradient(135deg, hsl(0, 70%, 50%), hsl(0, 70%, 40%));
            color: white;
        }

        .role-user {
            background: linear-gradient(135deg, hsl(200, 70%, 50%), hsl(200, 70%, 40%));
            color: white;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .status-active {
            background: linear-gradient(135deg, hsl(120, 50%, 50%), hsl(120, 50%, 40%));
            color: white;
        }

        .status-blocked {
            background: linear-gradient(135deg, hsl(0, 70%, 50%), hsl(0, 70%, 40%));
            color: white;
        }

        .stats-cell {
            text-align: center;
        }

        .stat-number {
            font-weight: 700;
            color: hsl(38, 61%, 73%);
            font-size: 1.1em;
        }

        .stat-label {
            color: hsl(38, 61%, 65%);
            font-size: 0.8em;
        }

        .points-cell {
            text-align: center;
            font-weight: 600;
            color: hsl(30, 70%, 60%);
            font-size: 1.1em;
        }

        .date-cell {
            font-size: 0.9em;
            color: hsl(38, 61%, 65%);
        }

        /* Action Buttons */
        .actions {
            display: flex;
            gap: 8px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 0.8em;
            display: flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            position: relative;
            overflow: hidden;
        }

        .view-btn {
            background: linear-gradient(135deg, hsl(200, 50%, 55%), hsl(200, 50%, 45%));
            color: white;
        }

        .delete-btn {
            background: linear-gradient(135deg, hsl(0, 70%, 55%), hsl(0, 70%, 45%));
            color: white;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        /* Status Update Form */
        .status-form {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .status-select {
            padding: 6px 10px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            border-radius: 6px;
            background: hsla(210, 4%, 20%, 1);
            color: hsl(38, 61%, 73%);
            font-size: 0.8em;
            font-family: inherit;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: hsl(38, 61%, 65%);
        }

        .empty-state i {
            font-size: 4em;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.5em;
            margin-bottom: 10px;
            color: hsl(38, 61%, 73%);
        }

        /* Animations */
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeInUp 0.6s ease forwards;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
            }

            .header h1 {
                font-size: 2em;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }

            .filter-row {
                flex-direction: column;
                align-items: stretch;
            }

            .table-container {
                overflow-x: auto;
            }

            table {
                min-width: 1200px;
            }

            .actions {
                flex-direction: column;
            }

            .user-info {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-users"></i>
                Users Management
            </h1>
            <div class="header-actions">
                <a href="admin_dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                    Back to Dashboard
                </a>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?= $messageType ?>" id="message">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="stats-grid fade-in">
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-users" style="color: hsl(38, 61%, 73%);"></i>
                </div>
                <div class="number"><?= number_format($stats['total_users']) ?></div>
                <div class="label">Total Users</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-user" style="color: hsl(200, 70%, 60%);"></i>
                </div>
                <div class="number"><?= number_format($stats['regular_users']) ?></div>
                <div class="label">Regular Users</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-user-shield" style="color: hsl(0, 70%, 60%);"></i>
                </div>
                <div class="number"><?= number_format($stats['admin_users']) ?></div>
                <div class="label">Admin Users</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-check-circle" style="color: hsl(120, 50%, 60%);"></i>
                </div>
                <div class="number"><?= number_format($stats['active_users']) ?></div>
                <div class="label">Active Users</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-ban" style="color: hsl(0, 70%, 60%);"></i>
                </div>
                <div class="number"><?= number_format($stats['blocked_users']) ?></div>
                <div class="label">Blocked Users</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-user-plus" style="color: hsl(120, 50%, 60%);"></i>
                </div>
                <div class="number"><?= number_format($stats['new_today']) ?></div>
                <div class="label">New Today</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters fade-in">
            <h3>
                <i class="fas fa-filter"></i>
                Filter Users
            </h3>
            <form method="GET" class="filter-row">
                <div class="filter-group">
                    <label for="role">Role</label>
                    <select name="role" id="role">
                        <option value="">All Roles</option>
                        <option value="user" <?= $role_filter === 'user' ? 'selected' : '' ?>>👤 Regular Users</option>
                        <option value="admin" <?= $role_filter === 'admin' ? 'selected' : '' ?>>🛡️ Admins</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="status">Status</label>
                    <select name="status" id="status">
                        <option value="">All Status</option>
                        <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>✅ Active</option>
                        <option value="blocked" <?= $status_filter === 'blocked' ? 'selected' : '' ?>>🚫 Blocked</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="search">Search</label>
                    <input type="text" name="search" id="search" placeholder="Username, email, phone..." value="<?= htmlspecialchars($search) ?>">
                </div>
                
                <button type="submit" class="filter-btn">
                    <i class="fas fa-search"></i>
                    Apply Filters
                </button>
                
                <a href="users_list.php" class="filter-btn clear-btn">
                    <i class="fas fa-times"></i>
                    Clear
                </a>
            </form>
        </div>

        <!-- Users Table -->
        <div class="table-container fade-in">
            <table>
                <thead>
                    <tr>
                        <th><i class="fas fa-user"></i> User</th>
                        <th><i class="fas fa-envelope"></i> Contact</th>
                        <th><i class="fas fa-shield-alt"></i> Role</th>
                        <th><i class="fas fa-chart-bar"></i> Orders</th>
                        <th><i class="fas fa-dollar-sign"></i> Total Spent</th>
                        <th><i class="fas fa-star"></i> Reviews</th>
                        <th><i class="fas fa-coins"></i> Points</th>
                        <th><i class="fas fa-info-circle"></i> Status</th>
                        <th><i class="fas fa-calendar"></i> Joined</th>
                        <th><i class="fas fa-cog"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $userCount = 0;
                    while ($user = mysqli_fetch_assoc($result)): 
                        $userCount++;
                    ?>
                    <tr>
                        <td>
                            <div class="user-info">
                                <?php if (!empty($user['profile_picture'])): ?>
                                    <img src="../uploads/<?= htmlspecialchars($user['profile_picture']) ?>" 
                                         alt="<?= htmlspecialchars($user['username']) ?>" 
                                         class="user-avatar">
                                <?php else: ?>
                                    <div class="user-avatar-placeholder">
                                        <?= strtoupper(substr($user['username'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <div class="user-details">
                                    <h4><?= htmlspecialchars($user['username']) ?></h4>
                                    <p><?= htmlspecialchars($user['gender'] ?? 'N/A') ?> • <?= $user['birthday'] ? date('M d, Y', strtotime($user['birthday'])) : 'N/A' ?></p>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div>
                                <strong><?= htmlspecialchars($user['email']) ?></strong><br>
                                <span style="color: hsl(38, 61%, 65%);"><?= htmlspecialchars($user['phone'] ?? 'No phone') ?></span>
                            </div>
                        </td>
                        <td>
                            <span class="role-badge role-<?= $user['role'] ?>">
                                <?= $user['role'] === 'admin' ? '🛡️' : '👤' ?> <?= ucfirst($user['role']) ?>
                            </span>
                        </td>
                        <td class="stats-cell">
                            <div class="stat-number"><?= number_format($user['total_orders']) ?></div>
                            <div class="stat-label">Orders</div>
                        </td>
                        <td class="stats-cell">
                            <div class="stat-number" style="color: hsl(120, 50%, 60%);"><?= number_format($user['total_spent'], 2) ?> EGP</div>
                            <div class="stat-label">Total Spent</div>
                        </td>
                        <td class="stats-cell">
                            <div class="stat-number"><?= number_format($user['total_reviews']) ?></div>
                            <div class="stat-label">Reviews</div>
                        </td>
                        <td class="points-cell"><?= number_format($user['total_points']) ?> pts</td>
                        <td>
                            <form method="POST" class="status-form">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <select name="status" class="status-select" onchange="this.form.submit()">
                                    <option value="active" <?= $user['status'] === 'active' ? 'selected' : '' ?>>✅ Active</option>
                                    <option value="blocked" <?= $user['status'] === 'blocked' ? 'selected' : '' ?>>🚫 Blocked</option>
                                </select>
                                <input type="hidden" name="update_status" value="1">
                            </form>
                        </td>
                        <td class="date-cell"><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                        <td class="actions">
                            <a href="user_profile.php?id=<?= $user['id'] ?>" class="action-btn view-btn">
                                <i class="fas fa-eye"></i>
                                View
                            </a>
                            <?php if ($user['role'] !== 'admin'): ?>
                            <a href="users_list.php?delete=<?= $user['id'] ?>" 
                               class="action-btn delete-btn"
                               onclick="return confirm('Are you sure you want to delete this user? This will delete all their data including orders, reviews, and points. This action cannot be undone.')">
                                <i class="fas fa-trash"></i>
                                Delete
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <?php if ($userCount === 0): ?>
            <div class="empty-state">
                <i class="fas fa-users"></i>
                <h3>No Users Found</h3>
                <p>No users match your current filters or there are no users in the system.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Auto-hide message after 5 seconds
        setTimeout(() => {
            const message = document.getElementById('message');
            if (message) {
                message.style.animation = 'slideInDown 0.5s ease reverse';
                setTimeout(() => {
                    message.style.display = 'none';
                }, 500);
            }
        }, 5000);

        // Enhanced hover effects for table rows
        document.querySelectorAll('tbody tr').forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.transform = 'translateX(5px)';
                this.style.boxShadow = '0 5px 15px rgba(0, 0, 0, 0.2)';
            });
            
            row.addEventListener('mouseleave', function() {
                this.style.transform = 'translateX(0)';
                this.style.boxShadow = 'none';
            });
        });

        // Initialize animations
        window.addEventListener('load', () => {
            const elements = document.querySelectorAll('.fade-in');
            elements.forEach((element, index) => {
                setTimeout(() => {
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Search functionality
        document.getElementById('search').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                this.form.submit();
            }
        });

        console.log('Users Management Dashboard loaded successfully! 👥');
    </script>
</body>
</html>

<?php mysqli_close($conn); ?>
<?php
session_start();
include('inc/connection.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Register/login.php");
    exit();
}

$message = "";
$messageType = "success";

// Handle Edit User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    $user_id = intval($_POST['user_id']);
    $username = $_POST['username'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $level = $_POST['level'];

    $stmt = $conn->prepare("UPDATE users SET username=?, email=?, role=? WHERE id=?");
    $stmt->bind_param("sssi", $username, $email, $role, $user_id);

    if ($stmt->execute()) {
        // Update user level
        $stmt2 = $conn->prepare("INSERT INTO user_levels (user_id, level) VALUES (?, ?) ON DUPLICATE KEY UPDATE level=?");
        $stmt2->bind_param("iss", $user_id, $level, $level);
        $stmt2->execute();
        $stmt2->close();

        $message = "User updated successfully! ✨";
        $messageType = "success";
    } else {
        $message = "Error updating user: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Handle Reset Points
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_points'])) {
    $user_id = intval($_POST['user_id']);
    
    $stmt = $conn->prepare("DELETE FROM user_points WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        $message = "Points reset successfully! 🔄";
        $messageType = "success";
    } else {
        $message = "Error resetting points: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Handle Toggle Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    $user_id = intval($_POST['user_id']);
    $current_status = $_POST['current_status'];
    $new_status = ($current_status === 'active') ? 'inactive' : 'active';
    
    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $user_id);
    
    if ($stmt->execute()) {
        $message = "User status updated successfully! 🔄";
        $messageType = "success";
    } else {
        $message = "Error updating status: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

function getUserStats($conn, $user_id) {
    $earned = 0;
    $redeemed = 0;
    $orders = 0;

    $res1 = mysqli_query($conn, "SELECT SUM(points) as earned FROM user_points WHERE user_id=$user_id AND change_type='earn'");
    if ($row1 = mysqli_fetch_assoc($res1)) $earned = $row1['earned'] ?: 0;

    $res2 = mysqli_query($conn, "SELECT SUM(points) as redeemed FROM user_points WHERE user_id=$user_id AND change_type='redeem'");
    if ($row2 = mysqli_fetch_assoc($res2)) $redeemed = $row2['redeemed'] ?: 0;

    $res3 = mysqli_query($conn, "SELECT COUNT(*) as total_orders FROM orders WHERE user_id=$user_id");
    if ($row3 = mysqli_fetch_assoc($res3)) $orders = $row3['total_orders'] ?: 0;

    return [$earned, $redeemed, $orders];
}

$search = $_GET['search'] ?? '';
$level_filter = $_GET['level'] ?? '';

$query = "SELECT u.*, l.level AS user_level, COALESCE(u.status, 'active') as status FROM users u 
          LEFT JOIN user_levels l ON u.id = l.user_id WHERE 1";
if (!empty($search)) {
    $query .= " AND (u.username LIKE '%$search%' OR u.email LIKE '%$search%')";
}
if (!empty($level_filter)) {
    $query .= " AND l.level = '" . mysqli_real_escape_string($conn, $level_filter) . "'";
}

$query .= " ORDER BY u.id DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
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
            max-width: 1400px;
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
            position: relative;
            overflow: hidden;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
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

        /* Search and Filter */
        .controls {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            align-items: center;
        }

        .search-box {
            position: relative;
            flex: 1;
            min-width: 300px;
        }

        .search-box input {
            width: 100%;
            padding: 15px 50px 15px 20px;
            background: hsla(210, 4%, 15%, 1);
            border: 1px solid hsla(210, 4%, 25%, 1);
            border-radius: 10px;
            color: hsl(38, 61%, 73%);
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 0 0 3px hsla(38, 61%, 73%, 0.1);
        }

        .search-box i {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: hsl(38, 61%, 73%);
        }

        .filter-select {
            padding: 15px 20px;
            background: hsla(210, 4%, 15%, 1);
            border: 1px solid hsla(210, 4%, 25%, 1);
            border-radius: 10px;
            color: hsl(38, 61%, 73%);
            font-size: 16px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .filter-select:focus {
            outline: none;
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 0 0 3px hsla(38, 61%, 73%, 0.1);
        }

        .filter-btn {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }

        .filter-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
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
        }

        th {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9em;
        }

        tr:hover {
            background: hsla(210, 4%, 18%, 1);
            transition: background 0.3s ease;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: hsla(210, 4%, 9%, 1);
            margin-right: 12px;
            display: inline-flex;
        }

        .user-info {
            display: flex;
            align-items: center;
        }

        .user-details {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            color: hsl(38, 61%, 73%);
        }

        .user-email {
            font-size: 0.85em;
            color: hsl(38, 61%, 65%);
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

        .level-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .level-bronze {
            background: linear-gradient(135deg, hsl(30, 70%, 50%), hsl(30, 70%, 40%));
            color: white;
        }

        .level-silver {
            background: linear-gradient(135deg, hsl(210, 50%, 60%), hsl(210, 50%, 50%));
            color: white;
        }

        .level-gold {
            background: linear-gradient(135deg, hsl(50, 70%, 50%), hsl(50, 70%, 40%));
            color: hsla(210, 4%, 9%, 1);
        }

        .level-platinum {
            background: linear-gradient(135deg, hsl(280, 70%, 50%), hsl(280, 70%, 40%));
            color: white;
        }

        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }

        .status-active {
            background: hsl(120, 50%, 50%);
            box-shadow: 0 0 10px hsla(120, 50%, 50%, 0.3);
        }

        .status-inactive {
            background: hsl(0, 50%, 50%);
            box-shadow: 0 0 10px hsla(0, 50%, 50%, 0.3);
        }

        .stats-cell {
            text-align: center;
            font-weight: 600;
            color: hsl(38, 61%, 73%);
        }

        .stats-number {
            font-size: 1.2em;
            display: block;
        }

        .stats-label {
            font-size: 0.8em;
            color: hsl(38, 61%, 65%);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Action Buttons */
        .actions {
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .action-btn {
            width: 35px;
            height: 35px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            position: relative;
            overflow: hidden;
        }

        .edit-btn {
            background: linear-gradient(135deg, hsl(200, 50%, 55%), hsl(200, 50%, 45%));
            color: white;
        }

        .reset-btn {
            background: linear-gradient(135deg, hsl(30, 50%, 55%), hsl(30, 50%, 45%));
            color: white;
        }

        .toggle-btn {
            background: linear-gradient(135deg, hsl(280, 50%, 55%), hsl(280, 50%, 45%));
            color: white;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        /* Modal Styles */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
            z-index: 1000;
            animation: fadeIn 0.3s ease;
        }

        .modal-overlay.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 30px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            animation: slideInUp 0.3s ease;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .modal-header h3 {
            color: hsl(38, 61%, 73%);
            font-size: 1.5em;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .close-btn {
            background: none;
            border: none;
            color: hsl(38, 61%, 73%);
            font-size: 24px;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .close-btn:hover {
            background: hsla(210, 4%, 25%, 1);
            transform: rotate(90deg);
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: hsl(38, 61%, 73%);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 15px;
            background: hsla(210, 4%, 20%, 1);
            border: 1px solid hsla(210, 4%, 30%, 1);
            border-radius: 10px;
            color: hsl(38, 61%, 73%);
            font-size: 16px;
            transition: all 0.3s ease;
            font-family: 'DM Sans', sans-serif;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 0 0 3px hsla(38, 61%, 73%, 0.1);
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 25px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
        }

        .btn-secondary {
            background: hsla(210, 4%, 25%, 1);
            color: hsl(38, 61%, 73%);
            border: 1px solid hsla(210, 4%, 35%, 1);
        }

        .btn-danger {
            background: linear-gradient(135deg, hsl(0, 50%, 55%), hsl(0, 50%, 45%));
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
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

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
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
        @media (max-width: 1024px) {
            .controls {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-box {
                min-width: auto;
            }
        }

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

            .table-container {
                overflow-x: auto;
            }

            table {
                min-width: 800px;
            }

            .modal {
                width: 95%;
                padding: 20px;
            }

            .form-actions {
                flex-direction: column;
            }
        }

        /* Ripple Effect */
        .ripple {
            position: absolute;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.3);
            transform: scale(0);
            animation: ripple-animation 0.6s linear;
            pointer-events: none;
        }

        @keyframes ripple-animation {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-users"></i>
                User Management
            </h1>
            <a href="admin_dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?= $messageType ?>" id="message">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="GET" class="controls">
            <div class="search-box">
                <input type="text" name="search" placeholder="Search by username or email..." value="<?= htmlspecialchars($search) ?>">
                <i class="fas fa-search"></i>
            </div>
            <select name="level" class="filter-select">
                <option value="">All Levels</option>
                <option value="Bronze" <?= $level_filter == 'Bronze' ? 'selected' : '' ?>>Bronze</option>
                <option value="Silver" <?= $level_filter == 'Silver' ? 'selected' : '' ?>>Silver</option>
                <option value="Gold" <?= $level_filter == 'Gold' ? 'selected' : '' ?>>Gold</option>
                <option value="Platinum" <?= $level_filter == 'Platinum' ? 'selected' : '' ?>>Platinum</option>
            </select>
            <button type="submit" class="filter-btn">
                <i class="fas fa-filter"></i>
                Filter
            </button>
        </form>

        <div class="table-container fade-in">
            <table>
                <thead>
                    <tr>
                        <th><i class="fas fa-hashtag"></i> ID</th>
                        <th><i class="fas fa-user"></i> User</th>
                        <th><i class="fas fa-shield-alt"></i> Role</th>
                        <th><i class="fas fa-medal"></i> Level</th>
                        <th><i class="fas fa-signal"></i> Status</th>
                        <th><i class="fas fa-coins"></i> Points Earned</th>
                        <th><i class="fas fa-gift"></i> Points Redeemed</th>
                        <th><i class="fas fa-shopping-cart"></i> Total Orders</th>
                        <th><i class="fas fa-cog"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $userCount = 0;
                    while ($row = mysqli_fetch_assoc($result)): 
                        $userCount++;
                        list($earned, $redeemed, $orders) = getUserStats($conn, $row['id']); 
                    ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td>
                            <div class="user-info">
                                <div class="user-avatar">
                                    <?= strtoupper(substr($row['username'], 0, 1)) ?>
                                </div>
                                <div class="user-details">
                                    <span class="user-name"><?= htmlspecialchars($row['username']) ?></span>
                                    <span class="user-email"><?= htmlspecialchars($row['email']) ?></span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="role-badge role-<?= $row['role'] ?>">
                                <?= htmlspecialchars($row['role']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($row['user_level']): ?>
                                <span class="level-badge level-<?= strtolower($row['user_level']) ?>">
                                    <?= htmlspecialchars($row['user_level']) ?>
                                </span>
                            <?php else: ?>
                                <span style="color: hsl(38, 61%, 65%);">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-indicator status-<?= $row['status'] ?>"></span>
                            <?= ucfirst($row['status']) ?>
                        </td>
                        <td class="stats-cell">
                            <span class="stats-number"><?= number_format($earned) ?></span>
                            <span class="stats-label">Earned</span>
                        </td>
                        <td class="stats-cell">
                            <span class="stats-number"><?= number_format($redeemed) ?></span>
                            <span class="stats-label">Redeemed</span>
                        </td>
                        <td class="stats-cell">
                            <span class="stats-number"><?= $orders ?></span>
                            <span class="stats-label">Orders</span>
                        </td>
                        <td class="actions">
                            <button class="action-btn edit-btn" onclick="editUser(<?= $row['id'] ?>, '<?= addslashes($row['username']) ?>', '<?= addslashes($row['email']) ?>', '<?= $row['role'] ?>', '<?= $row['user_level'] ?? '' ?>')" title="Edit User">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="action-btn reset-btn" onclick="resetPoints(<?= $row['id'] ?>, '<?= addslashes($row['username']) ?>')" title="Reset Points">
                                <i class="fas fa-undo"></i>
                            </button>
                            <button class="action-btn toggle-btn" onclick="toggleStatus(<?= $row['id'] ?>, '<?= addslashes($row['username']) ?>', '<?= $row['status'] ?>')" title="Toggle Status">
                                <i class="fas fa-power-off"></i>
                            </button>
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
                <p>No users match your search criteria.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Edit User Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <h3>
                    <i class="fas fa-edit"></i>
                    Edit User
                </h3>
                <button class="close-btn" onclick="closeModal('editModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" id="editForm">
                <input type="hidden" name="edit_user" value="1">
                <input type="hidden" name="user_id" id="editUserId">
                
                <div class="form-group">
                    <label for="editUsername">
                        <i class="fas fa-user"></i>
                        Username
                    </label>
                    <input type="text" name="username" id="editUsername" required>
                </div>
                
                <div class="form-group">
                    <label for="editEmail">
                        <i class="fas fa-envelope"></i>
                        Email
                    </label>
                    <input type="email" name="email" id="editEmail" required>
                </div>
                
                <div class="form-group">
                    <label for="editRole">
                        <i class="fas fa-shield-alt"></i>
                        Role
                    </label>
                    <select name="role" id="editRole" required>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="editLevel">
                        <i class="fas fa-medal"></i>
                        Level
                    </label>
                    <select name="level" id="editLevel">
                        <option value="">No Level</option>
                        <option value="Bronze">Bronze</option>
                        <option value="Silver">Silver</option>
                        <option value="Gold">Gold</option>
                        <option value="Platinum">Platinum</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">
                        <i class="fas fa-times"></i>
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Update User
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reset Points Modal -->
    <div class="modal-overlay" id="resetModal">
        <div class="modal">
            <div class="modal-header">
                <h3>
                    <i class="fas fa-undo"></i>
                    Reset Points
                </h3>
                <button class="close-btn" onclick="closeModal('resetModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div style="margin-bottom: 25px;">
                <p>Are you sure you want to reset all points for user <strong id="resetUsername"></strong>?</p>
                <p style="color: hsl(0, 50%, 65%); margin-top: 10px;">This action cannot be undone.</p>
            </div>
            
            <form method="POST" id="resetForm">
                <input type="hidden" name="reset_points" value="1">
                <input type="hidden" name="user_id" id="resetUserId">
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('resetModal')">
                        <i class="fas fa-times"></i>
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-undo"></i>
                        Reset Points
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toggle Status Modal -->
    <div class="modal-overlay" id="toggleModal">
        <div class="modal">
            <div class="modal-header">
                <h3>
                    <i class="fas fa-power-off"></i>
                    Toggle User Status
                </h3>
                <button class="close-btn" onclick="closeModal('toggleModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div style="margin-bottom: 25px;">
                <p>Are you sure you want to change the status of user <strong id="toggleUsername"></strong>?</p>
                <p style="color: hsl(38, 61%, 65%); margin-top: 10px;">Current status: <span id="currentStatus"></span></p>
            </div>
            
            <form method="POST" id="toggleForm">
                <input type="hidden" name="toggle_status" value="1">
                <input type="hidden" name="user_id" id="toggleUserId">
                <input type="hidden" name="current_status" id="toggleCurrentStatus">
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('toggleModal')">
                        <i class="fas fa-times"></i>
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-power-off"></i>
                        Toggle Status
                    </button>
                </div>
            </form>
        </div>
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

        // Modal functions
        function editUser(id, username, email, role, level) {
            document.getElementById('editUserId').value = id;
            document.getElementById('editUsername').value = username;
            document.getElementById('editEmail').value = email;
            document.getElementById('editRole').value = role;
            document.getElementById('editLevel').value = level;
            document.getElementById('editModal').classList.add('active');
        }

        function resetPoints(id, username) {
            document.getElementById('resetUserId').value = id;
            document.getElementById('resetUsername').textContent = username;
            document.getElementById('resetModal').classList.add('active');
        }

        function toggleStatus(id, username, status) {
            document.getElementById('toggleUserId').value = id;
            document.getElementById('toggleUsername').textContent = username;
            document.getElementById('toggleCurrentStatus').value = status;
            document.getElementById('currentStatus').textContent = status.charAt(0).toUpperCase() + status.slice(1);
            document.getElementById('toggleModal').classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        // Close modal when clicking outside
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal(this.id);
                }
            });
        });

        // Escape key to close modal
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-overlay.active').forEach(modal => {
                    closeModal(modal.id);
                });
            }
        });

        // Add ripple effect to buttons
        function createRipple(event) {
            const button = event.currentTarget;
            const circle = document.createElement('span');
            const diameter = Math.max(button.clientWidth, button.clientHeight);
            const radius = diameter / 2;

            circle.style.width = circle.style.height = `${diameter}px`;
            circle.style.left = `${event.clientX - button.offsetLeft - radius}px`;
            circle.style.top = `${event.clientY - button.offsetTop - radius}px`;
            circle.classList.add('ripple');

            const ripple = button.getElementsByClassName('ripple')[0];
            if (ripple) {
                ripple.remove();
            }

            button.appendChild(circle);
        }

        // Apply ripple effect to buttons
        document.querySelectorAll('.btn, .action-btn, .filter-btn, .back-btn').forEach(button => {
            button.style.position = 'relative';
            button.style.overflow = 'hidden';
            button.addEventListener('click', createRipple);
        });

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

        // Form validation
        document.getElementById('editForm').addEventListener('submit', function(e) {
            const username = document.getElementById('editUsername').value.trim();
            const email = document.getElementById('editEmail').value.trim();
            
            if (!username || !email) {
                alert('Please fill in all required fields');
                e.preventDefault();
                return;
            }
            
            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                alert('Please enter a valid email address');
                e.preventDefault();
                return;
            }
        });

        // Add loading state to form submission
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                
                // Re-enable after 3 seconds (fallback)
                setTimeout(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }, 3000);
            });
        });

        console.log('User Management Dashboard loaded successfully! 👥');
    </script>
</body>
</html>
<?php mysqli_close($conn); ?>
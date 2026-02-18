<?php
session_start();
include('inc/connection.php');

// التأكد أن المستخدم أدمن فقط
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Register/login.php");
    exit();
}

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($user_id <= 0) {
    header("Location: users_list.php");
    exit();
}

$message = "";
$messageType = "success";

// معالجة الإجراءات الإدارية
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'reset_password':
                $new_password = password_hash('123456', PASSWORD_DEFAULT);
                $update = mysqli_query($conn, "UPDATE users SET password = '$new_password' WHERE id = $user_id");
                if ($update) {
                    $message = "Password reset successfully! New password: 123456";
                    $messageType = "success";
                } else {
                    $message = "Error resetting password: " . mysqli_error($conn);
                    $messageType = "error";
                }
                break;
                
            case 'add_points':
                $points = intval($_POST['points']);
                $reason = mysqli_real_escape_string($conn, $_POST['reason']);
                
                // إضافة النقاط
                mysqli_query($conn, "UPDATE users SET total_points = total_points + $points WHERE id = $user_id");
                
                // تسجيل في سجل النقاط
                mysqli_query($conn, "INSERT INTO user_points (user_id, points, type, description, created_at) 
                                   VALUES ($user_id, $points, 'earn', '$reason', NOW())");
                
                $message = "Added $points points successfully!";
                $messageType = "success";
                break;
                
            case 'send_message':
                $message_text = mysqli_real_escape_string($conn, $_POST['message_text']);
                $insert = mysqli_query($conn, "INSERT INTO admin_messages (user_id, message, sent_at) 
                                              VALUES ($user_id, '$message_text', NOW())");
                if ($insert) {
                    $message = "Message sent successfully!";
                    $messageType = "success";
                } else {
                    $message = "Error sending message: " . mysqli_error($conn);
                    $messageType = "error";
                }
                break;
        }
    }
}

// حذف المستخدم
if (isset($_GET['delete']) && $_GET['delete'] == 'confirm') {
    // حذف جميع البيانات المرتبطة بالمستخدم
    mysqli_query($conn, "DELETE FROM orders WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM user_points WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM user_levels WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM user_coupons WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM reviews WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM admin_messages WHERE user_id = $user_id");
    
    $delete = mysqli_query($conn, "DELETE FROM users WHERE id = $user_id");
    
    if ($delete) {
        header("Location: users_list.php?message=User deleted successfully");
        exit();
    } else {
        $message = "Error deleting user: " . mysqli_error($conn);
        $messageType = "error";
    }
}

// بيانات المستخدم
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user = mysqli_fetch_assoc($user_query);
if (!$user) {
    echo "User not found.";
    exit();
}

// الطلبات مع الإحصائيات
$orders_query = mysqli_query($conn, "SELECT * FROM orders WHERE user_id = $user_id ORDER BY order_date DESC");
$orders_stats_query = mysqli_query($conn, "SELECT 
    COUNT(*) as total_orders,
    SUM(total_price) as total_spent,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders
    FROM orders WHERE user_id = $user_id");
$orders_stats = mysqli_fetch_assoc($orders_stats_query);

// النقاط
$points_query = mysqli_query($conn, "SELECT 
    SUM(CASE WHEN type = 'earn' THEN points ELSE 0 END) AS earned,
    SUM(CASE WHEN type = 'redeem' THEN points ELSE 0 END) AS redeemed 
    FROM user_points WHERE user_id = $user_id");
$points = mysqli_fetch_assoc($points_query);

// سجل النقاط
$points_history_query = mysqli_query($conn, "SELECT * FROM user_points WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 10");

// المستوى
$level_query = mysqli_query($conn, "SELECT * FROM user_levels WHERE user_id = $user_id");
$level = mysqli_fetch_assoc($level_query);

// الكوبونات
$coupons_query = mysqli_query($conn, "SELECT uc.*, c.name as coupon_name, c.discount_value 
                                     FROM user_coupons uc 
                                     LEFT JOIN coupons c ON uc.coupon_id = c.id 
                                     WHERE uc.user_id = $user_id 
                                     ORDER BY uc.redeemed_at DESC");

// التقييمات
$reviews_query = mysqli_query($conn, "SELECT r.*, m.name as menu_name 
                                     FROM reviews r 
                                     LEFT JOIN menu m ON r.menu_id = m.id 
                                     WHERE r.user_id = $user_id 
                                     ORDER BY r.created_at DESC");

// الرسائل الإدارية
$messages_query = mysqli_query($conn, "SELECT * FROM admin_messages WHERE user_id = $user_id ORDER BY sent_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - <?= htmlspecialchars($user['username']) ?></title>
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

        .header-actions {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .back-btn, .action-btn {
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
            cursor: pointer;
        }

        .back-btn:hover, .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .danger-btn {
            background: linear-gradient(135deg, hsl(0, 70%, 55%), hsl(0, 70%, 45%));
            color: white;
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

        /* Profile Header */
        .profile-header {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            display: flex;
            align-items: center;
            gap: 30px;
            position: relative;
            overflow: hidden;
        }

        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid hsl(38, 61%, 73%);
            object-fit: cover;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .default-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3em;
            font-weight: 700;
            color: hsla(210, 4%, 9%, 1);
            border: 4px solid hsl(38, 61%, 73%);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .profile-info h2 {
            color: hsl(38, 61%, 73%);
            font-size: 2em;
            margin-bottom: 10px;
        }

        .profile-info .email {
            color: hsl(38, 61%, 65%);
            font-size: 1.1em;
            margin-bottom: 15px;
        }

        .profile-badges {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .level-badge {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
        }

        .points-badge {
            background: linear-gradient(135deg, hsl(120, 50%, 50%), hsl(120, 50%, 40%));
            color: white;
        }

        /* Grid Layout */
        .content-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }

        .section-card {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 25px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .section-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
            border-color: hsl(38, 61%, 73%);
        }

        .section-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
        }

        .section-card h3 {
            color: hsl(38, 61%, 73%);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.3em;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid hsla(210, 4%, 25%, 1);
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            color: hsl(38, 61%, 65%);
            font-weight: 500;
        }

        .info-value {
            color: hsl(38, 61%, 73%);
            font-weight: 600;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 25px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            text-align: center;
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

        /* Order Cards */
        .order-card {
            background: hsla(210, 4%, 20%, 1);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            border: 1px solid hsla(210, 4%, 30%, 1);
            transition: all 0.3s ease;
        }

        .order-card:hover {
            background: hsla(210, 4%, 25%, 1);
            transform: translateX(5px);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .order-id {
            font-weight: 700;
            color: hsl(38, 61%, 73%);
            font-family: 'Courier New', monospace;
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

        .status-pending {
            background: linear-gradient(135deg, hsl(30, 70%, 50%), hsl(30, 70%, 40%));
            color: white;
        }

        .status-confirmed {
            background: linear-gradient(135deg, hsl(200, 70%, 50%), hsl(200, 70%, 40%));
            color: white;
        }

        .status-processing {
            background: linear-gradient(135deg, hsl(260, 70%, 50%), hsl(260, 70%, 40%));
            color: white;
        }

        .status-completed {
            background: linear-gradient(135deg, hsl(120, 50%, 50%), hsl(120, 50%, 40%));
            color: white;
        }

        .status-cancelled {
            background: linear-gradient(135deg, hsl(0, 70%, 50%), hsl(0, 70%, 40%));
            color: white;
        }

        .order-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            margin-bottom: 15px;
        }

        .order-detail {
            display: flex;
            flex-direction: column;
        }

        .order-detail .label {
            color: hsl(38, 61%, 65%);
            font-size: 0.9em;
        }

        .order-detail .value {
            color: hsl(38, 61%, 73%);
            font-weight: 600;
        }

        .price-value {
            color: hsl(120, 50%, 60%);
            font-weight: 700;
        }

        /* Points History */
        .points-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid hsla(210, 4%, 25%, 1);
        }

        .points-item:last-child {
            border-bottom: none;
        }

        .points-type {
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 0.75em;
            font-weight: 600;
            text-transform: uppercase;
        }

        .points-earn {
            background: hsla(120, 50%, 25%, 1);
            color: hsl(120, 50%, 75%);
        }

        .points-redeem {
            background: hsla(0, 70%, 25%, 1);
            color: hsl(0, 70%, 75%);
        }

        .points-value {
            font-weight: 700;
            color: hsl(38, 61%, 73%);
        }

        /* Reviews */
        .review-card {
            background: hsla(210, 4%, 20%, 1);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border: 1px solid hsla(210, 4%, 30%, 1);
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .review-rating {
            color: #ffc107;
        }

        .review-text {
            color: hsl(38, 61%, 73%);
            line-height: 1.5;
        }

        /* Admin Tools */
        .admin-tools {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 25px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }

        .admin-tools::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, hsl(0, 70%, 50%), hsl(0, 70%, 40%));
        }

        .admin-tools h3 {
            color: hsl(0, 70%, 60%);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .tools-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .tool-card {
            background: hsla(210, 4%, 20%, 1);
            border-radius: 10px;
            padding: 20px;
            border: 1px solid hsla(210, 4%, 30%, 1);
        }

        .tool-card h4 {
            color: hsl(38, 61%, 73%);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            color: hsl(38, 61%, 73%);
            margin-bottom: 5px;
            font-weight: 500;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            border-radius: 8px;
            background: hsla(210, 4%, 20%, 1);
            color: hsl(38, 61%, 73%);
            font-family: inherit;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 0 0 3px rgba(245, 215, 162, 0.1);
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            justify-content: center;
            text-decoration: none;
            font-family: inherit;
        }

        .btn-primary {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
        }

        .btn-success {
            background: linear-gradient(135deg, hsl(120, 50%, 55%), hsl(120, 50%, 45%));
            color: white;
        }

        .btn-danger {
            background: linear-gradient(135deg, hsl(0, 70%, 55%), hsl(0, 70%, 45%));
            color: white;
        }

        .btn-warning {
            background: linear-gradient(135deg, hsl(30, 70%, 55%), hsl(30, 70%, 45%));
            color: white;
        }

        .btn:hover {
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

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: hsl(38, 61%, 65%);
        }

        .empty-state i {
            font-size: 3em;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .empty-state h4 {
            font-size: 1.2em;
            margin-bottom: 8px;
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

            .profile-header {
                flex-direction: column;
                text-align: center;
            }

            .content-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }

            .tools-grid {
                grid-template-columns: 1fr;
            }

            .order-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-user-circle"></i>
                User Profile: <?= htmlspecialchars($user['username']) ?>
            </h1>
            <div class="header-actions">
                <button onclick="showModal('editModal')" class="action-btn">
                    <i class="fas fa-edit"></i>
                    Edit User
                </button>
                <button onclick="showModal('deleteModal')" class="action-btn danger-btn">
                    <i class="fas fa-trash"></i>
                    Delete User
                </button>
                <a href="users_list.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                    Back to Users
                </a>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?= $messageType ?>" id="message">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Profile Header -->
        <div class="profile-header fade-in">
            <?php if (!empty($user['profile_picture'])): ?>
                <img src="../uploads/<?= htmlspecialchars($user['profile_picture']) ?>" 
                     alt="Profile Picture" class="profile-avatar">
            <?php else: ?>
                <div class="default-avatar">
                    <?= strtoupper(substr($user['username'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            
            <div class="profile-info">
                <h2><?= htmlspecialchars($user['username']) ?></h2>
                <div class="email"><?= htmlspecialchars($user['email']) ?></div>
                <div class="profile-badges">
                    <span class="badge level-badge">
                        <i class="fas fa-star"></i>
                        <?= $level['level_name'] ?? 'Bronze' ?> Member
                    </span>
                    <span class="badge points-badge">
                        <i class="fas fa-coins"></i>
                        <?= number_format($user['total_points']) ?> Points
                    </span>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="stats-grid fade-in">
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-shopping-cart" style="color: hsl(38, 61%, 73%);"></i>
                </div>
                <div class="number"><?= number_format($orders_stats['total_orders']) ?></div>
                <div class="label">Total Orders</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-dollar-sign" style="color: hsl(120, 50%, 60%);"></i>
                </div>
                <div class="number"><?= number_format($orders_stats['total_spent'], 2) ?> EGP</div>
                <div class="label">Total Spent</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-check-circle" style="color: hsl(120, 50%, 60%);"></i>
                </div>
                <div class="number"><?= number_format($orders_stats['completed_orders']) ?></div>
                <div class="label">Completed Orders</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-coins" style="color: hsl(38, 61%, 73%);"></i>
                </div>
                <div class="number"><?= number_format($points['earned'] ?? 0) ?></div>
                <div class="label">Points Earned</div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid fade-in">
            <!-- Basic Information -->
            <div class="section-card">
                <h3>
                    <i class="fas fa-info-circle"></i>
                    Basic Information
                </h3>
                <div class="info-row">
                    <span class="info-label">Username:</span>
                    <span class="info-value"><?= htmlspecialchars($user['username']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?= htmlspecialchars($user['email']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Phone:</span>
                    <span class="info-value"><?= htmlspecialchars($user['phone'] ?? 'N/A') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Gender:</span>
                    <span class="info-value"><?= htmlspecialchars($user['gender']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Birthday:</span>
                    <span class="info-value"><?= htmlspecialchars($user['birthday']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Joined:</span>
                    <span class="info-value"><?= date('M d, Y', strtotime($user['created_at'])) ?></span>
                </div>
            </div>

            <!-- Loyalty Information -->
            <div class="section-card">
                <h3>
                    <i class="fas fa-trophy"></i>
                    Loyalty Program
                </h3>
                <div class="info-row">
                    <span class="info-label">Current Points:</span>
                    <span class="info-value points-badge"><?= number_format($user['total_points']) ?> pts</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Points Earned:</span>
                    <span class="info-value"><?= number_format($points['earned'] ?? 0) ?> pts</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Points Redeemed:</span>
                    <span class="info-value"><?= number_format($points['redeemed'] ?? 0) ?> pts</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Membership Level:</span>
                    <span class="info-value level-badge"><?= $level['level_name'] ?? 'Bronze' ?></span>
                </div>
                <?php if ($level): ?>
                <div class="info-row">
                    <span class="info-label">Progress:</span>
                    <span class="info-value"><?= $level['progress'] ?? 0 ?>%</span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="section-card fade-in">
            <h3>
                <i class="fas fa-shopping-cart"></i>
                Recent Orders
            </h3>
            <?php if (mysqli_num_rows($orders_query) > 0): ?>
                <?php while ($order = mysqli_fetch_assoc($orders_query)): ?>
                <div class="order-card">
                    <div class="order-header">
                        <span class="order-id">#ORDER-<?= $order['order_id'] ?></span>
                        <span class="status-badge status-<?= strtolower($order['status']) ?>">
                            <?php
                            $status_icons = [
                                'pending' => '⏳',
                                'confirmed' => '✅',
                                'processing' => '🔄',
                                'completed' => '✔️',
                                'cancelled' => '❌'
                            ];
                            echo $status_icons[$order['status']] ?? '';
                            ?>
                            <?= ucfirst($order['status']) ?>
                        </span>
                    </div>
                    <div class="order-details">
                        <div class="order-detail">
                            <span class="label">Date:</span>
                            <span class="value"><?= date('M d, Y - H:i', strtotime($order['order_date'])) ?></span>
                        </div>
                        <div class="order-detail">
                            <span class="label">Total:</span>
                            <span class="value price-value"><?= number_format($order['total_price'], 2) ?> EGP</span>
                        </div>
                        <div class="order-detail">
                            <span class="label">Type:</span>
                            <span class="value"><?= ucfirst($order['order_type']) ?></span>
                        </div>
                        <div class="order-detail">
                            <span class="label">Payment:</span>
                            <span class="value"><?= ucfirst($order['payment_method']) ?></span>
                        </div>
                    </div>
                    <a href="order_details.php?id=<?= $order['order_id'] ?>" class="btn btn-primary" style="width: fit-content; margin-top: 10px;">
                        <i class="fas fa-eye"></i>
                        View Details
                    </a>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-cart"></i>
                    <h4>No Orders Found</h4>
                    <p>This user hasn't placed any orders yet.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Points History -->
        <div class="content-grid fade-in">
            <div class="section-card">
                <h3>
                    <i class="fas fa-history"></i>
                    Points History
                </h3>
                <?php if (mysqli_num_rows($points_history_query) > 0): ?>
                    <?php while ($point = mysqli_fetch_assoc($points_history_query)): ?>
                    <div class="points-item">
                        <div>
                            <span class="points-type points-<?= $point['type'] ?>">
                                <?= ucfirst($point['type']) ?>
                            </span>
                            <div style="margin-top: 5px; color: hsl(38, 61%, 65%); font-size: 0.9em;">
                                <?= htmlspecialchars($point['description']) ?>
                            </div>
                            <div style="margin-top: 3px; color: hsl(38, 61%, 55%); font-size: 0.8em;">
                                <?= date('M d, Y - H:i', strtotime($point['created_at'])) ?>
                            </div>
                        </div>
                        <div class="points-value">
                            <?= $point['type'] === 'earn' ? '+' : '-' ?><?= number_format($point['points']) ?> pts
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-coins"></i>
                        <h4>No Points History</h4>
                        <p>No points transactions found.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- User Coupons -->
            <div class="section-card">
                <h3>
                    <i class="fas fa-ticket-alt"></i>
                    User Coupons
                </h3>
                <?php if (mysqli_num_rows($coupons_query) > 0): ?>
                    <?php while ($coupon = mysqli_fetch_assoc($coupons_query)): ?>
                    <div class="points-item">
                        <div>
                            <strong style="color: hsl(38, 61%, 73%);"><?= htmlspecialchars($coupon['coupon_name']) ?></strong>
                            <div style="margin-top: 3px; color: hsl(38, 61%, 55%); font-size: 0.8em;">
                                Redeemed: <?= date('M d, Y', strtotime($coupon['redeemed_at'])) ?>
                            </div>
                        </div>
                        <div class="points-value" style="color: hsl(120, 50%, 60%);">
                            <?= $coupon['discount_value'] ?>% OFF
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-ticket-alt"></i>
                        <h4>No Coupons</h4>
                        <p>No coupons redeemed yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Reviews -->
        <div class="section-card fade-in">
            <h3>
                <i class="fas fa-star"></i>
                User Reviews
            </h3>
            <?php if (mysqli_num_rows($reviews_query) > 0): ?>
                <?php while ($review = mysqli_fetch_assoc($reviews_query)): ?>
                <div class="review-card">
                    <div class="review-header">
                        <strong style="color: hsl(38, 61%, 73%);"><?= htmlspecialchars($review['menu_name']) ?></strong>
                        <div class="review-rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star<?= $i <= $review['rating'] ? '' : '-o' ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="review-text"><?= htmlspecialchars($review['review_text']) ?></div>
                    <div style="margin-top: 10px; color: hsl(38, 61%, 55%); font-size: 0.8em;">
                        <?= date('M d, Y', strtotime($review['created_at'])) ?>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-star"></i>
                    <h4>No Reviews</h4>
                    <p>This user hasn't written any reviews yet.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Admin Tools -->
        <div class="admin-tools fade-in">
            <h3>
                <i class="fas fa-tools"></i>
                Admin Tools
            </h3>
            <div class="tools-grid">
                <!-- Reset Password -->
                <div class="tool-card">
                    <h4>
                        <i class="fas fa-key"></i>
                        Reset Password
                    </h4>
                    <p style="color: hsl(38, 61%, 65%); margin-bottom: 15px; font-size: 0.9em;">
                        Reset user password to default (123456)
                    </p>
                    <form method="POST">
                        <input type="hidden" name="action" value="reset_password">
                        <button type="submit" class="btn btn-warning" style="width: 100%;" 
                                onclick="return confirm('Are you sure you want to reset this user\'s password?')">
                            <i class="fas fa-key"></i>
                            Reset Password
                        </button>
                    </form>
                </div>

                <!-- Add Points -->
                <div class="tool-card">
                    <h4>
                        <i class="fas fa-plus-circle"></i>
                        Add Points
                    </h4>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_points">
                        <div class="form-group">
                            <label for="points">Points Amount:</label>
                            <input type="number" name="points" id="points" min="1" required>
                        </div>
                        <div class="form-group">
                            <label for="reason">Reason:</label>
                            <input type="text" name="reason" id="reason" placeholder="e.g., Bonus points" required>
                        </div>
                        <button type="submit" class="btn btn-success" style="width: 100%;">
                            <i class="fas fa-plus"></i>
                            Add Points
                        </button>
                    </form>
                </div>

                <!-- Send Message -->
                <div class="tool-card">
                    <h4>
                        <i class="fas fa-envelope"></i>
                        Send Message
                    </h4>
                    <form method="POST">
                        <input type="hidden" name="action" value="send_message">
                        <div class="form-group">
                            <label for="message_text">Message:</label>
                            <textarea name="message_text" id="message_text" rows="4" 
                                    placeholder="Enter your message..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            <i class="fas fa-paper-plane"></i>
                            Send Message
                        </button>
                    </form>
                </div>

                <!-- Recent Messages -->
                <div class="tool-card">
                    <h4>
                        <i class="fas fa-comments"></i>
                        Recent Messages
                    </h4>
                    <?php if (mysqli_num_rows($messages_query) > 0): ?>
                        <div style="max-height: 200px; overflow-y: auto;">
                            <?php while ($msg = mysqli_fetch_assoc($messages_query)): ?>
                            <div style="padding: 10px 0; border-bottom: 1px solid hsla(210, 4%, 25%, 1);">
                                <div style="color: hsl(38, 61%, 73%); font-size: 0.9em; margin-bottom: 5px;">
                                    <?= htmlspecialchars($msg['message']) ?>
                                </div>
                                <div style="color: hsl(38, 61%, 55%); font-size: 0.8em;">
                                    <?= date('M d, Y - H:i', strtotime($msg['sent_at'])) ?>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 20px 10px;">
                            <i class="fas fa-comments"></i>
                            <p style="margin: 0; font-size: 0.9em;">No messages sent</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal">
            <div class="modal-header">
                <h3>
                    <i class="fas fa-exclamation-triangle" style="color: hsl(0, 70%, 60%);"></i>
                    Delete User Account
                </h3>
                <button class="close-btn" onclick="closeModal('deleteModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div style="margin-bottom: 25px;">
                <p style="color: hsl(0, 70%, 70%); margin-bottom: 15px;">
                    <strong>⚠️ WARNING: This action cannot be undone!</strong>
                </p>
                <p style="color: hsl(38, 61%, 73%); margin-bottom: 15px;">
                    Deleting this user will permanently remove:
                </p>
                <ul style="color: hsl(38, 61%, 65%); margin-left: 20px; margin-bottom: 15px;">
                    <li>User account and profile</li>
                    <li>All order history</li>
                    <li>Points and loyalty data</li>
                    <li>Reviews and ratings</li>
                    <li>Coupons and rewards</li>
                    <li>All associated data</li>
                </ul>
                <p style="color: hsl(38, 61%, 73%);">
                    Are you absolutely sure you want to delete <strong><?= htmlspecialchars($user['username']) ?></strong>?
                </p>
            </div>
            
            <div style="display: flex; gap: 15px; justify-content: flex-end;">
                <button class="btn btn-primary" onclick="closeModal('deleteModal')">
                    <i class="fas fa-times"></i>
                    Cancel
                </button>
                <a href="user_profile.php?id=<?= $user_id ?>&delete=confirm" class="btn btn-danger"
                   onclick="return confirm('Type DELETE to confirm: ') && prompt('Type DELETE to confirm:') === 'DELETE'">
                    <i class="fas fa-trash"></i>
                    Delete User
                </a>
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <h3>
                    <i class="fas fa-edit"></i>
                    Edit User Information
                </h3>
                <button class="close-btn" onclick="closeModal('editModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div style="text-align: center; padding: 40px 20px; color: hsl(38, 61%, 65%);">
                <i class="fas fa-tools" style="font-size: 3em; margin-bottom: 15px; opacity: 0.5;"></i>
                <h4 style="color: hsl(38, 61%, 73%); margin-bottom: 10px;">Feature Coming Soon</h4>
                <p>User editing functionality will be available in the next update.</p>
            </div>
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

        // Show modal
        function showModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        // Close modal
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

        console.log('User Profile Dashboard loaded successfully! 👤');
    </script>
</body>
</html>

<?php mysqli_close($conn); ?>
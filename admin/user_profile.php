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
    if (isset($_POST['reset_password'])) {
        // إعادة تعيين كلمة المرور
        $new_password = password_hash('123456', PASSWORD_DEFAULT);
        $update = mysqli_query($conn, "UPDATE users SET password = '$new_password' WHERE id = $user_id");
        
        if ($update) {
            $message = "Password reset successfully! New password: 123456 🔑";
            $messageType = "success";
        } else {
            $message = "Error resetting password.";
            $messageType = "error";
        }
    }
    
    if (isset($_POST['add_points'])) {
        // إضافة نقاط
        $points = isset($_POST['points']) ? intval($_POST['points']) : 0;
        $reason = mysqli_real_escape_string($conn, $_POST['reason']);

        
        if ($points > 0) {
            // إضافة النقاط للمستخدم
            mysqli_query($conn, "UPDATE users SET total_points = total_points + $points WHERE id = $user_id");
            
            // إضافة سجل النقاط
            mysqli_query($conn, "INSERT INTO user_points (user_id, points, change_type, description, created_at) 
                               VALUES ($user_id, $points, 'earn', '$reason', NOW())");
            
            $message = "Added $points points successfully! 🎯";
            $messageType = "success";
        }
    }
    
    if (isset($_POST['send_message'])) {
        // إرسال رسالة
        $message_text = mysqli_real_escape_string($conn, $_POST['message_text']);
        $admin_id = $_SESSION['id'];
        
        mysqli_query($conn, "INSERT INTO admin_messages (admin_id, user_id, sent_at ,message) 
                           VALUES ($admin_id, $user_id, NOW() ,'$message_text')");
        
        $message = "Message sent successfully! 📧";
        $messageType = "success";
    }
}

// حذف المستخدم
if (isset($_GET['delete']) && $_GET['delete'] == 'confirm') {
    // حذف جميع البيانات المرتبطة
    mysqli_query($conn, "DELETE FROM order_items WHERE order_id IN (SELECT order_id FROM orders WHERE user_id = $user_id)");
    mysqli_query($conn, "DELETE FROM orders WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM user_points WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM user_levels WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM reviews WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM coupons WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM admin_messages WHERE user_id = $user_id");
    
    // حذف المستخدم
    $delete = mysqli_query($conn, "DELETE FROM users WHERE id = $user_id AND role != 'admin'");
    
    if ($delete) {
        header("Location: users_list.php?message=User deleted successfully");
        exit();
    }
}

// جلب بيانات المستخدم
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

if (!$user) {
    header("Location: users_list.php");
    exit();
}

$admin_messages_query = "
SELECT * FROM admin_messages
WHERE user_id = $user_id 
ORDER BY sent_at DESC
";

$admin_messages_result = mysqli_query($conn, $admin_messages_query);

// جلب إحصائيات المستخدم
$stats_query = "
SELECT 
    COUNT(o.order_id) as total_orders,
    SUM(CASE WHEN o.status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
    COALESCE(SUM(o.total_price), 0) as total_spent,
    (SELECT COUNT(*) FROM reviews WHERE user_id = $user_id) as total_reviews,
    (SELECT AVG(rating) FROM reviews WHERE user_id = $user_id) as avg_rating
FROM orders o
WHERE o.user_id = $user_id
";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// جلب الطلبات الأخيرة
$orders_query = "
SELECT o.*, 
    (SELECT COUNT(*) FROM order_items WHERE order_id = o.order_id) as items_count
FROM orders o
WHERE o.user_id = $user_id
ORDER BY o.order_date DESC
LIMIT 10
";
$orders_result = mysqli_query($conn, $orders_query);

// جلب نقاط المستخدم
$points_query = "
SELECT 
    SUM(CASE WHEN change_type = 'earn' THEN points ELSE 0 END) as total_earned,
    SUM(CASE WHEN change_type = 'redeem' THEN points ELSE 0 END) as total_redeemed
FROM user_points 
WHERE user_id = $user_id
";
$points_result = mysqli_query($conn, $points_query);
$points_data = mysqli_fetch_assoc($points_result);

// جلب سجل النقاط
$points_history_query = "
SELECT * FROM user_points 
WHERE user_id = $user_id 
ORDER BY date DESC
LIMIT 10
";
$points_history_result = mysqli_query($conn, $points_history_query);

// جلب التقييمات
$reviews_query = "
SELECT r.*, m.name as menu_name 
FROM reviews r
LEFT JOIN menu_items m ON r.item_id = m.item_id
WHERE r.user_id = $user_id
ORDER BY r.review_date DESC
LIMIT 5
";
$reviews_result = mysqli_query($conn, $reviews_query);

// جلب الكوبونات
$coupons_query = "
SELECT * FROM coupons 
WHERE user_id = $user_id 
ORDER BY issued_at DESC
LIMIT 5
";
$coupons_result = mysqli_query($conn, $coupons_query);

// جلب الرسائل الإدارية
$messages_query = "
SELECT am.*, a.username as admin_name 
FROM admin_messages am
LEFT JOIN users a ON am.admin_id = a.id
WHERE am.user_id = $user_id
ORDER BY sent_at DESC
LIMIT 5
";
$messages_result = mysqli_query($conn, $messages_query);

// تحديد مستوى العضوية
$membership_level = 'Bronze';
$membership_color = 'hsl(30, 70%, 60%)';
if ($user['total_points'] >= 1000) {
    $membership_level = 'Platinum';
    $membership_color = 'hsl(260, 70%, 60%)';
} elseif ($user['total_points'] >= 500) {
    $membership_level = 'Gold';
    $membership_color = 'hsl(45, 100%, 60%)';
} elseif ($user['total_points'] >= 200) {
    $membership_level = 'Silver';
    $membership_color = 'hsl(0, 0%, 70%)';
}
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

        /* Profile Header */
        .profile-header {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 40px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            position: relative;
            overflow: hidden;
        }

        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
        }

        .profile-info {
            display: flex;
            align-items: center;
            gap: 30px;
            flex-wrap: wrap;
        }

        .profile-avatar {
            position: relative;
        }

        .avatar-image {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid hsl(38, 61%, 73%);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .avatar-placeholder {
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

        .membership-badge {
            position: absolute;
            bottom: -5px;
            right: -5px;
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 2px solid hsla(210, 4%, 9%, 1);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .profile-details h2 {
            font-size: 2.2em;
            margin-bottom: 10px;
            color: hsl(38, 61%, 73%);
        }

        .profile-meta {
            display: flex;
            gap: 30px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: hsl(38, 61%, 65%);
        }

        .meta-item i {
            color: hsl(38, 61%, 73%);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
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
            font-size: 2.2em;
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

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        .content-section {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 30px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            transition: all 0.3s ease;
        }

        .content-section:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            border-color: hsl(38, 61%, 73%);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid hsla(210, 4%, 25%, 1);
        }

        .section-header h3 {
            color: hsl(38, 61%, 73%);
            font-size: 1.4em;
            display: flex;
            align-items: center;
            gap: 10px;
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: hsl(38, 61%, 65%);
            font-size: 0.9em;
        }

        .order-price {
            font-weight: 600;
            color: hsl(120, 50%, 60%);
            font-size: 1.1em;
        }

        /* Points History */
        .points-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: hsla(210, 4%, 20%, 1);
            border-radius: 8px;
            margin-bottom: 10px;
            border: 1px solid hsla(210, 4%, 30%, 1);
        }

        .points-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .points-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .points-earn {
            background: linear-gradient(135deg, hsl(120, 50%, 50%), hsl(120, 50%, 40%));
            color: white;
        }

        .points-redeem {
            background: linear-gradient(135deg, hsl(0, 70%, 50%), hsl(0, 70%, 40%));
            color: white;
        }

        .points-details h4 {
            color: hsl(38, 61%, 73%);
            margin-bottom: 3px;
        }

        .points-details p {
            color: hsl(38, 61%, 65%);
            font-size: 0.9em;
        }

        .points-amount {
            font-weight: 700;
            font-size: 1.1em;
        }

        .points-amount.earn {
            color: hsl(120, 50%, 60%);
        }

        .points-amount.redeem {
            color: hsl(0, 70%, 60%);
        }

        /* Reviews */
        .review-card {
            background: hsla(210, 4%, 20%, 1);
            border-radius: 10px;
            padding: 20px;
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
            display: flex;
            gap: 3px;
        }

        .star {
            color: hsl(45, 100%, 60%);
        }

        .star.empty {
            color: hsla(210, 4%, 40%, 1);
        }

        .review-text {
            color: hsl(38, 61%, 73%);
            line-height: 1.6;
            margin-bottom: 10px;
        }

        .review-meta {
            color: hsl(38, 61%, 65%);
            font-size: 0.9em;
        }

        /* Admin Tools */
        .admin-tools {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 30px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            margin-bottom: 30px;
        }

        .admin-tools h3 {
            color: hsl(38, 61%, 73%);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .tools-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .tool-btn {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            padding: 15px 20px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .tool-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .tool-btn.danger {
            background: linear-gradient(135deg, hsl(0, 70%, 55%), hsl(0, 70%, 45%));
            color: white;
        }

        .tool-btn.secondary {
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

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: hsl(38, 61%, 73%);
            margin-bottom: 8px;
            font-weight: 500;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            border-radius: 8px;
            background: hsla(210, 4%, 20%, 1);
            color: hsl(38, 61%, 73%);
            font-family: inherit;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 0 0 3px rgba(245, 215, 162, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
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

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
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

            .profile-info {
                flex-direction: column;
                text-align: center;
            }

            .profile-meta {
                justify-content: center;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }

            .content-grid {
                grid-template-columns: 1fr;
            }

            .tools-grid {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-user-circle"></i>
                User Profile
            </h1>
            <div class="header-actions">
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
            <div class="profile-info">
                <div class="profile-avatar">
                    <?php if (!empty($user['profile_picture'])): ?>
                        <img src="../uploads/<?= htmlspecialchars($user['profile_picture']) ?>" 
                             alt="<?= htmlspecialchars($user['username']) ?>" 
                             class="avatar-image">
                    <?php else: ?>
                        <div class="avatar-placeholder">
                            <?= strtoupper(substr($user['username'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <div class="membership-badge" style="background: <?= $membership_color ?>; color: white;">
                        <?= $membership_level ?>
                    </div>
                </div>
                
                <div class="profile-details">
                    <h2><?= htmlspecialchars($user['username']) ?></h2>
                    <div class="profile-meta">
                        <div class="meta-item">
                            <i class="fas fa-envelope"></i>
                            <span><?= htmlspecialchars($user['email']) ?></span>
                        </div>
                        <?php if (!empty($user['phone'])): ?>
                        <div class="meta-item">
                            <i class="fas fa-phone"></i>
                            <span><?= htmlspecialchars($user['phone']) ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="meta-item">
                            <i class="fas fa-calendar"></i>
                            <span>Joined <?= date('M d, Y', strtotime($user['created_at'])) ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-<?= $user['status'] === 'active' ? 'check-circle' : 'ban' ?>"></i>
                            <span><?= ucfirst($user['status']) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="stats-grid fade-in">
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-shopping-cart" style="color: hsl(38, 61%, 73%);"></i>
                </div>
                <div class="number"><?= number_format($stats['total_orders']) ?></div>
                <div class="label">Total Orders</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-dollar-sign" style="color: hsl(120, 50%, 60%);"></i>
                </div>
                <div class="number"><?= number_format($stats['total_spent'], 2) ?> EGP</div>
                <div class="label">Total Spent</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-check-circle" style="color: hsl(120, 50%, 60%);"></i>
                </div>
                <div class="number"><?= number_format($stats['completed_orders']) ?></div>
                <div class="label">Completed Orders</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-coins" style="color: hsl(30, 70%, 60%);"></i>
                </div>
                <div class="number"><?= number_format($user['total_points']) ?></div>
                <div class="label">Loyalty Points</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-star" style="color: hsl(45, 100%, 60%);"></i>
                </div>
                <div class="number"><?= number_format($stats['total_reviews']) ?></div>
                <div class="label">Reviews Written</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-chart-line" style="color: hsl(200, 70%, 60%);"></i>
                </div>
                <div class="number"><?= $stats['avg_rating'] ? number_format($stats['avg_rating'], 1) : '0.0' ?></div>
                <div class="label">Average Rating</div>
            </div>
        </div>

        <!-- Admin Tools -->
        <div class="admin-tools fade-in">
            <h3>
                <i class="fas fa-tools"></i>
                Admin Tools
            </h3>
            <div class="tools-grid">
                <button class="tool-btn" onclick="showModal('resetPasswordModal')">
                    <i class="fas fa-key"></i>
                    Reset Password
                </button>
                <button class="tool-btn" onclick="showModal('addPointsModal')">
                    <i class="fas fa-coins"></i>
                    Add Points
                </button>
                <button class="tool-btn" onclick="showModal('sendMessageModal')">
                    <i class="fas fa-envelope"></i>
                    Send Message
                </button>
                <button class="tool-btn secondary" onclick="showModal('userInfoModal')">
                    <i class="fas fa-info-circle"></i>
                    User Details
                </button>
                <?php if ($user['role'] !== 'admin'): ?>
                <button class="tool-btn danger" onclick="confirmDelete()">
                    <i class="fas fa-trash"></i>
                    Delete User
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid fade-in">
            <!-- Recent Orders -->
            <div class="content-section">
                <div class="section-header">
                    <h3>
                        <i class="fas fa-shopping-cart"></i>
                        Recent Orders
                    </h3>
                    <a href="view_orders.php?user_id=<?= $user_id ?>" style="color: hsl(38, 61%, 73%); text-decoration: none;">
                        View All <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <?php if (mysqli_num_rows($orders_result) > 0): ?>
                    <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <span class="order-id">#ORDER-<?= $order['order_id'] ?></span>
                            <span class="status-badge status-<?= strtolower($order['status']) ?>">
                                <?= ucfirst($order['status']) ?>
                            </span>
                        </div>
                        <div class="order-details">
                            <div>
                                <i class="fas fa-calendar"></i>
                                <?= date('M d, Y - H:i', strtotime($order['order_date'])) ?>
                                <span style="margin-left: 15px;">
                                    <i class="fas fa-utensils"></i>
                                    <?= $order['items_count'] ?> items
                                </span>
                            </div>
                            <div class="order-price"><?= number_format($order['total_price'], 2) ?> EGP</div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-shopping-cart"></i>
                        <h4>No Orders Yet</h4>
                        <p>This user hasn't placed any orders.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Points & Activity -->
            <div class="content-section">
                <div class="section-header">
                    <h3>
                        <i class="fas fa-coins"></i>
                        Points History
                    </h3>
                </div>
                
                <!-- Points Summary -->
                <div style="background: hsla(210, 4%, 20%, 1); padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span>Total Earned:</span>
                        <span style="color: hsl(120, 50%, 60%); font-weight: 600;">+<?= number_format($points_data['total_earned'] ?? 0) ?> pts</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span>Total Redeemed:</span>
                        <span style="color: hsl(0, 70%, 60%); font-weight: 600;">-<?= number_format($points_data['total_redeemed'] ?? 0) ?> pts</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-weight: 700; font-size: 1.1em; border-top: 1px solid hsla(210, 4%, 30%, 1); padding-top: 10px;">
                        <span>Current Balance:</span>
                        <span style="color: hsl(38, 61%, 73%);"><?= number_format($user['total_points']) ?> pts</span>
                    </div>
                </div>

                <?php if (mysqli_num_rows($points_history_result) > 0): ?>
                    <?php while ($point = mysqli_fetch_assoc($points_history_result)): ?>
                    <div class="points-item">
                        <div class="points-info">
                            <div class="points-icon points-<?= $point['change_type'] ?>">
                                <i class="fas fa-<?= $point['change_type'] === 'earn' ? 'plus' : 'minus' ?>"></i>
                            </div>
                            <div class="points-details">
                                <h4><?= htmlspecialchars($point['description']) ?></h4>
                                <p><?= date('M d, Y - H:i', strtotime($point['created_at'])) ?></p>
                            </div>
                        </div>
                        <div class="points-amount <?= $point['change_type'] ?>">
                            <?= $point['change_type'] === 'earn' ? '+' : '-' ?><?= number_format($point['points']) ?> pts
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-coins"></i>
                        <h4>No Points Activity</h4>
                        <p>No points transactions found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Reviews & Messages -->
        <div class="content-grid fade-in">
            <!-- Reviews -->
            <div class="content-section">
                <div class="section-header">
                    <h3>
                        <i class="fas fa-star"></i>
                        Recent Reviews
                    </h3>
                </div>
                
                <?php if (mysqli_num_rows($reviews_result) > 0): ?>
                    <?php while ($review = mysqli_fetch_assoc($reviews_result)): ?>
                    <div class="review-card">
                        <div class="review-header">
                            <div class="review-rating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= $review['rating'] ? '' : 'empty' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span style="color: hsl(38, 61%, 65%); font-size: 0.9em;">
                                
                              <? $row = mysqli_fetch_assoc($result);
if ($row && isset($row['created_at'])) {
    echo date('M d, Y', strtotime($row['created_at']));
} else {
    echo "N/A";
}?>
                            </span>
                        </div>
                        <div class="review-text"><?= htmlspecialchars($review['review_text']) ?></div>
                        <div class="review-meta">
                            <i class="fas fa-utensils"></i>
                            <?= htmlspecialchars($review['menu_name'] ?? 'Unknown Item') ?>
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

            <!-- Admin Messages -->
            <div class="content-section">
                <div class="section-header">
                    <h3>
                        <i class="fas fa-envelope"></i>
                        Admin Messages
                    </h3>
                </div>
                
<?php if (isset($messages_result) && mysqli_num_rows($messages_result) > 0): ?>
    <?php while ($msg = mysqli_fetch_assoc($messages_result)): ?>
        <?php if ($msg && is_array($msg) && !empty($msg)): ?>
            <div class="order-card">
                <div class="order-header">
                    <span style="color: hsl(38, 61%, 73%); font-weight: 600;">
                        From: <?= htmlspecialchars($msg['admin_name'] ?? 'Admin') ?>
                    </span>
                    <span style="color: hsl(38, 61%, 65%); font-size: 0.9em;">
                        <?= !empty($msg['sent_at']) ? date('M d, Y - H:i', strtotime($msg['sent_at'])) : 'No date' ?>
                    </span>
                </div>
                <div class="order-body">
                    <p><?= htmlspecialchars($msg['message'] ?? '') ?></p>
                </div>
            </div>
        <?php endif; ?>
    <?php endwhile; ?>
<?php else: ?>
    <p>No admin messages sent to this user.</p>
<?php endif; ?>


                            </span>
                        </div>
                        

    <!-- Reset Password Modal -->
    <div class="modal-overlay" id="resetPasswordModal">
        <div class="modal">
            <div class="modal-header">
                <h3>
                    <i class="fas fa-key"></i>
                    Reset Password
                </h3>
                <button class="close-btn" onclick="closeModal('resetPasswordModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div style="margin-bottom: 20px;">
                <p>Are you sure you want to reset the password for <strong><?= htmlspecialchars($user['username']) ?></strong>?</p>
                <p style="color: hsl(38, 61%, 65%); margin-top: 10px;">
                    <i class="fas fa-info-circle"></i>
                    The new password will be: <strong>123456</strong>
                </p>
            </div>
            
            <div class="form-actions">
                <button class="btn btn-secondary" onclick="closeModal('resetPasswordModal')">
                    <i class="fas fa-times"></i>
                    Cancel
                </button>
                <form method="POST" style="display: inline;">
                    <button type="submit" name="reset_password" class="btn btn-primary">
                        <i class="fas fa-key"></i>
                        Reset Password
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Points Modal -->
    <div class="modal-overlay" id="addPointsModal">
        <div class="modal">
            <div class="modal-header">
                <h3>
                    <i class="fas fa-coins"></i>
                    Add Points
                </h3>
                <button class="close-btn" onclick="closeModal('addPointsModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label for="points">Points Amount</label>
                    <input type="number" name="points" id="points" min="1" max="10000" required>
                </div>
                
                <div class="form-group">
                    <label for="reason">Reason</label>
                    <input type="text" name="reason" id="reason" placeholder="e.g., Bonus points, Compensation, etc." required>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addPointsModal')">
                        <i class="fas fa-times"></i>
                        Cancel
                    </button>
                    <button type="submit" name="add_points" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Add Points
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Send Message Modal -->
    <div class="modal-overlay" id="sendMessageModal">
        <div class="modal">
            <div class="modal-header">
                <h3>
                    <i class="fas fa-envelope"></i>
                    Send Message
                </h3>
                <button class="close-btn" onclick="closeModal('sendMessageModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label for="message_text">Message</label>
                    <textarea name="message_text" id="message_text" placeholder="Type your message to the user..." required></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('sendMessageModal')">
                        <i class="fas fa-times"></i>
                        Cancel
                    </button>
                    <button type="submit" name="send_message" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i>
                        Send Message
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- User Info Modal -->
    <div class="modal-overlay" id="userInfoModal">
        <div class="modal">
            <div class="modal-header">
                <h3>
                    <i class="fas fa-info-circle"></i>
                    User Details
                </h3>
                <button class="close-btn" onclick="closeModal('userInfoModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div style="display: grid; gap: 15px;">
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid hsla(210, 4%, 25%, 1);">
                    <span>User ID:</span>
                    <strong><?= $user['id'] ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid hsla(210, 4%, 25%, 1);">
                    <span>Username:</span>
                    <strong><?= htmlspecialchars($user['username']) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid hsla(210, 4%, 25%, 1);">
                    <span>Email:</span>
                    <strong><?= htmlspecialchars($user['email']) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid hsla(210, 4%, 25%, 1);">
                    <span>Phone:</span>
                    <strong><?= htmlspecialchars($user['phone'] ?? 'N/A') ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid hsla(210, 4%, 25%, 1);">
                    <span>Gender:</span>
                    <strong><?= htmlspecialchars($user['gender'] ?? 'N/A') ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid hsla(210, 4%, 25%, 1);">
                    <span>Birthday:</span>
                    <strong><?= $user['birthday'] ? date('M d, Y', strtotime($user['birthday'])) : 'N/A' ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid hsla(210, 4%, 25%, 1);">
                    <span>Role:</span>
                    <strong><?= ucfirst($user['role']) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid hsla(210, 4%, 25%, 1);">
                    <span>Status:</span>
                    <strong style="color: <?= $user['status'] === 'active' ? 'hsl(120, 50%, 60%)' : 'hsl(0, 70%, 60%)' ?>;">
                        <?= ucfirst($user['status']) ?>
                    </strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0;">
                    <span>Joined:</span>
                    <strong><?= date('M d, Y - H:i', strtotime($user['created_at'])) ?></strong>
                </div>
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

        // Modal functions
        function showModal(modalId) {
            document.getElementById(modalId).classList.add('active');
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

        // Confirm delete function
        function confirmDelete() {
            if (confirm('Are you sure you want to delete this user?\n\nThis will permanently delete:\n- User account\n- All orders\n- All points\n- All reviews\n- All messages\n\nThis action cannot be undone!')) {
                window.location.href = 'user_profile.php?id=<?= $user_id ?>&delete=confirm';
            }
        }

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

        console.log('User Profile page loaded successfully! 👤');
    </script>
</body>
</html>

<?php mysqli_close($conn); ?>
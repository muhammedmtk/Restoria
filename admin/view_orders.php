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

// تحديث حالة الطلب
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['status'];

    // 1. تحديث حالة الطلب
    $update_status_query = "UPDATE orders SET status = '$new_status' WHERE order_id = $order_id";
    mysqli_query($conn, $update_status_query);

    // 2. جلب بيانات نوع الطلب والعميل
    $order_info_query = "SELECT user_id, order_type FROM orders WHERE order_id = $order_id";
    $order_info_result = mysqli_query($conn, $order_info_query);
    $order_info = mysqli_fetch_assoc($order_info_result);

    $order_type = $order_info['order_type']; // dine-in أو delivery

    // 3. تحديد ما إذا كنا هنضيف النقاط بناءً على الحالة والنوع
    $should_add_points = false;

    if ($order_type == 'dine-in' && $new_status == 'confirmed') {
        $should_add_points = true;
    } elseif ($order_type == 'delivery' && $new_status == 'completed') {
        $should_add_points = true;
    }

    // 4. لو لازم نضيف النقاط، ونتأكد إنها متضافتش قبل كده
    if ($should_add_points) {
        $check_order_query = "SELECT status, order_type FROM orders WHERE order_id = $order_id";
$order_result = mysqli_query($conn, $check_order_query);

$should_add_points = false;

if ($order_row = mysqli_fetch_assoc($order_result)) {
    $status = $order_row['status'];
    $order_type = $order_row['order_type'];

    if ($order_type === 'dine-in' || ($order_type === 'delivery' && strtolower($status) === 'completed')) {
        $should_add_points = true;
    }
}

if ($should_add_points) {
    $check_points_query = "SELECT * FROM user_points WHERE order_id = $order_id";
    $check_result = mysqli_query($conn, $check_points_query);

    if (mysqli_num_rows($check_result) == 0) {
        $order_items_query = "SELECT oi.*, mi.points, o.user_id 
                      FROM order_items oi
                      JOIN menu_items mi ON oi.item_id = mi.item_id
                      JOIN orders o ON oi.order_id = o.order_id
                      WHERE oi.order_id = $order_id";
$items_result = mysqli_query($conn, $order_items_query);

        $total_points = 0;
        $user_id = null;

        while ($item = mysqli_fetch_assoc($items_result)) {
            $points = $item['points'] * $item['quantity'];
            $total_points += $points;
            $user_id = $item['user_id'];
        }

        if ($user_id && $total_points > 0) {
            $insert_points_query = "INSERT INTO user_points (user_id, points, change_type, description, date, created_at)
VALUES ($user_id, $points, 'order_complete', 'Points added for completed order', NOW(), NOW());";
            mysqli_query($conn, $insert_points_query);

            $update_user_points = "UPDATE users SET total_points = total_points + $total_points WHERE id = $user_id";
            mysqli_query($conn, $update_user_points);
        }
    }
}

            }
        }


// حذف طلب
if (isset($_GET['delete'])) {
    $order_id = intval($_GET['delete']);
    
    // حذف تفاصيل الطلب أولاً
    mysqli_query($conn, "DELETE FROM order_items WHERE order_id = $order_id");
    
    // ثم حذف الطلب
    $delete = mysqli_query($conn, "DELETE FROM orders WHERE order_id = $order_id");
    
    if ($delete) {
        $message = "Order deleted successfully! 🗑️";
        $messageType = "success";
    } else {
        $message = "Error deleting order: " . mysqli_error($conn);
        $messageType = "error";
    }
}

// فلترة الطلبات
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$date_filter = isset($_GET['date']) ? mysqli_real_escape_string($conn, $_GET['date']) : '';

// بناء الاستعلام مع الفلاتر
$where_conditions = [];
if (!empty($status_filter)) {
    $where_conditions[] = "o.status = '$status_filter'";
}
if (!empty($date_filter)) {
    $where_conditions[] = "DATE(o.order_date) = '$date_filter'";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$query = "
SELECT o.order_id, o.total_price, o.order_date, o.status, o.payment_method, o.order_type, o.order_image, u.username
FROM orders o
LEFT JOIN users u ON o.user_id = u.id
$where_clause
ORDER BY o.order_date DESC
";

$result = mysqli_query($conn, $query);

// إحصائيات سريعة
$stats_query = "
SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_orders,
    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
    SUM(total_price) as total_revenue
FROM orders
";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Management</title>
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

        .order-id {
            font-weight: 700;
            color: hsl(38, 61%, 73%);
            font-family: 'Courier New', monospace;
        }

        .customer-info {
            display: flex;
            align-items: center;
        }

        .customer-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: hsla(210, 4%, 9%, 1);
            margin-right: 12px;
            font-size: 14px;
        }

        .customer-name {
            font-weight: 600;
            color: hsl(38, 61%, 73%);
        }

        .price-cell {
            font-weight: 600;
            color: hsl(120, 50%, 60%);
            font-size: 1.1em;
        }

        .payment-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .payment-cash {
            background: linear-gradient(135deg, hsl(120, 50%, 50%), hsl(120, 50%, 40%));
            color: white;
        }

        .payment-vodafone {
            background: linear-gradient(135deg, hsl(0, 70%, 50%), hsl(0, 70%, 40%));
            color: white;
        }

        .payment-instapay {
            background: linear-gradient(135deg, hsl(200, 70%, 50%), hsl(200, 70%, 40%));
            color: white;
        }

        .payment-paypal {
            background: linear-gradient(135deg, hsl(220, 70%, 50%), hsl(220, 70%, 40%));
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

        .order-type-badge {
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 0.75em;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .type-dine-in {
            background: hsla(120, 50%, 25%, 1);
            color: hsl(120, 50%, 75%);
            border: 1px solid hsl(120, 50%, 45%);
        }

        .type-takeaway {
            background: hsla(30, 70%, 25%, 1);
            color: hsl(30, 70%, 75%);
            border: 1px solid hsl(30, 70%, 45%);
        }

        .type-delivery {
            background: hsla(200, 70%, 25%, 1);
            color: hsl(200, 70%, 75%);
            border: 1px solid hsl(200, 70%, 45%);
        }

        .proof-cell {
            text-align: center;
        }

        .proof-image {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid hsla(210, 4%, 25%, 1);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .proof-image:hover {
            transform: scale(1.2);
            border-color: hsl(38, 61%, 73%);
        }

        .no-proof {
            color: hsl(38, 61%, 65%);
            font-style: italic;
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

        .update-btn {
            background: linear-gradient(135deg, hsl(120, 50%, 55%), hsl(120, 50%, 45%));
            color: white;
            padding: 6px 10px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8em;
            transition: all 0.3s ease;
        }

        .update-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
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

        /* Image Modal */
        .image-modal {
            max-width: 90vw;
            max-height: 90vh;
            width: auto;
            height: auto;
            padding: 20px;
        }

        .image-modal img {
            max-width: 100%;
            max-height: 70vh;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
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
        }

        /* Print Styles */
        @media print {
            body {
                background: white;
                color: black;
            }
            
            .header-actions,
            .filters,
            .actions {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-clipboard-list"></i>
                Orders Management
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
                    <i class="fas fa-shopping-cart" style="color: hsl(38, 61%, 73%);"></i>
                </div>
                <div class="number"><?= number_format($stats['total_orders']) ?></div>
                <div class="label">Total Orders</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-clock" style="color: hsl(30, 70%, 60%);"></i>
                </div>
                <div class="number"><?= number_format($stats['pending_orders']) ?></div>
                <div class="label">Pending</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-check-circle" style="color: hsl(120, 50%, 60%);"></i>
                </div>
                <div class="number"><?= number_format($stats['completed_orders']) ?></div>
                <div class="label">Completed</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-dollar-sign" style="color: hsl(120, 50%, 60%);"></i>
                </div>
                <div class="number"><?= number_format($stats['total_revenue'], 2) ?> EGP</div>
                <div class="label">Total Revenue</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters fade-in">
            <h3>
                <i class="fas fa-filter"></i>
                Filter Orders
            </h3>
            <form method="GET" class="filter-row">
                <div class="filter-group">
                    <label for="status">Status</label>
                    <select name="status" id="status" class="status-select">
                        <option value="">All Statuses</option>
                        <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>⏳ Pending</option>
                        <option value="confirmed" <?= $status_filter === 'confirmed' ? 'selected' : '' ?>>✅ Confirmed</option>
                        <option value="processing" <?= $status_filter === 'processing' ? 'selected' : '' ?>>🔄 Processing</option>
                        <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>✔️ Completed</option>
                        <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>❌ Cancelled</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="date">Date</label>
                    <input type="date" name="date" id="date" value="<?= htmlspecialchars($date_filter) ?>">
                </div>
                
                <button type="submit" class="filter-btn">
                    <i class="fas fa-search"></i>
                    Apply Filters
                </button>
                
                <a href="view_orders.php" class="filter-btn clear-btn">
                    <i class="fas fa-times"></i>
                    Clear
                </a>
            </form>
        </div>

        <!-- Orders Table -->
        <div class="table-container fade-in">
            <table>
                <thead>
                    <tr>
                        <th><i class="fas fa-hashtag"></i> Order ID</th>
                        <th><i class="fas fa-user"></i> Customer</th>
                        <th><i class="fas fa-dollar-sign"></i> Total Price</th>
                        <th><i class="fas fa-utensils"></i> Type</th>
                        <th><i class="fas fa-credit-card"></i> Payment</th>
                        <th><i class="fas fa-image"></i> Proof</th>
                        <th><i class="fas fa-info-circle"></i> Status</th>
                        <th><i class="fas fa-calendar"></i> Date</th>
                        <th><i class="fas fa-cog"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $orderCount = 0;
                    while ($order = mysqli_fetch_assoc($result)): 
                        $orderCount++;
                    ?>
                    <tr>
                        <td class="order-id">#ORDER-<?= htmlspecialchars($order['order_id']) ?></td>
                        <td>
                            <div class="customer-info">
                                <div class="customer-avatar">
                                    <?= strtoupper(substr($order['username'] ?? 'G', 0, 1)) ?>
                                </div>
                                <span class="customer-name"><?= htmlspecialchars($order['username'] ?? 'Guest') ?></span>
                            </div>
                        </td>
                        <td class="price-cell"><?= number_format($order['total_price'], 2) ?> EGP</td>
                        <td>
                            <span class="order-type-badge type-<?= strtolower($order['order_type']) ?>">
                                <?= ucfirst($order['order_type']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="payment-badge payment-<?= strtolower($order['payment_method']) ?>">
                                <?= htmlspecialchars($order['payment_method']) ?>
                            </span>
                        </td>
                        <td class="proof-cell">
                            <?php if (!empty($order['order_image'])): ?>
                                <img src="../checkout/<?= htmlspecialchars($order['order_image']) ?>" 
                                     alt="Payment Proof" 
                                     class="proof-image"
                                     onclick="showImageModal('../checkout/<?= htmlspecialchars($order['order_image']) ?>')">
                            <?php else: ?>
                                <span class="no-proof">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" class="status-form">
                                <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                <select name="status" class="status-select" onchange="this.form.submit()">
                                    <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>⏳ Pending</option>
                                    <option value="confirmed" <?= $order['status'] === 'confirmed' ? 'selected' : '' ?>>✅ Confirmed</option>
                                    <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>🔄 Processing</option>
                                    <option value="completed" <?= $order['status'] === 'completed' ? 'selected' : '' ?>>✔️ Completed</option>
                                    <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>❌ Cancelled</option>
                                </select>
                                <input type="hidden" name="update_status" value="1">
                            </form>
                        </td>
                        <td class="date-cell"><?= date('M d, Y - H:i', strtotime($order['order_date'])) ?></td>
                        <td class="actions">
                            <a href="order_details.php?id=<?= $order['order_id'] ?>" class="action-btn view-btn">
                                <i class="fas fa-eye"></i>
                                View
                            </a>
                            <a href="view_orders.php?delete=<?= $order['order_id'] ?>" 
                               class="action-btn delete-btn"
                               onclick="return confirm('Are you sure you want to delete this order? This action cannot be undone.')">
                                <i class="fas fa-trash"></i>
                                Delete
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <?php if ($orderCount === 0): ?>
            <div class="empty-state">
                <i class="fas fa-shopping-cart"></i>
                <h3>No Orders Found</h3>
                <p>No orders match your current filters or there are no orders in the system.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Image Modal -->
    <div class="modal-overlay" id="imageModal">
        <div class="modal image-modal">
            <div class="modal-header">
                <h3>
                    <i class="fas fa-image"></i>
                    Payment Proof
                </h3>
                <button class="close-btn" onclick="closeModal('imageModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div style="text-align: center;">
                <img id="modalImage" src="" alt="Payment Proof">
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

        // Show image modal
        function showImageModal(imageSrc) {
            document.getElementById('modalImage').src = imageSrc;
            document.getElementById('imageModal').classList.add('active');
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

        // Print functionality
        function printOrders() {
            window.print();
        }

        console.log('Orders Management Dashboard loaded successfully! 📋');
    </script>
</body>
</html>

<?php mysqli_close($conn); ?>
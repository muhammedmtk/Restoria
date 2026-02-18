<?php
session_start();
include('inc/connection.php');

// التحقق من تسجيل الدخول
if (!isset($_SESSION['id'])) {
    header("Location: /Finalproject/restaurantproject/login.php");
    exit();
}

// التحقق من وجود معرف الطلب
if (!isset($_GET['order_id'])) {
    header("Location: /Finalproject/restaurantproject/menu/index.php");
    exit();
}

$order_id = intval($_GET['order_id']);
$user_id = $_SESSION['id'];

// جلب بيانات الطلب
$order_query = mysqli_query($conn, "
    SELECT * FROM orders 
    WHERE id = '$order_id' AND user_id = '$user_id'
");

if (!$order_query || mysqli_num_rows($order_query) == 0) {
    header("Location: /Finalproject/restaurantproject/menu/index.php");
    exit();
}

$order = mysqli_fetch_assoc($order_query);
$order_items = json_decode($order['order_items'], true);

// حساب الإجماليات
$subtotal = $order['subtotal'];
$delivery_fee = $order['delivery_fee'];
$tax_amount = $order['tax_amount'];
$total_amount = $order['total_amount'];

// تحديد لون الحالة
$status_colors = [
    'pending' => '#ffc107',
    'confirmed' => '#17a2b8',
    'preparing' => '#fd7e14',
    'ready' => '#28a745',
    'delivered' => '#28a745',
    'cancelled' => '#dc3545'
];

$status_icons = [
    'pending' => 'clock',
    'confirmed' => 'check-circle',
    'preparing' => 'utensils',
    'ready' => 'bell',
    'delivered' => 'truck',
    'cancelled' => 'times-circle'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - <?php echo $order['order_number']; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Forum&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Forum', serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
            line-height: 1.6;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .header h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 2.5rem;
        }

        .order-number {
            color: #667eea;
            font-size: 1.2rem;
            font-weight: bold;
        }

        .back-button {
            position: absolute;
            top: 20px;
            left: 20px;
            background: white;
            color: #667eea;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: bold;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
        }

        .order-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .order-details {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }

        .order-summary {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            height: fit-content;
        }

        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            color: #333;
            font-size: 1.5rem;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 0.9rem;
            margin-bottom: 20px;
        }

        .order-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .meta-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .meta-label {
            font-weight: bold;
            color: #555;
            font-size: 0.9rem;
        }

        .meta-value {
            color: #333;
            padding: 8px 12px;
            background: #f8f9fa;
            border-radius: 6px;
            border: 1px solid #e9ecef;
        }

        .items-list {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #e9ecef;
        }

        .item-row:last-child {
            border-bottom: none;
        }

        .item-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .item-name {
            font-weight: bold;
            color: #333;
            font-size: 1.1rem;
        }

        .item-quantity {
            background: #667eea;
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: bold;
        }

        .item-price {
            font-weight: bold;
            color: #667eea;
            font-size: 1.1rem;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
        }

        .summary-row:last-child {
            border-bottom: none;
            border-top: 2px solid #667eea;
            padding-top: 15px;
            margin-top: 15px;
            font-weight: bold;
            font-size: 1.2rem;
            color: #667eea;
        }

        .points-earned {
            background: #667eea;
            color: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin-top: 20px;
        }

        .points-earned i {
            color: #ffd700;
            font-size: 1.2rem;
            margin-right: 5px;
        }

        @media (max-width: 768px) {
            .order-content {
                grid-template-columns: 1fr;
            }
            
            .back-button {
                position: relative;
                top: 0;
                left: 0;
                margin-bottom: 20px;
                display: inline-block;
            }
            
            .order-meta {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <a href="/Finalproject/restaurantproject/menu/index.php" class="back-button">
        <i class="fas fa-arrow-left"></i> Back to Menu
    </a>

    <div class="container">
        <div class="header">
            <h1>Order Details</h1>
            <p class="order-number">Order #<?php echo $order['order_number']; ?></p>
        </div>

        <div class="order-content">
            <div class="order-details">
                <!-- Order Status -->
                <div class="status-badge" style="background: <?php echo $status_colors[$order['status']]; ?>; color: white;">
                    <i class="fas fa-<?php echo $status_icons[$order['status']]; ?>"></i>
                    <?php echo ucfirst($order['status']); ?>
                </div>

                <!-- Order Information -->
                <h2 class="section-title">
                    <i class="fas fa-info-circle"></i>
                    Order Information
                </h2>
                
                <div class="order-meta">
                    <div class="meta-item">
                        <span class="meta-label">Order Date:</span>
                        <span class="meta-value"><?php echo date('F j, Y \a\t g:i A', strtotime($order['order_date'])); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Order Type:</span>
                        <span class="meta-value"><?php echo ucfirst(str_replace('-', ' ', $order['order_type'])); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Payment Method:</span>
                        <span class="meta-value"><?php echo ucfirst($order['payment_method']); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Customer Name:</span>
                        <span class="meta-value"><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Phone:</span>
                        <span class="meta-value"><?php echo htmlspecialchars($order['phone']); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Email:</span>
                        <span class="meta-value"><?php echo htmlspecialchars($order['email']); ?></span>
                    </div>
                    <?php if ($order['order_type'] === 'delivery' && $order['address']): ?>
                    <div class="meta-item" style="grid-column: 1 / -1;">
                        <span class="meta-label">Delivery Address:</span>
                        <span class="meta-value"><?php echo htmlspecialchars($order['address'] . ', ' . $order['area'] . ', ' . $order['city']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($order['delivery_notes']): ?>
                    <div class="meta-item" style="grid-column: 1 / -1;">
                        <span class="meta-label">Delivery Notes:</span>
                        <span class="meta-value"><?php echo htmlspecialchars($order['delivery_notes']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Order Items -->
                <h2 class="section-title">
                    <i class="fas fa-utensils"></i>
                    Order Items
                </h2>
                
                <div class="items-list">
                    <?php foreach ($order_items as $item): ?>
                    <div class="item-row">
                        <div class="item-info">
                            <span class="item-name"><?php echo htmlspecialchars($item['name']); ?></span>
                            <span class="item-quantity">× <?php echo $item['quantity']; ?></span>
                        </div>
                        <span class="item-price">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="order-summary">
                <h2 class="section-title">
                    <i class="fas fa-receipt"></i>
                    Order Summary
                </h2>
                
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span>$<?php echo number_format($subtotal, 2); ?></span>
                </div>
                
                <?php if ($delivery_fee > 0): ?>
                <div class="summary-row">
                    <span>Delivery Fee:</span>
                    <span>$<?php echo number_format($delivery_fee, 2); ?></span>
                </div>
                <?php endif; ?>
                
                <div class="summary-row">
                    <span>Tax (14%):</span>
                    <span>$<?php echo number_format($tax_amount, 2); ?></span>
                </div>
                
                <div class="summary-row">
                    <span>Total:</span>
                    <span>$<?php echo number_format($total_amount, 2); ?></span>
                </div>
                
                <div class="points-earned">
                    <i class="fas fa-star"></i>
                    Points Earned: <strong><?php echo $order['points_earned']; ?></strong>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
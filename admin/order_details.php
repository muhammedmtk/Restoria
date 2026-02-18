<?php
session_start();
include('inc/connection.php');

// التأكد أن المستخدم أدمن فقط
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Register/login.php");
    exit();
}

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($order_id <= 0) {
    header("Location: view_orders.php");
    exit();
}

// جلب تفاصيل الطلب مع جميع البيانات من جدول orders فقط
$order_query = "
SELECT 
    o.order_id,
    o.user_id,
    o.total_price,
    o.total_points,
    o.order_type,
    o.address,
    o.city,
    o.area,
    o.delivery_notes,
    o.status,
    o.payment_method,
    o.payment_receipt,
    o.order_date,
    o.completion_time,
    o.customer_name,
    o.customer_email,
    o.customer_phone,
    o.order_items,
    o.confirmed_at,
    o.is_loyalty_order,
    u.username,
    u.email,
    u.phone
FROM orders o
LEFT JOIN users u ON o.user_id = u.id
WHERE o.order_id = $order_id
";

$order_result = mysqli_query($conn, $order_query);
$order = mysqli_fetch_assoc($order_result);

if (!$order) {
    header("Location: view_orders.php");
    exit();
}

// معالجة عناصر الطلب من عمود order_items
$order_items = [];
if (!empty($order['order_items'])) {
    // تنظيف البيانات وإزالة escape characters
    $clean_json = stripslashes($order['order_items']);
    $decoded_items = json_decode($clean_json, true);
    
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_items)) {
        // تحويل البيانات من object إلى array مع إعادة تنظيم
        foreach ($decoded_items as $item_name => $item_data) {
            $order_items[] = [
                'name' => $item_data['name'] ?? $item_name,
                'price' => $item_data['price'] ?? 0,
                'points' => $item_data['points'] ?? 0,
                'quantity' => $item_data['quantity'] ?? 1,
                'menu_name' => $item_data['name'] ?? $item_name,
                'menu_price' => $item_data['price'] ?? 0,
                'menu_image' => '' // سيتم البحث عنها لاحقاً
            ];
        }
    } else {
        // إذا فشل JSON، إنشاء عنصر واحد بالبيانات الخام
        $order_items[] = [
            'name' => 'Error parsing items',
            'price' => 0,
            'quantity' => 0,
            'menu_name' => 'JSON Parse Error: ' . json_last_error_msg(),
            'menu_price' => 0,
            'menu_image' => ''
        ];
    }
}

// جلب صور العناصر من جدول menu_items بناءً على الأسماء
$menu_items = [];
if (!empty($order_items)) {
    $item_names = [];
    foreach ($order_items as $item) {
        if (isset($item['name'])) {
            $item_names[] = "'" . mysqli_real_escape_string($conn, $item['name']) . "'";
        }
    }
    
    if (!empty($item_names)) {
        $names_str = implode(',', $item_names);
        $menu_query = "SELECT item_id, name, price, image FROM menu_items WHERE name IN ($names_str)";
        $menu_result = mysqli_query($conn, $menu_query);
        
        while ($menu_item = mysqli_fetch_assoc($menu_result)) {
            $menu_items[$menu_item['name']] = $menu_item;
        }
        
        // دمج صور القائمة مع عناصر الطلب
        foreach ($order_items as &$item) {
            $item_name = $item['name'] ?? '';
            if (!empty($item_name) && isset($menu_items[$item_name])) {
                $item['menu_image'] = $menu_items[$item_name]['image'];
            }
        }
    }
}

// Debug: طباعة محتوى order_items للتحقق
// echo "<pre>Order Items Raw: " . htmlspecialchars($order['order_items']) . "</pre>";
// echo "<pre>Parsed Items: " . print_r($order_items, true) . "</pre>";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - #ORDER-<?= $order['order_id'] ?></title>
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
            max-width: 1200px;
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

        .back-btn, .print-btn {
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

        .back-btn:hover, .print-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .order-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }

        .info-card {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 25px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
            border-color: hsl(38, 61%, 73%);
        }

        .info-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
        }

        .info-card h3 {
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

        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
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

        .payment-badge {
            padding: 6px 12px;
            border-radius: 15px;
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

        .order-type-badge {
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.8em;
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

        .proof-image {
            max-width: 200px;
            max-height: 200px;
            border-radius: 10px;
            object-fit: cover;
            border: 2px solid hsla(210, 4%, 25%, 1);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .proof-image:hover {
            transform: scale(1.05);
            border-color: hsl(38, 61%, 73%);
        }

        .items-section {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 30px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            margin-bottom: 30px;
        }

        .items-section h3 {
            color: hsl(38, 61%, 73%);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5em;
        }

        .items-grid {
            display: grid;
            gap: 20px;
        }

        .item-card {
            background: hsla(210, 4%, 20%, 1);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid hsla(210, 4%, 30%, 1);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s ease;
        }

        .item-card:hover {
            background: hsla(210, 4%, 25%, 1);
            transform: translateX(5px);
        }

        .item-image {
            width: 80px;
            height: 80px;
            border-radius: 10px;
            object-fit: cover;
            border: 2px solid hsla(210, 4%, 35%, 1);
        }

        .item-details {
            flex: 1;
        }

        .item-name {
            color: hsl(38, 61%, 73%);
            font-weight: 600;
            font-size: 1.1em;
            margin-bottom: 5px;
        }

        .item-price {
            color: hsl(120, 50%, 60%);
            font-weight: 600;
        }

        .item-quantity {
            color: hsl(38, 61%, 65%);
            font-size: 0.9em;
        }

        .item-total {
            text-align: right;
        }

        .item-total-price {
            color: hsl(120, 50%, 60%);
            font-weight: 700;
            font-size: 1.2em;
        }

        .total-section {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 30px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            text-align: center;
        }

        .total-amount {
            font-size: 2.5em;
            font-weight: 700;
            color: hsl(120, 50%, 60%);
            margin-bottom: 10px;
        }

        .total-label {
            color: hsl(38, 61%, 65%);
            font-size: 1.1em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .expanded-info {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 25px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            margin-bottom: 30px;
        }

        .expanded-info h3 {
            color: hsl(38, 61%, 73%);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.3em;
        }

        .debug-section {
            background: hsla(0, 70%, 15%, 1);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid hsla(0, 70%, 25%, 1);
        }

        .debug-section h4 {
            color: hsl(0, 70%, 70%);
            margin-bottom: 10px;
        }

        .debug-content {
            background: hsla(0, 70%, 10%, 1);
            padding: 10px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 0.9em;
            color: hsl(0, 70%, 80%);
            white-space: pre-wrap;
            word-break: break-all;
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
            max-width: 90vw;
            max-height: 90vh;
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

        .modal img {
            max-width: 100%;
            max-height: 70vh;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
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

            .order-info-grid {
                grid-template-columns: 1fr;
            }

            .item-card {
                flex-direction: column;
                text-align: center;
            }

            .item-total {
                text-align: center;
            }
        }

        /* Print Styles */
        @media print {
            body {
                background: white;
                color: black;
            }
            
            .header-actions {
                display: none;
            }
            
            .info-card,
            .items-section,
            .total-section {
                background: white;
                border: 1px solid #ddd;
                box-shadow: none;
            }
            
            .debug-section {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-receipt"></i>
                Order Details - #ORDER-<?= $order['order_id'] ?>
            </h1>
            <div class="header-actions">
                <button onclick="window.print()" class="print-btn">
                    <i class="fas fa-print"></i>
                    Print
                </button>
                <a href="view_orders.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                    Back to Orders
                </a>
            </div>
        </div>


        <!-- Order Information Grid -->
        <div class="order-info-grid fade-in">
            <!-- Order Details -->
            <div class="info-card">
                <h3>
                    <i class="fas fa-info-circle"></i>
                    Order Information
                </h3>
                <div class="info-row">
                    <span class="info-label">Order ID:</span>
                    <span class="info-value">#ORDER-<?= $order['order_id'] ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Order Date:</span>
                    <span class="info-value"><?= date('M d, Y - H:i', strtotime($order['order_date'])) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Order Type:</span>
                    <span class="order-type-badge type-<?= strtolower($order['order_type']) ?>">
                        <?= ucfirst($order['order_type']) ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Status:</span>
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
                <?php if (!empty($order['confirmed_at'])): ?>
                <div class="info-row">
                    <span class="info-label">Confirmed At:</span>
                    <span class="info-value"><?= date('M d, Y - H:i', strtotime($order['confirmed_at'])) ?></span>
                </div>
                <?php endif; ?>
            </div>

            <!-- Customer Details -->
            <div class="info-card">
                <h3>
                    <i class="fas fa-user"></i>
                    Customer Information
                </h3>
                <div class="info-row">
                    <span class="info-label">Name:</span>
                    <span class="info-value"><?= htmlspecialchars($order['customer_name'] ?? $order['username'] ?? 'Guest') ?></span>
                </div>
                <?php if (!empty($order['customer_email']) || !empty($order['email'])): ?>
                <div class="info-row">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?= htmlspecialchars($order['customer_email'] ?? $order['email']) ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($order['customer_phone']) || !empty($order['phone'])): ?>
                <div class="info-row">
                    <span class="info-label">Phone:</span>
                    <span class="info-value"><?= htmlspecialchars($order['customer_phone'] ?? $order['phone']) ?></span>
                </div>
                <?php endif; ?>
            </div>

            <!-- Payment Details -->
            <div class="info-card">
                <h3>
                    <i class="fas fa-credit-card"></i>
                    Payment Information
                </h3>
                <div class="info-row">
                    <span class="info-label">Payment Method:</span>
                    <span class="payment-badge payment-<?= strtolower($order['payment_method']) ?>">
                        <?= htmlspecialchars($order['payment_method']) ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Total Amount:</span>
                    <span class="info-value" style="color: hsl(120, 50%, 60%); font-size: 1.2em; font-weight: 700;">
                        <?= number_format($order['total_price'], 2) ?> EGP
                    </span>
                </div>
                <?php if (!empty($order['total_points'])): ?>
                <div class="info-row">
                    <span class="info-label">Total Points:</span>
                    <span class="info-value"><?= htmlspecialchars($order['total_points']) ?> Points</span>
                </div>
                <?php endif; ?>
                <?php if (!empty($order['payment_receipt'])): ?>
                <div class="info-row">
                    <span class="info-label">Payment Proof:</span>
                    <img src="../checkout/<?= htmlspecialchars($order['payment_receipt']) ?>" 
                         alt="Payment Proof" 
                         class="proof-image"
                         onclick="showImageModal('../checkout/<?= htmlspecialchars($order['payment_receipt']) ?>')">
                </div>
                <?php endif; ?>
            </div>

            <!-- Delivery Details -->
            <?php if ($order['order_type'] === 'delivery'): ?>
            <div class="info-card">
                <h3>
                    <i class="fas fa-truck"></i>
                    Delivery Information
                </h3>
                <?php if (!empty($order['address'])): ?>
                <div class="info-row">
                    <span class="info-label">Address:</span>
                    <span class="info-value"><?= htmlspecialchars($order['address']) ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($order['city'])): ?>
                <div class="info-row">
                    <span class="info-label">City:</span>
                    <span class="info-value"><?= htmlspecialchars($order['city']) ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($order['area'])): ?>
                <div class="info-row">
                    <span class="info-label">Area:</span>
                    <span class="info-value"><?= htmlspecialchars($order['area']) ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($order['delivery_notes'])): ?>
                <div class="info-row">
                    <span class="info-label">Delivery Notes:</span>
                    <span class="info-value"><?= htmlspecialchars($order['delivery_notes']) ?></span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Order Items -->
        <div class="items-section fade-in">
            <h3>
                <i class="fas fa-utensils"></i>
                Order Items (<?= count($order_items) ?> items)
            </h3>
            <div class="items-grid">
                <?php 
                $total_items = 0;
                if (!empty($order_items)): 
                    foreach ($order_items as $item): 
                        $total_items++;
                        $item_price = floatval($item['price'] ?? $item['menu_price'] ?? 0);
                        $item_quantity = intval($item['quantity'] ?? 1);
                        $item_total = $item_quantity * $item_price;
                ?>
                <div class="item-card">
                    <?php if (!empty($item['menu_image'])): ?>
                    <img src="../menu/<?= htmlspecialchars($item['menu_image']) ?>" 
                         alt="<?= htmlspecialchars($item['menu_name'] ?? 'Item') ?>" 
                         class="item-image">
                    <?php else: ?>
                    <div class="item-image" style="background: hsla(210, 4%, 30%, 1); display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-utensils" style="color: hsl(38, 61%, 65%); font-size: 24px;"></i>
                    </div>
                    <?php endif; ?>
                    
                    <div class="item-details">
                        <div class="item-name"><?= htmlspecialchars($item['menu_name'] ?? $item['name'] ?? 'Unknown Item') ?></div>
                        <div class="item-price"><?= number_format($item_price, 2) ?> EGP each</div>
                        <div class="item-quantity">Quantity: <?= $item_quantity ?></div>
                    </div>
                    
                    <div class="item-total">
                        <div class="item-total-price"><?= number_format($item_total, 2) ?> EGP</div>
                    </div>
                </div>
                <?php 
                    endforeach;
                else: 
                ?>
                <div class="item-card">
                    <div class="item-details">
                        <div class="item-name">No items found</div>
                        <div class="item-price">Order items data may be empty or in an unsupported format</div>
                        <div class="item-quantity">Raw data: <?= htmlspecialchars($order['order_items'] ?? 'NULL') ?></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Total Section -->
        <div class="total-section fade-in">
            <div class="total-amount"><?= number_format($order['total_price'], 2) ?> EGP</div>
            <div class="total-label">Total Amount</div>
            <p style="margin-top: 15px; color: hsl(38, 61%, 65%);">
                <i class="fas fa-shopping-cart"></i>
                Total Items: <?= $total_items ?>
            </p>
            <?php if (!empty($order['completion_time'])): ?>
            <p style="margin-top: 10px; color: hsl(38, 61%, 65%);">
                <i class="fas fa-clock"></i>
                Completed at: <?= date('M d, Y - H:i', strtotime($order['completion_time'])) ?>
            </p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Image Modal -->
    <div class="modal-overlay" id="imageModal">
        <div class="modal">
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

        console.log('Order Details page loaded successfully! 📋');
    </script>
</body>
</html>

<?php mysqli_close($conn); ?>
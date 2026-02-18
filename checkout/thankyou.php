<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include('inc/connection.php');
require_once('phpqrcode/qrlib.php');



// التحقق من الاتصال بقاعدة البيانات
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// التحقق من وجود طلب
if (!isset($_SESSION['last_order']) && !isset($_GET['order_id'])) {
    header("Location: checkout.php");
    exit();
}
//
$order_id = $_GET['order_id'] ?? null;
$can_edit = false; // افتراضيًا ممنوع التعديل

if ($order_id) {
    $stmt = $conn->prepare("SELECT order_date FROM orders WHERE order_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $stmt->bind_result($order_date);

    if ($stmt->fetch()) {
        $order_time = strtotime($order_date);
        $current_time = time();
        $time_diff_minutes = ($current_time - $order_time) / 60;

        $can_edit = $time_diff_minutes <= 5;
    }

    $stmt->close();
}

// جلب بيانات الطلب
if (isset($_GET['order_id'])) {
    $order_id = intval($_GET['order_id']);
    
    // استعلام آمن لجلب بيانات الطلب الأساسية
    $stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE order_id = ?");
    if (!$stmt) {
        die("Prepare failed: " . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    mysqli_stmt_execute($stmt);
    $order_query = mysqli_stmt_get_result($stmt);
    
    if (!$order_query) {
        die("Query failed: " . mysqli_error($conn));
    }
    
    $order_data = mysqli_fetch_assoc($order_query);
    mysqli_stmt_close($stmt);

    if (!$order_data) {
        header("Location: checkout.php");
        exit();
    }

    // جلب الأصناف - نبدأ بمصفوفة فارغة
    $order_items = [];
    
    // أولاً: جلب الأصناف العادية من عمود order_items في جدول orders
    if (!empty($order_data['order_items'])) {
        $raw_json = $order_data['order_items'];
        
        // محاولة فك تشفير JSON مباشرة أولاً
        $json_items = json_decode($raw_json, true);
        
        // إذا فشل، جرب تنظيف البيانات
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($json_items)) {
            // تنظيف البيانات من أي رموز زائدة
            $cleaned_json = trim($raw_json);
            $cleaned_json = stripslashes($cleaned_json);
            
            // محاولة فك تشفير مرة أخرى
            $json_items = json_decode($cleaned_json, true);
            
            // إذا فشل، جرب إضافة أقواس JSON
            if (json_last_error() === JSON_ERROR_NONE && is_array($json_items)) {
                // نجح
            } else {
                $wrapped_json = '{' . $cleaned_json . '}';
                $json_items = json_decode($wrapped_json, true);
                
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($json_items)) {
                    // المحاولة الأخيرة: فك تشفير مزدوج
                    $double_decoded = json_decode($raw_json, true);
                    if (is_string($double_decoded)) {
                        $json_items = json_decode($double_decoded, true);
                    }
                }
            }
        }
        
        // إذا لم ينجح JSON، جرب التحليل اليدوي
        if (!is_array($json_items)) {
            $cleaned_json = isset($cleaned_json) ? $cleaned_json : $raw_json;
            
            // البحث عن أنماط مختلفة للبيانات
            if (preg_match_all('/["\']([^"\']+)["\']\s*:\s*(\d+)/', $cleaned_json, $matches)) {
                $json_items = [];
                for ($i = 0; $i < count($matches[1]); $i++) {
                    $item_name = $matches[1][$i];
                    $quantity = (int)$matches[2][$i];
                    $json_items[$item_name] = $quantity;
                }
            } else if (preg_match_all('/([^,:\s]+)\s*:\s*(\d+)/', $cleaned_json, $matches)) {
                $json_items = [];
                for ($i = 0; $i < count($matches[1]); $i++) {
                    $item_name = trim($matches[1][$i]);
                    $quantity = (int)$matches[2][$i];
                    $json_items[$item_name] = $quantity;
                }
            }
        }

        // معالجة البيانات المستخرجة
        if (is_array($json_items) && !empty($json_items)) {
            foreach ($json_items as $key => $item) {
                if (is_array($item)) {
                     $name = $item['name'] ?? $item['item_name'] ?? $key;
                if (empty($name)) {
                    continue; // تجاهل العنصر اللي بدون اسم
                }
                    // البيانات على شكل مصفوفة مفصلة
                    $order_items[] = [
                        'id' => $item['id'] ?? $item['item_id'] ?? null,
                        'name' => $item['name'] ?? $item['item_name'] ?? $key,
                        'quantity' => $item['quantity'] ?? 1,
                        'price' => $item['price'] ?? 0,
                        'points' => $item['points'] ?? 0,
                        'is_loyalty' => false
                    ];
                    
                } else if (is_numeric($item)) {
                    // البيانات على شكل "اسم الصنف": الكمية

                    // البحث في جدول menu_items بالاسم أو ID
                    $menu_stmt = mysqli_prepare($conn, "SELECT * FROM menu_items WHERE name = ? OR item_id = ? LIMIT 1");
                    if ($menu_stmt) {
                        mysqli_stmt_bind_param($menu_stmt, "si", $key, $key);
                        mysqli_stmt_execute($menu_stmt);
                        $menu_result = mysqli_stmt_get_result($menu_stmt);
                        $menu_item = mysqli_fetch_assoc($menu_result);
                        
                        if ($menu_item) {
                            $order_items[] = [
                                'id' => $menu_item['item_id'],
                                'name' => $menu_item['name'],
                                'quantity' => (int)$item,
                                'price' => $menu_item['price'],
                                'points' => $menu_item['points'],
                                'is_loyalty' => false
                            ];
                        } else {
                            // إذا لم نجد الصنف في menu_items، أضفه كما هو
                            $order_items[] = [
                                'id' => null,
                                'name' => $key,
                                'quantity' => (int)$item,
                                'price' => 0,
                                'points' => 0,
                                'is_loyalty' => false
                            ];
                        }
                        mysqli_stmt_close($menu_stmt);
                    }
                } else {
                    // شكل آخر من البيانات
                    $order_items[] = [
                        'id' => null,
                        'name' => is_string($key) ? $key : 'Unknown Item',
                        'quantity' => 1,
                        'price' => 0,
                        'points' => 0,
                        'is_loyalty' => false
                    ];
                }
            }
        }
    }

    // ثانياً: جلب أصناف الولاء من جدول order_items وإضافتها (بدون تكرار)
    $loyalty_stmt = mysqli_prepare($conn, "SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC");
    if ($loyalty_stmt) {
        mysqli_stmt_bind_param($loyalty_stmt, "i", $order_id);
        mysqli_stmt_execute($loyalty_stmt);
        $loyalty_result = mysqli_stmt_get_result($loyalty_stmt);

        while ($item = mysqli_fetch_assoc($loyalty_result)) {
            // التحقق من عدم وجود الصنف مسبقاً لتجنب التكرار
            $is_duplicate = false;
            foreach ($order_items as $existing_item) {
                if (($existing_item['id'] == $item['item_id'] || $existing_item['name'] == $item['item_name']) && 
                    $existing_item['quantity'] == $item['quantity']) {
                    $is_duplicate = true;
                    break;
                }
            }
            
            if (!$is_duplicate) {
                $is_loyalty_item = ($item['price'] == 0 && $item['points'] > 0);
                $order_items[] = [
                    'id' => $item['item_id'],
                    'name' => $item['item_name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'points' => $item['points'],
                    'is_loyalty' => $is_loyalty_item,
                    'status' => $item['status'] ?? 'active'
                ];
            }
        }
        mysqli_stmt_close($loyalty_stmt);
    }
    
    // إذا لم نجد أي أصناف، جرب البحث في أعمدة أخرى محتملة
    if (empty($order_items)) {
        $search_columns = ['cart_items', 'items', 'products', 'order_details'];
        
        foreach ($search_columns as $column) {
            if (isset($order_data[$column]) && !empty($order_data[$column])) {
                $decoded = json_decode($order_data[$column], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    foreach ($decoded as $key => $item) {
                        if (is_array($item)) {
                            $order_items[] = [
                                'id' => $item['id'] ?? null,
                                'name' => $item['name'] ?? $key,
                                'quantity' => $item['quantity'] ?? 1,
                                'price' => $item['price'] ?? 0,
                                'points' => $item['points'] ?? 0,
                                'is_loyalty' => false
                            ];
                        }
                    }
                    break; // توقف عند أول عمود يحتوي على بيانات صحيحة
                }
            }
        }
    }

    // تنسيق البيانات في مصفوفة موحدة
    $order = [
        'id' => $order_data['order_id'],
        'order_number' => $order_data['order_id'],
        'total_amount' => $order_data['total_price'],
        'points_earned' => $order_data['total_points'],
        'customer_name' => $order_data['customer_name'],
        'phone' => $order_data['customer_phone'],
        'email' => $order_data['customer_email'],
        'order_items' => $order_items,
        'order_date' => $order_data['order_date'],
        'order_type' => $order_data['order_type'],
        'payment_method' => $order_data['payment_method'],
        'address' => $order_data['address'] ?? '',
        'city' => $order_data['city'] ?? '',
        'area' => $order_data['area'] ?? '',
        'delivery_notes' => $order_data['delivery_notes'] ?? '',
        'status' => $order_data['status'],
        'is_loyalty_order' => $order_data['is_loyalty_order'] ?? 0
    ];

} else {
    // استخدام بيانات الجلسة إذا لم يُمرر order_id
    if (!isset($_SESSION['last_order'])) {
        header("Location: checkout.php");
        exit();
    }
    $order = $_SESSION['last_order'];
    $order_items = $order['order_items'] ?? [];
    unset($_SESSION['last_order']);
}

// إنشاء QR Code في حالة Dine In
$qr_code_path = null;
$show_qr = ($order['order_type'] === 'dine-in');
if ($show_qr) {
    $qr_data = [
        'order_number' => $order['order_number'],
        'customer_name' => $order['customer_name'],
        'phone' => $order['phone'],
        'email' => $order['email'],
        'order_type' => $order['order_type'],
        'payment_method' => $order['payment_method'],
        'total_amount' => $order['total_amount'],
        'points_earned' => $order['points_earned'],
        'order_date' => $order['order_date'],
        'items' => []
    ];

    if (is_array($order_items)) {
        foreach ($order_items as $item) {
            $qr_data['items'][] = [
                'id' => $item['id'],
                'name' => $item['name'],
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'total' => $item['price'] * $item['quantity']
            ];
        }
    }

    $qr_text = json_encode($qr_data);
    $qr_filename = 'qr_' . $order['order_number'] . '.png';
    
    // التحقق من وجود مجلد cache
    $cache_dir = 'phpqrcode/cache/';
    if (!is_dir($cache_dir)) {
        if (!mkdir($cache_dir, 0777, true)) {
            error_log("Failed to create cache directory: " . $cache_dir);
        }
    }
    
    $qr_code_path = $cache_dir . $qr_filename;

    // توليد QR مع التحقق من الأخطاء
    try {
        QRcode::png($qr_text, $qr_code_path, QR_ECLEVEL_L, 8, 2);
    } catch (Exception $e) {
        error_log("QR Code generation error: " . $e->getMessage());
        $qr_code_path = null;
    }
}

// الوقت المتوقع
$prep_time = ($order['order_type'] === 'delivery') ? '30-45' : '15-25';

// التحقق من وجود البيانات المطلوبة
if (empty($order_items)) {
    // في حالة عدم وجود أصناف، أضف رسالة تشخيصية
    $order_items[] = [
        'id' => null,
        'name' => 'No items found - Check order_items column in orders table',
        'quantity' => 0,
        'price' => 0,
        'points' => 0,
        'is_loyalty' => false
    ];
}
// echo '<pre>';
// print_r($order_items);
// echo '</pre>';

// إغلاق الاتصال
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="thankyou.css">
</head>
<body>
    <div class="container">
        <div class="success-header">
            <div class="success-icon">
                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="12" cy="12" r="10" fill="currentColor" opacity="0.1"/>
                    <path d="M9 12l2 2 4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
           <h1>
    <?php 
        if ($order['status'] === 'confirmed') {
            echo 'Order Confirmed Successfully!';
        } 
        // else {
        //     echo 'Your Order is Being Processed...';
        // }
    ?>
</h1>

<h1>
    <?php 
        switch ($order['status']) {
            case 'processing':
                echo '🔄 Your order is being prepared right now!';
                break;
            case 'completed':
                echo '🎉 Your order is completed. Enjoy your meal!';
                break;
            case 'cancelled':
                echo '❌ Your order has been cancelled.';
                break;
            default:
                echo '🕒 Your order status is being processed...';
        }
    ?>
</h1>


           <p class="success-subtitle">
    <?php 
        if ($order['status'] === 'confirmed') {
            echo "Thank you for your order. We're preparing it with care.";
        } 
        // else {
        //     echo "Your order has been received and is pending confirmation.";
        // }
    ?>
</p>

        </div>
        
        <div class="order-card">
            <div class="order-header">
                <h2>Order Details</h2>
                <div class="order-number">#<?php echo htmlspecialchars($order['order_number']); ?></div>
            </div>
            
            <div class="order-info">
                <div class="info-grid">
                    <div class="info-item">
                        <span class="label">Customer Name</span>
                        <span class="value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Phone Number</span>
                        <span class="value"><?php echo htmlspecialchars($order['phone']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Order Type</span>
                        <span class="value order-type"><?php echo htmlspecialchars($order['order_type']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Payment Method</span>
                        <span class="value payment-method"><?php echo htmlspecialchars($order['payment_method']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Estimated Time</span>
                        <span class="value estimated-time"><?php echo $prep_time; ?> minutes</span>
                    </div>
                    <div class="info-item">
    <span class="label">Order Status</span>
    <span class="value status-value 
        <?php 
            switch ($order['status']) {
                case 'processing':
                    echo 'processing';
                    break;
                case 'confirmed':
                    echo 'confirmed';
                    break;
                case 'completed':
                    echo 'completed';
                    break;
                case 'cancelled':
                    echo 'cancelled';
                    break;
                default:
                    echo 'pending';
            }
        ?>">
        <?php
            switch ($order['status']) {
                case 'processing':
                    echo '🔄 Processing';
                    break;
                case 'confirmed':
                    echo '✅ Confirmed';
                    break;
                case 'completed':
                    echo '🎉 Completed';
                    break;
                case 'cancelled':
                    echo '❌ Cancelled';
                    break;
                default:
                    echo '⏳ Pending';
            }
        ?>
    </span>
</div>

                </div>
            </div>
        </div>

        <div class="items-card">
            <h3>Ordered Items</h3>
            <div class="items-list">
                <?php if (!empty($order_items) && is_array($order_items)): ?>
                    <?php foreach ($order_items as $item): ?>
                        <?php if (empty($item['name'])) continue; ?>
                        <div class="item <?php echo isset($item['is_loyalty']) && $item['is_loyalty'] ? 'loyalty-item' : ''; ?>">
                            <div class="item-info">
                                <span class="item-name">
                                    <?php echo isset($item['name']) ? htmlspecialchars($item['name']) : ''; ?>
                                    <?php if (isset($item['is_loyalty']) && $item['is_loyalty']): ?>
                                        <span class="loyalty-badge">🎁 Loyalty</span>
                                    <?php endif; ?>
                                </span>
                                <?php if ($item['quantity'] > 0): ?>
                                    <span class="item-quantity">× <?php echo (int)$item['quantity']; ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="item-pricing">
                                <?php if (isset($item['is_loyalty']) && $item['is_loyalty']): ?>
                                    <span class="item-points"><?php echo (int)$item['points']; ?> points</span>
                                <?php elseif ($item['price'] > 0): ?>
                                    <span class="item-price"><?php echo number_format($item['price'] * $item['quantity'], 2); ?> EGP</span>
                                <?php else: ?>
                                    <span class="item-price">Free</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-items">
                        <p>No items found for this order</p>
                        <p class="debug-info">Order ID: <?php echo $order['order_number']; ?></p>
                        <p class="debug-info">Please check the order_items column in the orders table</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="total-card">
            <div class="total-row">
                <span class="total-label">Total Amount</span>
                <span class="total-amount"><?php echo number_format($order['total_amount'], 2); ?> EGP</span>
            </div>
            <div class="points-row">
                <span class="points-label">Points Earned</span>
                <span class="points-earned"><?php echo (int)$order['points_earned']; ?> points</span>
            </div>
            <?php if (isset($order['is_loyalty_order']) && $order['is_loyalty_order'] == 1): ?>
                <div class="loyalty-info">
                    <span class="loyalty-label">🎁 Loyalty Order</span>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($show_qr && $qr_code_path && file_exists($qr_code_path)): ?>
            <div class="qr-card">
                <h3>Order QR Code</h3>
                <div class="qr-container">
                    <img src="<?php echo htmlspecialchars($qr_code_path); ?>" alt="Order QR Code" class="qr-image">
                    <p class="qr-description">Use this QR code to display order details</p>
                </div>
            </div>
        <?php endif; ?>


        <div class="action-buttons">
            <?php if (isset($can_edit) && $can_edit): ?>
        <a href="edit_order.php?order_id=<?php echo $order_id; ?>" class="btn btn-warning">
            Edit Order (within 5 minutes)
        </a>
    <?php endif; ?>

            <button class="btn btn-secondary" onclick="printOrder()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                Print Order
            </button>
            <button class="btn btn-primary" onclick="goHome()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M3 9l9-7 9 7v11a2 2 0 01-2-2H5a2 2 0 01-2-2z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                Back to Home
            </button>
        </div>
    </div>
    <script src="thankyou.js"></script>
    
    <style>
        .loyalty-item {
            background: linear-gradient(135deg, #fff5f5 0%, #fef2f2 100%);
            border-left: 4px solid #f59e0b;
        }
        
        .loyalty-badge {
            background: #f59e0b;
            color: white;
            padding: 2px 6px;
            border-radius: 12px;
            font-size: 0.75rem;
            margin-left: 8px;
        }
        
        .item-pricing {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }
        
        .item-points {
            color: #f59e0b;
            font-weight: 600;
        }
        
        .loyalty-info {
            padding: 8px 0;
            border-top: 1px solid #e5e7eb;
        }
        
        .loyalty-label {
            color: #f59e0b;
            font-weight: 600;
        }
        
        .debug-info {
            color: #6b7280;
            font-size: 0.875rem;
            margin-top: 8px;
        }
        
        .no-items {
            text-align: center;
            padding: 2rem;
            color: #6b7280;
        }
    </style>
    
</body>

</html>

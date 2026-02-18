<?php
// Enable error logging and display for debugging
ini_set('log_errors', 1);
ini_set('error_log', 'display_errors.log');
ini_set('display_errors', 1); // Changed to 1 for debugging
error_reporting(E_ALL);

// Add debug function
function debug_log($message) {
    error_log(date('[Y-m-d H:i:s] ') . $message . "\n", 3, 'debug.log');
}

debug_log("Order details page started");

// Check if order_id is provided
if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    debug_log("Invalid or missing order_id parameter");
    header('Location: qr_scanner.php');
    exit;
}

$order_id = intval($_GET['order_id']);
debug_log("Order ID: " . $order_id);

// Check if connection file exists
if (!file_exists('inc/connection.php')) {
    debug_log("Database connection file not found");
    die('Database connection file not found');
}

try {
    include('inc/connection.php');
    debug_log("Connection file included");
} catch (Exception $e) {
    debug_log("Error including connection file: " . $e->getMessage());
    die('Error loading database connection: ' . $e->getMessage());
}

// Check database connection
if (!isset($conn) || !$conn) {
    debug_log("Database connection failed");
    die('Database connection failed');
}

debug_log("Database connection successful");

// Get order details with better error handling
$stmt = mysqli_prepare($conn, "SELECT o.*, u.username, u.email FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.order_id = ? LIMIT 1");
if (!$stmt) {
    debug_log("Query preparation error: " . mysqli_error($conn));
    die('Query preparation error: ' . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $order_id);
if (!mysqli_stmt_execute($stmt)) {
    debug_log("Query execution error: " . mysqli_stmt_error($stmt));
    die('Query execution error: ' . mysqli_stmt_error($stmt));
}

$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) == 0) {
    debug_log("Order not found for ID: " . $order_id);
    die('Order not found');
}

$order = mysqli_fetch_assoc($result);
debug_log("Order found: " . json_encode($order));

// Initialize order_items array
$order_items = [];

// Get order items with better error handling
$items_stmt = mysqli_prepare($conn, "SELECT * FROM order_items WHERE order_id = ? ORDER BY id");
if ($items_stmt) {
    mysqli_stmt_bind_param($items_stmt, "i", $order_id);
    if (mysqli_stmt_execute($items_stmt)) {
        $items_result = mysqli_stmt_get_result($items_stmt);
        while ($item = mysqli_fetch_assoc($items_result)) {
            $order_items[] = $item;
        }
        debug_log("Order items loaded: " . count($order_items) . " items");
    } else {
        debug_log("Error executing items query: " . mysqli_stmt_error($items_stmt));
    }
    mysqli_stmt_close($items_stmt);
} else {
    debug_log("Error preparing items query: " . mysqli_error($conn));
}

mysqli_stmt_close($stmt);

// Ensure all required fields have default values
$order['order_id'] = $order['order_id'] ?? 0;
$order['status'] = $order['status'] ?? 'pending';
$order['created_at'] = $order['created_at'] ?? date('Y-m-d H:i:s');
$order['confirmed_at'] = $order['confirmed_at'] ?? null;
$order['user_id'] = $order['user_id'] ?? 0;
$order['username'] = $order['username'] ?? '';
$order['email'] = $order['email'] ?? '';
$order['order_image'] = $order['order_image'] ?? '';
$order['total_price'] = $order['total_price'] ?? 0;

// Calculate total points from order items
$total_points_earned = 0;
foreach ($order_items as $item) {
    $total_points_earned += intval($item['points'] ?? 0);
}

debug_log("Page processing completed successfully");
?>

<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Restaurant</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            background-color: hsla(210, 4%, 9%, 1);
            color: hsl(38, 61%, 73%);
            font-family: 'DM Sans', sans-serif;
            line-height: 1.6;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.2);
        }

        .header h1 {
            margin: 0 0 10px 0;
            font-size: 2.5rem;
            font-weight: 700;
            color: #4CAF50;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .order-number {
            font-size: 1.2rem;
            color: #ffc107;
            font-weight: 500;
        }

        .order-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            padding: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .info-card h3 {
            margin: 0 0 15px 0;
            color: #4CAF50;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding: 5px 0;
        }

        .info-label {
            font-weight: 500;
            color: rgba(255, 255, 255, 0.8);
        }

        .info-value {
            color: hsl(38, 61%, 73%);
            font-weight: 400;
        }

        .payment-receipt {
            text-align: center;
            margin: 30px 0;
            padding: 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .payment-receipt h3 {
            color: #4CAF50;
            margin-bottom: 15px;
        }

        .payment-receipt img {
            max-width: 100%;
            max-height: 400px;
            border-radius: 15px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3);
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .items-section {
            margin-top: 30px;
        }

        .items-section h3 {
            color: #4CAF50;
            font-size: 1.3rem;
            margin-bottom: 20px;
            text-align: center;
        }

        .items-grid {
            display: grid;
            gap: 15px;
        }

        .item-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .item-card:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: translateY(-2px);
        }

        .item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .item-name {
            font-weight: 600;
            color: #ffc107;
            font-size: 1.2rem;
        }

        .item-price {
            color: #4CAF50;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .item-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .item-detail {
            display: flex;
            justify-content: space-between;
            font-size: 0.95rem;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .item-detail:last-child {
            border-bottom: none;
        }

        .item-detail-label {
            font-weight: 500;
            color: rgba(255, 255, 255, 0.8);
        }

        .item-detail-value {
            color: hsl(38, 61%, 73%);
            font-weight: 400;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            text-transform: uppercase;
        }

        .status-confirmed {
            background: rgba(76, 175, 80, 0.2);
            color: #4CAF50;
            border: 1px solid #4CAF50;
        }

        .status-pending {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
            border: 1px solid #ffc107;
        }

        .summary-section {
            margin-top: 30px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .total-section {
            padding: 20px;
            background: rgba(76, 175, 80, 0.1);
            border-radius: 15px;
            border: 2px solid rgba(76, 175, 80, 0.3);
        }

        .points-section {
            padding: 20px;
            background: rgba(255, 193, 7, 0.1);
            border-radius: 15px;
            border: 2px solid rgba(255, 193, 7, 0.3);
        }

        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 15px;
            text-align: center;
        }

        .total-section .section-title {
            color: #4CAF50;
        }

        .points-section .section-title {
            color: #ffc107;
        }

        .total-row, .points-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .total-row {
            color: #4CAF50;
        }

        .points-row {
            color: #ffc107;
        }

        .actions {
            margin-top: 30px;
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 25px;
            font-family: 'DM Sans', sans-serif;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: rgba(76, 175, 80, 0.2);
            color: #4CAF50;
            border: 2px solid #4CAF50;
        }

        .btn-primary:hover {
            background: rgba(76, 175, 80, 0.3);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: hsl(38, 61%, 73%);
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .no-items {
            text-align: center;
            padding: 40px;
            color: rgba(255, 255, 255, 0.6);
            font-style: italic;
        }


        @media (max-width: 768px) {
            .container {
                margin: 10px;
                padding: 20px;
            }

            .header h1 {
                font-size: 2rem;
            }

            .order-info {
                grid-template-columns: 1fr;
            }

            .summary-section {
                grid-template-columns: 1fr;
            }

            .actions {
                flex-direction: column;
                align-items: center;
            }

            .btn {
                width: 100%;
                max-width: 300px;
            }

            .item-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Debug info (remove in production) -->
        <?php if (ini_get('display_errors')): ?>
        <?php endif; ?>

        <div class="header">
            <h1>Order Details</h1>
            <div class="order-number">Order #<?php echo htmlspecialchars($order['order_id']); ?></div>
        </div>

        <div class="order-info">
            <div class="info-card">
                <h3>Order Information</h3>
                <div class="info-item">
                    <span class="info-label">Status:</span>
                    <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Order Date:</span>
                    <span class="info-value"><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></span>
                </div>
                <?php if ($order['confirmed_at']): ?>
                <div class="info-item">
                    <span class="info-label">Confirmed:</span>
                    <span class="info-value"><?php echo date('M d, Y H:i', strtotime($order['confirmed_at'])); ?></span>
                </div>
                <?php endif; ?>
            </div>

            <div class="info-card">
                <h3>Customer Information</h3>
                <div class="info-item">
                    <span class="info-label">Customer ID:</span>
                    <span class="info-value"><?php echo htmlspecialchars($order['user_id']); ?></span>
                </div>
                <?php if ($order['username']): ?>
                <div class="info-item">
                    <span class="info-label">Username:</span>
                    <span class="info-value"><?php echo htmlspecialchars($order['username']); ?></span>
                </div>
                <?php endif; ?>
                <?php if ($order['email']): ?>
                <div class="info-item">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?php echo htmlspecialchars($order['email']); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($order['order_image'])): ?>
        <div class="payment-receipt">
            <h3>💳 Payment Receipt</h3>
            <img src="<?php echo htmlspecialchars($order['order_image']); ?>" alt="Payment Receipt" onerror="this.style.display='none'">
        </div>
        <?php endif; ?>

        <div class="items-section">
            <h3>🛒 Order Items</h3>
            
            <?php if (!empty($order_items)): ?>
            <div class="items-grid">
                <?php foreach ($order_items as $item): ?>
                <div class="item-card">
                    <div class="item-header">
                        <div class="item-name"><?php echo htmlspecialchars($item['item_name'] ?? 'Unknown Item'); ?></div>
                        <div class="item-price">$<?php echo number_format($item['price'] ?? 0, 2); ?></div>
                    </div>
                    
                    <div class="item-details">
                        <div class="item-detail">
                            <span class="item-detail-label">Quantity:</span>
                            <span class="item-detail-value"><?php echo $item['quantity'] ?? 1; ?></span>
                        </div>
                        <div class="item-detail">
                            <span class="item-detail-label">Unit Price:</span>
                            <span class="item-detail-value">$<?php echo number_format(($item['price'] ?? 0) / ($item['quantity'] ?? 1), 2); ?></span>
                        </div>
                        <div class="item-detail">
                            <span class="item-detail-label">Points Earned:</span>
                            <span class="item-detail-value"><?php echo $item['points'] ?? 0; ?> pts</span>
                        </div>
                        <div class="item-detail">
                            <span class="item-detail-label">Status:</span>
                            <span class="status-badge status-<?php echo strtolower($item['status'] ?? 'pending'); ?>">
                                <?php echo ucfirst($item['status'] ?? 'pending'); ?>
                            </span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="no-items">
                No items found for this order
            </div>
            <?php endif; ?>
        </div>

        <div class="summary-section">
            <div class="total-section">
                <div class="section-title">💰 Order Total</div>
                <div class="total-row">
                    <span>Total Amount:</span>
                    <span>$<?php echo number_format($order['total_price'], 2); ?></span>
                </div>
            </div>

            <div class="points-section">
                <div class="section-title">⭐ Points Earned</div>
                <div class="points-row">
                    <span>Total Points:</span>
                    <span><?php echo $total_points_earned; ?> pts</span>
                </div>
            </div>
        </div>

        <div class="actions">
            <a href="qr_scanner.php" class="btn btn-primary">🔍 Scan Another Barcode</a>
            <a href="../menu/index.php" class="btn btn-secondary">📋 Back to Menu</a>
        </div>
    </div>
</body>
</html>
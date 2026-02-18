<?php
session_start();
include('inc/connection.php');

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

$order_id = isset($_GET['order']) ? intval($_GET['order']) : 0;
$user_id = $_SESSION['id'];

// Fetch basic order details
$order_sql = "SELECT * FROM orders WHERE order_id = ? AND user_id = ?";
$stmt = $conn->prepare($order_sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order_result = $stmt->get_result();

if ($order_result->num_rows === 0) {
    echo "Order not found.";
    exit;
}

$order = $order_result->fetch_assoc();

// Fetch items in the order
$items_sql = "SELECT i.name, oi.quantity, oi.price, oi.points 
              FROM order_items oi 
              JOIN menu_items i ON oi.item_id = i.item_id 
              WHERE oi.order_id = ?";
$stmt_items = $conn->prepare($items_sql);
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$items_result = $stmt_items->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - #<?php echo $order['order_id']; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, hsla(210, 4%, 9%, 1) 0%, hsla(210, 8%, 12%, 1) 100%);
            color: hsl(38, 61%, 73%);
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            padding: 20px;
            line-height: 1.6;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, hsla(38, 61%, 73%, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, hsla(38, 61%, 73%, 0.08) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        .thankyou-container {
            max-width: 900px;
            margin: 0 auto;
            background: linear-gradient(145deg, hsla(210, 6%, 11%, 0.95), hsla(210, 8%, 13%, 0.95));
            border-radius: 24px;
            padding: 50px;
            box-shadow: 
                0 25px 50px rgba(0, 0, 0, 0.5),
                0 0 0 1px hsla(38, 61%, 73%, 0.1),
                inset 0 1px 0 hsla(38, 61%, 73%, 0.05);
            backdrop-filter: blur(15px);
            position: relative;
            overflow: hidden;
            animation: slideUp 0.8s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .thankyou-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, 
                hsl(38, 61%, 73%) 0%, 
                hsl(38, 71%, 83%) 50%, 
                hsl(38, 61%, 73%) 100%);
            border-radius: 24px 24px 0 0;
        }

        .order-header {
            text-align: center;
            margin-bottom: 40px;
            position: relative;
        }

        .order-header h2 {
            font-size: 2.5rem;
            font-weight: 700;
            color: hsl(38, 61%, 73%);
            margin-bottom: 10px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .order-number {
            display: inline-block;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 71%, 83%));
            color: hsla(210, 4%, 9%, 1);
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            margin-top: 10px;
            box-shadow: 0 4px 15px hsla(38, 61%, 73%, 0.3);
        }

        .order-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .info-card {
            background: linear-gradient(135deg, hsla(210, 8%, 15%, 0.8), hsla(210, 6%, 12%, 0.8));
            padding: 25px;
            border-radius: 16px;
            border: 1px solid hsla(38, 61%, 73%, 0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .info-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, transparent, hsl(38, 61%, 73%), transparent);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
            border-color: hsla(38, 61%, 73%, 0.3);
        }

        .info-card:hover::before {
            opacity: 1;
        }

        .info-card i {
            font-size: 1.5rem;
            color: hsl(38, 61%, 73%);
            margin-bottom: 15px;
            display: block;
        }

        .info-card h3 {
            font-size: 0.9rem;
            color: hsl(38, 41%, 60%);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 500;
        }

        .info-card .value {
            font-size: 1.4rem;
            font-weight: 600;
            color: hsl(38, 61%, 73%);
        }

        .order-status {
            padding: 8px 16px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-block;
        }

        .status-pending {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
            box-shadow: 0 4px 15px rgba(243, 156, 18, 0.3);
        }

        .status-confirmed {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .status-preparing {
            background: linear-gradient(135deg, #9b59b6, #8e44ad);
            color: white;
            box-shadow: 0 4px 15px rgba(155, 89, 182, 0.3);
        }

        .status-ready {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            box-shadow: 0 4px 15px rgba(46, 204, 113, 0.3);
        }

        .status-delivered {
            background: linear-gradient(135deg, #1abc9c, #16a085);
            color: white;
            box-shadow: 0 4px 15px rgba(26, 188, 156, 0.3);
        }

        .divider {
            height: 2px;
            background: linear-gradient(90deg, transparent, hsl(38, 61%, 73%), transparent);
            margin: 40px 0;
            border: none;
        }

        .items-section {
            margin-bottom: 40px;
        }

        .items-section h3 {
            font-size: 1.8rem;
            color: hsl(38, 61%, 73%);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .items-section h3 i {
            font-size: 1.5rem;
        }

        .items-list {
            list-style: none;
            display: grid;
            gap: 15px;
        }

        .item-card {
            background: linear-gradient(135deg, hsla(210, 8%, 15%, 0.6), hsla(210, 6%, 12%, 0.6));
            padding: 20px;
            border-radius: 12px;
            border: 1px solid hsla(38, 61%, 73%, 0.08);
            display: grid;
            grid-template-columns: 1fr auto auto auto;
            align-items: center;
            gap: 20px;
            transition: all 0.3s ease;
        }

        .item-card:hover {
            background: linear-gradient(135deg, hsla(210, 8%, 16%, 0.8), hsla(210, 6%, 13%, 0.8));
            border-color: hsla(38, 61%, 73%, 0.15);
            transform: translateX(5px);
        }

        .item-name {
            font-weight: 600;
            font-size: 1.1rem;
            color: hsl(38, 61%, 73%);
        }

        .item-quantity {
            background: hsla(38, 61%, 73%, 0.1);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
            color: hsl(38, 61%, 73%);
            border: 1px solid hsla(38, 61%, 73%, 0.2);
        }

        .item-price {
            font-weight: 600;
            font-size: 1.1rem;
            color: hsl(38, 71%, 83%);
        }

        .item-points {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 71%, 83%));
            color: hsla(210, 4%, 9%, 1);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            box-shadow: 0 2px 8px hsla(38, 61%, 73%, 0.3);
        }

        .buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 40px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 15px 30px;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 71%, 83%));
            color: hsla(210, 4%, 9%, 1);
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px hsla(38, 61%, 73%, 0.3);
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px hsla(38, 61%, 73%, 0.4);
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn:active {
            transform: translateY(-1px);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .thankyou-container {
                padding: 30px 20px;
                margin: 10px;
            }

            .order-header h2 {
                font-size: 2rem;
            }

            .order-info {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .item-card {
                grid-template-columns: 1fr;
                gap: 15px;
                text-align: center;
            }

            .buttons {
                flex-direction: column;
                align-items: center;
            }

            .btn {
                width: 100%;
                max-width: 300px;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 10px;
            }

            .thankyou-container {
                padding: 20px 15px;
            }

            .order-header h2 {
                font-size: 1.8rem;
            }

            .info-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="thankyou-container">
        <div class="order-header">
            <h2><i class="fas fa-receipt"></i> Order Details</h2>
            <div class="order-number">#<?php echo $order['order_id']; ?></div>
        </div>

        <div class="order-info">
            <div class="info-card">
                <i class="fas fa-calendar-alt"></i>
                <h3>Order Date</h3>
                <div class="value"><?php echo date('Y/m/d H:i', strtotime($order['order_date'])); ?></div>
            </div>

            <div class="info-card">
                <i class="fas fa-info-circle"></i>
                <h3>Order Status</h3>
                <div class="value">
                    <span class="order-status status-<?php echo strtolower($order['status']); ?>">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                </div>
            </div>

            <div class="info-card">
                <i class="fas fa-dollar-sign"></i>
                <h3>Total Amount</h3>
                <div class="value">$<?php echo number_format($order['total_price'], 2); ?></div>
            </div>

            <div class="info-card">
                <i class="fas fa-star"></i>
                <h3>Earned Points</h3>
                <div class="value"><?php echo $order['total_points']; ?> Points</div>
            </div>
        </div>

        <hr class="divider">

        <div class="items-section">
            <h3><i class="fas fa-shopping-bag"></i> Order Items</h3>
            <ul class="items-list">
                <?php while ($item = $items_result->fetch_assoc()): ?>
                    <li class="item-card">
                        <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                        <div class="item-quantity">Quantity: <?php echo $item['quantity']; ?></div>
                        <div class="item-price">$<?php echo number_format($item['price'], 2); ?></div>
                        <div class="item-points">+<?php echo $item['points']; ?> Points</div>
                    </li>
                <?php endwhile; ?>
            </ul>
        </div>

        <div class="buttons">
            <a href="loyalty_points.php" class="btn">
                <i class="fas fa-gift"></i>
                View My Points
            </a>
            <a href="/Finalproject/restaurantproject/finalproject/homepage/index.php" class="btn">
                <i class="fas fa-home"></i>
                Back to Home
            </a>
        </div>
    </div>
</body>
</html>
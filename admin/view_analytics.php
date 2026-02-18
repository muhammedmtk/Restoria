<?php
session_start();
include('inc/connection.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Register/login.php");
    exit();
}

function getTopRatedItems($conn) {
    return mysqli_query($conn, "
        SELECT mi.name, ROUND(AVG(r.rating),1) as avg_rating, COUNT(*) as total_reviews
        FROM reviews r
        JOIN menu_items mi ON mi.item_id = r.item_id
        GROUP BY r.item_id
        ORDER BY avg_rating DESC, total_reviews DESC
        LIMIT 5
    ");
}

function getTopRedeemedRewards($conn) {
    $query = "
        SELECT rr.reward_name AS name, COUNT(*) AS count
        FROM reward_redemptions rr
        GROUP BY rr.reward_name
        ORDER BY count DESC
        LIMIT 5
    ";
    return mysqli_query($conn, $query);
}

function getCustomerBehavior($conn) {
    return mysqli_query($conn, "
        SELECT u.username, COUNT(o.order_id) AS order_count,
               SUM(o.total_price) AS total_spent,
               CASE 
                   WHEN SUM(o.total_price) >= 1000 THEN 'Platinum'
                   WHEN SUM(o.total_price) >= 500 THEN 'Gold'
                   WHEN SUM(o.total_price) >= 200 THEN 'Silver'
                   ELSE 'Bronze'
               END as loyalty_level
        FROM users u
        JOIN orders o ON u.id = o.user_id
        GROUP BY u.id
        ORDER BY order_count DESC
        LIMIT 10
    ");
}

function getTotalRevenueThisMonth($conn) {
    $month = date('Y-m-01');
    $result = mysqli_query($conn, "SELECT SUM(total_price) as revenue FROM orders WHERE order_date >= '$month'");
    return number_format(mysqli_fetch_assoc($result)['revenue'] ?? 0, 2);
}

function getMostOrderedItemsChart($conn) {
    $query = mysqli_query($conn, "
        SELECT mi.name, COUNT(*) AS order_count,
               ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM order_items)), 1) as percentage
        FROM order_items oi
        JOIN menu_items mi ON mi.item_id = oi.item_id
        GROUP BY oi.item_id
        ORDER BY order_count DESC
        LIMIT 10
    ");

    $labels = [];
    $counts = [];
    $percentages = [];
    while ($row = mysqli_fetch_assoc($query)) {
        $labels[] = $row['name'];
        $counts[] = $row['order_count'];
        $percentages[] = $row['percentage'];
    }
    return ['labels' => $labels, 'counts' => $counts, 'percentages' => $percentages];
}

function getActivityTimeline($conn) {
    return mysqli_query($conn, "
        SELECT HOUR(order_date) as hour, COUNT(*) as order_count
        FROM orders
        WHERE order_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY HOUR(order_date)
        ORDER BY hour
    ");
}

function getWheelSpinStats($conn) {
    return mysqli_query($conn, "
        SELECT DATE(spin_date) as spin_date, COUNT(*) as total_spins
        FROM spin_wheel_logs
        WHERE spin_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(spin_date)
        ORDER BY spin_date DESC
        LIMIT 10
    ");
}


function getTopCustomers($conn) {
    return mysqli_query($conn, "
        SELECT u.username, u.profile_picture, COUNT(o.order_id) AS order_count,
               SUM(o.total_price) AS total_spent,
               COALESCE(up.points, 0) as loyalty_points,
               CASE 
                   WHEN SUM(o.total_price) >= 1000 THEN 'Platinum'
                   WHEN SUM(o.total_price) >= 500 THEN 'Gold'
                   WHEN SUM(o.total_price) >= 200 THEN 'Silver'
                   ELSE 'Bronze'
               END as loyalty_level
        FROM users u
        JOIN orders o ON u.id = o.user_id
        LEFT JOIN user_points up ON u.id = up.user_id
        GROUP BY u.id
        ORDER BY total_spent DESC
        LIMIT 8
    ");
}

function getDashboardStats($conn) {
    $stats = [];
    
    // Total Revenue
    $result = mysqli_query($conn, "SELECT SUM(total_price) as total FROM orders");
    $stats['total_revenue'] = mysqli_fetch_assoc($result)['total'] ?? 0;
    
    // Total Orders
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM orders");
    $stats['total_orders'] = mysqli_fetch_assoc($result)['total'] ?? 0;
    
    // Total Customers
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role != 'admin'");
    $stats['total_customers'] = mysqli_fetch_assoc($result)['total'] ?? 0;
    
    // Average Order Value
    $result = mysqli_query($conn, "SELECT AVG(total_price) as avg FROM orders");
    $stats['avg_order'] = mysqli_fetch_assoc($result)['avg'] ?? 0;
    
    return $stats;
}

// Get all data
$topRatedItems = getTopRatedItems($conn);
$topRewards = getTopRedeemedRewards($conn);
$customerBehavior = getCustomerBehavior($conn);
$revenueThisMonth = getTotalRevenueThisMonth($conn);
$topItemsChart = getMostOrderedItemsChart($conn);
$activityTimeline = getActivityTimeline($conn);
$wheelSpinStats = getWheelSpinStats($conn);
$topCustomers = getTopCustomers($conn);
$dashboardStats = getDashboardStats($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Analytics Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        }

        .dashboard-container {
            min-height: 100vh;
            padding: 20px;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px;
            background: hsla(210, 4%, 12%, 1);
            border-radius: 12px;
            border: 1px solid hsla(210, 4%, 20%, 1);
            position: relative;
        }

        .back-button-container {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
        }

        .back-button {
            display: flex;
            align-items: center;
            gap: 8px;
            background: hsla(210, 4%, 15%, 1);
            color: hsl(38, 61%, 73%);
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 8px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: hsl(38, 61%, 73%);
            color: hsla(210, 4%, 9%, 1);
            transform: translateX(-3px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }

        .back-button i {
            font-size: 0.8rem;
        }

        .dashboard-header h1 {
            flex: 1;
            text-align: center;
            font-size: 2rem;
            font-weight: 700;
            color: hsl(38, 61%, 73%);
            margin: 0 120px; /* Space for back button and controls */
        }

        .header-controls {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .time-filter {
            background: hsla(210, 4%, 15%, 1);
            border: 1px solid hsla(210, 4%, 25%, 1);
            color: hsl(38, 61%, 73%);
            padding: 8px 15px;
            border-radius: 8px;
            font-family: inherit;
        }

        .btn {
            background: hsl(38, 61%, 73%);
            color: hsla(210, 4%, 9%, 1);
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn:hover {
            background: hsl(38, 61%, 65%);
            transform: translateY(-2px);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: hsla(210, 4%, 12%, 1);
            border: 1px solid hsla(210, 4%, 20%, 1);
            border-radius: 12px;
            padding: 25px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: hsla(38, 61%, 73%, 0.1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: hsl(38, 61%, 73%);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: hsl(38, 61%, 73%);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9rem;
            color: hsl(38, 61%, 60%);
            margin-bottom: 10px;
        }

        .stat-trend {
            font-size: 0.8rem;
            color: hsl(120, 50%, 60%);
        }

        .main-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .charts-section {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .chart-container {
            background: hsla(210, 4%, 12%, 1);
            border: 1px solid hsla(210, 4%, 20%, 1);
            border-radius: 12px;
            padding: 25px;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .chart-header h3 {
            font-size: 1.3rem;
            font-weight: 600;
            color: hsl(38, 61%, 73%);
        }

        .chart-canvas {
            height: 300px;
            position: relative;
        }

        .tables-section {
            display: grid;
            grid-template-columns: 1fr;
            gap: 25px;
        }

        .table-container {
            background: hsla(210, 4%, 12%, 1);
            border: 1px solid hsla(210, 4%, 20%, 1);
            border-radius: 12px;
            overflow: hidden;
        }

        .table-header {
            background: hsla(210, 4%, 15%, 1);
            padding: 20px;
            font-weight: 600;
            font-size: 1.1rem;
            color: hsl(38, 61%, 73%);
            border-bottom: 1px solid hsla(210, 4%, 20%, 1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid hsla(210, 4%, 20%, 1);
        }

        th {
            background: hsla(210, 4%, 15%, 1);
            font-weight: 600;
            color: hsl(38, 61%, 73%);
        }

        td {
            color: hsl(38, 61%, 65%);
        }

        tr:hover {
            background: hsla(210, 4%, 15%, 0.5);
        }

        .loyalty-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .loyalty-bronze { background: #cd7f32; color: white; }
        .loyalty-silver { background: #c0c0c0; color: black; }
        .loyalty-gold { background: #ffd700; color: black; }
        .loyalty-platinum { background: #e5e4e2; color: black; }

        .rating-stars {
            color: #ffd700;
        }

        .customer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .customer-card {
            background: hsla(210, 4%, 12%, 1);
            border: 1px solid hsla(210, 4%, 20%, 1);
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .customer-card:hover {
            transform: translateY(-3px);
            border-color: hsl(38, 61%, 73%);
        }

        .customer-info {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .customer-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: hsl(38, 61%, 73%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: hsla(210, 4%, 9%, 1);
        }

        .customer-details h4 {
            color: hsl(38, 61%, 73%);
            margin-bottom: 5px;
        }

        .customer-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            font-size: 0.9rem;
        }

        .notification-badge {
            position: relative;
            display: inline-block;
        }

        .notification-badge::after {
            content: '3';
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ff4757;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .fade-in {
            animation: fadeIn 0.6s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .activity-timeline {
            background: hsla(210, 4%, 12%, 1);
            border: 1px solid hsla(210, 4%, 20%, 1);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
        }

        .timeline-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid hsla(210, 4%, 20%, 1);
        }

        .timeline-item:last-child {
            border-bottom: none;
        }

        .timeline-hour {
            font-weight: 600;
            width: 80px;
            color: hsl(38, 61%, 73%);
        }

        .timeline-bar {
            flex: 1;
            height: 8px;
            background: hsla(210, 4%, 20%, 1);
            border-radius: 4px;
            margin: 0 15px;
            position: relative;
        }

        .timeline-fill {
            height: 100%;
            background: hsl(38, 61%, 73%);
            border-radius: 4px;
            transition: width 0.5s ease;
        }

        .timeline-count {
            font-weight: 600;
            color: hsl(38, 61%, 65%);
        }

        @media (max-width: 768px) {
            .main-content {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .customer-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <div class="dashboard-header fade-in">
            <div class="back-button-container">
                <a href="admin_dashboard.php" class="back-button">
                    <i class="fas fa-arrow-left"></i>
                    <span>Back to Dashboard</span>
                </a>
            </div>
            <h1><i class="fas fa-chart-line"></i> Restaurant Analytics Dashboard</h1>
            <div class="header-controls">
                <select class="time-filter" id="timeFilter">
                    <option value="today">Today</option>
                    <option value="week">This Week</option>
                    <option value="month" selected>This Month</option>
                    <option value="year">This Year</option>
                </select>
                <button class="btn notification-badge" onclick="showNotifications()">
                    <i class="fas fa-bell"></i>
                </button>
                <button class="btn" onclick="exportReport()">
                    <i class="fas fa-download"></i> Export Report
                </button>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card fade-in">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
                <div class="stat-number">$<?= number_format($dashboardStats['total_revenue'], 2) ?></div>
                <div class="stat-label">Total Revenue</div>
                <div class="stat-trend">💰 All time earnings</div>
            </div>

            <div class="stat-card fade-in">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                </div>
                <div class="stat-number"><?= number_format($dashboardStats['total_orders']) ?></div>
                <div class="stat-label">Total Orders</div>
                <div class="stat-trend">📦 Orders processed</div>
            </div>

            <div class="stat-card fade-in">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="stat-number"><?= number_format($dashboardStats['total_customers']) ?></div>
                <div class="stat-label">Total Customers</div>
                <div class="stat-trend">👥 Registered users</div>
            </div>

            <div class="stat-card fade-in">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
                <div class="stat-number">$<?= $revenueThisMonth ?></div>
                <div class="stat-label">Revenue This Month</div>
                <div class="stat-trend">💰 Monthly earnings</div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Charts Section -->
            <div class="charts-section">
                <!-- Most Ordered Items Chart -->
                <div class="chart-container fade-in">
                    <div class="chart-header">
                        <h3><i class="fas fa-utensils"></i> Top 10 Ordered Items</h3>
                        <button class="btn" onclick="toggleChartType('topItemsChart')">
                            <i class="fas fa-exchange-alt"></i>
                        </button>
                    </div>
                    <div class="chart-canvas">
                        <canvas id="topItemsChart"></canvas>
                    </div>
                </div>

                <!-- Activity Timeline Chart -->
                <div class="chart-container fade-in">
                    <div class="chart-header">
                        <h3><i class="fas fa-clock"></i> Order Activity by Hour</h3>
                    </div>
                    <div class="chart-canvas">
                        <canvas id="activityChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Tables Section -->
            <div class="tables-section">
                <!-- Top Rated Items -->
                <div class="table-container fade-in">
                    <div class="table-header">
                        <i class="fas fa-star"></i> Top Rated Items
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Rating</th>
                                <th>Reviews</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($topRatedItems)): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td>
                                    <span class="rating-stars">
                                        <?= str_repeat('★', floor($row['avg_rating'])) ?>
                                        <?= str_repeat('☆', 5 - floor($row['avg_rating'])) ?>
                                    </span>
                                    <?= $row['avg_rating'] ?>
                                </td>
                                <td><?= $row['total_reviews'] ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Top Rewards -->
                <div class="table-container fade-in">
                    <div class="table-header">
                        <i class="fas fa-gift"></i> Top Redeemed Rewards
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Reward</th>
                                <th>Redeemed</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($topRewards)): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= $row['count'] ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Top Customers Grid -->
        <div class="table-container fade-in">
            <div class="table-header">
                <i class="fas fa-crown"></i> Top Customers
            </div>
            <div class="customer-grid">
                <?php while ($customer = mysqli_fetch_assoc($topCustomers)): ?>
                <div class="customer-card">
                    <div class="customer-info">
                        <div class="customer-avatar">
                            <?= strtoupper(substr($customer['username'], 0, 2)) ?>
                        </div>
                        <div class="customer-details">
                            <h4><?= htmlspecialchars($customer['username']) ?></h4>
                            <span class="loyalty-badge loyalty-<?= strtolower($customer['loyalty_level']) ?>">
                                <?= $customer['loyalty_level'] ?>
                            </span>
                        </div>
                    </div>
                    <div class="customer-stats">
                        <div><strong><?= $customer['order_count'] ?></strong> Orders</div>
                        <div><strong>$<?= number_format($customer['total_spent'], 2) ?></strong> Spent</div>
                        <div><strong><?= $customer['loyalty_points'] ?></strong> Points</div>
                        <div><strong><?= number_format($customer['total_spent'] / $customer['order_count'], 2) ?></strong> Avg Order</div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Activity Timeline -->
        <div class="activity-timeline fade-in">
            <div class="chart-header">
                <h3><i class="fas fa-chart-area"></i> Peak Hours Analysis</h3>
            </div>
            <?php 
            $timelineData = [];
            $maxOrders = 0;
            while ($row = mysqli_fetch_assoc($activityTimeline)) {
                $timelineData[$row['hour']] = $row['order_count'];
                $maxOrders = max($maxOrders, $row['order_count']);
            }
            
            for ($hour = 0; $hour < 24; $hour++):
                $orderCount = $timelineData[$hour] ?? 0;
                $percentage = $maxOrders > 0 ? ($orderCount / $maxOrders) * 100 : 0;
            ?>
            <div class="timeline-item">
                <div class="timeline-hour"><?= sprintf('%02d:00', $hour) ?></div>
                <div class="timeline-bar">
                    <div class="timeline-fill" style="width: <?= $percentage ?>%"></div>
                </div>
                <div class="timeline-count"><?= $orderCount ?> orders</div>
            </div>
            <?php endfor; ?>
        </div>

        <!-- Customer Behavior Analysis -->
        <div class="table-container fade-in">
            <div class="table-header">
                <i class="fas fa-user-check"></i> Customer Behavior Analysis
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Orders</th>
                        <th>Total Spent</th>
                        <th>Loyalty Level</th>
                        <th>Avg Order</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($customerBehavior)): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['username']) ?></td>
                        <td><?= $row['order_count'] ?></td>
                        <td>$<?= number_format($row['total_spent'], 2) ?></td>
                        <td>
                            <span class="loyalty-badge loyalty-<?= strtolower($row['loyalty_level']) ?>">
                                <?= $row['loyalty_level'] ?>
                            </span>
                        </td>
                        <td>$<?= number_format($row['total_spent'] / $row['order_count'], 2) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

      <?php  $wheelSpinStats = mysqli_query($conn, "
    SELECT 
        DATE(spin_date) AS spin_date,
        COUNT(*) AS total_spins,
        SUM(
            CASE
                WHEN spin_result LIKE '%Points%' THEN 
                    CAST(SUBSTRING_INDEX(spin_result, ' ', 1) AS UNSIGNED)
                ELSE 0
            END
        ) AS total_points
    FROM spin_wheel_logs
    GROUP BY DATE(spin_date)
    ORDER BY spin_date DESC
");?>

        <!-- Wheel Spin Statistics -->
        <div class="table-container fade-in">
            <div class="table-header">
                <i class="fas fa-dice"></i> Wheel Spin Statistics (Last 30 Days)
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Total Spins</th>
                        <th>Points Won</th>
                        <th>Avg Points/Spin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($wheelSpinStats)): ?>
                    <tr>
                        <td><?= date('M d, Y', strtotime($row['spin_date'])) ?></td>
                        <td><?= $row['total_spins'] ?></td>
                        <td><?= $row['total_points'] ?></td>
                        <td><?= number_format($row['total_points'] / $row['total_spins'], 1) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Chart data from PHP
        const topItemsLabels = <?= json_encode($topItemsChart['labels']) ?>;
        const topItemsCounts = <?= json_encode($topItemsChart['counts']) ?>;
        const topItemsPercentages = <?= json_encode($topItemsChart['percentages']) ?>;

        // Activity timeline data
        const activityHours = [];
        const activityCounts = [];
        <?php 
        mysqli_data_seek($activityTimeline, 0);
        while ($row = mysqli_fetch_assoc($activityTimeline)): 
        ?>
        activityHours.push('<?= sprintf('%02d:00', $row['hour']) ?>');
        activityCounts.push(<?= $row['order_count'] ?>);
        <?php endwhile; ?>

        // Chart configurations
        const chartConfig = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                x: {
                    ticks: {
                        color: 'hsl(38, 61%, 73%)'
                    },
                    grid: {
                        color: 'hsla(210, 4%, 25%, 1)'
                    }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: 'hsl(38, 61%, 73%)'
                    },
                    grid: {
                        color: 'hsla(210, 4%, 25%, 1)'
                    }
                }
            }
        };

        // Top Items Chart
        const topItemsCtx = document.getElementById('topItemsChart').getContext('2d');
        let topItemsChart = new Chart(topItemsCtx, {
            type: 'bar',
            data: {
                labels: topItemsLabels,
                datasets: [{
                    label: 'Order Count',
                    data: topItemsCounts,
                    backgroundColor: 'hsl(38, 61%, 73%)',
                    borderRadius: 6
                }]
            },
            options: chartConfig
        });

        // Activity Chart
        const activityCtx = document.getElementById('activityChart').getContext('2d');
        new Chart(activityCtx, {
            type: 'line',
            data: {
                labels: activityHours,
                datasets: [{
                    label: 'Orders',
                    data: activityCounts,
                    borderColor: 'hsl(38, 61%, 73%)',
                    backgroundColor: 'hsla(38, 61%, 73%, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: chartConfig
        });

        // Functions
        function toggleChartType(chartId) {
            if (chartId === 'topItemsChart') {
                topItemsChart.destroy();
                const newType = topItemsChart.config.type === 'bar' ? 'pie' : 'bar';
                
                if (newType === 'pie') {
                    topItemsChart = new Chart(topItemsCtx, {
                        type: 'pie',
                        data: {
                            labels: topItemsLabels,
                            datasets: [{
                                data: topItemsPercentages,
                                backgroundColor: [
                                    'hsl(38, 61%, 73%)',
                                    'hsl(38, 61%, 65%)',
                                    'hsl(38, 61%, 57%)',
                                    'hsl(38, 61%, 49%)',
                                    'hsl(38, 61%, 41%)',
                                    'hsl(38, 61%, 33%)',
                                    'hsl(38, 61%, 25%)',
                                    'hsl(38, 61%, 17%)',
                                    'hsl(38, 61%, 9%)',
                                    'hsl(38, 61%, 1%)'
                                ]
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'right',
                                    labels: {
                                        color: 'hsl(38, 61%, 73%)'
                                    }
                                }
                            }
                        }
                    });
                } else {
                    topItemsChart = new Chart(topItemsCtx, {
                        type: 'bar',
                        data: {
                            labels: topItemsLabels,
                            datasets: [{
                                label: 'Order Count',
                                data: topItemsCounts,
                                backgroundColor: 'hsl(38, 61%, 73%)',
                                borderRadius: 6
                            }]
                        },
                        options: chartConfig
                    });
                }
            }
        }

        function showNotifications() {
            alert('🔔 Notifications:\n\n• New customer "Ahmed" just placed their first order!\n• Burger inventory is running low (5 left)\n• Peak hour detected: 1:00 PM had 45 orders today');
        }

        function exportReport() {
            // Simulate report generation
            const reportData = {
                date: new Date().toISOString().split('T')[0],
                totalRevenue: '<?= $dashboardStats['total_revenue'] ?>',
                totalOrders: '<?= $dashboardStats['total_orders'] ?>',
                totalCustomers: '<?= $dashboardStats['total_customers'] ?>'
            };
            
            const dataStr = "data:text/json;charset=utf-8," + encodeURIComponent(JSON.stringify(reportData, null, 2));
            const downloadAnchorNode = document.createElement('a');
            downloadAnchorNode.setAttribute("href", dataStr);
            downloadAnchorNode.setAttribute("download", "restaurant-report-" + reportData.date + ".json");
            document.body.appendChild(downloadAnchorNode);
            downloadAnchorNode.click();
            downloadAnchorNode.remove();
        }

        // Time filter functionality
        document.getElementById('timeFilter').addEventListener('change', function() {
            // In a real application, this would reload data based on the selected time period
            console.log('Time filter changed to:', this.value);
            // You can add AJAX calls here to update the dashboard data
        });

        // Add fade-in animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.fade-in').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(el);
        });

        // Real-time updates simulation
        setInterval(() => {
            // Simulate real-time data updates
            const elements = document.querySelectorAll('.stat-number');
            elements.forEach(el => {
                if (Math.random() > 0.95) { // 5% chance to update
                    el.style.transform = 'scale(1.1)';
                    setTimeout(() => {
                        el.style.transform = 'scale(1)';
                    }, 200);
                }
            });
        }, 5000);
    </script>
</body>
</html>

<?php mysqli_close($conn); ?>
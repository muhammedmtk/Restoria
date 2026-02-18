<?php
session_start();
include('inc/connection.php');

// Redirect if not admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../Register/login.php");
    exit();
}

// Helper functions
function get_today_orders($conn) {
    $today = date('Y-m-d');
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE DATE(order_date) = '$today'");
    return mysqli_fetch_assoc($result)['count'] ?? 0;
}

function get_week_orders($conn) {
    $week = date('Y-m-d', strtotime('-7 days'));
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE DATE(order_date) >= '$week'");
    return mysqli_fetch_assoc($result)['count'] ?? 0;
}

function get_month_orders($conn) {
    $month = date('Y-m-01');
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE DATE(order_date) >= '$month'");
    return mysqli_fetch_assoc($result)['count'] ?? 0;
}

function get_avg_rating($conn) {
    $result = mysqli_query($conn, "SELECT AVG(rating) as avg FROM reviews");
    return round(mysqli_fetch_assoc($result)['avg'] ?? 0, 1);
}

function get_today_redemptions($conn) {
    $today = date('Y-m-d');
    $result = mysqli_query($conn, "SELECT COUNT(*) AS count FROM reward_redemptions WHERE DATE(redemption_date) = CURDATE()");
    return mysqli_fetch_assoc($result)['count'] ?? 0;
}

function get_today_spins($conn) {
    $today = date('Y-m-d');
    $result = mysqli_query($conn, "SELECT COUNT(*) AS count FROM spin_logs WHERE DATE(`date`) = CURDATE()");
    return mysqli_fetch_assoc($result)['count'] ?? 0;
}

function get_uploaded_photos($conn) {
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM photo_uploads");
    return mysqli_fetch_assoc($result)['count'] ?? 0;
}

function get_latest_orders($conn) {
    $result = mysqli_query($conn, "
        SELECT o.*, u.username 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        ORDER BY o.order_date DESC 
        LIMIT 5
    ");
    return $result;
}

function get_top_users($conn) {
    $result = mysqli_query($conn, "
        SELECT u.username, COUNT(o.order_id) as order_count 
        FROM users u 
        JOIN orders o ON u.id = o.user_id 
        GROUP BY u.id 
        ORDER BY order_count DESC 
        LIMIT 5
    ");
    return $result;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Statistics</title>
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

        .time-display {
            background: hsla(210, 4%, 15%, 1);
            padding: 12px 20px;
            border-radius: 10px;
            border: 1px solid hsl(38, 61%, 73%);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            padding: 30px;
            border-radius: 15px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            cursor: pointer;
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

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
            border-color: hsl(38, 61%, 73%);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8em;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .stat-number {
            font-size: 3em;
            font-weight: 700;
            color: hsl(38, 61%, 73%);
            margin-bottom: 8px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .stat-label {
            font-size: 1.1em;
            opacity: 0.9;
            font-weight: 500;
        }

        .stat-trend {
            font-size: 0.9em;
            margin-top: 8px;
            padding: 4px 8px;
            border-radius: 6px;
            background: hsla(210, 4%, 20%, 1);
        }

        /* Tables Section */
        .tables-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        .table-container {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            overflow: hidden;
            border: 1px solid hsla(210, 4%, 25%, 1);
            transition: all 0.3s ease;
        }

        .table-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            border-color: hsl(38, 61%, 73%);
        }

        .table-header {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            padding: 20px;
            font-weight: 600;
            font-size: 1.2em;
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
            background: hsla(210, 4%, 18%, 1);
            font-weight: 600;
            color: hsl(38, 61%, 73%);
        }

        tr:hover {
            background: hsla(210, 4%, 18%, 1);
            transition: background 0.3s ease;
        }

        /* Chart Section */
        .chart-section {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 30px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            transition: all 0.3s ease;
        }

        .chart-section:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            border-color: hsl(38, 61%, 73%);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .chart-header h3 {
            font-size: 1.5em;
            font-weight: 600;
            color: hsl(38, 61%, 73%);
        }

        .chart-controls {
            display: flex;
            gap: 10px;
        }

        .chart-btn {
            background: hsla(210, 4%, 20%, 1);
            color: hsl(38, 61%, 73%);
            border: 1px solid hsl(38, 61%, 73%);
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9em;
        }

        .chart-btn:hover,
        .chart-btn.active {
            background: hsl(38, 61%, 73%);
            color: hsla(210, 4%, 9%, 1);
        }

        .chart-container {
            position: relative;
            height: 400px;
            margin-top: 20px;
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid hsla(210, 4%, 25%, 1);
            border-radius: 50%;
            border-top-color: hsl(38, 61%, 73%);
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes countUp {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .fade-in {
            animation: fadeInUp 0.6s ease forwards;
        }

        .fade-in:nth-child(1) { animation-delay: 0.1s; }
        .fade-in:nth-child(2) { animation-delay: 0.2s; }
        .fade-in:nth-child(3) { animation-delay: 0.3s; }
        .fade-in:nth-child(4) { animation-delay: 0.4s; }
        .fade-in:nth-child(5) { animation-delay: 0.5s; }
        .fade-in:nth-child(6) { animation-delay: 0.6s; }
        .fade-in:nth-child(7) { animation-delay: 0.7s; }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .tables-section {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .stat-card {
                padding: 20px;
            }

            .chart-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }

            th, td {
                padding: 10px;
                font-size: 0.9em;
            }
        }

        /* Pulse effect for important stats */
        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* Tooltip */
        .tooltip {
            position: relative;
            cursor: help;
        }

        .tooltip::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 125%;
            left: 50%;
            transform: translateX(-50%);
            background: hsla(210, 4%, 15%, 0.95);
            color: hsl(38, 61%, 73%);
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 0.85em;
            white-space: nowrap;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            border: 1px solid hsl(38, 61%, 73%);
            z-index: 1000;
        }

        .tooltip:hover::after {
            opacity: 1;
            visibility: visible;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 Dashboard Statistics</h1>
            <div style="display: flex; gap: 15px; align-items: center;">
                <div class="time-display">
                    <i class="fas fa-clock"></i>
                    <span id="currentTime">Loading...</span>
                </div>
                <a href="admin_dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                    Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card fade-in tooltip" data-tooltip="Orders placed today">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                </div>
                <div class="stat-number" data-target="<?= get_today_orders($conn) ?>">0</div>
                <div class="stat-label">Today's Orders</div>
                <div class="stat-trend">📈 Live tracking</div>
            </div>

            <div class="stat-card fade-in tooltip" data-tooltip="Orders in the last 7 days">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-week"></i>
                    </div>
                </div>
                <div class="stat-number" data-target="<?= get_week_orders($conn) ?>">0</div>
                <div class="stat-label">This Week's Orders</div>
                <div class="stat-trend">📊 Weekly summary</div>
            </div>

            <div class="stat-card fade-in tooltip" data-tooltip="Orders this month">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                </div>
                <div class="stat-number" data-target="<?= get_month_orders($conn) ?>">0</div>
                <div class="stat-label">This Month's Orders</div>
                <div class="stat-trend">📅 Monthly total</div>
            </div>

            <div class="stat-card fade-in tooltip pulse" data-tooltip="Average customer rating">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                </div>
                <div class="stat-number" data-target="<?= get_avg_rating($conn) ?>">0</div>
                <div class="stat-label">Average Rating ⭐</div>
                <div class="stat-trend">🎯 Customer satisfaction</div>
            </div>

            <div class="stat-card fade-in tooltip" data-tooltip="Rewards redeemed today">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-gift"></i>
                    </div>
                </div>
                <div class="stat-number" data-target="<?= get_today_redemptions($conn) ?>">0</div>
                <div class="stat-label">Rewards Redeemed Today</div>
                <div class="stat-trend">🎁 Loyalty program</div>
            </div>

            <div class="stat-card fade-in tooltip" data-tooltip="Wheel spins today">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-dice"></i>
                    </div>
                </div>
                <div class="stat-number" data-target="<?= get_today_spins($conn) ?>">0</div>
                <div class="stat-label">Wheel Spins Today</div>
                <div class="stat-trend">🎰 Engagement activity</div>
            </div>

            <div class="stat-card fade-in tooltip" data-tooltip="Total customer photos uploaded">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-camera"></i>
                    </div>
                </div>
                <div class="stat-number" data-target="<?= get_uploaded_photos($conn) ?>">0</div>
                <div class="stat-label">Customer Photos</div>
                <div class="stat-trend">📸 User generated content</div>
            </div>
        </div>

        <!-- Tables Section -->
        <div class="tables-section">
            <div class="table-container">
                <div class="table-header">
                    <i class="fas fa-clock"></i> Latest Orders
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $orders = get_latest_orders($conn); while($row = mysqli_fetch_assoc($orders)): ?>
                            <tr>
                                <td>
                                    <i class="fas fa-user"></i>
                                    <?= htmlspecialchars($row['username']) ?>
                                </td>
                                <td>
                                    <i class="fas fa-calendar"></i>
                                    <?= date('M j, Y', strtotime($row['order_date'])) ?>
                                </td>
                                <td>
                                    <strong style="color: hsl(38, 61%, 73%);">
                                        $<?= number_format($row['total_price'], 2) ?>
                                    </strong>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-container">
                <div class="table-header">
                    <i class="fas fa-trophy"></i> Top Customers
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Orders</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $topUsers = get_top_users($conn); $rank = 1; while($row = mysqli_fetch_assoc($topUsers)): ?>
                            <tr>
                                <td>
                                    <span style="color: hsl(38, 61%, 73%); font-weight: bold;">#<?= $rank++ ?></span>
                                    <i class="fas fa-user"></i>
                                    <?= htmlspecialchars($row['username']) ?>
                                </td>
                                <td>
                                    <strong style="color: hsl(38, 61%, 73%);">
                                        <?= $row['order_count'] ?> orders
                                    </strong>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Chart Section -->
        <div class="chart-section">
            <div class="chart-header">
                <h3><i class="fas fa-chart-line"></i> Orders Trend</h3>
                <div class="chart-controls">
                    <button class="chart-btn active" onclick="updateChart('7days')">7 Days</button>
                    <button class="chart-btn" onclick="updateChart('30days')">30 Days</button>
                </div>
            </div>
            <div class="chart-container">
                <canvas id="ordersChart"></canvas>
            </div>
        </div>
    </div>

    <script>
        // Real-time clock
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', {
                hour12: true,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            const dateString = now.toLocaleDateString('en-US', {
                weekday: 'short',
                month: 'short',
                day: 'numeric'
            });
            
            document.getElementById('currentTime').textContent = `${dateString} ${timeString}`;
        }

        updateTime();
        setInterval(updateTime, 1000);

        // Animate numbers
        function animateNumbers() {
            document.querySelectorAll('.stat-number').forEach(element => {
                const target = parseInt(element.getAttribute('data-target'));
                let current = 0;
                const increment = target / 50;
                
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        element.textContent = target;
                        clearInterval(timer);
                    } else {
                        element.textContent = Math.floor(current);
                    }
                }, 30);
            });
        }

        // Chart setup
        const ctx = document.getElementById('ordersChart').getContext('2d');
        let ordersChart;

        function createChart(labels, data) {
            if (ordersChart) {
                ordersChart.destroy();
            }

            ordersChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Orders',
                        data: data,
                        fill: true,
                        backgroundColor: 'hsla(38, 61%, 73%, 0.1)',
                        borderColor: 'hsl(38, 61%, 73%)',
                        borderWidth: 3,
                        tension: 0.4,
                        pointBackgroundColor: 'hsl(38, 61%, 73%)',
                        pointBorderColor: 'hsla(210, 4%, 9%, 1)',
                        pointBorderWidth: 2,
                        pointRadius: 6,
                        pointHoverRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'hsla(210, 4%, 25%, 1)'
                            },
                            ticks: {
                                color: 'hsl(38, 61%, 73%)'
                            }
                        },
                        x: {
                            grid: {
                                color: 'hsla(210, 4%, 25%, 1)'
                            },
                            ticks: {
                                color: 'hsl(38, 61%, 73%)'
                            }
                        }
                    },
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    }
                }
            });
        }

        // Initialize 7-day chart
        const labels7Days = [
            "<?= date('D', strtotime('-6 days')) ?>",
            "<?= date('D', strtotime('-5 days')) ?>",
            "<?= date('D', strtotime('-4 days')) ?>",
            "<?= date('D', strtotime('-3 days')) ?>",
            "<?= date('D', strtotime('-2 days')) ?>",
            "<?= date('D', strtotime('-1 days')) ?>",
            "<?= date('D') ?>"
        ];

        const data7Days = [
            <?php
            for ($i = 6; $i >= 0; $i--) {
                $day = date('Y-m-d', strtotime("-$i days"));
                $res = mysqli_query($conn, "SELECT COUNT(*) as c FROM orders WHERE DATE(order_date) = '$day'");
                $count = mysqli_fetch_assoc($res)['c'] ?? 0;
                echo "$count,";
            }
            ?>
        ];

        // Chart control functions
        function updateChart(period) {
            // Update button states
            document.querySelectorAll('.chart-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');

            if (period === '7days') {
                createChart(labels7Days, data7Days);
            } else if (period === '30days') {
                // Generate 30-day data
                const labels30Days = [];
                const data30Days = [];
                
                for (let i = 29; i >= 0; i--) {
                    const date = new Date();
                    date.setDate(date.getDate() - i);
                    labels30Days.push(date.getDate());
                }
                
                // For demo purposes, generate random data
                // In real implementation, fetch from database
                for (let i = 0; i < 30; i++) {
                    data30Days.push(Math.floor(Math.random() * 20) + 5);
                }
                
                createChart(labels30Days, data30Days);
            }
        }

        // Add hover effects to stat cards
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-12px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(-8px) scale(1)';
            });
        });

        // Initialize everything when page loads
        window.addEventListener('load', () => {
            setTimeout(() => {
                animateNumbers();
                createChart(labels7Days, data7Days);
            }, 500);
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

        // Add ripple styles
        const style = document.createElement('style');
        style.textContent = `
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
        `;
        document.head.appendChild(style);

        // Apply ripple to buttons
        document.querySelectorAll('.chart-btn, .back-btn').forEach(button => {
            button.style.position = 'relative';
            button.style.overflow = 'hidden';
            button.addEventListener('click', createRipple);
        });

        // Auto-refresh data every 30 seconds
        setInterval(() => {
            // In a real application, you would fetch new data via AJAX
            console.log('Auto-refreshing data...');
        }, 30000);

        // Performance monitoring
        window.addEventListener('load', () => {
            const loadTime = performance.now();
            console.log(`Stats dashboard loaded in ${Math.round(loadTime)}ms`);
        });
    </script>
</body>
</html>
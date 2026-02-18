<?php
session_start();
include('inc/connection.php');

// تأكد أن المستخدم أدمن
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../Register/login.php");
    exit();
}

$message = "";
$messageType = "success";

// تحديث حالة الطلب
if (isset($_GET['confirm'])) {
    $order_id = intval($_GET['confirm']);
    $update = mysqli_query($conn, "UPDATE orders SET status = 'confirmed' WHERE order_id = $order_id");

    if ($update) {
        $message = "Order confirmed successfully! ✅ No points added at this stage.";
    } else {
        $message = "Error confirming order: " . mysqli_error($conn);
        $messageType = "error";
    }
}

// جلب الطلبات الجديدة (pending فقط)
$query = "SELECT o.*, u.username FROM orders o
          JOIN users u ON o.user_id = u.id
          WHERE o.status = 'pending'
          ORDER BY o.order_date DESC";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check New Orders</title>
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
            position: relative;
            overflow: hidden;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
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
        }

        tr:hover {
            background: hsla(210, 4%, 18%, 1);
            transition: background 0.3s ease;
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
            background: linear-gradient(135deg, hsl(30, 70%, 50%), hsl(30, 70%, 40%));
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .proof-cell {
            text-align: center;
        }

        .proof-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid hsla(210, 4%, 25%, 1);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .proof-image:hover {
            transform: scale(1.1);
            border-color: hsl(38, 61%, 73%);
        }

        .no-proof {
            color: hsl(38, 61%, 65%);
            font-style: italic;
        }

        .view-proof-btn {
            background: linear-gradient(135deg, hsl(200, 50%, 55%), hsl(200, 50%, 45%));
            color: white;
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85em;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .view-proof-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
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
        }

        .action-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            font-size: 0.9em;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }

        .confirm-btn {
            background: linear-gradient(135deg, hsl(120, 50%, 55%), hsl(120, 50%, 45%));
            color: white;
        }

        .action-btn:hover {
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

        .modal-content {
            margin-bottom: 25px;
        }

        .modal-content p {
            margin-bottom: 15px;
            color: hsl(38, 61%, 73%);
        }

        .order-details {
            background: hsla(210, 4%, 20%, 1);
            padding: 20px;
            border-radius: 10px;
            margin: 15px 0;
            border: 1px solid hsla(210, 4%, 30%, 1);
        }

        .order-details h4 {
            color: hsl(38, 61%, 73%);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .order-details .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid hsla(210, 4%, 30%, 1);
        }

        .order-details .detail-row:last-child {
            border-bottom: none;
        }

        .order-details .detail-row strong {
            color: hsl(120, 50%, 60%);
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

        .image-modal .modal-header {
            margin-bottom: 20px;
        }

        /* Form Actions */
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
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: linear-gradient(135deg, hsl(120, 50%, 55%), hsl(120, 50%, 45%));
            color: white;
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

            .table-container {
                overflow-x: auto;
            }

            table {
                min-width: 1000px;
            }

            .modal {
                width: 95%;
                padding: 20px;
            }

            .form-actions {
                flex-direction: column;
            }
        }

        /* Ripple Effect */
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
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-shopping-cart"></i>
                New Pending Orders
            </h1>
            <a href="admin_dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?= $messageType ?>" id="message">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="table-container fade-in">
            <table>
                <thead>
                    <tr>
                        <th><i class="fas fa-hashtag"></i> Order ID</th>
                        <th><i class="fas fa-user"></i> Customer</th>
                        <th><i class="fas fa-dollar-sign"></i> Total Price</th>
                        <th><i class="fas fa-credit-card"></i> Payment</th>
                        <th><i class="fas fa-image"></i> Proof</th>
                        <th><i class="fas fa-calendar"></i> Date</th>
                        <th><i class="fas fa-info-circle"></i> Status</th>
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
                        <td><strong><?= htmlspecialchars($order['order_id']) ?></strong></td>
                        <td>
                            <div class="customer-info">
                                <div class="customer-avatar">
                                    <?= strtoupper(substr($order['username'], 0, 1)) ?>
                                </div>
                                <span class="customer-name"><?= htmlspecialchars($order['username']) ?></span>
                            </div>
                        </td>
                        <td class="price-cell"><?= htmlspecialchars($order['total_price']) ?> EGP</td>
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
                        <td class="date-cell"><?= date('M d, Y - H:i', strtotime($order['order_date'])) ?></td>
                        <td>
                            <span class="status-badge">
                                <i class="fas fa-clock"></i>
                                <?= htmlspecialchars($order['status']) ?>
                            </span>
                        </td>
                        <td class="actions">
                            <button class="action-btn confirm-btn" onclick="showConfirmModal(<?= $order['order_id'] ?>, '<?= addslashes($order['username']) ?>', '<?= htmlspecialchars($order['total_price']) ?>')">
                                <i class="fas fa-check"></i>
                                Confirm
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <?php if ($orderCount === 0): ?>
            <div class="empty-state">
                <i class="fas fa-shopping-cart"></i>
                <h3>No Pending Orders</h3>
                <p>All orders have been processed or there are no new orders at this time.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Confirm Order Modal -->
    <div class="modal-overlay" id="confirmModal">
        <div class="modal">
            <div class="modal-header">
                <h3>
                    <i class="fas fa-check-circle"></i>
                    Confirm Order
                </h3>
                <button class="close-btn" onclick="closeModal('confirmModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="modal-content">
                <p>Are you sure you want to confirm this order?</p>
                <div class="order-details">
                    <h4>
                        <i class="fas fa-info-circle"></i>
                        Order Details
                    </h4>
                    <div class="detail-row">
                        <span>Order ID:</span>
                        <strong id="confirmOrderId"></strong>
                    </div>
                    <div class="detail-row">
                        <span>Customer:</span>
                        <strong id="confirmCustomer"></strong>
                    </div>
                    <div class="detail-row">
                        <span>Total Amount:</span>
                        <strong id="confirmAmount"></strong>
                    </div>
                </div>
                <p style="color: hsl(38, 61%, 65%); margin-top: 15px;">
                    <i class="fas fa-info-circle"></i>
                    This action will mark the order as confirmed and notify the customer.
                </p>
            </div>
            
            <div class="form-actions">
                <button class="btn btn-secondary" onclick="closeModal('confirmModal')">
                    <i class="fas fa-times"></i>
                    Cancel
                </button>
                <a class="btn btn-primary" id="confirmOrderBtn" href="#">
                    <i class="fas fa-check"></i>
                    Confirm Order
                </a>
            </div>
        </div>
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

        // Show confirm modal
        function showConfirmModal(orderId, customerName, totalAmount) {
            document.getElementById('confirmOrderId').textContent = orderId;
            document.getElementById('confirmCustomer').textContent = customerName;
            document.getElementById('confirmAmount').textContent = totalAmount + ' EGP';
            document.getElementById('confirmOrderBtn').href = 'check_new_orders.php?confirm=' + orderId;
            document.getElementById('confirmModal').classList.add('active');
        }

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

        // Apply ripple effect to buttons
        document.querySelectorAll('.btn, .action-btn, .back-btn').forEach(button => {
            button.style.position = 'relative';
            button.style.overflow = 'hidden';
            button.addEventListener('click', createRipple);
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

        console.log('Check New Orders Dashboard loaded successfully! 🛒');
    </script>
</body>
</html>

<?php mysqli_close($conn); ?>
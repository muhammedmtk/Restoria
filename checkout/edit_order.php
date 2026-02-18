<?php
session_start();
include('inc/connection.php');

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

$user_id = $_SESSION['id'];

// جلب بيانات الطلب الأساسية مع تاريخ الإنشاء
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

// تحقق من صلاحية التعديل (5 دقائق)
$created_at = strtotime($order['created_at']);
$can_edit = (time() - $created_at) <= (5 * 60);

// جلب الأصناف داخل الطلب
$items_sql = "SELECT oi.id as order_item_id, i.item_id, i.name, oi.quantity, oi.price, oi.points 
              FROM order_items oi 
              JOIN menu_items i ON oi.item_id = i.item_id 
              WHERE oi.order_id = ?";
$stmt_items = $conn->prepare($items_sql);
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$items_result = $stmt_items->get_result();

// جلب جميع الأصناف المتاحة لإضافتها (اختياري)
$menu_sql = "SELECT * FROM menu_items WHERE is_available = 1 ORDER BY name";
$menu_result = $conn->query($menu_sql);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Order #<?php echo $order['order_id']; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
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
            min-height: 100vh;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid hsla(38, 61%, 73%, 0.2);
        }

        .header h2 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .order-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .info-card {
            background: hsla(210, 4%, 12%, 1);
            padding: 20px;
            border-radius: 12px;
            border: 1px solid hsla(38, 61%, 73%, 0.1);
            transition: all 0.3s ease;
        }

        .info-card:hover {
            border-color: hsla(38, 61%, 73%, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .info-label {
            font-size: 0.9rem;
            font-weight: 500;
            opacity: 0.7;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 1.2rem;
            font-weight: 600;
        }

        .message {
            background: linear-gradient(135deg, hsla(0, 70%, 40%, 0.2), hsla(0, 70%, 50%, 0.2));
            color: hsl(0, 70%, 70%);
            padding: 20px;
            border-radius: 12px;
            border: 1px solid hsla(0, 70%, 50%, 0.3);
            margin-bottom: 20px;
            font-weight: 500;
            text-align: center;
        }

        .table-container {
            background: hsla(210, 4%, 12%, 1);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 40px;
            border: 1px solid hsla(38, 61%, 73%, 0.1);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0;
        }

        th {
            background: linear-gradient(135deg, hsla(38, 61%, 73%, 0.1), hsla(38, 61%, 73%, 0.05));
            color: hsl(38, 61%, 73%);
            padding: 18px 15px;
            text-align: left;
            font-weight: 600;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid hsla(38, 61%, 73%, 0.3);
        }

        td {
            padding: 18px 15px;
            border-bottom: 1px solid hsla(38, 61%, 73%, 0.1);
            vertical-align: middle;
        }

        tr:hover td {
            background: hsla(38, 61%, 73%, 0.05);
        }

        input[type="number"] {
            background: hsla(210, 4%, 8%, 1);
            border: 2px solid hsla(38, 61%, 73%, 0.2);
            color: hsl(38, 61%, 73%);
            padding: 12px 15px;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 1rem;
            width: 80px;
            text-align: center;
            transition: all 0.3s ease;
        }

        input[type="number"]:focus {
            outline: none;
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 0 0 3px hsla(38, 61%, 73%, 0.1);
        }

        input[type="checkbox"] {
            width: 20px;
            height: 20px;
            accent-color: hsl(38, 61%, 73%);
            cursor: pointer;
        }

        .btn {
            background: linear-gradient(135deg, hsl(38, 61%, 63%), hsl(38, 61%, 73%));
            color: hsla(210, 4%, 9%, 1);
            border: none;
            padding: 14px 28px;
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            margin-right: 10px;
            margin-bottom: 10px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            filter: brightness(1.1);
        }

        .btn:disabled {
            background: hsla(210, 4%, 20%, 1);
            color: hsla(38, 61%, 73%, 0.5);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .btn-secondary {
            background: linear-gradient(135deg, hsla(210, 4%, 25%, 1), hsla(210, 4%, 35%, 1));
            color: hsl(38, 61%, 73%);
        }

        .btn-success {
            background: linear-gradient(135deg, hsl(120, 50%, 40%), hsl(120, 50%, 50%));
            color: white;
        }

        .add-item-section {
            background: hsla(210, 4%, 12%, 1);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 40px;
            border: 1px solid hsla(38, 61%, 73%, 0.1);
        }

        .add-item-section h3 {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 25px;
            color: hsl(38, 61%, 73%);
        }

        .flex-row {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }

        select {
            background: hsla(210, 4%, 8%, 1);
            border: 2px solid hsla(38, 61%, 73%, 0.2);
            color: hsl(38, 61%, 73%);
            padding: 12px 15px;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 1rem;
            min-width: 300px;
            transition: all 0.3s ease;
        }

        select:focus {
            outline: none;
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 0 0 3px hsla(38, 61%, 73%, 0.1);
        }

        select option {
            background: hsla(210, 4%, 8%, 1);
            color: hsl(38, 61%, 73%);
            padding: 10px;
        }

        .add-item-qty {
            min-width: 80px !important;
        }

        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 40px;
            flex-wrap: wrap;
        }

        .expired-message {
            text-align: center;
            padding: 40px;
            background: hsla(210, 4%, 12%, 1);
            border-radius: 16px;
            border: 1px solid hsla(0, 70%, 50%, 0.3);
        }

        @media (max-width: 768px) {
            .container {
                padding: 20px 15px;
            }

            .header h2 {
                font-size: 2rem;
            }

            .table-container {
                padding: 20px;
            }

            th, td {
                padding: 12px 8px;
                font-size: 0.9rem;
            }

            .flex-row {
                flex-direction: column;
                align-items: stretch;
            }

            select {
                min-width: 100%;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                margin-right: 0;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h2>Edit Order #<?php echo $order['order_id']; ?></h2>
    </div>

    <div class="order-info">
        <div class="info-card">
            <div class="info-label">Order Date</div>
            <div class="info-value"><?php echo $order['order_date']; ?></div>
        </div>
        <div class="info-card">
            <div class="info-label">Status</div>
            <div class="info-value"><?php echo ucfirst($order['status']); ?></div>
        </div>
    </div>

    <?php if (!$can_edit): ?>
        <div class="expired-message">
            <p class="message">Sorry, the time to edit this order (5 minutes) has expired.</p>
            <div class="action-buttons">
                <a href="order_details.php?order=<?php echo $order['order_id']; ?>" class="btn">View Order Details</a>
                <a href="index.php" class="btn btn-secondary">Back to Home</a>
            </div>
        </div>
        <?php exit; ?>
    <?php endif; ?>

    <form method="POST" action="update_order.php">
        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Item Name</th>
                        <th>Price ($)</th>
                        <th>Points</th>
                        <th>Quantity</th>
                        <th>Remove</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($item = $items_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                        <td>$<?php echo number_format($item['price'], 2); ?></td>
                        <td><?php echo $item['points']; ?></td>
                        <td>
                            <input type="number" name="quantities[<?php echo $item['order_item_id']; ?>]" value="<?php echo $item['quantity']; ?>" min="1" required>
                        </td>
                        <td>
                            <input type="checkbox" name="remove[]" value="<?php echo $item['order_item_id']; ?>">
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="add-item-section">
            <h3>Add New Items</h3>
            <div id="new-items-container">
                <div class="flex-row">
                    <select name="new_items[item_id][]" class="add-item-select">
                        <option value="">Select Item</option>
                        <?php while ($menu_item = $menu_result->fetch_assoc()): ?>
                            <option value="<?php echo $menu_item['item_id']; ?>">
                                <?php echo htmlspecialchars($menu_item['name']); ?> - $<?php echo number_format($menu_item['price'], 2); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <input type="number" name="new_items[quantity][]" class="add-item-qty" min="1" value="1">
                </div>
            </div>
            <button type="button" onclick="addNewItemRow()" class="btn btn-success">Add Another Item</button>
        </div>

        <div class="action-buttons">
            <button type="submit" class="btn">Save Changes</button>
            <a href="order_details.php?order=<?php echo $order['order_id']; ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<script>
function addNewItemRow() {
    const container = document.getElementById('new-items-container');
    const row = document.createElement('div');
    row.classList.add('flex-row');
    row.innerHTML = `
        <select name="new_items[item_id][]" class="add-item-select" required>
            <option value="">Select Item</option>
            <?php
                // استرجع نفس قائمة الأصناف في JavaScript
                $menu_result->data_seek(0); // رجع مؤشر النتيجة للبداية
                while ($menu_item = $menu_result->fetch_assoc()) {
                    echo '<option value="' . $menu_item['item_id'] . '">' . htmlspecialchars($menu_item['name']) . ' - $' . number_format($menu_item['price'], 2) . '</option>';
                }
            ?>
        </select>
        <input type="number" name="new_items[quantity][]" class="add-item-qty" min="1" value="1" required>
    `;
    container.appendChild(row);
}
</script>
</body>
</html>
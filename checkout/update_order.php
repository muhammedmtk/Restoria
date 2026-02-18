<?php
session_start();
include('inc/connection.php');

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request method.");
}

$user_id = $_SESSION['id'];
$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;

// جلب بيانات الطلب للتأكد والوقت
$order_sql = "SELECT * FROM orders WHERE order_id = ? AND user_id = ?";
$stmt = $conn->prepare($order_sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Order not found.");
}

$order = $result->fetch_assoc();
$created_at = strtotime($order['created_at']);

// التحقق من وقت التعديل
if (time() - $created_at > 5 * 60) {
    die("Time to edit this order has expired.");
}

// استلام الكميات والتعديلات
$quantities = $_POST['quantities'] ?? [];
$remove_ids = $_POST['remove'] ?? [];
$new_items = $_POST['new_items'] ?? [];

$conn->begin_transaction();

try {
    // حذف الأصناف المختارة للحذف
    if (!empty($remove_ids)) {
        $placeholders = implode(',', array_fill(0, count($remove_ids), '?'));
        $types = str_repeat('i', count($remove_ids));
        $stmt_delete = $conn->prepare("DELETE FROM order_items WHERE id IN ($placeholders) AND order_id = ?");
        
        // ربط المعاملات
        $params = array_merge($remove_ids, [$order_id]);
        $types .= 'i';
        $stmt_delete->bind_param($types, ...$params);
        $stmt_delete->execute();
    }

    // تحديث الكميات المتبقية (غير المحذوفة)
    foreach ($quantities as $order_item_id => $qty) {
        if (in_array($order_item_id, $remove_ids)) {
            continue; // تم حذف هذا العنصر
        }
        $qty = intval($qty);
        if ($qty < 1) $qty = 1;

        $stmt_update = $conn->prepare("UPDATE order_items SET quantity = ? WHERE id = ? AND order_id = ?");
        $stmt_update->bind_param("iii", $qty, $order_item_id, $order_id);
        $stmt_update->execute();
    }

    // إضافة أصناف جديدة
    if (!empty($new_items['item_id'])) {
        foreach ($new_items['item_id'] as $index => $item_id) {
            $item_id = intval($item_id);
            if ($item_id <= 0) continue;
            $qty = isset($new_items['quantity'][$index]) ? intval($new_items['quantity'][$index]) : 1;
            if ($qty < 1) $qty = 1;

            // جلب بيانات الصنف من menu_items
            $item_sql = "SELECT price, points FROM menu_items WHERE item_id = ? AND is_available = 1";
            $stmt_item = $conn->prepare($item_sql);
            $stmt_item->bind_param("i", $item_id);
            $stmt_item->execute();
            $item_result = $stmt_item->get_result();

            if ($item_result->num_rows === 0) {
                continue; // الصنف غير متوفر أو غير موجود
            }
            $item_data = $item_result->fetch_assoc();

            // تحقق هل هذا الصنف موجود في الطلب سابقا (تفادي تكرار)
            $check_sql = "SELECT id, quantity FROM order_items WHERE order_id = ? AND item_id = ?";
            $stmt_check = $conn->prepare($check_sql);
            $stmt_check->bind_param("ii", $order_id, $item_id);
            $stmt_check->execute();
            $check_result = $stmt_check->get_result();

            if ($check_result->num_rows > 0) {
                // حدث الكمية بزيادة الكمية الجديدة
                $existing = $check_result->fetch_assoc();
                $new_qty = $existing['quantity'] + $qty;
                $stmt_update_qty = $conn->prepare("UPDATE order_items SET quantity = ? WHERE id = ?");
                $stmt_update_qty->bind_param("ii", $new_qty, $existing['id']);
                $stmt_update_qty->execute();
            } else {
                // إضافة صنف جديد
                $insert_sql = "INSERT INTO order_items (order_id, item_id, quantity, price, points) VALUES (?, ?, ?, ?, ?)";
                $stmt_insert = $conn->prepare($insert_sql);
                $stmt_insert->bind_param("iiidd", $order_id, $item_id, $qty, $item_data['price'], $item_data['points']);
                $stmt_insert->execute();
            }
        }
    }

    // إعادة حساب السعر والنقاط الكلية للطلب
    $sum_sql = "SELECT SUM(price * quantity) as total_price, SUM(points * quantity) as total_points FROM order_items WHERE order_id = ?";
    $stmt_sum = $conn->prepare($sum_sql);
    $stmt_sum->bind_param("i", $order_id);
    $stmt_sum->execute();
    $sum_result = $stmt_sum->get_result();
    $totals = $sum_result->fetch_assoc();

    $total_price = $totals['total_price'] ?? 0;
    $total_points = $totals['total_points'] ?? 0;

    // تحديث جدول الطلبات
$update_order_sql = "UPDATE orders SET total_price = ?, total_points = ? WHERE order_id = ?";
$stmt_update_order = $conn->prepare($update_order_sql);
$stmt_update_order->bind_param("dii", $total_price, $total_points, $order_id);
$stmt_update_order->execute();

// ✅ تحديث order_items كـ JSON داخل جدول orders
$items_query = "SELECT oi.id, oi.item_id, i.name, oi.quantity, oi.price, oi.points 
                FROM order_items oi 
                JOIN menu_items i ON oi.item_id = i.item_id 
                WHERE oi.order_id = ?";

$stmt_items = $conn->prepare($items_query);
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$result_items = $stmt_items->get_result();

$items_array = [];
while ($row = $result_items->fetch_assoc()) {
    $items_array[] = [
        'id' => $row['id'],
        'item_id' => $row['item_id'],
        'name' => $row['name'],
        'quantity' => $row['quantity'],
        'price' => $row['price'],
        'points' => $row['points'],
    ];
}

$items_json = json_encode($items_array);
$stmt_json = $conn->prepare("UPDATE orders SET order_items = ? WHERE order_id = ?");
$stmt_json->bind_param("si", $items_json, $order_id);
$stmt_json->execute();

$conn->commit();

    header("Location: thankyou.php?order_id=" . $order_id);
    exit;

} catch (Exception $e) {
    $conn->rollback();
    die("Error updating order: " . $e->getMessage());
}

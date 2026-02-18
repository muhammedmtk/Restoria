<?php
session_start();
include('inc/connection.php');
require_once('phpqrcode/qrlib.php');

// إعداد معالجة الأخطاء
error_reporting(E_ALL);
ini_set('display_errors', 1);

// كتابة log للتتبع
function writeLog($message) {
    $logFile = 'log.txt';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

writeLog("=== Process Checkout Started ===");

// 🟡 1. استقبال cart من JavaScript عن طريق POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sync_cart'])) {
    $cart_data = json_decode($_POST['sync_cart'], true);
    
    if (json_last_error() === JSON_ERROR_NONE && is_array($cart_data)) {
        $_SESSION['cart'] = $cart_data;
        
        // لو كان Ajax request
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'cart_count' => count($cart_data)]);
            exit();
        }
    }
}

// التحقق من تسجيل الدخول
if (!isset($_SESSION['id'])) {
    writeLog("User not logged in, redirecting to login");
    header("Location: ../Register/login.php");
    exit();
}

// التحقق من وجود طلب POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    writeLog("Not a POST request, redirecting to checkout");
    header("Location: checkout.php");
    exit();
}

writeLog("POST request received");

// جلب بيانات المستخدم
$user_id = $_SESSION['id'];
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = '$user_id'");
$user_data = mysqli_fetch_assoc($user_query);

writeLog("User ID: $user_id");

// التحقق من وجود عناصر في السلة
$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
if (empty($cart)) {
    writeLog("Cart is empty, redirecting to checkout");
    header("Location: checkout.php?error=empty_cart");
    exit();
}

writeLog("Cart items: " . count($cart));

// استقبال بيانات النموذج وتنظيفها
$order_type = mysqli_real_escape_string($conn, $_POST['orderType'] ?? 'delivery');
$first_name = mysqli_real_escape_string($conn, $_POST['firstName'] ?? '');
$last_name = mysqli_real_escape_string($conn, $_POST['lastName'] ?? '');
$email = mysqli_real_escape_string($conn, $_POST['email'] ?? '');
$phone = mysqli_real_escape_string($conn, $_POST['phone'] ?? '');
$address = mysqli_real_escape_string($conn, $_POST['address'] ?? '');
$city = mysqli_real_escape_string($conn, $_POST['city'] ?? '');
$area = mysqli_real_escape_string($conn, $_POST['area'] ?? '');
$delivery_notes = mysqli_real_escape_string($conn, $_POST['deliveryNotes'] ?? '');
$table_number = ($order_type === 'dine-in') ? intval($_POST['tableNumber'] ?? 0) : 0;
$payment_method = mysqli_real_escape_string($conn, $_POST['paymentMethod'] ?? 'cash');

writeLog("Form data received - Name: $first_name $last_name, Email: $email, Table: $table_number");

// التحقق من صحة البيانات
if (empty($first_name) || empty($last_name) || empty($email) || empty($phone)) {
    writeLog("Missing required data");
    header("Location: checkout.php?error=missing_data");
    exit();
}

// التحقق من بيانات التوصيل إذا كان النوع delivery
if ($order_type === 'delivery' && (empty($address) || empty($city) || empty($area))) {
    writeLog("Missing delivery data");
    header("Location: checkout.php?error=missing_delivery_data");
    exit();
}

// حساب الإجماليات
$cart_total = 0;
$cart_points = 0;
$is_loyalty_order = false;

foreach ($cart as $item) {
    $cart_total += $item['price'] * $item['quantity'];
    $cart_points += $item['points'] * $item['quantity'];
    if (isset($item['is_loyalty']) && $item['is_loyalty']) {
        $is_loyalty_order = true;
    }
}

$delivery_fee = ($order_type === 'delivery' && !$is_loyalty_order) ? 4.99 : 0;
$tax_rate = $is_loyalty_order ? 0 : 0.14;
$subtotal = $cart_total;
$tax_amount = $subtotal * $tax_rate;
$grand_total = $subtotal + $delivery_fee + $tax_amount;

writeLog("Order totals calculated - Subtotal: $subtotal, Total: $grand_total");

// تخطي رفع إثبات الدفع لو طلب ولاء
$order_image_path = '';
if (!$is_loyalty_order && in_array($payment_method, ['vodafone', 'instapay', 'paypal']) &&
    isset($_FILES['paymentProof']) && $_FILES['paymentProof']['error'] === 0) {
    $upload_dir = 'receipts/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $file_tmp = $_FILES['paymentProof']['tmp_name'];
    $file_ext = strtolower(pathinfo($_FILES['paymentProof']['name'], PATHINFO_EXTENSION));
    $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];

    if (!in_array($file_ext, $allowed_exts)) {
        writeLog("Invalid file type");
        header("Location: checkout.php?error=invalid_file_type");
        exit();
    }

    $new_name = 'proof_' . time() . '_' . uniqid() . '.' . $file_ext;
    $destination = $upload_dir . $new_name;

    if (move_uploaded_file($file_tmp, $destination)) {
        $order_image_path = $destination;
        writeLog("Payment proof uploaded: $order_image_path");
    } else {
        writeLog("Failed to upload payment proof");
        header("Location: checkout.php?error=upload_failed");
        exit();
    }
}

// إذا الطلب ولاء، غير طريقة الدفع والحالة
if ($is_loyalty_order) {
    $payment_method = 'loyalty';
    $status = 'completed';
} else {
    $status = 'pending';
}

$order_date = date('Y-m-d H:i:s');
$customer_name = $first_name . ' ' . $last_name;
$order_items_json = mysqli_real_escape_string($conn, json_encode($_SESSION['cart']));

// إدراج الطلب في جدول orders
$insert_query = "INSERT INTO orders (
    user_id, total_price, total_points, order_type, address, city, area, 
    delivery_notes, status, payment_method, order_date, customer_name, 
    customer_email, customer_phone, order_image, order_items, is_loyalty_order
) VALUES (
    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
)";
$stmt = $conn->prepare($insert_query);
$stmt->bind_param(
    "idssssssssssssssi",
    $user_id, $grand_total, $cart_points, $order_type, $address, $city, $area,
    $delivery_notes, $status, $payment_method, $order_date,
    $customer_name, $email, $phone, $order_image_path, $order_items_json, $is_loyalty_order
);

writeLog("Attempting to insert order into database");

if ($stmt->execute()) {
    $order_id = $conn->insert_id;
    writeLog("Order inserted successfully with ID: $order_id");

    // إدراج تفاصيل الطلب في جدول order_items
    $valid_cart_items = [];
    foreach ($cart as &$item) {
    if (!isset($item['item_id']) && isset($item['id'])) {
        $item['item_id'] = $item['id'];
    }
}
unset($item);

    foreach ($cart as $item) {
        if (!isset($item['item_id'])) {
            writeLog("⚠️ Skipping item: 'item_id' not found in item array");
            continue;
        }

        $item_id = intval($item['item_id']);
        $item_name = mysqli_real_escape_string($conn, $item['name']);
        $price = floatval($item['price']);
        $quantity = intval($item['quantity']);
        $points = intval($item['points']);

        // تحقق من وجود item_id في menu_items
        $check_item = mysqli_query($conn, "SELECT item_id FROM menu_items WHERE item_id = '$item_id'");
        if (mysqli_num_rows($check_item) == 0) {
            writeLog("❌ Item ID $item_id not found in menu_items, skipping insert");
            continue;
        }

        $insert_item_query = "INSERT INTO order_items (order_id, user_id, item_id, item_name, quantity, price, points) 
                              VALUES ('$order_id', '$user_id', '$item_id', '$item_name', '$quantity', '$price', '$points')";

        if (mysqli_query($conn, $insert_item_query)) {
            writeLog("✅ Item added: $item_name x$quantity");
            $valid_cart_items[] = $item; // ✅ خزّن فقط العناصر الصالحة
        } else {
            writeLog("❌ Failed to add item: $item_name - Error: " . mysqli_error($conn));
        }
    }

    // تحديث نقاط المستخدم (فقط للطلبات غير dine-in)
    // if ($order_type !== 'dine-in' && !$is_loyalty_order) {
    //     $update_points = "UPDATE users SET total_points = total_points + $cart_points WHERE id = '$user_id'";
    //     if (mysqli_query($conn, $update_points)) {
    //         writeLog("User points updated successfully");
    //     } else {
    //         writeLog("Failed to update user points: " . mysqli_error($conn));
    //     }
    // } else {
    //     writeLog("Dine-in order or loyalty order: Points will be added after confirmation (QR Scan).");
    // }

    // حفظ بيانات الطلب في SESSION
    $_SESSION['last_order'] = [
        'order_id' => $order_id,
        'order_number' => $order_id,
        'total_amount' => $grand_total,
        'points_earned' => $cart_points,
        'order_type' => $order_type,
        'payment_method' => $payment_method,
        'customer_name' => $customer_name,
        'email' => $email,
        'phone' => $phone,
        'order_date' => $order_date,
        'address' => $address,
        'city' => $city,
        'area' => $area,
        'delivery_notes' => $delivery_notes,
        'table_number' => $table_number,
        'order_items' => $valid_cart_items,
        'subtotal' => $subtotal,
        'delivery_fee' => $delivery_fee,
        'tax_amount' => $tax_amount
    ];

    writeLog("Order data saved to session");

    // مسح السلة
    unset($_SESSION['cart']);
    writeLog("Cart cleared from session");

    // إذا كان Ajax request، إرسال JSON response
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success',
            'order_id' => $order_id,
            'redirect_url' => 'thankyou.php?order_id=' . $order_id
        ]);
        writeLog("Ajax response sent");
        exit();
    }

    // التوجيه العادي لصفحة الشكر
    writeLog("Redirecting to thankyou.php");
    header("Location: /Finalproject/restaurantproject/checkout/thankyou.php?order_id=$order_id");
    exit();
} else {
    // خطأ في الإدخال
    $error_message = mysqli_error($conn);
    writeLog("Database error: " . $error_message);
    
    // إذا كان Ajax request
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => 'Failed to process order. Please try again.'
        ]);
        exit();
    }
    
    header("Location: checkout.php?error=order_failed");
    exit();
}

writeLog("=== Process Checkout Ended ===");
?>
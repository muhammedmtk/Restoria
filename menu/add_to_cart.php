<?php
session_start();

// استقبل البيانات JSON من JavaScript
$rawData = file_get_contents('php://input');
$cartItems = json_decode($rawData, true);

// تأكد أن البيانات وصلت
if (is_array($cartItems)) {
    $_SESSION['cart'] = $cartItems;

    // رجّع رد لـ JavaScript
    echo json_encode(["status" => "success", "message" => "Cart saved"]);
} else {
    echo json_encode(["status" => "error", "message" => "Invalid cart data"]);
}
?>

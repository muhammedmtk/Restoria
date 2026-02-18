<?php
session_start();

$data = json_decode(file_get_contents("php://input"), true);

// ❗ تقبل cart فاضية ولكن ترفض null
if ($data === null) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON or no cart data received']);
    exit();
}

// احفظ cart في الجلسة حتى لو فاضية
$_SESSION['cart'] = $data;

echo json_encode(['success' => true]);
?>

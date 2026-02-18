<?php
session_start();
require 'inc/connection.php';

function writeLog($msg) {
    file_put_contents('log.txt', "[".date('Y-m-d H:i:s')."] $msg\n", FILE_APPEND);
}

// للتحقق من أن الطلب من المدير فقط
if (!isset($_SESSION['admin'])) {
    die("Unauthorized access");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_id = intval($_POST['order_id']);
    $new_status = mysqli_real_escape_string($conn, $_POST['new_status']);

    // بدء transaction
    mysqli_begin_transaction($conn);

    try {
        // 1. تحديث حالة الطلب
        $update_order = "UPDATE orders 
                        SET status = '$new_status', 
                            confirmed_at = NOW() 
                        WHERE order_id = $order_id";
        
        if (!mysqli_query($conn, $update_order)) {
            throw new Exception("Failed to update order status");
        }
        writeLog("Order status updated");

        // 2. إذا كانت الحالة الجديدة 'confirmed' والنوع 'delivery'
        if ($new_status == 'confirmed') {
            $order_data = mysqli_query($conn, 
                "SELECT user_id, total_points, order_type, is_loyalty_order 
                 FROM orders 
                 WHERE order_id = $order_id");
            
            $order = mysqli_fetch_assoc($order_data);
             writeLog("Fetched order: " . json_encode($order));
            
            if (in_array($order['order_type'], ['delivery', 'dine-in']) && !$order['is_loyalty_order']) { 
                $update_points = "UPDATE users 
                                 SET total_points = total_points + {$order['total_points']} 
                                 WHERE id = {$order['user_id']}";
                
                if (!mysqli_query($conn, $update_points)) {
                    throw new Exception("Failed to update user points");
                }
                else {
            writeLog("User points updated successfully");
        }
    } else {
        writeLog("Not eligible for points update");
    }
            }
        }

        // تأكيد العملية
        mysqli_commit($conn);
        echo json_encode(['success' => true]);
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

?>
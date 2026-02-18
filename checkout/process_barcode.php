<?php
// Enable error logging
ini_set('log_errors', 1);
ini_set('error_log', 'barcode_errors.log');
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Set JSON header
header('Content-Type: application/json; charset=utf-8');

$response = [
    'status' => 'error',
    'message' => '',
    'order_id' => null,
    'debug_info' => []
];

try {
    // Check if barcode data is sent
    if (!isset($_POST['barcode_data'])) {
        $response['message'] = "Barcode data missing";
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $barcode_data = trim($_POST['barcode_data']);
    $format = $_POST['format'] ?? 'unknown';
    
    $response['debug_info'][] = "Barcode data: " . $barcode_data;
    $response['debug_info'][] = "Format: " . $format;
    
    if (empty($barcode_data)) {
        $response['message'] = "Empty barcode data";
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Check if connection file exists
    if (!file_exists('inc/connection.php')) {
        $response['message'] = "Database connection file not found";
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    include('inc/connection.php');
    
    // Check database connection
    if (!isset($conn) || !$conn) {
        $response['message'] = "Database connection failed";
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Try to parse as JSON first (for QR codes)
    $order_data = json_decode($barcode_data, true);
    $order_id = null;
    
    if ($order_data && isset($order_data['order_number'])) {
        // It's a JSON QR code
        $order_id = intval($order_data['order_number']);
    } else if (is_numeric($barcode_data)) {
        // It's a simple number barcode
        $order_id = intval($barcode_data);
    } else {
        // Try to extract order number from barcode data
        // Look for patterns like "ORDER123", "ORD-456", etc.
        if (preg_match('/(?:ORDER|ORD)[-_]?(\d+)/i', $barcode_data, $matches)) {
            $order_id = intval($matches[1]);
        } else if (preg_match('/(\d+)/', $barcode_data, $matches)) {
            // Extract first number found
            $order_id = intval($matches[1]);
        }
    }
    
    if (!$order_id || $order_id <= 0) {
        $response['message'] = "Invalid order number in barcode";
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Search for order in database
    $stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE order_id = ? LIMIT 1");
    if (!$stmt) {
        $response['message'] = "Database query error: " . mysqli_error($conn);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        $response['message'] = "Query execution error: " . mysqli_stmt_error($stmt);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    $result = mysqli_stmt_get_result($stmt);

    if (!$result || mysqli_num_rows($result) == 0) {
        $response['message'] = "Order number {$order_id} not found in restaurant database";
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $order_row = mysqli_fetch_assoc($result);
    
    // Check if order is already confirmed
    if ($order_row['status'] === 'confirmed') {
        $response['status'] = 'success';
        $response['message'] = "Order already confirmed";
        $response['order_id'] = $order_id;
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Process the order (add items, update status, add points)
    $user_id = intval($order_row['user_id']);
    $total_price = floatval($order_row['total_price'] ?? 0);
    $order_image = $order_row['order_image'] ?? '';
    
    // Start transaction
    if (!mysqli_autocommit($conn, false)) {
        $response['message'] = "Transaction start error: " . mysqli_error($conn);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Calculate points (1 point per 10 currency units)
   $total_points = intval($order_row['total_points'] ?? 0);
$response['debug_info'][] = "Points fetched from orders.total_points = $total_points";

    // Find first valid item_id in menu_items for default use
    $default_item_result = mysqli_query($conn, "SELECT item_id FROM menu_items LIMIT 1");
    $default_item_id = 1; // Default value
    
    if ($default_item_result && mysqli_num_rows($default_item_result) > 0) {
        $default_row = mysqli_fetch_assoc($default_item_result);
        $default_item_id = $default_row['item_id'];
    }

    // Check if items already exist in order_items
    $check_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM order_items WHERE order_id = ?");
    mysqli_stmt_bind_param($check_stmt, "i", $order_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    $check = mysqli_fetch_assoc($check_result);

    if ($check['count'] == 0) {
        // Add order items
        if ($order_data && isset($order_data['items']) && is_array($order_data['items']) && count($order_data['items']) > 0) {
            // Process individual items from QR code
            $item_total_points = 0;
            foreach ($order_data['items'] as $item) {
                $item_id = isset($item['id']) && $item['id'] > 0 ? intval($item['id']) : $default_item_id;
                $item_name = mysqli_real_escape_string($conn, $item['name'] ?? 'Unspecified item');
                $quantity = intval($item['quantity'] ?? 1);
                $price = floatval($item['price'] ?? 0);
                
                // Get actual points from menu_items table
                $menu_points = 0;
                $menu_stmt = mysqli_prepare($conn, "SELECT points FROM menu_items WHERE item_id = ?");
                if ($menu_stmt) {
                    mysqli_stmt_bind_param($menu_stmt, "i", $item_id);
                    mysqli_stmt_execute($menu_stmt);
                    $menu_result = mysqli_stmt_get_result($menu_stmt);
                    if ($menu_row = mysqli_fetch_assoc($menu_result)) {
                        $menu_points = intval($menu_row['points'] ?? 0);
                    }
                    mysqli_stmt_close($menu_stmt);
                }
                
                // If no points found in menu, use item points from QR or calculate from price
                if ($menu_points > 0) {
                    $points = $menu_points * $quantity;
                } else if (isset($item['points']) && $item['points'] > 0) {
                    $points = intval($item['points']) * $quantity;
                } else {
                    $points = intval(($price * $quantity) / 10); // Fallback calculation
                }
                
                $item_total_points += $points;
                $status = 'confirmed';
                
                // Check if item_id exists in menu_items
                $check_item = mysqli_prepare($conn, "SELECT item_id FROM menu_items WHERE item_id = ?");
                mysqli_stmt_bind_param($check_item, "i", $item_id);
                mysqli_stmt_execute($check_item);
                $check_item_result = mysqli_stmt_get_result($check_item);
                
                if (mysqli_num_rows($check_item_result) == 0) {
                    $item_id = $default_item_id; // Use default value
                }

                $stmt = mysqli_prepare($conn, "INSERT INTO order_items 
                    (order_id, item_id, item_name, quantity, price, points, user_id, order_image, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                if (!$stmt) {
                    mysqli_rollback($conn);
                    $response['message'] = "Item query preparation error: " . mysqli_error($conn);
                    echo json_encode($response, JSON_UNESCAPED_UNICODE);
                    exit;
                }
                
                mysqli_stmt_bind_param($stmt, "iisidiiss", $order_id, $item_id, $item_name, $quantity, $price, $points, $user_id, $order_image, $status);
                
                if (!mysqli_stmt_execute($stmt)) {
                    mysqli_rollback($conn);
                    $response['message'] = "Item save error: " . mysqli_stmt_error($stmt);
                    echo json_encode($response, JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            $total_points = $item_total_points;
        } else {
            // Create single order item - try to get points from menu
            $menu_points = 0;
            $menu_stmt = mysqli_prepare($conn, "SELECT points FROM menu_items WHERE item_id = ?");
            if ($menu_stmt) {
                mysqli_stmt_bind_param($menu_stmt, "i", $default_item_id);
                mysqli_stmt_execute($menu_stmt);
                $menu_result = mysqli_stmt_get_result($menu_stmt);
                if ($menu_row = mysqli_fetch_assoc($menu_result)) {
                    $menu_points = intval($menu_row['points'] ?? 0);
                }
                mysqli_stmt_close($menu_stmt);
            }
            
            // Use menu points if available, otherwise calculate from price
            if ($menu_points > 0) {
                $total_points = $menu_points;
            }
            
            $stmt = mysqli_prepare($conn, "INSERT INTO order_items 
                (order_id, item_id, item_name, quantity, price, points, user_id, order_image, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            if (!$stmt) {
                mysqli_rollback($conn);
                $response['message'] = "Order query preparation error: " . mysqli_error($conn);
                echo json_encode($response, JSON_UNESCAPED_UNICODE);
                exit;
            }

            $item_name = 'Confirmed order';
            $quantity = 1;
            $status = 'confirmed';
            
            mysqli_stmt_bind_param($stmt, "iisidiiss", $order_id, $default_item_id, $item_name, $quantity, $total_price, $total_points, $user_id, $order_image, $status);
            
            if (!mysqli_stmt_execute($stmt)) {
                mysqli_rollback($conn);
                $response['message'] = "Order save error: " . mysqli_stmt_error($stmt);
                echo json_encode($response, JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }

    // Update order status to confirmed
    $now = date('Y-m-d H:i:s');
    $stmt = mysqli_prepare($conn, "UPDATE orders SET status = 'confirmed', confirmed_at = ? WHERE order_id = ?");
    if (!$stmt) {
        mysqli_rollback($conn);
        $response['message'] = "Order update preparation error: " . mysqli_error($conn);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    mysqli_stmt_bind_param($stmt, "si", $now, $order_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_rollback($conn);
        $response['message'] = "Order status update error: " . mysqli_stmt_error($stmt);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Update user points
    $stmt = mysqli_prepare($conn, "UPDATE users SET total_points = total_points + ? WHERE id = ?");
    if (!$stmt) {
        mysqli_rollback($conn);
        $response['message'] = "Points update preparation error: " . mysqli_error($conn);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    mysqli_stmt_bind_param($stmt, "ii", $total_points, $user_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_rollback($conn);
        $response['message'] = "Points update error: " . mysqli_stmt_error($stmt);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Log transaction in points_transactions table
    $type = 'earn';
    $source = 'order_scan';
    
    // Check if table exists first
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'points_transactions'");
    if (mysqli_num_rows($table_check) == 0) {
        $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'point_transaction'");
        if (mysqli_num_rows($table_check) > 0) {
            $table_name = 'point_transaction';
        } else {
            // Create table if it doesn't exist
            $create_table = "CREATE TABLE IF NOT EXISTS points_transactions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                order_id INT,
                type VARCHAR(20) NOT NULL,
                source VARCHAR(50) NOT NULL,
                points INT NOT NULL,
                date DATETIME NOT NULL,
                INDEX(user_id),
                INDEX(order_id)
            )";
            if (!mysqli_query($conn, $create_table)) {
                $response['debug_info'][] = "Warning: Could not create points_transactions table: " . mysqli_error($conn);
            }
            $table_name = 'points_transactions';
        }
    } else {
        $table_name = 'points_transactions';
    }
    
    $stmt = mysqli_prepare($conn, "INSERT INTO {$table_name} (user_id, order_id, type, source, points, date) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "iissis", $user_id, $order_id, $type, $source, $total_points, $now);
        if (!mysqli_stmt_execute($stmt)) {
            $response['debug_info'][] = "Warning: Could not insert transaction: " . mysqli_stmt_error($stmt);
        }
    }

    // Commit transaction
    if (!mysqli_commit($conn)) {
        mysqli_rollback($conn);
        $response['message'] = "Transaction commit error: " . mysqli_error($conn);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    mysqli_autocommit($conn, true);

    // Order found and processed successfully
    $response['status'] = 'success';
    $response['message'] = "Order found and confirmed successfully";
    $response['order_id'] = $order_id;
    $response['points_added'] = $total_points;

} catch (Exception $e) {
    if (isset($conn)) {
        mysqli_rollback($conn);
    }
    $response['message'] = "System error: " . $e->getMessage();
    $response['debug_info'][] = "Exception: " . $e->getMessage();
    error_log("Barcode Processing Error: " . $e->getMessage());
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
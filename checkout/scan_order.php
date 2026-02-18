<?php
// Enable error logging to file
ini_set('log_errors', 1);
ini_set('error_log', 'qr_errors.log');
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Set JSON header first
header('Content-Type: application/json; charset=utf-8');

$response = [
    'status' => 'error',
    'message' => '',
    'points_added' => 0,
    'debug_info' => []
];

try {
    // Add debug information
    $response['debug_info'][] = "Starting process";
    
    // Check if connection file exists
    if (!file_exists('inc/connection.php')) {
        $response['message'] = "Database connection file not found";
        $response['debug_info'][] = "connection.php file not found";
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    $response['debug_info'][] = "Connection file exists";
    
    include('inc/connection.php');
    
    // Check database connection
    if (!isset($conn) || !$conn) {
        $response['message'] = "Database connection failed";
        $response['debug_info'][] = "Connection variable not found or empty";
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    $response['debug_info'][] = "Database connection successful";

    // Check if QR data is sent
    if (!isset($_POST['qr_data'])) {
        $response['message'] = "QR data missing";
        $response['debug_info'][] = "POST data missing";
        $response['debug_info'][] = "POST keys: " . implode(', ', array_keys($_POST));
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $qr_data_json = $_POST['qr_data'];
    $response['debug_info'][] = "QR data received: " . substr($qr_data_json, 0, 100);
    
    $qr_data = json_decode($qr_data_json, true);

    // Validate QR data
    if (!$qr_data) {
        $response['message'] = "Failed to parse QR data: " . json_last_error_msg();
        $response['debug_info'][] = "JSON decode error: " . json_last_error_msg();
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    if (!isset($qr_data['order_number'])) {
        $response['message'] = "Invalid QR content - order number missing";
        $response['debug_info'][] = "QR keys: " . implode(', ', array_keys($qr_data));
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $order_id = intval($qr_data['order_number']);
    $response['debug_info'][] = "Order ID: " . $order_id;
    
    if ($order_id <= 0) {
        $response['message'] = "Invalid order number";
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Search for order
    $stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE order_id = ? LIMIT 1");
    if (!$stmt) {
        $response['message'] = "Query preparation error: " . mysqli_error($conn);
        $response['debug_info'][] = "Prepare error: " . mysqli_error($conn);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        $response['message'] = "Query execution error: " . mysqli_stmt_error($stmt);
        $response['debug_info'][] = "Execute error: " . mysqli_stmt_error($stmt);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    $order_result = mysqli_stmt_get_result($stmt);

    if (!$order_result || mysqli_num_rows($order_result) == 0) {
        $response['message'] = "Order number {$order_id} not found";
        $response['debug_info'][] = "Order not found in database";
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $order_row = mysqli_fetch_assoc($order_result);
    $user_id = intval($order_row['user_id']);
    $total_price = floatval($order_row['total_price'] ?? 0);
    $order_image = $order_row['order_image'] ?? '';
    
    $response['debug_info'][] = "Order found - User ID: {$user_id}, Total: {$total_price}";

    // Check if items already exist
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM order_items WHERE order_id = ?");
    if (!$stmt) {
        $response['message'] = "Check query preparation error: " . mysqli_error($conn);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    mysqli_stmt_execute($stmt);
    $check_result = mysqli_stmt_get_result($stmt);
    $check = mysqli_fetch_assoc($check_result);

    if ($check['count'] > 0) {
        $response['status'] = 'info';
        $response['message'] = "Order items already exist";
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $response['debug_info'][] = "Order items not found, proceeding with insertion";

    // Start transaction
    if (!mysqli_autocommit($conn, false)) {
        $response['message'] = "Transaction start error: " . mysqli_error($conn);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Find first valid item_id in menu_items for default use
    $default_item_result = mysqli_query($conn, "SELECT item_id FROM menu_items LIMIT 1");
    $default_item_id = 1; // Default value
    
    if ($default_item_result && mysqli_num_rows($default_item_result) > 0) {
        $default_row = mysqli_fetch_assoc($default_item_result);
        $default_item_id = $default_row['item_id'];
    }
    
    $response['debug_info'][] = "Default item_id: " . $default_item_id;

    $total_points = 0;

    // Save items
    if (isset($qr_data['items']) && is_array($qr_data['items']) && count($qr_data['items']) > 0) {
        $response['debug_info'][] = "Processing " . count($qr_data['items']) . " items";
        
        foreach ($qr_data['items'] as $item) {
            $item_id = isset($item['id']) && $item['id'] > 0 ? intval($item['id']) : $default_item_id;
            $item_name = mysqli_real_escape_string($conn, $item['name'] ?? 'Unspecified item');
            $quantity = intval($item['quantity'] ?? 1);
            $price = floatval($item['price'] ?? 0);
            $status = 'confirmed';
            
            // Get actual points from menu_items table - PRIORITY 1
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
            
            // Calculate points with priority system
            if ($menu_points > 0) {
                // Priority 1: Use points from menu_items table
                $points = $menu_points * $quantity;
                $response['debug_info'][] = "Using menu points for item {$item_id}: {$menu_points} x {$quantity} = {$points}";
            } else if (isset($item['points']) && $item['points'] > 0) {
                // Priority 2: Use points from QR code data
                $points = intval($item['points']) * $quantity;
                $response['debug_info'][] = "Using QR points for item {$item_id}: {$item['points']} x {$quantity} = {$points}";
            } else {
                // Priority 3: Calculate from price (fallback)
                $points = intval(($price * $quantity) / 10);
                $response['debug_info'][] = "Calculating points from price for item {$item_id}: ({$price} x {$quantity}) / 10 = {$points}";
            }
            
            $total_points += $points;
            
            // Check if item_id exists in menu_items
            $check_item = mysqli_prepare($conn, "SELECT item_id FROM menu_items WHERE item_id = ?");
            mysqli_stmt_bind_param($check_item, "i", $item_id);
            mysqli_stmt_execute($check_item);
            $check_result = mysqli_stmt_get_result($check_item);
            
            if (mysqli_num_rows($check_result) == 0) {
                $item_id = $default_item_id; // Use default value
                $response['debug_info'][] = "Item ID not found, using default: " . $default_item_id;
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
                $response['debug_info'][] = "Item insert error: " . mysqli_stmt_error($stmt);
                echo json_encode($response, JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    } else {
        $response['debug_info'][] = "No items in QR, creating single order item";
        
        // Get points from menu_items for default item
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
        
        // Calculate points for single order
        if ($menu_points > 0) {
            $total_points = $menu_points;
            $response['debug_info'][] = "Using menu points for default item: {$menu_points}";
        } else if ($total_price > 0) {
            $total_points = intval($total_price / 10);
            $response['debug_info'][] = "Calculating points from total price: {$total_price} / 10 = {$total_points}";
        } else {
            $total_points = 10; // Default points
            $response['debug_info'][] = "Using default points: 10";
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
            $response['debug_info'][] = "Order insert error: " . mysqli_stmt_error($stmt);
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $response['debug_info'][] = "Order items inserted successfully with total points: {$total_points}";

    // Update order status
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

    $response['debug_info'][] = "Order status updated";

    // Update points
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

    $response['debug_info'][] = "User points updated";

    // Log transaction in transactions table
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
        } else {
            $response['debug_info'][] = "Transaction logged";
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

    $response['status'] = 'success';
    $response['message'] = "Order number {$order_id} scanned successfully";
    $response['points_added'] = $total_points;
    $response['debug_info'][] = "Process completed successfully";

} catch (Exception $e) {
    if (isset($conn)) {
        mysqli_rollback($conn);
    }
    $response['message'] = "System error: " . $e->getMessage();
    $response['debug_info'][] = "Exception: " . $e->getMessage();
    $response['debug_info'][] = "File: " . $e->getFile() . " Line: " . $e->getLine();
    error_log("QR Scanner Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
} catch (Error $e) {
    if (isset($conn)) {
        mysqli_rollback($conn);
    }
    $response['message'] = "Fatal system error: " . $e->getMessage();
    $response['debug_info'][] = "Fatal Error: " . $e->getMessage();
    $response['debug_info'][] = "File: " . $e->getFile() . " Line: " . $e->getLine();
    error_log("QR Scanner Fatal Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
}

// Remove debug_info in production
// unset($response['debug_info']);

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
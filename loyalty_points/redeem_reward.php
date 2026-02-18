<?php
session_start();
include("inc/connection.php");

header('Content-Type: application/json');

// كتابة log للتتبع
function writeLog($message) {
    $logFile = 'log.txt';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] Redeem Reward: $message\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

writeLog("Starting redemption process");

if (!isset($_SESSION['id'])) {
    writeLog("Error: User not logged in");
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['id'];
$input = json_decode(file_get_contents('php://input'), true);

writeLog("Input received: " . json_encode($input));

if (!isset($input['title']) || !isset($input['points'])) {
    writeLog("Error: Invalid input");
    echo json_encode(['error' => 'Invalid input']);
    exit();
}

$title = $input['title'];
$points = (int)$input['points'];
writeLog("Title: $title, Points: $points");

// Get current user points
$pointsQuery = "SELECT total_points FROM users WHERE id = ?";
$pointsStmt = $conn->prepare($pointsQuery);
$pointsStmt->bind_param("i", $user_id);
$pointsStmt->execute();
$pointsResult = $pointsStmt->get_result();
$currentPoints = $pointsResult->fetch_assoc()['total_points'];
writeLog("Current user points: $currentPoints");

if ($currentPoints < $points) {
    writeLog("Error: Insufficient points");
    echo json_encode(['error' => 'Insufficient points']);
    exit();
}

// Get product_id from rewards
$rewardQuery = "SELECT product_id FROM rewards WHERE title = ? AND points_required = ?";
$rewardStmt = $conn->prepare($rewardQuery);
$rewardStmt->bind_param("si", $title, $points);
$rewardStmt->execute();
$rewardResult = $rewardStmt->get_result();
$reward = $rewardResult->fetch_assoc();
writeLog("Reward query result: " . json_encode($reward));

if (!$reward || !$reward['product_id']) {
    writeLog("Error: No product associated with this reward");
    echo json_encode(['error' => 'No product associated with this reward']);
    exit();
}

$product_id = $reward['product_id'];
writeLog("Product ID: $product_id");

// Generate redemption code
$code = strtoupper(substr(md5(uniqid()), 0, 8));
writeLog("Generated redemption code: $code");

$conn->begin_transaction();

try {
    // Deduct points from user
    $updateQuery = "UPDATE users SET total_points = total_points - ? WHERE id = ?";
    $updateStmt = $conn->prepare($updateQuery);
    $updateStmt->bind_param("ii", $points, $user_id);
    $updateStmt->execute();
    writeLog("Points deducted from user");
    
    // Log points transaction
    $pointsLogQuery = "INSERT INTO user_points (user_id, change_type, points, description, date) VALUES (?, 'redeem', ?, ?, NOW())";
    $pointsLogStmt = $conn->prepare($pointsLogQuery);
    $pointsLogStmt->bind_param("iis", $user_id, $points, $title);
    $pointsLogStmt->execute();
    writeLog("Points transaction logged");
    
    // Log reward redemption with product_id
    $redeemQuery = "INSERT INTO reward_redemptions (user_id, reward_name, points_spent, redemption_code, product_id, redemption_date) VALUES (?, ?, ?, ?, ?, NOW())";
    $redeemStmt = $conn->prepare($redeemQuery);
    $redeemStmt->bind_param("isisi", $user_id, $title, $points, $code, $product_id);
    $redeemStmt->execute();
    writeLog("Reward redemption logged");
    
    // Get updated points
    $getPointsQuery = "SELECT total_points FROM users WHERE id = ?";
    $getPointsStmt = $conn->prepare($getPointsQuery);
    $getPointsStmt->bind_param("i", $user_id);
    $getPointsStmt->execute();
    $newPointsResult = $getPointsStmt->get_result();
    $newPoints = $newPointsResult->fetch_assoc()['total_points'];
    writeLog("Updated points: $newPoints");
    
    $conn->commit();
    writeLog("Transaction committed");
    
    echo json_encode([
        'success' => true,
        'code' => $code,
        'newPoints' => $newPoints
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    writeLog("Error: Database error - " . $e->getMessage());
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

$conn->close();
writeLog("Redemption process ended");
?>
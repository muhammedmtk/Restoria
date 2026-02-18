<?php
session_start();
include("inc/connection.php");

header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['id'];
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['result']) || !isset($input['segment'])) {
    echo json_encode(['error' => 'Invalid input']);
    exit();
}

$points = (int)$input['result'];
$segment = $input['segment'];
$today = date('Y-m-d');

// Check if user has already spun today
$checkQuery = "SELECT * FROM spin_wheel_logs WHERE user_id = ? AND DATE(spin_date) = ?";
$checkStmt = $conn->prepare($checkQuery);
$checkStmt->bind_param("is", $user_id, $today);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows > 0) {
    echo json_encode(['error' => 'Already spun today']);
    exit();
}

$conn->begin_transaction();

try {
    // Log the spin
    $logQuery = "INSERT INTO spin_wheel_logs (user_id, spin_result, spin_date) VALUES (?, ?, NOW())";
    $logStmt = $conn->prepare($logQuery);
    $logStmt->bind_param("is", $user_id, $segment);
    $logStmt->execute();
    
    if ($points > 0) {
        // Update user points
        $updateQuery = "UPDATE users SET total_points = total_points + ? WHERE id = ?";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param("ii", $points, $user_id);
        $updateStmt->execute();
        
        // Log points transaction
        $pointsQuery = "INSERT INTO user_points (user_id, change_type, points, description, date) VALUES (?, 'bonus', ?, 'Daily Spin Wheel Reward', NOW())";
        $pointsStmt = $conn->prepare($pointsQuery);
        $pointsStmt->bind_param("ii", $user_id, $points);
        $pointsStmt->execute();
    }
    
    // Get updated points
    $getPointsQuery = "SELECT total_points FROM users WHERE id = ?";
    $getPointsStmt = $conn->prepare($getPointsQuery);
    $getPointsStmt->bind_param("i", $user_id);
    $getPointsStmt->execute();
    $pointsResult = $getPointsStmt->get_result();
    $newPoints = $pointsResult->fetch_assoc()['total_points'];
    
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'points' => $points,
        'newPoints' => $newPoints
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

$conn->close();
?>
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

if (!isset($input['platform']) || !isset($input['points'])) {
    echo json_encode(['error' => 'Invalid input']);
    exit();
}

$platform = $input['platform'];
$points = (int)$input['points'];

// Check if user has already earned points for this platform today
$today = date('Y-m-d');
$checkQuery = "SELECT * FROM user_points WHERE user_id = ? AND description LIKE ? AND DATE(date) = ?";
$checkStmt = $conn->prepare($checkQuery);
$platformDesc = ucfirst($platform) . ' Follow';
$checkStmt->bind_param("iss", $user_id, $platformDesc, $today);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows > 0) {
    echo json_encode(['error' => 'You have already earned points for this platform today']);
    exit();
}

$conn->begin_transaction();

try {
    // Update user points
    $updateQuery = "UPDATE users SET total_points = total_points + ? WHERE id = ?";
    $updateStmt = $conn->prepare($updateQuery);
    $updateStmt->bind_param("ii", $points, $user_id);
    $updateStmt->execute();
    
    // Log points transaction
    $pointsQuery = "INSERT INTO user_points (user_id, change_type, points, description, date) VALUES (?, 'earn', ?, ?, NOW())";
    $pointsStmt = $conn->prepare($pointsQuery);
    $pointsStmt->bind_param("iis", $user_id, $points, $platformDesc);
    $pointsStmt->execute();
    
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
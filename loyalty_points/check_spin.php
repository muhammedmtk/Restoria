<?php
session_start();
include("inc/connection.php");

header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['id'];
$today = date('Y-m-d');

// Check if user has spun today
$query = "SELECT * FROM spin_wheel_logs WHERE user_id = ? AND DATE(spin_date) = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("is", $user_id, $today);
$stmt->execute();
$result = $stmt->get_result();

$canSpin = $result->num_rows === 0;
$lastSpinDate = null;

if (!$canSpin) {
    // Get last spin date
    $lastSpinQuery = "SELECT spin_date FROM spin_wheel_logs WHERE user_id = ? ORDER BY spin_date DESC LIMIT 1";
    $lastSpinStmt = $conn->prepare($lastSpinQuery);
    $lastSpinStmt->bind_param("i", $user_id);
    $lastSpinStmt->execute();
    $lastSpinResult = $lastSpinStmt->get_result();
    
    if ($row = $lastSpinResult->fetch_assoc()) {
        $lastSpinDate = date('M j, Y', strtotime($row['spin_date']));
    }
}

echo json_encode([
    'canSpin' => $canSpin,
    'lastSpinDate' => $lastSpinDate
]);

$conn->close();
?>
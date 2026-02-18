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

if (!isset($input['rating']) || !isset($input['review'])) {
    echo json_encode(['error' => 'Invalid input']);
    exit();
}

$rating = (int)$input['rating'];
$review = trim($input['review']);

if ($rating < 1 || $rating > 5) {
    echo json_encode(['error' => 'Invalid rating']);
    exit();
}

if (empty($review)) {
    echo json_encode(['error' => 'Review text is required']);
    exit();
}

// Check if user has already reviewed today
$today = date('Y-m-d');
$checkQuery = "SELECT * FROM reviews WHERE user_id = ? AND DATE(review_date) = ?";
$checkStmt = $conn->prepare($checkQuery);
$checkStmt->bind_param("is", $user_id, $today);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows > 0) {
    echo json_encode(['error' => 'You have already submitted a review today']);
    exit();
}

$points = 100; // Points for writing a review

$conn->begin_transaction();

try {
    // Insert review
    $reviewQuery = "INSERT INTO reviews (user_id, rating, review_text, review_date) VALUES (?, ?, ?, NOW())";
    $reviewStmt = $conn->prepare($reviewQuery);
    $reviewStmt->bind_param("iis", $user_id, $rating, $review);
    $reviewStmt->execute();
    
    // Update user points
    $updateQuery = "UPDATE users SET total_points = total_points + ? WHERE id = ?";
    $updateStmt = $conn->prepare($updateQuery);
    $updateStmt->bind_param("ii", $points, $user_id);
    $updateStmt->execute();
    
    // Log points transaction
    $pointsQuery = "INSERT INTO user_points (user_id, change_type, points, description, date) VALUES (?, 'earn', ?, 'Review Submission', NOW())";
    $pointsStmt = $conn->prepare($pointsQuery);
    $pointsStmt->bind_param("ii", $user_id, $points);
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
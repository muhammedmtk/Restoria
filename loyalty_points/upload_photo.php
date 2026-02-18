<?php
session_start();
include("inc/connection.php");

header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['id'];

if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['error' => 'No photo uploaded or upload error']);
    exit();
}

$caption = isset($_POST['caption']) ? trim($_POST['caption']) : '';

// Check if user has already uploaded a photo today
$today = date('Y-m-d');
$checkQuery = "SELECT * FROM photo_uploads WHERE user_id = ? AND DATE(upload_date) = ?";
$checkStmt = $conn->prepare($checkQuery);
$checkStmt->bind_param("is", $user_id, $today);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows > 0) {
    echo json_encode(['error' => 'You have already uploaded a photo today']);
    exit();
}

// Validate file type
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
$fileType = $_FILES['photo']['type'];

if (!in_array($fileType, $allowedTypes)) {
    echo json_encode(['error' => 'Invalid file type. Only JPEG, PNG, and GIF are allowed']);
    exit();
}

// Create uploads directory if it doesn't exist
$uploadDir = 'uploads/photos/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Generate unique filename
$extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
$filename = 'photo_' . $user_id . '_' . time() . '.' . $extension;
$filepath = $uploadDir . $filename;

if (!move_uploaded_file($_FILES['photo']['tmp_name'], $filepath)) {
    echo json_encode(['error' => 'Failed to save photo']);
    exit();
}

$points = 75; // Points for uploading a photo

$conn->begin_transaction();

try {
    // Insert photo upload record
    $photoQuery = "INSERT INTO photo_uploads (user_id, image_path, caption, upload_date) VALUES (?, ?, ?, NOW())";
    $photoStmt = $conn->prepare($photoQuery);
    $relativePath = 'uploads/photos/' . $filename;
    $photoStmt->bind_param("iss", $user_id, $relativePath, $caption);
    $photoStmt->execute();
    
    // Update user points
    $updateQuery = "UPDATE users SET total_points = total_points + ? WHERE id = ?";
    $updateStmt = $conn->prepare($updateQuery);
    $updateStmt->bind_param("ii", $points, $user_id);
    $updateStmt->execute();
    
    // Log points transaction
    $pointsQuery = "INSERT INTO user_points (user_id, change_type, points, description, date) VALUES (?, 'earn', ?, 'Photo Upload', NOW())";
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
    
    // Update user_level table
    $levelGoals = [
        'Bronze' => 500,
        'Silver' => 1000,
        'Gold' => 1500,
        'Platinum' => 1500 // Max level
    ];
    
    // Get current level and progress
    $getLevelQuery = "SELECT level, progress_points FROM user_levels WHERE user_id = ?";
    $getLevelStmt = $conn->prepare($getLevelQuery);
    $getLevelStmt->bind_param("i", $user_id);
    $getLevelStmt->execute();
    $levelResult = $getLevelStmt->get_result();
    
    $currentLevel = 'Bronze'; // Default level
    $currentProgress = 0;
    if ($levelResult->num_rows > 0) {
        $levelData = $levelResult->fetch_assoc();
        $currentLevel = $levelData['level'];
        $currentProgress = $levelData['progress_points'];
    }

    // Calculate new progress and level
    $totalProgress = $currentProgress + $points;
    $newLevel = $currentLevel;
    foreach ($levelGoals as $level => $goal) {
        if ($totalProgress >= $goal) {
            $newLevel = $level;
        } else {
            break;
        }
    }
    
    $newProgress = $totalProgress;
    if ($newLevel !== 'Platinum') {
        $nextGoal = $levelGoals[$newLevel];
        $newProgress = min($totalProgress, $nextGoal);
        if ($totalProgress > $nextGoal) {
            $newProgress = $totalProgress - $nextGoal;
        }
    } else {
        $newProgress = 0; // Max level, reset progress
    }

    // Insert or update user_level
    $updateLevelQuery = "INSERT INTO user_levels (user_id, level, progress_points, updated_at) 
                        VALUES (?, ?, ?, NOW()) 
                        ON DUPLICATE KEY UPDATE level = ?, progress_points = ?, updated_at = NOW()";
    $updateLevelStmt = $conn->prepare($updateLevelQuery);
    $updateLevelStmt->bind_param("iisss", $user_id, $newLevel, $newProgress, $newLevel, $newProgress);
    $updateLevelStmt->execute();

    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'points' => $points,
        'newPoints' => $newPoints,
        'imagePath' => $relativePath,
        'newLevel' => $newLevel,
        'newProgress' => $newProgress
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    if (file_exists($filepath)) {
        unlink($filepath);
    }
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

$conn->close();
?>
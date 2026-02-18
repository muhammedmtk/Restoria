<?php
session_start();
include("inc/connection.php");

header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['id'];

// جلب البيانات باستخدام prepared statements
$stmt_points = $conn->prepare("SELECT total_points FROM users WHERE id = ?");
$stmt_points->bind_param("i", $user_id);
$stmt_points->execute();
$result_points = $stmt_points->get_result();
$points = $result_points->fetch_assoc()['total_points'] ?? 0;

$stmt_points_history = $conn->prepare("SELECT change_type, SUM(points) as total FROM user_points WHERE user_id = ? GROUP BY change_type");
$stmt_points_history->bind_param("i", $user_id);
$stmt_points_history->execute();
$result_points_history = $stmt_points_history->get_result();
$earned = 0;
$redeemed = 0;
while ($row = $result_points_history->fetch_assoc()) {
    if ($row['change_type'] === 'earn' || $row['change_type'] === 'bonus') $earned += $row['total'];
    elseif ($row['change_type'] === 'redeem') $redeemed += $row['total'];
}

$stmt_level = $conn->prepare("SELECT level, progress_points FROM user_levels WHERE user_id = ?");
$stmt_level->bind_param("i", $user_id);
$stmt_level->execute();
$result_level = $stmt_level->get_result();
$level_data = $result_level->fetch_assoc() ?? ['level' => 'Bronze', 'progress_points' => 0];
$level = $level_data['level'];
$progress = $level_data['progress_points'];

$nextLevel = [
    'Bronze' => ['next' => 'Silver', 'goal' => 500],
    'Silver' => ['next' => 'Gold', 'goal' => 1000],
    'Gold' => ['next' => 'Platinum', 'goal' => 1500],
    'Platinum' => ['next' => 'Max', 'goal' => 1500]
];
$goal = $nextLevel[$level]['goal'] ?? 1500;

echo json_encode([
    'success' => true,
    'currentPoints' => $points,
    'totalEarned' => $earned,
    'totalRedeemed' => $redeemed,
    'userLevel' => $level,
    'progressToNext' => $progress,
    'nextLevelRequirement' => $goal
]);
?>
<?php
session_start();
include('inc/connection.php');

header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['hasNewMessages' => false]);
    exit();
}

$user_id = $_SESSION['id'];

// Check for unread admin messages
$query = "SELECT COUNT(*) as unread_count FROM messages 
          WHERE user_id = $user_id 
          AND sender = 'admin' 
          AND is_read = 0";

$result = mysqli_query($conn, $query);
$row = mysqli_fetch_assoc($result);

$hasNewMessages = $row['unread_count'] > 0;

echo json_encode([
    'hasNewMessages' => $hasNewMessages,
    'unreadCount' => $row['unread_count']
]);
?>
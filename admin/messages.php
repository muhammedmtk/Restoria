<?php
session_start();
include('inc/connection.php');

if (!isset($_SESSION['id'])) {
    header("Location: ../Register/login.php");
    exit();
}

$user_id = $_SESSION['id'];

// Handle sending before output
if (isset($_POST['send'])) {
    $msg = mysqli_real_escape_string($conn, $_POST['message']);
    mysqli_query($conn, "INSERT INTO messages (user_id, sender, message) VALUES ($user_id, 'user', '$msg')");
    header("Location: messages.php");
    exit();
}

// Get messages
$messages = mysqli_query($conn, "SELECT * FROM messages WHERE user_id = $user_id ORDER BY sent_at ASC");

// Mark admin messages as read
mysqli_query($conn, "UPDATE messages SET is_read = 1 WHERE user_id = $user_id AND sender = 'admin'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Messages - Support Chat</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #0f1115;
            color: #e7c27b;
            font-family: 'DM Sans', sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .header {
            padding: 20px 30px;
            background-color: #1a1d23;
            border-bottom: 1px solid #e7c27b;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 1.6em;
            margin: 0;
        }

        .back-button {
            background-color: #1f2229;
            color: #e7c27b;
            padding: 10px 15px;
            border-radius: 8px;
            text-decoration: none;
            border: 1px solid #e7c27b;
            transition: 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }

        .back-button:hover {
            background-color: #e7c27b;
            color: #0f1115;
        }

        .chat-container {
            flex: 1;
            padding: 30px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            overflow-y: auto;
        }

        .message-box {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .message {
            max-width: 70%;
            padding: 12px 18px;
            border-radius: 15px;
            line-height: 1.5;
            font-size: 0.95em;
            position: relative;
        }

        .admin {
            background-color: #e7c27b;
            color: #0f1115;
            align-self: flex-start;
            border-bottom-left-radius: 5px;
        }

        .user {
            background-color: #1f2229;
            color: #e7c27b;
            align-self: flex-end;
            border-bottom-right-radius: 5px;
            border: 1px solid #e7c27b;
        }

        .timestamp {
            font-size: 0.75em;
            opacity: 0.6;
            margin-top: 5px;
            text-align: right;
        }

        .chat-form {
            background-color: #1a1d23;
            padding: 20px 30px;
            border-top: 1px solid #e7c27b;
        }

        textarea {
            width: 100%;
            height: 100px;
            padding: 15px;
            background-color: #0f1115;
            border: 1px solid #e7c27b;
            border-radius: 10px;
            color: #e7c27b;
            font-family: inherit;
            font-size: 1em;
            resize: none;
        }

        button {
            background-color: #e7c27b;
            color: #0f1115;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            font-size: 1em;
            font-weight: bold;
            margin-top: 15px;
            cursor: pointer;
            transition: 0.3s ease;
        }

        button:hover {
            background-color: #f0d28d;
        }

        @media (max-width: 768px) {
            .chat-container {
                padding: 20px;
            }

            .chat-form {
                padding: 20px;
            }

            textarea {
                height: 80px;
            }
        }
    </style>
</head>
<body>

<div class="header">
    <h1>Support Messages</h1>
    <a href="index.php" class="back-button">
        <i class="fas fa-arrow-left"></i> Back to Home
    </a>
</div>

<div class="chat-container">
    <div class="message-box">
        <?php while ($msg = mysqli_fetch_assoc($messages)): ?>
            <div class="message <?= $msg['sender'] ?>">
                <strong><?= $msg['sender'] === 'admin' ? 'Admin' : 'You' ?>:</strong><br>
                <?= nl2br(htmlspecialchars($msg['message'])) ?>
                <div class="timestamp"><?= date('M d, Y - H:i', strtotime($msg['sent_at'])) ?></div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<div class="chat-form">
    <form method="POST">
        <textarea name="message" required placeholder="Type your message here..."></textarea><br>
        <button type="submit" name="send"><i class="fas fa-paper-plane"></i> Send</button>
    </form>
</div>

<?php
if (isset($_POST['send'])) {
    $msg = mysqli_real_escape_string($conn, $_POST['message']);
    mysqli_query($conn, "INSERT INTO messages (user_id, sender, message) VALUES ($user_id, 'user', '$msg')");
    header("Location: messages.php");
    exit();
}
?>

</body>
</html>

<?php
session_start();
include('inc/connection.php');

// تأكد من تسجيل دخول الأدمن
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Register/login.php");
    exit();
}

$admin_id = $_SESSION['id'];

// التحقق من وجود user_id في الرابط
if (!isset($_GET['user_id'])) {
    echo "User not selected.";
    exit();
}
$user_id = (int)$_GET['user_id'];

// تحقق من وجود المستخدم
$user_query = mysqli_query($conn, "SELECT username, profile_picture FROM users WHERE id = '$user_id'");
if (mysqli_num_rows($user_query) == 0) {
    echo "User not found.";
    exit();
}
$user = mysqli_fetch_assoc($user_query);

// إرسال رسالة من الأدمن
if (isset($_POST['send_message']) && !empty($_POST['message'])) {
    $message = mysqli_real_escape_string($conn, $_POST['message']);

    $insert = "INSERT INTO messages (user_id, sender, message, is_read) 
               VALUES ('$user_id', 'admin', '$message', 0)";
    mysqli_query($conn, $insert);
}

// تحديث حالة الرسائل الواردة من المستخدم إلى مقروءة
mysqli_query($conn, "UPDATE messages 
                     SET is_read = 1 
                     WHERE user_id = '$user_id' AND sender = 'user' AND is_read = 0");

// جلب الرسائل
$messages_query = mysqli_query($conn, "
    SELECT * FROM messages 
    WHERE user_id = '$user_id' 
    ORDER BY sent_at ASC
");
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with <?= htmlspecialchars($user['username']) ?> - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: hsla(210, 4%, 9%, 1);
            color: hsl(38, 61%, 73%);
            font-family: 'DM Sans', sans-serif;
            height: 100vh;
            overflow: hidden;
        }

        .chat-container {
            display: flex;
            flex-direction: column;
            height: 100vh;
            max-width: 1000px;
            margin: 0 auto;
            background: linear-gradient(135deg, hsla(210, 4%, 12%, 1), hsla(210, 4%, 10%, 1));
            border-left: 1px solid hsla(210, 4%, 25%, 1);
            border-right: 1px solid hsla(210, 4%, 25%, 1);
        }

        .chat-header {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            padding: 20px 30px;
            border-bottom: 2px solid hsl(38, 61%, 73%);
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid hsl(38, 61%, 73%);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        .user-details h2 {
            font-size: 1.5em;
            font-weight: 700;
            color: hsl(38, 61%, 73%);
            margin-bottom: 5px;
        }

        .user-status {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9em;
            opacity: 0.8;
        }

        .status-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #28a745;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        .header-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .back-button {
            background: hsla(210, 4%, 20%, 1);
            color: hsl(38, 61%, 73%);
            padding: 10px 15px;
            border-radius: 8px;
            text-decoration: none;
            border: 1px solid hsl(38, 61%, 73%);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }

        .back-button:hover {
            background: hsl(38, 61%, 73%);
            color: hsla(210, 4%, 9%, 1);
            transform: translateY(-2px);
        }

        .chat-actions {
            display: flex;
            gap: 10px;
        }

        .action-btn {
            background: hsla(210, 4%, 20%, 1);
            color: hsl(38, 61%, 73%);
            border: 1px solid hsla(210, 4%, 30%, 1);
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .action-btn:hover {
            background: hsla(210, 4%, 25%, 1);
            border-color: hsl(38, 61%, 73%);
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 30px;
            background: linear-gradient(180deg, hsla(210, 4%, 11%, 1), hsla(210, 4%, 9%, 1));
            scroll-behavior: smooth;
        }

        .chat-messages::-webkit-scrollbar {
            width: 8px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: hsla(210, 4%, 15%, 1);
            border-radius: 4px;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background: hsl(38, 61%, 73%);
            border-radius: 4px;
        }

        .message {
            margin-bottom: 20px;
            display: flex;
            align-items: flex-end;
            gap: 12px;
            animation: fadeInUp 0.4s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message.admin {
            flex-direction: row-reverse;
        }

        .message-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid hsl(38, 61%, 73%);
        }

        .message-content {
            max-width: 70%;
            position: relative;
        }

        .message-bubble {
            padding: 15px 20px;
            border-radius: 20px;
            line-height: 1.5;
            font-weight: 500;
            position: relative;
            word-wrap: break-word;
        }

        .message.user .message-bubble {
            background: linear-gradient(135deg, hsla(210, 4%, 20%, 1), hsla(210, 4%, 18%, 1));
            color: hsl(38, 61%, 73%);
            border: 1px solid hsla(210, 4%, 30%, 1);
            border-bottom-left-radius: 5px;
        }

        .message.admin .message-bubble {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            border-bottom-right-radius: 5px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .message-time {
            font-size: 0.75em;
            opacity: 0.7;
            margin-top: 5px;
            text-align: right;
        }

        .message.user .message-time {
            text-align: left;
        }

        .chat-input-container {
            background: hsla(210, 4%, 15%, 1);
            padding: 25px 30px;
            border-top: 1px solid hsla(210, 4%, 25%, 1);
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.3);
        }

        .chat-input-form {
            display: flex;
            gap: 15px;
            align-items: flex-end;
        }

        .input-wrapper {
            flex: 1;
            position: relative;
        }

        .message-input {
            width: 100%;
            min-height: 50px;
            max-height: 120px;
            padding: 15px 50px 15px 20px;
            background: hsla(210, 4%, 20%, 1);
            border: 2px solid hsla(210, 4%, 30%, 1);
            border-radius: 25px;
            color: hsl(38, 61%, 73%);
            font-size: 1em;
            font-family: inherit;
            resize: none;
            transition: all 0.3s ease;
        }

        .message-input:focus {
            outline: none;
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 0 0 3px hsla(38, 61%, 73%, 0.1);
        }

        .message-input::placeholder {
            color: hsla(38, 61%, 73%, 0.5);
        }

        .input-actions {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            gap: 8px;
        }

        .input-action {
            background: none;
            border: none;
            color: hsl(38, 61%, 73%);
            cursor: pointer;
            padding: 5px;
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        .input-action:hover {
            background: hsla(210, 4%, 25%, 1);
        }

        .send-button {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            border: none;
            padding: 15px 25px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 1em;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 120px;
            justify-content: center;
        }

        .send-button:hover {
            background: linear-gradient(135deg, hsl(38, 61%, 65%), hsl(38, 61%, 55%));
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .send-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .typing-indicator {
            display: none;
            padding: 15px 20px;
            margin-bottom: 10px;
            background: hsla(210, 4%, 18%, 1);
            border-radius: 20px;
            width: fit-content;
            border: 1px solid hsla(210, 4%, 25%, 1);
        }

        .typing-dots {
            display: flex;
            gap: 4px;
        }

        .typing-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: hsl(38, 61%, 73%);
            animation: typing 1.4s infinite;
        }

        .typing-dot:nth-child(2) { animation-delay: 0.2s; }
        .typing-dot:nth-child(3) { animation-delay: 0.4s; }

        @keyframes typing {
            0%, 60%, 100% { opacity: 0.3; }
            30% { opacity: 1; }
        }

        .empty-chat {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            opacity: 0.6;
        }

        .empty-chat i {
            font-size: 4em;
            margin-bottom: 20px;
            color: hsl(38, 61%, 73%);
        }

        .empty-chat h3 {
            font-size: 1.5em;
            margin-bottom: 10px;
        }

        .empty-chat p {
            text-align: center;
            max-width: 300px;
            line-height: 1.6;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .chat-header {
                padding: 15px 20px;
            }

            .user-avatar {
                width: 50px;
                height: 50px;
            }

            .user-details h2 {
                font-size: 1.3em;
            }

            .chat-messages {
                padding: 20px;
            }

            .message-content {
                max-width: 85%;
            }

            .chat-input-container {
                padding: 20px;
            }

            .message-input {
                padding: 12px 45px 12px 15px;
            }

            .send-button {
                padding: 12px 20px;
                min-width: 100px;
            }
        }
    </style>
</head>
<body>
    <div class="chat-container">
        <div class="chat-header">
            <div class="user-info">
                <img src="../uploads/<?= $user['profile_picture'] ?? 'default-avatar.png' ?>" 
                     alt="<?= htmlspecialchars($user['username']) ?>" 
                     class="user-avatar">
                <div class="user-details">
                    <h2><?= htmlspecialchars($user['username']) ?></h2>
                    <div class="user-status">
                        <div class="status-indicator"></div>
                        <span>Online</span>
                    </div>
                </div>
            </div>
            <div class="header-actions">
                <div class="chat-actions">
                    <button class="action-btn" title="Clear Chat">
                        <i class="fas fa-trash"></i>
                    </button>
                    <button class="action-btn" title="Export Chat">
                        <i class="fas fa-download"></i>
                    </button>
                </div>
                <a href="users_list_chat.php" class="back-button">
                    <i class="fas fa-arrow-left"></i>
                    Back to Users
                </a>
            </div>
        </div>

        <div class="chat-messages" id="chatMessages">
            <?php if (mysqli_num_rows($messages_query) > 0): ?>
                <?php while ($msg = mysqli_fetch_assoc($messages_query)): ?>
                    <div class="message <?= $msg['sender'] ?>">
                        <img src="../uploads/<?= $msg['sender'] === 'admin' ? 'admin-avatar.png' : ($user['profile_picture'] ?? 'default-avatar.png') ?>" 
                             alt="Avatar" class="message-avatar">
                        <div class="message-content">
                            <div class="message-bubble">
                                <?= nl2br(htmlspecialchars($msg['message'])) ?>
                            </div>
                            <div class="message-time">
                                <?= date("M d, Y - H:i", strtotime($msg['sent_at'])) ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-chat">
                    <i class="fas fa-comment-dots"></i>
                    <h3>Start the Conversation</h3>
                    <p>Send a message to begin chatting with <?= htmlspecialchars($user['username']) ?></p>
                </div>
            <?php endif; ?>
            
            <div class="typing-indicator" id="typingIndicator">
                <div class="typing-dots">
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                </div>
            </div>
        </div>

        <div class="chat-input-container">
            <form method="POST" class="chat-input-form" id="messageForm">
                <div class="input-wrapper">
                    <textarea name="message" 
                              class="message-input" 
                              placeholder="Type your message..." 
                              required 
                              autocomplete="off"
                              id="messageInput"
                              rows="1"></textarea>
                    <div class="input-actions">
                        <button type="button" class="input-action" title="Add Emoji">
                            <i class="fas fa-smile"></i>
                        </button>
                        <button type="button" class="input-action" title="Attach File">
                            <i class="fas fa-paperclip"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" name="send_message" class="send-button" id="sendButton">
                    <i class="fas fa-paper-plane"></i>
                    Send
                </button>
            </form>
        </div>
    </div>

    <script>
        // Auto-resize textarea
        const messageInput = document.getElementById('messageInput');
        const chatMessages = document.getElementById('chatMessages');
        const messageForm = document.getElementById('messageForm');
        const sendButton = document.getElementById('sendButton');

        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });

        // Scroll to bottom on page load
        function scrollToBottom() {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        window.addEventListener('load', scrollToBottom);

        // Handle form submission
        messageForm.addEventListener('submit', function(e) {
            const message = messageInput.value.trim();
            if (!message) {
                e.preventDefault();
                return;
            }

            // Show sending state (but don't prevent form submission)
            setTimeout(() => {
                sendButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
                sendButton.disabled = true;
            }, 10);
        });

        // Handle Enter key (Shift+Enter for new line)
        messageInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                if (this.value.trim()) {
                    messageForm.requestSubmit();
                }
            }
        });

        // Auto-refresh messages (optional)
        setInterval(function() {
            // You can implement AJAX refresh here
        }, 30000);

        // Simulate typing indicator
        let typingTimer;
        messageInput.addEventListener('input', function() {
            clearTimeout(typingTimer);
            // Show typing indicator logic here
            typingTimer = setTimeout(() => {
                // Hide typing indicator logic here
            }, 1000);
        });

        // Add sound notification (optional)
        function playNotificationSound() {
            // Add sound notification logic here
        }

        // Focus on input when page loads
        window.addEventListener('load', () => {
            messageInput.focus();
        });

        // Handle escape key to clear input
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                messageInput.value = '';
                messageInput.style.height = 'auto';
                messageInput.blur();
            }
        });
    </script>
</body>
</html>

<?php mysqli_close($conn); ?>
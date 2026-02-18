<?php
session_start();
include('inc/connection.php');

// تأكد من أن الأدمن مسجل الدخول
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Register/login.php");
    exit();
}

$users = mysqli_query($conn, "SELECT id, username, profile_picture FROM users ORDER BY username ASC");
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Chat - Admin Panel</title>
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
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            padding: 30px 0;
            border-bottom: 2px solid hsla(210, 4%, 25%, 1);
        }

        .header h1 {
            font-size: 2.5em;
            font-weight: 700;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }

        .header p {
            font-size: 1.1em;
            opacity: 0.8;
            margin-top: 10px;
        }

        .back-button {
            position: absolute;
            top: 30px;
            left: 30px;
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            color: hsl(38, 61%, 73%);
            padding: 12px 20px;
            border-radius: 10px;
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
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .users-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .user-card {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border: 1px solid hsla(210, 4%, 25%, 1);
            border-radius: 15px;
            padding: 25px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .user-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
        }

        .user-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
            border-color: hsl(38, 61%, 73%);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
        }

        .user-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid hsl(38, 61%, 73%);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        .user-details h3 {
            font-size: 1.3em;
            font-weight: 600;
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

        .chat-button {
            width: 100%;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            padding: 15px 25px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1em;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .chat-button:hover {
            background: linear-gradient(135deg, hsl(38, 61%, 65%), hsl(38, 61%, 55%));
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .chat-button i {
            font-size: 1.1em;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            opacity: 0.7;
        }

        .empty-state i {
            font-size: 4em;
            margin-bottom: 20px;
            color: hsl(38, 61%, 73%);
        }

        .empty-state h3 {
            font-size: 1.5em;
            margin-bottom: 10px;
        }

        .search-box {
            max-width: 500px;
            margin: 0 auto 30px;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 15px 50px 15px 20px;
            background: hsla(210, 4%, 15%, 1);
            border: 1px solid hsla(210, 4%, 25%, 1);
            border-radius: 10px;
            color: hsl(38, 61%, 73%);
            font-size: 1em;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 0 0 3px hsla(38, 61%, 73%, 0.1);
        }

        .search-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: hsl(38, 61%, 73%);
            font-size: 1.1em;
        }

        .stats-bar {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .stat-item {
            background: hsla(210, 4%, 15%, 1);
            padding: 15px 25px;
            border-radius: 10px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            text-align: center;
        }

        .stat-number {
            font-size: 1.5em;
            font-weight: 700;
            color: hsl(38, 61%, 73%);
        }

        .stat-label {
            font-size: 0.9em;
            opacity: 0.8;
            margin-top: 5px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }

            .back-button {
                position: relative;
                top: auto;
                left: auto;
                margin-bottom: 20px;
                width: fit-content;
            }

            .header h1 {
                font-size: 2em;
            }

            .users-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .user-card {
                padding: 20px;
            }

            .user-info {
                gap: 15px;
            }

            .user-avatar {
                width: 60px;
                height: 60px;
            }

            .stats-bar {
                gap: 15px;
            }

            .stat-item {
                padding: 12px 20px;
            }
        }

        /* Animation for cards */
        .user-card {
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.6s ease forwards;
        }

        .user-card:nth-child(1) { animation-delay: 0.1s; }
        .user-card:nth-child(2) { animation-delay: 0.2s; }
        .user-card:nth-child(3) { animation-delay: 0.3s; }
        .user-card:nth-child(4) { animation-delay: 0.4s; }
        .user-card:nth-child(5) { animation-delay: 0.5s; }
        .user-card:nth-child(6) { animation-delay: 0.6s; }

        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="admin_dashboard.php" class="back-button">
            <i class="fas fa-arrow-left"></i>
            Back to Dashboard
        </a>

        <div class="header">
            <h1>
                <i class="fas fa-comments"></i>
                Customer Chat Center
            </h1>
            <p>Connect and communicate with your customers directly</p>
        </div>

        <div class="search-box">
            <input type="text" class="search-input" placeholder="Search customers..." id="searchInput">
            <i class="fas fa-search search-icon"></i>
        </div>

        <div class="stats-bar">
            <div class="stat-item">
                <div class="stat-number" id="totalUsers"><?= mysqli_num_rows($users) ?></div>
                <div class="stat-label">Total Customers</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">24/7</div>
                <div class="stat-label">Support Available</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="stat-label">Secure Chat</div>
            </div>
        </div>

        <div class="users-grid" id="usersGrid">
            <?php if (mysqli_num_rows($users) > 0): ?>
                <?php while ($user = mysqli_fetch_assoc($users)): ?>
                    <div class="user-card" data-username="<?= strtolower(htmlspecialchars($user['username'])) ?>">
                        <div class="user-info">
                            <img src="adminpic/admin.png<?= $user['profile_picture'] ?? 'default-avatar.png' ?>" 
                                 alt="<?= htmlspecialchars($user['username']) ?>" 
                                 class="user-avatar">
                            <div class="user-details">
                                <h3><?= htmlspecialchars($user['username']) ?></h3>
                                <div class="user-status">
                                    <div class="status-indicator"></div>
                                    <span>Online</span>
                                </div>
                            </div>
                        </div>
                        <a href="admin_messages.php?user_id=<?= $user['id'] ?>" class="chat-button">
                            <i class="fas fa-comment-dots"></i>
                            Start Conversation
                        </a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <h3>No Customers Found</h3>
                    <p>There are no registered customers to chat with at the moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        const usersGrid = document.getElementById('usersGrid');
        const userCards = document.querySelectorAll('.user-card');

        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            let visibleCount = 0;

            userCards.forEach(card => {
                const username = card.getAttribute('data-username');
                if (username.includes(searchTerm)) {
                    card.style.display = 'block';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            // Update total users count
            document.getElementById('totalUsers').textContent = visibleCount;
        });

        // Add hover sound effect (optional)
        userCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.02)';
            });

            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(-8px) scale(1)';
            });
        });

        // Keyboard navigation
        document.addEventListener('keydown', function(e) {
            if (e.key === '/') {
                e.preventDefault();
                searchInput.focus();
            }
            if (e.key === 'Escape') {
                searchInput.blur();
                searchInput.value = '';
                searchInput.dispatchEvent(new Event('input'));
            }
        });

        // Add loading animation to chat buttons
        document.querySelectorAll('.chat-button').forEach(button => {
            button.addEventListener('click', function() {
                const icon = this.querySelector('i');
                const originalClass = icon.className;
                icon.className = 'fas fa-spinner fa-spin';
                
                // Restore original icon after navigation
                setTimeout(() => {
                    icon.className = originalClass;
                }, 1000);
            });
        });

        // Auto-refresh user status (simulate)
        setInterval(() => {
            document.querySelectorAll('.status-indicator').forEach(indicator => {
                indicator.style.background = Math.random() > 0.3 ? '#28a745' : '#6c757d';
            });
        }, 30000);
    </script>
</body>
</html>

<?php mysqli_close($conn); ?>
<?php
session_start();
include('inc/connection.php');

// Check if admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Register/login.php");
    exit();
}

$message = "";
$messageType = "success";

// Handle Add Reward
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_reward'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $points_required = intval($_POST['points_required']);
    $icon_class = $_POST['icon_class'];
    $product_id = !empty($_POST['product_id']) ? intval($_POST['product_id']) : NULL;

    $stmt = $conn->prepare("INSERT INTO rewards (title, description, points_required, icon_class, product_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssisi", $title, $description, $points_required, $icon_class, $product_id);

    if ($stmt->execute()) {
        $message = "Reward added successfully! 🎉";
        $messageType = "success";
    } else {
        $message = "Error adding reward: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Handle Edit Reward
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_reward'])) {
    $reward_id = intval($_POST['reward_id']);
    $title = $_POST['title'];
    $description = $_POST['description'];
    $points_required = intval($_POST['points_required']);
    $icon_class = $_POST['icon_class'];
    $product_id = !empty($_POST['product_id']) ? intval($_POST['product_id']) : NULL;

    $stmt = $conn->prepare("UPDATE rewards SET title=?, description=?, points_required=?, icon_class=?, product_id=? WHERE id=?");
    $stmt->bind_param("sssisi", $title, $description, $points_required, $icon_class, $product_id, $reward_id);

    if ($stmt->execute()) {
        $message = "Reward updated successfully! ✨";
        $messageType = "success";
    } else {
        $message = "Error updating reward: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Handle Delete
if (isset($_GET['delete'])) {
    $reward_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM rewards WHERE id = ?");
    $stmt->bind_param("i", $reward_id);
    
    if ($stmt->execute()) {
        $message = "Reward deleted successfully! 🗑️";
        $messageType = "success";
    } else {
        $message = "Error deleting reward: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Get all rewards
$rewards = mysqli_query($conn, "SELECT * FROM rewards ORDER BY id DESC");
$menu_items = mysqli_query($conn, "SELECT item_id, name FROM menu_items ORDER BY name");
$menu_map = [];
while ($row = mysqli_fetch_assoc($menu_items)) {
    $menu_map[$row['item_id']] = $row['name'];
}

// Reset menu_items query for form dropdown
$menu_items = mysqli_query($conn, "SELECT item_id, name FROM menu_items ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rewards</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            line-height: 1.6;
            overflow-x: hidden;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header h1 {
            font-size: 2.5em;
            font-weight: 700;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .back-btn {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .add-reward-btn {
            background: linear-gradient(135deg, hsl(120, 50%, 55%), hsl(120, 50%, 45%));
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }

        .add-reward-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        /* Message Styles */
        .message {
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideInDown 0.5s ease;
            position: relative;
            overflow: hidden;
        }

        .message.success {
            background: linear-gradient(135deg, hsla(120, 50%, 25%, 1), hsla(120, 50%, 20%, 1));
            border: 1px solid hsl(120, 50%, 45%);
            color: hsl(120, 50%, 75%);
        }

        .message.error {
            background: linear-gradient(135deg, hsla(0, 50%, 25%, 1), hsla(0, 50%, 20%, 1));
            border: 1px solid hsl(0, 50%, 45%);
            color: hsl(0, 50%, 75%);
        }

        .message::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
        }

        /* Search and Filter */
        .controls {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            align-items: center;
        }

        .search-box {
            position: relative;
            flex: 1;
            min-width: 300px;
        }

        .search-box input {
            width: 100%;
            padding: 15px 50px 15px 20px;
            background: hsla(210, 4%, 15%, 1);
            border: 1px solid hsla(210, 4%, 25%, 1);
            border-radius: 10px;
            color: hsl(38, 61%, 73%);
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 0 0 3px hsla(38, 61%, 73%, 0.1);
        }

        .search-box i {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: hsl(38, 61%, 73%);
        }

        /* Rewards Grid */
        .rewards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .reward-card {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 25px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }

        .reward-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
        }

        .reward-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
            border-color: hsl(38, 61%, 73%);
        }

        .reward-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
        }

        .reward-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5em;
            color: hsla(210, 4%, 9%, 1);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .reward-actions {
            display: flex;
            gap: 10px;
        }

        .action-btn {
            width: 35px;
            height: 35px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }

        .edit-btn {
            background: linear-gradient(135deg, hsl(200, 50%, 55%), hsl(200, 50%, 45%));
            color: white;
        }

        .delete-btn {
            background: linear-gradient(135deg, hsl(0, 50%, 55%), hsl(0, 50%, 45%));
            color: white;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .reward-title {
            font-size: 1.3em;
            font-weight: 600;
            margin-bottom: 10px;
            color: hsl(38, 61%, 73%);
        }

        .reward-description {
            color: hsl(38, 61%, 65%);
            margin-bottom: 15px;
            font-size: 0.95em;
            line-height: 1.5;
        }

        .reward-points {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: hsl(38, 61%, 73%);
            margin-bottom: 10px;
        }

        .reward-linked-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9em;
            color: hsl(38, 61%, 65%);
            background: hsla(210, 4%, 20%, 1);
            padding: 8px 12px;
            border-radius: 8px;
            margin-top: 10px;
        }

        /* Form Styles */
        .form-container {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 30px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            margin-bottom: 30px;
            transition: all 0.3s ease;
        }

        .form-container:hover {
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .form-container h3 {
            color: hsl(38, 61%, 73%);
            margin-bottom: 25px;
            font-size: 1.5em;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            font-weight: 500;
            color: hsl(38, 61%, 73%);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            padding: 15px;
            background: hsla(210, 4%, 20%, 1);
            border: 1px solid hsla(210, 4%, 30%, 1);
            border-radius: 10px;
            color: hsl(38, 61%, 73%);
            font-size: 16px;
            transition: all 0.3s ease;
            font-family: 'DM Sans', sans-serif;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 0 0 3px hsla(38, 61%, 73%, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 25px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
        }

        .btn-secondary {
            background: hsla(210, 4%, 25%, 1);
            color: hsl(38, 61%, 73%);
            border: 1px solid hsla(210, 4%, 35%, 1);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        /* Modal Styles */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
            z-index: 1000;
            animation: fadeIn 0.3s ease;
        }

        .modal-overlay.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal {
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            border-radius: 15px;
            padding: 30px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            animation: slideInUp 0.3s ease;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .modal-header h3 {
            color: hsl(38, 61%, 73%);
            font-size: 1.5em;
            font-weight: 600;
        }

        .close-btn {
            background: none;
            border: none;
            color: hsl(38, 61%, 73%);
            font-size: 24px;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .close-btn:hover {
            background: hsla(210, 4%, 25%, 1);
            transform: rotate(90deg);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: hsl(38, 61%, 65%);
        }

        .empty-state i {
            font-size: 4em;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.5em;
            margin-bottom: 10px;
            color: hsl(38, 61%, 73%);
        }

        /* Animations */
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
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

        .fade-in {
            animation: fadeInUp 0.6s ease forwards;
        }

        .fade-in:nth-child(1) { animation-delay: 0.1s; }
        .fade-in:nth-child(2) { animation-delay: 0.2s; }
        .fade-in:nth-child(3) { animation-delay: 0.3s; }
        .fade-in:nth-child(4) { animation-delay: 0.4s; }
        .fade-in:nth-child(5) { animation-delay: 0.5s; }
        .fade-in:nth-child(6) { animation-delay: 0.6s; }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .rewards-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
            }

            .header h1 {
                font-size: 2em;
            }

            .rewards-grid {
                grid-template-columns: 1fr;
            }

            .controls {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box {
                min-width: auto;
            }

            .form-actions {
                flex-direction: column;
            }

            .modal {
                width: 95%;
                padding: 20px;
            }
        }

        /* Ripple Effect */
        .ripple {
            position: absolute;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.3);
            transform: scale(0);
            animation: ripple-animation 0.6s linear;
            pointer-events: none;
        }

        @keyframes ripple-animation {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-gift"></i>
                Manage Rewards
            </h1>
            <div style="display: flex; gap: 15px; align-items: center;">
                <button class="add-reward-btn" onclick="showAddForm()">
                    <i class="fas fa-plus"></i>
                    Add New Reward
                </button>
                <a href="admin_dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                    Back to Dashboard
                </a>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?= $messageType ?>" id="message">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="controls">
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Search rewards by title or description..." onkeyup="searchRewards()">
                <i class="fas fa-search"></i>
            </div>
        </div>

        <div class="rewards-grid" id="rewardsGrid">
            <?php 
            $rewardCount = 0;
            while ($r = mysqli_fetch_assoc($rewards)): 
                $rewardCount++;
            ?>
                <div class="reward-card fade-in" data-title="<?= strtolower($r['title']) ?>" data-description="<?= strtolower($r['description']) ?>">
                    <div class="reward-header">
                        <div class="reward-icon">
                            <i class="<?= htmlspecialchars($r['icon_class']) ?>"></i>
                        </div>
                        <div class="reward-actions">
                            <button class="action-btn edit-btn" onclick="editReward(<?= $r['id'] ?>, '<?= addslashes($r['title']) ?>', '<?= addslashes($r['description']) ?>', <?= $r['points_required'] ?>, '<?= $r['icon_class'] ?>', <?= $r['product_id'] ?? 'null' ?>)" title="Edit Reward">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="action-btn delete-btn" onclick="deleteReward(<?= $r['id'] ?>, '<?= addslashes($r['title']) ?>')" title="Delete Reward">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="reward-title"><?= htmlspecialchars($r['title']) ?></div>
                    <div class="reward-description"><?= htmlspecialchars($r['description']) ?></div>
                    
                    <div class="reward-points">
                        <i class="fas fa-coins"></i>
                        <?= number_format($r['points_required']) ?> Points Required
                    </div>
                    
                    <?php if ($r['product_id'] && isset($menu_map[$r['product_id']])): ?>
                        <div class="reward-linked-item">
                            <i class="fas fa-link"></i>
                            Linked to: <?= htmlspecialchars($menu_map[$r['product_id']]) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>

        <?php if ($rewardCount === 0): ?>
            <div class="empty-state">
                <i class="fas fa-gift"></i>
                <h3>No Rewards Found</h3>
                <p>Start by adding your first reward to engage your customers!</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Add/Edit Reward Modal -->
    <div class="modal-overlay" id="rewardModal">
        <div class="modal">
            <div class="modal-header">
                <h3 id="modalTitle">
                    <i class="fas fa-plus"></i>
                    Add New Reward
                </h3>
                <button class="close-btn" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" id="rewardForm">
                <input type="hidden" name="add_reward" value="1" id="addRewardInput">
                <input type="hidden" name="edit_reward" id="editRewardInput">
                <input type="hidden" name="reward_id" id="rewardId">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="title">
                            <i class="fas fa-tag"></i>
                            Title *
                        </label>
                        <input type="text" name="title" id="title" required placeholder="Enter reward title">
                    </div>
                    
                    <div class="form-group">
                        <label for="points_required">
                            <i class="fas fa-coins"></i>
                            Points Required *
                        </label>
                        <input type="number" name="points_required" id="points_required" required min="1" placeholder="Enter points required">
                    </div>
                </div>
                
                <div class="form-group full-width">
                    <label for="description">
                        <i class="fas fa-align-left"></i>
                        Description
                    </label>
                    <textarea name="description" id="description" placeholder="Enter reward description" rows="3"></textarea>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="icon_class">
                            <i class="fas fa-icons"></i>
                            Icon Class
                        </label>
                        <input type="text" name="icon_class" id="icon_class" placeholder="e.g., fas fa-star" value="fas fa-star">
                    </div>
                    
                    <div class="form-group">
                        <label for="product_id">
                            <i class="fas fa-utensils"></i>
                            Link to Menu Item (Optional)
                        </label>
                        <select name="product_id" id="product_id">
                            <option value="">None</option>
                            <?php while ($item = mysqli_fetch_assoc($menu_items)): ?>
                                <option value="<?= $item['item_id'] ?>"><?= htmlspecialchars($item['name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">
                        <i class="fas fa-times"></i>
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="fas fa-plus"></i>
                        Add Reward
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Auto-hide message after 5 seconds
        setTimeout(() => {
            const message = document.getElementById('message');
            if (message) {
                message.style.animation = 'slideInDown 0.5s ease reverse';
                setTimeout(() => {
                    message.style.display = 'none';
                }, 500);
            }
        }, 5000);

        // Search functionality
        function searchRewards() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const rewardCards = document.querySelectorAll('.reward-card');
            
            rewardCards.forEach(card => {
                const title = card.getAttribute('data-title');
                const description = card.getAttribute('data-description');
                
                if (title.includes(searchTerm) || description.includes(searchTerm)) {
                    card.style.display = 'block';
                    card.style.animation = 'fadeInUp 0.3s ease';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Modal functions
        function showAddForm() {
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus"></i> Add New Reward';
            document.getElementById('rewardForm').reset();
            document.getElementById('addRewardInput').value = '1';
            document.getElementById('editRewardInput').removeAttribute('name');
            document.getElementById('rewardId').value = '';
            document.getElementById('submitBtn').innerHTML = '<i class="fas fa-plus"></i> Add Reward';
            document.getElementById('rewardModal').classList.add('active');
        }

        function editReward(id, title, description, points, iconClass, productId) {
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Reward';
            document.getElementById('title').value = title;
            document.getElementById('description').value = description;
            document.getElementById('points_required').value = points;
            document.getElementById('icon_class').value = iconClass;
            document.getElementById('product_id').value = productId || '';
            document.getElementById('rewardId').value = id;
            document.getElementById('addRewardInput').removeAttribute('name');
            document.getElementById('editRewardInput').setAttribute('name', 'edit_reward');
            document.getElementById('editRewardInput').value = '1';
            document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Update Reward';
            document.getElementById('rewardModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('rewardModal').classList.remove('active');
        }

        function deleteReward(id, title) {
            if (confirm(`Are you sure you want to delete "${title}"? This action cannot be undone.`)) {
                window.location.href = `?delete=${id}`;
            }
        }

        // Close modal when clicking outside
        document.getElementById('rewardModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Escape key to close modal
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });

        // Add ripple effect to buttons
        function createRipple(event) {
            const button = event.currentTarget;
            const circle = document.createElement('span');
            const diameter = Math.max(button.clientWidth, button.clientHeight);
            const radius = diameter / 2;

            circle.style.width = circle.style.height = `${diameter}px`;
            circle.style.left = `${event.clientX - button.offsetLeft - radius}px`;
            circle.style.top = `${event.clientY - button.offsetTop - radius}px`;
            circle.classList.add('ripple');

            const ripple = button.getElementsByClassName('ripple')[0];
            if (ripple) {
                ripple.remove();
            }

            button.appendChild(circle);
        }

        // Apply ripple effect to buttons
        document.querySelectorAll('.btn, .action-btn, .add-reward-btn, .back-btn').forEach(button => {
            button.style.position = 'relative';
            button.style.overflow = 'hidden';
            button.addEventListener('click', createRipple);
        });

        // Enhanced hover effects for reward cards
        document.querySelectorAll('.reward-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-12px) scale(1.02)';
                this.style.boxShadow = '0 20px 50px rgba(0, 0, 0, 0.5)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(-8px) scale(1)';
                this.style.boxShadow = '0 15px 40px rgba(0, 0, 0, 0.4)';
            });
        });

        // Icon preview functionality
        document.getElementById('icon_class').addEventListener('input', function() {
            const iconClass = this.value;
            const preview = document.getElementById('iconPreview');
            
            if (preview) {
                preview.className = iconClass;
            }
        });

        // Form validation
        document.getElementById('rewardForm').addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const points = document.getElementById('points_required').value;
            
            if (!title) {
                alert('Please enter a reward title');
                e.preventDefault();
                return;
            }
            
            if (!points || points < 1) {
                alert('Please enter a valid points amount');
                e.preventDefault();
                return;
            }
        });

        // Initialize animations
        window.addEventListener('load', () => {
            // Staggered animation for reward cards
            const cards = document.querySelectorAll('.reward-card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Add loading state to form submission
        document.getElementById('rewardForm').addEventListener('submit', function() {
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        });

        console.log('Rewards Management Dashboard loaded successfully! 🎉');
    </script>
</body>
</html>
<?php mysqli_close($conn); ?>
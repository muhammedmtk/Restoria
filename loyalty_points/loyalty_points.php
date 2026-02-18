<?php
session_start();
include("inc/connection.php");

if (!isset($_SESSION['id'])) {
    header("Location: ../Register/login.php");
    exit();
}

$user_id = $_SESSION['id'];

// Get total points
$stmt_points = $conn->prepare("SELECT total_points FROM users WHERE id = ?");
$stmt_points->bind_param("i", $user_id);
$stmt_points->execute();
$result_points = $stmt_points->get_result();
$points = $result_points->fetch_assoc()['total_points'] ?? 0;

// Get earned, redeemed from user_points
$earned = 0;
$redeemed = 0;
$stmt_points_history = $conn->prepare("SELECT change_type, SUM(points) as total FROM user_points WHERE user_id = ? GROUP BY change_type");
$stmt_points_history->bind_param("i", $user_id);
$stmt_points_history->execute();
$result_points_history = $stmt_points_history->get_result();
while ($row = $result_points_history->fetch_assoc()) {
    if ($row['change_type'] === 'earn' || $row['change_type'] === 'bonus') $earned += $row['total'];
    elseif ($row['change_type'] === 'redeem') $redeemed += $row['total'];
}

// Get user level and progress
$stmt_level = $conn->prepare("SELECT level, progress_points FROM user_levels WHERE user_id = ?");
$stmt_level->bind_param("i", $user_id);
$stmt_level->execute();
$result_level = $stmt_level->get_result();
$level_data = $result_level->fetch_assoc();
$level = $level_data['level'] ?? 'Bronze';
$progress = $level_data['progress_points'] ?? 0;

// Calculate next level
$nextLevel = [
    'Bronze' => ['next' => 'Silver', 'goal' => 500],
    'Silver' => ['next' => 'Gold', 'goal' => 1000],
    'Gold' => ['next' => 'Platinum', 'goal' => 1500],
    'Platinum' => ['next' => 'Max', 'goal' => 1500]
];
$goal = $nextLevel[$level]['goal'] ?? 1500;
$toNext = max(0, $goal - $progress);

// Get user data for referral code
$stmt_user = $conn->prepare("SELECT referral_code FROM users WHERE id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user_data = $result_user->fetch_assoc();
if (!$user_data['referral_code']) {
    $referral_code = 'REF' . $user_id . strtoupper(substr(md5(uniqid()), 0, 4));
    $stmt_update = $conn->prepare("UPDATE users SET referral_code = ? WHERE id = ?");
    $stmt_update->bind_param("si", $referral_code, $user_id);
    $stmt_update->execute();
    $user_data['referral_code'] = $referral_code;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loyalty Points - Elegant Restaurant</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Forum&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="loyalty_points.css">
</head>
<body>
    <!-- Header -->
    <header class="loyalty-header">
        <div class="header-content">
            <a href="/Finalproject/restaurantproject/finalproject/homepage/index.php" class="back-button">
                <i class="fas fa-arrow-left"></i>
                Back to homepage
            </a>
            <h1 class="page-title">LOYALTY REWARDS</h1>
            <div class="user-level">
                <i class="fas fa-crown"></i>
                <span id="userLevel"><?= $level ?> Member</span>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <div class="loyalty-container">
        <!-- Points Overview Section -->
        <section class="points-overview">
            <div class="points-card current-points">
                <div class="points-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="points-info">
                    <h3>Current Points</h3>
                    <div class="points-value" id="currentPoints"><?= $points ?></div>
                    <p>Available to redeem</p>
                </div>
            </div>

            <div class="points-card earned-points">
                <div class="points-icon">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <div class="points-info">
                    <h3>Total Earned</h3>
                    <div class="points-value" id="totalEarned"><?= $earned ?></div>
                    <p>Lifetime points</p>
                </div>
            </div>

            <div class="points-card redeemed-points">
                <div class="points-icon">
                    <i class="fas fa-gift"></i>
                </div>
                <div class="points-info">
                    <h3>Total Redeemed</h3>
                    <div class="points-value" id="totalRedeemed"><?= $redeemed ?></div>
                    <p>Used for rewards</p>
                </div>
            </div>

            <div class="points-card next-reward">
                <div class="points-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="points-info">
                    <h3>Points to Next Reward</h3>
                <?php
                $next_reward_query = mysqli_query($conn, "SELECT points_required FROM rewards WHERE points_required > $points ORDER BY points_required ASC LIMIT 1");
                $next_reward_result = mysqli_fetch_assoc($next_reward_query);
                $next_reward_points = $next_reward_result['points_required'] ?? null;
                $points_needed = $next_reward_points ? ($next_reward_points - $points) : 0;
                ?>
                    <div class="points-value"><?= $points_needed > 0 ? $points_needed : '0' ?></div>
                    <p><?= $points_needed > 0 ? 'Points needed' : 'All rewards available!' ?></p>
                </div>
            </div>
        </section>

        <!-- Progress Bar -->
        <section class="progress-section">
            <div class="progress-card">
                <h3>Progress to Next Level</h3>
                <div class="level-progress">
                    <div class="progress-bar">
                        <div class="progress-fill" id="progressFill" style="width: <?= min(100, round(($progress / $goal) * 100)) ?>%;"></div>
                    </div>
                    <div class="progress-info">
                        <span><?= htmlspecialchars($level) ?> Member</span>
                        <span><?= htmlspecialchars($progress) ?> / <?= htmlspecialchars($goal) ?> points to <?= htmlspecialchars($nextLevel[$level]['next'] ?? 'Max') ?></span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Spin Wheel Section -->
        <section class="spin-wheel-section">
            <div class="wheel-container">
                <h2 class="section-title">
                    <i class="fas fa-magic"></i>
                    Daily Lucky Spin
                </h2>
                <p class="wheel-description">Spin once daily for amazing rewards!</p>
                
                <div class="wheel-wrapper">
                    <canvas id="wheelCanvas" width="300" height="300"></canvas>
                    <div class="wheel-pointer">
                        <i class="fas fa-caret-down"></i>
                    </div>
                    <button class="spin-button" id="spinButton">
                        <i class="fas fa-sync-alt"></i>
                        SPIN NOW
                    </button>
                </div>
                
                <div class="spin-info">
                    <p id="spinStatus">You can spin today!</p>
                    <p id="lastSpin"></p>
                </div>
            </div>
        </section>

        <!-- Rewards Catalog -->
        <section class="rewards-section">
            <h2 class="section-title">
                <i class="fas fa-gift"></i>
                Redeem Your Points
            </h2>
            
            <div class="rewards-grid" id="rewardsList">
                    <?php
                    $rewards_query = mysqli_query($conn, "SELECT * FROM rewards ORDER BY points_required ASC");
                    while ($reward = mysqli_fetch_assoc($rewards_query)) {
                        $title = $reward['title'];
                        $description = $reward['description'];
                        $points = $reward['points_required'];

                        // Choose appropriate icon based on title
                        $icon = 'fas fa-gift';
                        if (stripos($title, 'coffee') !== false) $icon = 'fas fa-coffee';
                        elseif (stripos($title, 'appetizer') !== false) $icon = 'fas fa-hamburger';
                        elseif (stripos($title, 'main') !== false) $icon = 'fas fa-pizza-slice';
                        elseif (stripos($title, 'coupon') !== false) $icon = 'fas fa-percentage';
                        elseif (stripos($title, 'dessert') !== false) $icon = 'fas fa-birthday-cake';
                        elseif (stripos($title, 'meal') !== false) $icon = 'fas fa-utensils';

                        echo "
                        <div class='reward-card' data-points='$points'>
                            <div class='reward-image'>
                                <i class='$icon'></i>
                            </div>
                            <div class='reward-info'>
                                <h4>$title</h4>
                                <p>$description</p>
                                <div class='reward-points'>$points Points</div>
                            </div>
                            <button class='redeem-btn' onclick=\"redeemReward('$title', $points)\">
                                Redeem
                            </button>
                        </div>";
                    }
                    ?>
        </div>
        </section>

        <!-- Earn Points Section -->
        <section class="earn-points-section">
            <h2 class="section-title">
                <i class="fas fa-plus-circle"></i>
                Ways to Earn Points
            </h2>
            
            <div class="earn-methods-grid">
            <?php
            $methods_query = mysqli_query($conn, "SELECT * FROM earning_methods ORDER BY points DESC");
            while ($method = mysqli_fetch_assoc($methods_query)) {
                $title = htmlspecialchars($method['title']);
                $description = htmlspecialchars($method['description']);
                $points = (int)$method['points'];
                $icon = htmlspecialchars($method['icon_class']);
                $action = $method['action_type'];

                echo "<div class='earn-method'>";
                echo "  <div class='method-icon'><i class='$icon'></i></div>";
                echo "  <div class='method-info'>
                            <h4>$title</h4>
                            <p>$description</p>
                            <div class='method-points'>+$points Points</div>
                        </div>";

                // Add button based on action type
                if ($action === 'facebook' || $action === 'instagram') {
                    echo "<button class='earn-btn' onclick=\"earnSocialPoints('$action', $points)\">
                            <i class='fas fa-external-link-alt'></i> Earn Points
                        </button>";
                } elseif ($action === 'review') {
                    echo "<button class='earn-btn' onclick='openReviewModal()'>
                            <i class='fas fa-edit'></i> Write Review
                        </button>";
                } elseif ($action === 'photo') {
                    echo "<button class='earn-btn' onclick='openPhotoModal()'>
                            <i class='fas fa-upload'></i> Upload Photo
                        </button>";
                } elseif ($action === 'referral') {
                    echo "<button class='earn-btn' onclick='openReferralModal()'>
                            <i class='fas fa-share'></i> Refer Now
                        </button>";
                } else {
                    echo ""; // Can add different button or nothing
                }
                echo "</div>";
            }
            ?>
        </div>
        </section>

        
        <!-- Recent Activity -->
<section class="activity-section">
    <h2 class="section-title">
        <i class="fas fa-history"></i>
        Recent Activity
    </h2>
    
    <div class="activity-list" id="activityList">
    <?php
    $activity = mysqli_query($conn, "SELECT * FROM user_points WHERE user_id = $user_id ORDER BY date DESC LIMIT 5");
    if (mysqli_num_rows($activity) > 0) {
        while ($row = mysqli_fetch_assoc($activity)) {
            $class = $row['change_type'] === 'redeem' ? 'redeemed' : 'earned';
            $icon = $row['change_type'] === 'redeem' ? 'fa-gift' : 'fa-plus';
            $points_sign = $row['change_type'] === 'redeem' ? "-" : "+";
            $formatted_date = date('M j, Y g:i A', strtotime($row['date']));
            echo "
            <div class='activity-item $class'>
                <div class='activity-icon'><i class='fas $icon'></i></div>
                <div class='activity-info'>
                    <h4>" . ucfirst($row['change_type']) . " Points</h4>
                    <p>{$row['description']}</p>
                    <span class='activity-date'>$formatted_date</span>
                </div>
                <div class='activity-points'>{$points_sign}{$row['points']}</div>
            </div>";
        }
    } else {
        echo "<div class='activity-item'>
                <div class='activity-info' style='text-align: center; width: 100%;'>
                    <p>No recent activity. Start earning points!</p>
                </div>
              </div>";
    }
    ?>
    </div>
</section>


    <!-- Review Modal -->
    <div class="modal" id="reviewModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Write a Review</h3>
                <button class="close-btn" onclick="closeModal('reviewModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="rating-section">
                    <label>Rate your experience:</label>
                    <div class="star-rating" id="starRating">
                        <i class="fas fa-star" data-rating="1"></i>
                        <i class="fas fa-star" data-rating="2"></i>
                        <i class="fas fa-star" data-rating="3"></i>
                        <i class="fas fa-star" data-rating="4"></i>
                        <i class="fas fa-star" data-rating="5"></i>
                    </div>
                </div>
                <div class="form-group">
                    <label for="reviewText">Your Review:</label>
                    <textarea id="reviewText" rows="4" placeholder="Tell us about your dining experience..."></textarea>
                </div>
                <button class="submit-btn" onclick="submitReview()">
                    Submit Review & Earn 100 Points
                </button>
            </div>
        </div>
    </div>

    <!-- Photo Upload Modal -->
    <div class="modal" id="photoModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Share Your Food Photo</h3>
                <button class="close-btn" onclick="closeModal('photoModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="upload-area" id="uploadArea" onclick="document.getElementById('photoInput').click()">
                    <i class="fas fa-camera"></i>
                    <p>Click to upload or drag and drop your photo</p>
                </div>
                <input type="file" id="photoInput" accept="image/*" hidden>
                <div class="form-group">
                    <label for="photoCaption">Caption (optional):</label>
                    <textarea id="photoCaption" rows="2" placeholder="Tell us about this delicious meal..."></textarea>
                </div>
                <button class="submit-btn" onclick="submitPhoto()">
                    Share Photo & Earn 75 Points
                </button>
            </div>
        </div>
    </div>

    <!-- Referral Modal -->
    <div class="modal" id="referralModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Refer Friends</h3>
                <button class="close-btn" onclick="closeModal('referralModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p>Share your referral code and earn 200 points for each friend who signs up!</p>
                <div class="referral-code">
                    <label>Your Referral Code:</label>
                    <div class="code-container">
                        <input type="text" id="referralCode" value="<?php echo htmlspecialchars($user_data['referral_code']); ?>" readonly>
                        <button class="copy-btn" onclick="copyReferralCode()">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
                <div class="share-buttons">
                    <button class="share-btn whatsapp" onclick="shareReferral('whatsapp')">
                        <i class="fab fa-whatsapp"></i>
                        WhatsApp
                    </button>
                    <button class="share-btn facebook" onclick="shareReferral('facebook')">
                        <i class="fab fa-facebook"></i>
                        Facebook
                    </button>
                    <button class="share-btn twitter" onclick="shareReferral('twitter')">
                        <i class="fab fa-twitter"></i>
                        Twitter
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reward Success Modal -->
    <div class="modal" id="rewardModal">
        <div class="modal-content reward-success">
            <div class="modal-header">
                <h3>Congratulations!</h3>
                <button class="close-btn" onclick="closeModal('rewardModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="success-icon">
                    <i class="fas fa-gift"></i>
                </div>
                <h4 id="rewardTitle">Reward Redeemed!</h4>
                <p id="rewardMessage">Your reward has been added to your account.</p>
                <div class="reward-code">
                    <label>Redemption Code:</label>
                    <div class="code-display" id="rewardCode">ABC123</div>
                </div>
                <p class="code-instructions">Show this code to the cashier when ordering.</p>
            </div>
        </div>
    </div>

    <!-- Spin Result Modal -->
    <div class="modal" id="spinResultModal">
        <div class="modal-content spin-result">
            <div class="modal-header">
                <h3>Congratulations!</h3>
                <button class="close-btn" onclick="closeModal('spinResultModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="result-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <h4 id="spinResultTitle">You Won!</h4>
                <p id="spinResultMessage">Your prize has been added to your account.</p>
                <button class="claim-btn" onclick="closeModal('spinResultModal')">
                    Claim Prize
                </button>
            </div>
        </div>
    </div>
    <script>
    window.loyaltyInitialData = {
        currentPoints: <?= $points ?>,
        totalEarned: <?= $earned ?>,
        totalRedeemed: <?= $redeemed ?>,
        userLevel: '<?= $level ?>',
        progressToNext: <?= $progress ?>,
        nextLevelRequirement: <?= $goal ?>,
        userId: <?= $user_id ?>
    };
</script>

    <script src="loyalty_points.js"></script>
    
</body>
</html>
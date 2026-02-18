<?php

include('inc/connection.php');
session_start();

$user_data = null;

if (isset($_SESSION['id'])) {
    $user_id = intval($_SESSION['id']); // تأمين id كعدد صحيح
    $user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = '$user_id'");

    if ($user_query && mysqli_num_rows($user_query) > 0) {
        $user_data = mysqli_fetch_assoc($user_query);
    }
}
?>


<?php

function menu_items($catagory) {
    global $conn;
    $catagory = mysqli_real_escape_string($conn, $catagory);
    $query = "SELECT * FROM menu_items WHERE catagory = '$catagory'";
    $result = mysqli_query($conn, $query);

    if (!$result) {
        echo "<p>Error loading menu items.</p>";
        return;
    }

    $items = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $items[] = $row;
    }

    if (count($items) === 0) {
        echo "<p>No items available in this category.</p>";
        return;
    }

    $half = ceil(count($items) / 2);
    $columns = array_chunk($items, $half);

   foreach ($columns as $column) {
    echo '<div class="menu-column">';
    foreach ($column as $row) {
        $isAvailable = $row['is_available'] == 1;

        echo '
        <div class="menu-item" 
            data-id="' . $row['item_id'] . '"
            data-points="' . $row['points'] . '" 
            data-price="' . $row['price'] . '" 
            data-name="' . htmlspecialchars($row['name']) . '">
        
        <div class="item-header" style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
            <h3 class="item-name" style="margin: 0; flex: 1;">' . htmlspecialchars($row['name']) . '</h3>
            <img src="' . htmlspecialchars($row['image']) . '" style="width: 80px; height: auto; border-radius: 10px; transform: translateY(30px);">
        </div>

        <div class="price-section" style="display: flex; align-items: center; gap: 10px;">
    <div class="points-badge">' . $row['points'] . ' pts</div>
    <div class="dotted-line"></div>
    <span class="item-price">$' . $row['price'] . '</span>';


                if ($isAvailable) {
            echo '<button class="add-to-cart" onclick="addToCart(this)"><i class="fas fa-plus"></i></button>';
        } else {
            echo '
            <div class="not-available-label" style="margin-top: 10px; color: red; font-weight: bold;">
                <i class="fas fa-ban"></i> Not available now
            </div>';
        }


        echo '
        </div>
        <p class="item-description">' . htmlspecialchars($row['description']) . '</p>
        </div>';
    }
    echo '</div>';
}

}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elegant Restaurant Menu - Restoria</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* Base Styles */
        body {
            background-color: hsla(210, 4%, 9%, 1);
            color: hsl(38, 61%, 73%);
            font-family: 'DM Sans', sans-serif;
            margin: 0;
            padding: 0;
        }

        .menu-item.unavailable {
            opacity: 0.5;
            position: relative;
            pointer-events: none; /* يمنع الضغط داخل العنصر */
        }

        .menu-item.unavailable .add-to-cart {
            cursor: not-allowed;
            background-color: #ccc;
        }

        .menu-item .overlay-text {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: rgba(255, 0, 0, 0.8);
            color: white;
            padding: 3px 10px;
            font-size: 12px;
            border-radius: 5px;
        }

        /* Preloader Styles */
        .preload {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100vh;
            background-color: hsla(210, 4%, 9%, 1);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            transition: opacity 0.5s ease;
        }

        .preload.loaded {
            opacity: 0;
            pointer-events: none;
        }

        .circle {
            width: 60px;
            height: 60px;
            border: 4px solid hsla(38, 61%, 73%, 0.3);
            border-top: 4px solid hsl(38, 61%, 73%);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 20px;
        }

        .preload .text {
            font-size: 2.5rem;
            font-weight: 700;
            color: hsl(38, 61%, 73%);
            letter-spacing: 2px;
            margin: 0;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* TopBar Styles */

        .separator {
            width: 1px;
            height: 20px;
            background-color: hsla(210, 4%, 25%, 1);
            margin: 0 10px;
        }

        /* Header Styles */
     .header {
    background-color: transparent; /* بدل hsla بخلفية شفافة صريحة */
    backdrop-filter: none;         /* ألغي تأثير الضباب */
    padding: 15px 0;
    position: sticky;
    top: 0;
    z-index: 1000;
}

        .header .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo img {
            height: 50px;
            width: auto;
            transition: transform 0.3s ease;
        }

        .logo:hover img {
            transform: scale(1.05);
        }

        .navbar {
             position: absolute;
             left: 50%;
             transform: translateX(-50%);
        }

        .navbar-list {
            display: flex;
            align-items:center;
            flex-direction:row;
            justify-content:center;
            list-style: none;
            margin: 0;
            padding: 0;
            gap: 40px;
            
        }

        .navbar-link {
            color: hsl(38, 61%, 73%);
            text-decoration: none;
            font-weight: 500;
            font-size: 16px;
            padding: 10px 0;
            position: relative;
            transition: color 0.3s ease;
        }

        .navbar-link:hover,
        .navbar-link.active {
            color: hsl(38, 61%, 85%);
        }

        .navbar-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
            transition: width 0.3s ease;
        }

        .navbar-link:hover::after,
        .navbar-link.active::after {
            width: 100%;
        }

        .close-btn {
            display: none;
        }

        /* User Actions Styles */
        .user-actions {
            position: fixed;
            top: 15px;
            right: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            z-index: 1001;
        }

        .action-button {
            background-color: hsla(210, 4%, 15%, 0.9);
            color: hsl(38, 61%, 73%);
            border: 1px solid hsl(38, 61%, 73%);
            padding: 10px 12px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .action-button:hover {
            background-color: hsl(38, 61%, 73%);
            color: hsla(210, 4%, 9%, 1);
            transform: translateY(-2px);
        }

        .loyalty-button {
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1001;
        }

        /* Profile Box */
        .profile-box {
            display: none;
            position: absolute;
            top: 50px;
            right: 0;
            background-color: hsla(210, 4%, 15%, 0.95);
            color: hsl(38, 61%, 73%);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.4);
            z-index: 2000;
            width: 250px;
            backdrop-filter: blur(15px);
            border: 1px solid hsla(210, 4%, 25%, 1);
        }

        .profile-box h4 {
            margin: 0 0 15px 0;
            font-size: 18px;
            color: hsl(38, 61%, 85%);
        }

        .profile-box p {
            margin: 8px 0;
            font-size: 14px;
        }

        .profile-box hr {
            border: none;
            height: 1px;
            background-color: hsla(210, 4%, 25%, 1);
            margin: 15px 0;
        }

        .logout-btn {
            background-color: #dc3545;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s ease;
        }

        .logout-btn:hover {
            background-color: #c82333;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .topbar .container {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }

            .separator {
                display: none;
            }

            .navbar-list {
                gap: 20px;
                flex-wrap: wrap;
                justify-content: center;
            }

            .navbar-link {
                font-size: 14px;
            }

            .user-actions {
                top: 10px;
                right: 10px;
                gap: 10px;
            }

            .action-button {
                padding: 8px 10px;
                font-size: 12px;
            }

            .profile-box {
                width: 200px;
            }
        }

        @media (max-width: 480px) {
            .header .container {
                flex-direction: column;
                gap: 15px;
            }

            .navbar-list {
                gap: 15px;
            }

            .user-actions {
                position: relative;
                top: auto;
                right: auto;
                justify-content: center;
                margin-top: 10px;
            }

            .loyalty-button {
                position: relative;
                top: auto;
                left: auto;
            }
        }

        /* Existing styles for other elements */
        .top-navigation {
            background-color: hsla(210, 4%, 9%, 1);
            color: hsl(38, 61%, 73%);
        }
        
        .profile-button {
            background-color: hsla(210, 4%, 15%, 1);
            color: hsl(38, 61%, 73%);
            border: 1px solid hsl(38, 61%, 73%);
        }
        
        .profile-button:hover {
            background-color: hsl(38, 61%, 73%);
            color: hsla(210, 4%, 9%, 1);
        }
        
        .loyalty-link:hover {
            background-color: hsla(210, 4%, 15%, 1);
            transform: scale(1.05);
        }
        
        .cart-toggle:hover {
            background-color: hsla(210, 4%, 15%, 1);
            border-radius: 6px;
            padding: 8px 12px;
        }
        
        .points-display:hover {
            background-color: hsla(210, 4%, 15%, 1);
            border-radius: 6px;
            padding: 8px 12px;
        }

        /* Adjust main content to account for header */
        .hero-header {
            margin-top: 0;
        }
    </style>
    <script>
    const isLoggedIn = <?= isset($_SESSION['id']) ? 'true' : 'false' ?>;
    </script>
</head>
<body>
    <!-- Preloader -->
    <div class="preload" data-preload>
        <div class="circle"></div>
        <p class="text">Restoria</p>
    </div>

    <!-- Top Bar -->
 

    <!-- Header -->
    <header class="header" data-header>
        <div class="container">
            <a href="../homePage/index.php" class="logo">
                <img src="logo.png" width="160" height="50" alt="Restoria - Home">
            </a>

            <nav class="navbar" data-navbar>
                <button class="close-btn" aria-label="close menu" data-nav-toggler>
                    <ion-icon name="close-outline" aria-hidden="true"></ion-icon>
                </button>

                <ul class="navbar-list">
                    <li class="navbar-item">
                        <a href="/Finalproject/restaurantproject/finalproject/homepage/index.php" class="navbar-link hover-underline">
                            <span class="span">HOME</span>
                        </a>
                    </li>

                    <li class="navbar-item">
                        <a href="/Finalproject/restaurantproject/finalproject/ourchefs/our chefs.php" class="navbar-link hover-underline active">
                            <span class="span">OUR CHEFS</span>
                        </a>
                    </li>

                    <li class="navbar-item">
                        <a href="/Finalproject/restaurantproject/finalproject/about/about.php" class="navbar-link hover-underline">
                            <span class="span">ABOUT US</span>
                        </a>
                    </li>

                    <li class="navbar-item">
                        <a href="/Finalproject/restaurantproject/finalproject/contact/contact.php" class="navbar-link hover-underline">
                            <span class="span">CONTACT</span>
                        </a>
                    </li>
                     <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'employee'])): ?>
                     <li class="navbar-item">
                     <a href="/Finalproject/restaurantproject/admin/admin_dashboard.php" class="navbar-link hover-underline">
                     <div class="separator"></div>
                     <span class="span">Dashboard</span>
            </a>
          </li>
          <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <!-- User Actions -->
    <!-- Loyalty Button (Left) -->
    <div class="loyalty-button">
        <button class="action-button" onclick="window.location.href='/Finalproject/restaurantproject/loyalty_points/loyalty_points.php'">
            <i class="fas fa-gift"></i>
        </button>
    </div>

    <!-- Right side actions -->
    <div class="user-actions">
        <!-- Profile Button -->
        <div style="position: relative;">
            <button onclick="toggleProfile()" class="action-button">
                <i class="fas fa-user-circle"></i>
            </button>
            
            <!-- Profile Box -->
            <?php if ($user_data): ?>
            <div id="profileBox" class="profile-box">
            <h4><i class="fas fa-user"></i> Your Profile</h4>
            <p><strong>Username:</strong> <?= htmlspecialchars($user_data['username']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($user_data['email']) ?></p>
            <hr>
            <button onclick="window.location.href='/Finalproject/restaurantproject/Register/logout.php'" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </div>
        <?php else: ?>
        <p style="color: red;"></p>
        <?php endif; ?>
        </div>

        <!-- Scan QR for employee only -->
        <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'employee'])): ?>
        <button class="action-button" onclick="window.location.href='/Finalproject/restaurantproject/checkout/qr_scanner.php'">
            <i class="fas fa-qrcode"></i>
            <span>Scan QR</span>
        </button>
        <?php endif; ?>

        <!-- Points Display -->
        <div class="action-button" style="cursor: default;">
            <i class="fas fa-star"></i>
            <span>Points: <span id="totalPoints">0</span></span>
        </div>

        <!-- Cart Toggle -->
        <button class="action-button" onclick="toggleCart()">
            <i class="fas fa-shopping-basket"></i>
            <span id="cartCount">0</span>
        </button>
    </div>

    <!-- Cart Section -->
    <div class="cart" id="cart">
        <div class="cart-header">
            <h2 class="cart-title">Your Selection</h2>
            <button class="cart-close" onclick="toggleCart()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="cart-content">
            <div class="cart-items" id="cartItems">
                <div class="cart-empty" id="cartEmpty">
                    <i class="fas fa-shopping-bag"></i>
                    <p>Your basket is empty</p>
                    <span>Add some delicious items to get started</span>
                </div>
            </div>
            <div class="cart-summary" id="cartSummary" style="display: none;">
                <div class="summary-row">
                    <span>Items (<span id="totalItems">0</span>)</span>
                    <span>$<span id="totalPrice">0.00</span></span>
                </div>
                <div class="summary-row">
                    <span>Points Earned</span>
                    <span>+<span id="totalCartPoints">0</span> pts</span>
                </div>
                <div class="summary-row total-row">
                    <span>Total</span>
                    <span>$<span id="finalTotal">0.00</span></span>
                </div>
                <button class="checkout-btn" onclick="syncCartAndRedirectToCheckout()">
                    <i class="fas fa-shopping-bag"></i> Proceed to checkout
                </button>
            </div>
            <button class="checkout-btn" style="background-color: #880808; margin-top: 10px;" onclick="clearCart()">
                <i class="fas fa-trash"></i> Clear Cart
            </button>
        </div>
    </div>

    <!-- Cart Overlay -->
    <div class="cart-overlay" id="cartOverlay" onclick="toggleCart()"></div>

    <!-- Header Section -->
    <div class="hero-header">
        <div class="hero-image">
            <img src="https://images.pexels.com/photos/958545/pexels-photo-958545.jpeg?auto=compress&cs=tinysrgb&w=1920&h=1080&fit=crop" alt="Chef preparing food" class="hero-bg">
        </div>
        <div class="hero-overlay">
            <div class="hero-content">
                <div class="hero-decorative-lines">
                    <div class="hero-line-long"></div>
                    <div class="hero-line-short"></div>
                    <div class="hero-line-medium"></div>
                </div>
                <h1 class="hero-title">OUR MENU</h1>
                <div class="hero-decorative-lines">
                    <div class="hero-line-medium"></div>
                    <div class="hero-line-short"></div>
                    <div class="hero-line-long"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Appetizers Section -->
    <div class="menu-container">
        <!-- Header -->
        <div class="menu-header">
            <p class="starters-text">Starters</p>
            <div class="appetizers-section">
                <div class="decorative-lines">
                    <div class="line-long"></div>
                    <div class="line-short"></div>
                    <div class="line-medium"></div>
                </div>
                <h1 class="appetizers-title">APPETIZERS</h1>
                <div class="decorative-lines">
                    <div class="line-medium"></div>
                    <div class="line-short"></div>
                    <div class="line-long"></div>
                </div>
            </div>
        </div>

        <!-- Menu Items -->
        <div class="menu-grid">
        <?php menu_items('appetizers'); ?>
        </div>

        <!-- Decorative Bottom Element -->
        <div class="decorative-bottom">
            <div class="bottom-decoration">
                <div class="bottom-line"></div>
                <div class="diamond"></div>
                <div class="bottom-line"></div>
            </div>
        </div>
    </div>

    <!-- Main Courses Section -->
    <div class="menu-container">
        <div class="menu-header">
            <p class="starters-text">Reservations</p>
            <div class="appetizers-section">
                <div class="decorative-lines">
                    <div class="line-long"></div>
                    <div class="line-short"></div>
                    <div class="line-medium"></div>
                </div>
                <h1 class="appetizers-title">MAIN COURSES</h1>
                <div class="decorative-lines">
                    <div class="line-medium"></div>
                    <div class="line-short"></div>
                    <div class="line-long"></div>
                </div>
            </div>
        </div>

      <!-- main_courses section -->
        <div class="menu-grid">
        <?php menu_items('main_courses'); ?>
        </div>

        <div class="decorative-bottom">
            <div class="bottom-decoration">
                <div class="bottom-line"></div>
                <div class="diamond"></div>
                <div class="bottom-line"></div>
            </div>
        </div>
    </div>

    <!-- Culinary Background Section -->
    <div class="culinary-background">
        <div class="culinary-overlay">
            <div class="culinary-content">
                <div class="culinary-text">
                    <h2 class="culinary-title">CRAFTED WITH PASSION</h2>
                    <p class="culinary-subtitle">Every dish tells a story of tradition and innovation</p>
                </div>
            </div>
        </div>
        <div class="culinary-elements">
            <!-- Decorative spoon -->
            <div class="spoon-element">
                <div class="spoon-handle"></div>
                <div class="spoon-bowl"></div>
            </div>
            <!-- Decorative bowl -->
            <div class="bowl-element">
                <div class="bowl-rim"></div>
                <div class="bowl-contents">
                    <div class="ingredient ingredient-1"></div>
                    <div class="ingredient ingredient-2"></div>
                    <div class="ingredient ingredient-3"></div>
                </div>
            </div>
            <!-- Decorative plate -->
            <div class="plate-element">
                <div class="plate-base"></div>
                <div class="plate-food"></div>
            </div>
        </div>
    </div>

    <!-- Desserts Section -->
    <div class="menu-container">
        <div class="menu-header">
            <p class="starters-text">Sweet dreams</p>
            <div class="appetizers-section">
                <div class="decorative-lines">
                    <div class="line-long"></div>
                    <div class="line-short"></div>
                    <div class="line-medium"></div>
                </div>
                <h1 class="appetizers-title">DESSERTS</h1>
                <div class="decorative-lines">
                    <div class="line-medium"></div>
                    <div class="line-short"></div>
                    <div class="line-long"></div>
                </div>
            </div>
        </div>

        <div class="menu-grid">
        <?php menu_items('deserts'); ?>
        </div>

        <div class="decorative-bottom">
            <div class="bottom-decoration">
                <div class="bottom-line"></div>
                <div class="diamond"></div>
                <div class="bottom-line"></div>
            </div>
        </div>
    </div>

    <!-- Final Culinary Background Section -->
    <div class="final-background">
        <div class="final-overlay">
            <div class="final-content">
                <div class="final-text">
                    <h2 class="final-title">SWEET ENDINGS</h2>
                    <p class="final-subtitle">Indulgent desserts crafted to perfection</p>
                </div>
            </div>
        </div>
        <div class="final-elements">
            <!-- Decorative dessert elements -->
            <div class="dessert-element">
                <div class="dessert-base"></div>
                <div class="dessert-topping"></div>
                <div class="dessert-garnish"></div>
            </div>
            <div class="powder-effect">
                <div class="powder-particle"></div>
                <div class="powder-particle"></div>
                <div class="powder-particle"></div>
                <div class="powder-particle"></div>
                <div class="powder-particle"></div>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
    <script>
        // Preloader
        window.addEventListener('load', function() {
            const preloader = document.querySelector('.preload');
            setTimeout(() => {
                preloader.classList.add('loaded');
            }, 1000);
        });

        // Profile toggle
        function toggleProfile() {
            const box = document.getElementById("profileBox");
            box.style.display = box.style.display === "none" || box.style.display === "" ? "block" : "none";
        }

        // Close profile when clicking outside
        document.addEventListener('click', function(event) {
            const profileBox = document.getElementById('profileBox');
            const profileButton = event.target.closest('.action-button');
            
            if (!profileBox.contains(event.target) && !profileButton) {
                profileBox.style.display = 'none';
            }
        });

        console.log(localStorage.getItem('cart'));
    </script>
</body>
</html>
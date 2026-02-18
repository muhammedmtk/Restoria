<?php
session_start();
include('inc/connection.php');
require_once('phpqrcode/qrlib.php');

// 🟡 1. استقبال cart من JavaScript عن طريق POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sync_cart'])) {
    $cart_data = json_decode($_POST['sync_cart'], true);
    
    if (json_last_error() === JSON_ERROR_NONE && is_array($cart_data)) {
        $_SESSION['cart'] = $cart_data;
        
        // لو كان Ajax request
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'cart_count' => count($cart_data)]);
            exit();
        }
    }
}

// 🟡 2. التحقق من تسجيل الدخول
if (!isset($_SESSION['id'])) {
    header("Location: /Finalproject/restaurantproject/Register/login.php");
    exit();
}

// 🟡 3. جلب بيانات المستخدم
$user_id = $_SESSION['id'];
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = '$user_id'");
$user_data = mysqli_fetch_assoc($user_query);

// 🟡 4. إعداد بيانات السلة
$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$cart_total = 0;
$cart_points = 0;
$cart_items_count = 0;
$is_loyalty_order = false;

foreach ($cart as $item) {
    $cart_total += $item['price'] * $item['quantity'];
    $cart_points += $item['points'] * $item['quantity'];
    $cart_items_count += $item['quantity'];
    if (isset($item['is_loyalty']) && $item['is_loyalty']) {
        $is_loyalty_order = true;
    }
}

$delivery_fee = $is_loyalty_order ? 0 : 4.99;
$tax_rate = $is_loyalty_order ? 0 : 0.14;
$subtotal = $cart_total;
$tax_amount = $subtotal * $tax_rate;
$grand_total = $subtotal + $delivery_fee + $tax_amount;

// Payment Details
$payment_details = [
    'vodafone' => [
        'number' => '01012345678',
        'name' => 'Restaurant Name'
    ],
    'instapay' => [
        'username' => '@restaurant_instapay',
        'number' => '01012345678'
    ],
    'paypal' => [
        'email' => 'payments@restaurant.com'
    ]
];

// معالجة كود الولاء
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['loyalty_code'])) {
    $code = mysqli_real_escape_string($conn, $_POST['loyalty_code']);
    
    // تحقق من الكود
    $redeemQuery = "SELECT r.product_id, m.name, m.points 
                    FROM reward_redemptions r 
                    JOIN menu_items m ON r.product_id = m.item_id 
                    WHERE r.redemption_code = ? AND r.user_id = ? AND r.used = 0";

    $redeemStmt = $conn->prepare($redeemQuery);
    $redeemStmt->bind_param("si", $code, $user_id);
    $redeemStmt->execute();
    $redeemResult = $redeemStmt->get_result();

    if ($redeemResult->num_rows > 0) {
        $redeem = $redeemResult->fetch_assoc();
        $product_id = $redeem['product_id'];
        $item_name = $redeem['name']; // ✅ الاسم من menu_items
        $points = $redeem['points'];  // ✅ النقاط من menu_items

        $cart[] = [
            'id' => $product_id,
            'name' => $item_name,
            'price' => 0,
            'quantity' => 1,
            'points' => $points,
            'is_loyalty' => true
        ];
        $_SESSION['cart'] = $cart;

        $updateQuery = "UPDATE reward_redemptions SET used = 1 WHERE redemption_code = ?";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param("s", $code);
        $updateStmt->execute();

        $loyalty_message = "<p style='color: green;'>Loyalty code applied! Free item added to cart.</p>";
        
        // إعادة حساب المجاميع
        $cart_total = 0;
        $cart_points = 0;
        $cart_items_count = 0;
        $is_loyalty_order = false;

        foreach ($cart as $item) {
            $cart_total += $item['price'] * $item['quantity'];
            $cart_points += $item['points'] * $item['quantity'];
            $cart_items_count += $item['quantity'];
            if (isset($item['is_loyalty']) && $item['is_loyalty']) {
                $is_loyalty_order = true;
            }
        }

        $delivery_fee = $is_loyalty_order ? 0 : 4.99;
        $tax_rate = $is_loyalty_order ? 0 : 0.14;
        $subtotal = $cart_total;
        $tax_amount = $subtotal * $tax_rate;
        $grand_total = $subtotal + $delivery_fee + $tax_amount;
        
    } else {
        $loyalty_message = "<p style='color: red;'>Invalid or used code.</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Elegant Restaurant</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Forum&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="checkout.css">
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading" id="loadingOverlay">
        <div class="spinner"></div>
    </div>

    <!-- Header -->
    <header class="checkout-header">
        <div class="header-content">
            <a href="../menu/index.php" class="back-button">
                <i class="fas fa-arrow-left"></i>
                Back to Menu
            </a>
            <h1 class="checkout-title">CHECKOUT</h1>
            <div class="security-badge">
                <i class="fas fa-shield-alt"></i>
                Secure Checkout
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <div class="checkout-container">
        <!-- Checkout Form -->
        <div class="checkout-form">
           <form id="checkoutForm" method="POST" action="process_checkout.php" enctype="multipart/form-data">
                <!-- Order Type Selection -->
                <div class="form-section">
                    <h2 class="section-title">
                        <i class="fas fa-utensils"></i>
                        Order Type
                    </h2>
                    <div class="order-type-selection">
                        <div class="order-type">
                            <input type="radio" id="delivery" name="orderType" value="delivery" checked>
                            <label for="delivery">
                                <i class="fas fa-motorcycle"></i>
                                <span>Delivery</span>
                            </label>
                        </div>
                        <div class="order-type">
                            <input type="radio" id="dineIn" name="orderType" value="dine-in">
                            <label for="dineIn">
                                <i class="fas fa-store"></i>
                                <span>Dine In</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Customer Information -->
                <div class="form-section">
                    <h2 class="section-title">
                        <i class="fas fa-user"></i>
                        Customer Information
                    </h2>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="firstName">First Name *</label>
                            <input type="text" id="firstName" name="firstName" required placeholder="Enter your first name" value="<?php echo htmlspecialchars($user_data['username'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="lastName">Last Name *</label>
                            <input type="text" id="lastName" name="lastName" required placeholder="Enter your last name">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" required placeholder="your.email@example.com" value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" required placeholder="+20 1XX XXX XXXX">
                    </div>
                </div>

                <!-- Delivery Information -->
                <div class="form-section delivery-info active" id="deliveryInfo">
                    <h2 class="section-title">
                        <i class="fas fa-map-marker-alt"></i>
                        Delivery Information
                    </h2>
                    <div class="form-group">
                        <label for="address">Street Address *</label>
                        <input type="text" id="address" name="address" placeholder="123 Main Street">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="city">City *</label>
                            <input type="text" id="city" name="city" placeholder="Cairo">
                        </div>
                        <div class="form-group">
                            <label for="area">Area *</label>
                            <input type="text" id="area" name="area" placeholder="Nasr City">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="deliveryNotes">Delivery Instructions</label>
                        <textarea id="deliveryNotes" name="deliveryNotes" rows="3" placeholder="Any special delivery instructions..."></textarea>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="form-section">
                    <h2 class="section-title">
                        <i class="fas fa-credit-card"></i>
                        Payment Method
                    </h2>
                    <div class="payment-methods">
                        <div class="payment-method">
                            <input type="radio" id="cash" name="paymentMethod" value="cash" checked>
                            <label for="cash">
                                <i class="fas fa-money-bill-wave"></i>
                                Cash
                            </label>
                        </div>
                        <div class="payment-method">
                            <input type="radio" id="instapay" name="paymentMethod" value="instapay">
                            <label for="instapay">
                                <i class="fas fa-mobile-alt"></i>
                                Instapay
                            </label>
                        </div>
                        <div class="payment-method">
                            <input type="radio" id="vodafoneCash" name="paymentMethod" value="vodafone">
                            <label for="vodafoneCash">
                                <i class="fas fa-phone"></i>
                                Vodafone Cash
                            </label>
                        </div>
                        <div class="payment-method">
                            <input type="radio" id="paypal" name="paymentMethod" value="paypal">
                            <label for="paypal">
                                <i class="fab fa-paypal"></i>
                                PayPal
                            </label>
                        </div>
                    </div>

                    <!-- Payment Details for Vodafone Cash -->
                    <div class="payment-details" id="vodafoneDetails">
                        <div class="payment-info-card">
                            <div class="payment-header">
                                <i class="fas fa-phone"></i>
                                <h3>Vodafone Cash Payment</h3>
                            </div>
                            <div class="payment-info">
                                <p>Transfer the amount to:</p>
                                <div class="payment-number">
                                    <span class="label">Number:</span>
                                    <span class="number" id="vodafoneNumber"><?php echo $payment_details['vodafone']['number']; ?></span>
                                    <button type="button" class="copy-btn" onclick="copyToClipboard('vodafoneNumber')">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </div>
                                <div class="payment-amount">
                                    <span class="label">Amount:</span>
                                    <span class="amount">$<?php echo number_format($grand_total, 2); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Details for InstaPay -->
                    <div class="payment-details" id="instapayDetails">
                        <div class="payment-info-card">
                            <div class="payment-header">
                                <i class="fas fa-mobile-alt"></i>
                                <h3>InstaPay Payment</h3>
                            </div>
                            <div class="payment-info">
                                <p>Transfer the amount to:</p>
                                <div class="payment-number">
                                    <span class="label">Username:</span>
                                    <span class="number" id="instapayUsername"><?php echo $payment_details['instapay']['username']; ?></span>
                                    <button type="button" class="copy-btn" onclick="copyToClipboard('instapayUsername')">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </div>
                                <div class="payment-amount">
                                    <span class="label">Amount:</span>
                                    <span class="amount">$<?php echo number_format($grand_total, 2); ?></span>
                                </div>
                                <div class="payment-actions">
                                    <button type="button" class="app-redirect-btn" onclick="openInstaPay()">
                                        <i class="fas fa-external-link-alt"></i>
                                        Open InstaPay App
                                    </button>
                                    <div id="qrCodeContainer" style="margin-top: 15px; display: none; text-align: center;">
                                    <div id="qrCode"></div>
                                    <p id="qrLink" style="margin-top: 8px; word-break: break-all;"></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Details for PayPal -->
                    <div class="payment-details" id="paypalDetails">
                        <div class="payment-info-card">
                            <div class="payment-header">
                                <i class="fab fa-paypal"></i>
                                <h3>PayPal Payment</h3>
                            </div>
                            <div class="payment-info">
                                <p>Send payment to:</p>
                                <div class="payment-number">
                                    <span class="label">Email:</span>
                                    <span class="number" id="paypalEmail"><?php echo $payment_details['paypal']['email']; ?></span>
                                    <button type="button" class="copy-btn" onclick="copyToClipboard('paypalEmail')">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </div>
                                <div class="payment-amount">
                                    <span class="label">Amount:</span>
                                    <span class="amount">$<?php echo number_format($grand_total, 2); ?></span>
                                </div>
                                <div class="payment-actions">
                                    <button type="button" class="app-redirect-btn" onclick="openPayPal()">
                                        <i class="fas fa-external-link-alt"></i>
                                        Open PayPal
                                    </button>
                                    <div id="qrCodeContainer" style="margin-top: 15px; display: none; text-align: center;">
                                    <div id="qrCode"></div>
                                    <p id="qrLink" style="word-break: break-all; margin:auto;"></p>
                                   </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Proof Upload -->
                    <div class="form-group" id="paymentProofGroup" style="display: none;">
                        <label for="paymentProof">Upload Payment Screenshot *</label>
                        <div class="file-upload-container">
                            <input type="file" name="paymentProof" id="paymentProof" accept="image/*" required>
                            <div class="file-upload-area" id="fileUploadArea">
                                <div class="upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <div class="upload-text">
                                    <h4>Upload Payment Screenshot</h4>
                                    <p>Drag and drop your image here or click to browse</p>
                                    <span class="file-types">Supported: JPG, PNG, GIF (Max 5MB)</span>
                                </div>
                            </div>
                            <div class="file-preview" id="filePreview" style="display: none;">
                                <img id="previewImage" src="" alt="Preview">
                                <div class="file-info">
                                    <span class="file-name" id="fileName"></span>
                                    <button type="button" class="remove-file" onclick="removeFile()">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Place Order Button -->
                <button type="submit" class="place-order-btn" id="placeOrderBtn">
                <i class="fas fa-shopping-bag"></i>
                Place Order - $<?php echo number_format($grand_total, 2); ?>
                </button>
            </form>
        </div>

        <!-- Order Summary -->
        <div class="order-summary">
            <h2 class="summary-title">Order Summary</h2>
            
            <?php if (empty($cart)): ?>
                <!-- Empty Cart State -->
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Your cart is empty</h3>
                    <p id="emptyCartMessage">
                        <?php if (isset($_GET['from_menu'])): ?>
                            Please wait while we load your items...
                        <?php else: ?>
                            Add some delicious items from our menu to continue with your order.
                        <?php endif; ?>
                    </p>
                    <a href="../menu/index.php" class="continue-shopping">
                        <i class="fas fa-utensils"></i> Browse Menu
                    </a>
                </div>
            <?php else: ?>

                <!-- Cart Items -->
                <div class="cart-items-container">
                    <?php foreach ($cart as $item): ?>
                        <?php
                        $itemTotal = $item['price'] * $item['quantity'];
                        $itemPoints = $item['points'] * $item['quantity'];
                        ?>
                        <div class="cart-item-card <?php echo isset($item['is_loyalty']) && $item['is_loyalty'] ? 'loyalty-item' : ''; ?>">
                            <div class="item-details">
                                <h4 class="item-name">
                                    <?php echo htmlspecialchars($item['name']); ?>
                                    <?php if (isset($item['is_loyalty']) && $item['is_loyalty']): ?>
                                        <span class="loyalty-badge">🎁 Loyalty</span>
                                    <?php endif; ?>
                                </h4>
                                <p class="item-meta">
                                    Quantity: <strong><?php echo $item['quantity']; ?></strong> × 
                                    <?php if (isset($item['is_loyalty']) && $item['is_loyalty']): ?>
                                        <span class="free-item">FREE</span>
                                    <?php else: ?>
                                        $<?php echo number_format($item['price'], 2); ?>
                                    <?php endif; ?>
                                </p>
                                <p class="item-points">Earned: <span>+<?php echo $itemPoints; ?> pts</span></p>
                                <?php if (isset($item['is_loyalty']) && $item['is_loyalty']): ?>
                                    <p class="item-total-price">FREE</p>
                                <?php else: ?>
                                    <p class="item-total-price">$<?php echo number_format($itemTotal, 2); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Summary Totals -->
              <div class="summary-totals">
              <div class="total-row">
                <span>Subtotal (<?php echo $cart_items_count; ?> items)</span>
                <span>$<?php echo number_format($subtotal, 2); ?></span>
                </div>
                <div class="total-row" id="deliveryFeeRow">
                    <span>Delivery Fee</span>
                    <span><?php echo $is_loyalty_order ? 'Free' : '$' . number_format($delivery_fee, 2); ?></span>
                </div>
                <div class="total-row">
                    <span>Tax (<?php echo $is_loyalty_order ? '0%' : '14%'; ?>)</span>
                    <span><?php echo $is_loyalty_order ? 'Free' : '$' . number_format($tax_amount, 2); ?></span>
                </div>
                <div class="total-row final">
                    <span>Total</span>
                    <span>$<?php echo number_format($grand_total, 2); ?></span>
                </div>
            </div>

                <div class="points-earned">
                    <i class="fas fa-star"></i>
                    You'll earn <span><?php echo $cart_points; ?></span> points with this order!
                </div>
            <?php endif; ?>
            <br>
            <div class="loyalty-code">
    <h3>Have a Loyalty Code?</h3>
    <form method="POST" action="">
        <div class="form-group">
            <input type="text" name="loyalty_code" placeholder="Enter your redemption code" required>
            <button type="submit" class="apply-code-btn">Apply Code</button>
        </div>
    </form>
    <?php
    if (isset($loyalty_message)) {
        echo $loyalty_message;
    }
    ?>
</div>
        </div>
        
    </div>

    

    <!-- تحميل JavaScript -->
    <script>
    // 🔄 تزامن السلة فوراً عند تحميل الصفحة
    document.addEventListener('DOMContentLoaded', function() {
        const storedCart = localStorage.getItem('cart');
        const phpCartCount = <?php echo count($cart); ?>;
        
        console.log('📦 Stored cart:', storedCart);
        console.log('📊 PHP cart count:', phpCartCount);
        
        // لو فيه cart في localStorage و مفيش في PHP
        if (storedCart && phpCartCount === 0) {
            console.log('🔄 Syncing cart from localStorage to PHP...');
            
            // إرسال cart للـ PHP
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'sync_cart=' + encodeURIComponent(storedCart)
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    console.log('✅ Cart synced successfully!');
                    // إعادة تحميل الصفحة لعرض البيانات المحدثة
                    window.location.reload();
                } else {
                    console.error('❌ Cart sync failed');
                }
            })
            .catch(error => {
                console.error('⚠️ Error syncing cart:', error);
            });
        } else {
            console.log('✅ Cart already synced or empty');
            // لو السلة متزامنة، نظف localStorage
            if (phpCartCount > 0) {
                localStorage.removeItem('cart');
            }
        }
    });
    </script>
    <script>
document.addEventListener('DOMContentLoaded', function () {
    const paymentRadios = document.querySelectorAll('input[name="paymentMethod"]');
    const paymentProofGroup = document.getElementById('paymentProofGroup');

    function toggleProofInput() {
        const selected = document.querySelector('input[name="paymentMethod"]:checked').value;
        if (['vodafone', 'instapay', 'paypal'].includes(selected)) {
            paymentProofGroup.style.display = 'block';
            document.getElementById('paymentProof').required = true;
        } else {
            paymentProofGroup.style.display = 'none';
            document.getElementById('paymentProof').required = false;
        }
    }

    paymentRadios.forEach(radio => {
        radio.addEventListener('change', toggleProofInput);
    });

    toggleProofInput(); // تفعيل مبدئي عند تحميل الصفحة
});
</script>

    <script src="checkout.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <?php
$structuredCart = [];
foreach ($_SESSION['cart'] ?? [] as $item) {
    if (isset($item['item_id'])) {
        $structuredCart[$item['item_id']] = $item;
    }
}
?>
<script>
    // ✅ تمرير cart بشكل مرتب بـ item_id كمفتاح
    window.phpCartData = <?= json_encode($structuredCart) ?>;
    console.log('✅ Structured PHP Cart Data:', window.phpCartData);
</script>
<script>
document.getElementById('paymentProof').addEventListener('change', function (event) {
    const file = event.target.files[0];
    const previewImage = document.getElementById('previewImage');
    const filePreview = document.getElementById('filePreview');
    const fileName = document.getElementById('fileName');

    if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = function (e) {
            previewImage.src = e.target.result;
            filePreview.style.display = 'flex';
            fileName.textContent = file.name;
        };
        reader.readAsDataURL(file);
    } else {
        previewImage.src = '';
        filePreview.style.display = 'none';
        fileName.textContent = '';
    }
});

function removeFile() {
    const fileInput = document.getElementById('paymentProof');
    const filePreview = document.getElementById('filePreview');
    const previewImage = document.getElementById('previewImage');
    const fileName = document.getElementById('fileName');

    fileInput.value = ''; // حذف الملف المختار
    filePreview.style.display = 'none';
    previewImage.src = '';
    fileName.textContent = '';
}
</script>

<style>
.loyalty-item {
    background: linear-gradient(135deg, #fff5f5 0%, #fef2f2 100%);
    border-left: 4px solid #f59e0b;
}

.loyalty-badge {
    background: #f59e0b;
    color: white;
    padding: 2px 6px;
    border-radius: 12px;
    font-size: 0.75rem;
    margin-left: 8px;
}

.free-item {
    color: #f59e0b;
    font-weight: 600;
}

</style>

</body>
</html>
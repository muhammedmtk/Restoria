let totalPoints = 0;
let cartItems = {}; 
let cartCount = 0;
function addToCart(button) {
 if (!isLoggedIn) {
    Swal.fire({
        title: 'Not Logged In',
        text: 'You need an account to add items to the cart. Register now?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Register',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "../Register/register.php";
        }
    });
    return;
}

    const menuItem = button.closest('.menu-item');
    if (!menuItem) return;

    const itemId = menuItem.getAttribute('data-id');
    const itemName = menuItem.getAttribute('data-name');
    const price = parseFloat(menuItem.getAttribute('data-price'));
    const points = parseInt(menuItem.getAttribute('data-points'));

    if (isNaN(price) || isNaN(points)) {
        console.warn("Invalid price or points in menuItem");
        return;
    }

    if (cartItems[itemId]) {
        cartItems[itemId].quantity += 1;
    } else {
        cartItems[itemId] = {
            item_id: itemId,
            name: itemName,
            price: price,
            points: points,
            quantity: 1
        };
    }

    totalPoints += points;
    cartCount += 1;
    updateUI();
    showNotification(`Added ${itemName} (+${points} points)`);

    // Visual feedback
    button.style.background = 'rgba(251, 191, 36, 0.3)';
    button.innerHTML = '<i class="fas fa-check"></i>';
    setTimeout(() => {
        button.style.background = 'transparent';
        button.innerHTML = '<i class="fas fa-plus"></i>';
    }, 2000);

    saveData(); // localStorage

const cartItemsById = {};
for (const item of Object.values(cartItems)) {
    cartItemsById[item.item_id] = item;
} // ⬅️ الحل النظيف

fetch('/Finalproject/restaurantproject/menu/save_cart.php'
, {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify(cartArray)
})
.then(response => response.json())
.then(data => {
    console.log("Cart saved on server:", data);
})
.catch(error => {
    console.error("Error saving cart to server:", error);
});

}
console.log("🧪 cartItems before send:", cartItems);
console.log("🧪 cartArray before send:", Object.values(cartItems));

function updateQuantity(itemId, newQuantity) {
    const item = cartItems[itemId];
    if (!item) return;

    if (newQuantity <= 0) {
        removeItem(itemId);
        return;
    }
    
    const quantityDiff = newQuantity - item.quantity;
    item.quantity = newQuantity;
    totalPoints += item.points * quantityDiff;
    cartCount += quantityDiff;

    updateUI();
    saveData();
}

function removeItem(itemId) {
    const item = cartItems[itemId];
    if (!item) return;

    totalPoints -= item.points * item.quantity;
    console.log(totalPoints);
    cartCount -= item.quantity;

    delete cartItems[itemId];

    updateUI();
    showNotification(`${item.Name} removed from basket`);
    saveData();
}

function updateUI() {
    // Update counters
    document.getElementById('totalPoints').textContent = totalPoints;
    document.getElementById('cartCount').textContent = cartCount;
    document.getElementById('cartCount').style.display = cartCount > 0 ? 'block' : 'none';
    // Update cart display
    const cartItemsContainer = document.getElementById('cartItems');
    const cartEmpty = document.getElementById('cartEmpty');
    const cartSummary = document.getElementById('cartSummary');

    if (Object.keys(cartItems).length === 0) {
        cartItemsContainer.innerHTML = '';
        cartEmpty.style.display = 'block';
        
        // cartItemsContainer.appendChild(cartEmpty);
        totalPoints = 0;
        return;
    }

    // cartEmpty.style.display = 'block';
    cartSummary.style.display = 'block';

    let cartHTML = '';
    let totalPrice = 0;
    let totalCartPoints = 0;
    let totalItems = 0;

    for (const [key, item] of Object.entries(cartItems||{})) {
        const itemTotal = item.price * item.quantity;
        const itemPoints = item.points * item.quantity;
        totalPrice += itemTotal;
        totalCartPoints += itemPoints;
        totalItems += item.quantity;
       
        cartHTML += `
            <div class="cart-item">
                <div class="cart-item-info">
                    <div class="cart-item-name">${item.name}</div>
                    <div class="cart-item-details">
                        <span class="cart-item-price">${item.price.toFixed(2)}</span>
                        <span class="cart-item-points">+${item.points} pts</span>
                    </div>
                </div>
                <div class="cart-item-controls">
                    <div class="quantity-controls">
                        <button class="quantity-btn" onclick="updateQuantity('${key}', ${item.quantity - 1})">
                            <i class="fas fa-minus"></i>
                        </button>
                        <span class="quantity">${item.quantity}</span>
                        <button class="quantity-btn" onclick="updateQuantity('${key}', ${item.quantity + 1})">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    <div class="cart-item-totals">
                        <div class="cart-item-total-price">${itemTotal.toFixed(2)}</div>
                        <div class="cart-item-total-points">+${itemPoints} pts</div>
                    </div>
                    <button class="remove-item-btn" onclick="removeItem('${key}')">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
        totalPoints = totalCartPoints;
    }
 
    cartItemsContainer.innerHTML = cartHTML;
 console.log(totalPoints);
   console.log(totalCartPoints);
    // Update summary
    document.getElementById('totalItems').textContent = totalItems;
    document.getElementById('totalPrice').textContent = totalPrice.toFixed(2);
    document.getElementById('totalCartPoints').textContent = totalCartPoints;
    document.getElementById('finalTotal').textContent = totalPrice.toFixed(2);
    console.log(totalPoints);
    console.log(totalCartPoints);
}

function toggleCart() {
    document.getElementById('cart').classList.toggle('cart-open');
    document.getElementById('cartOverlay').classList.toggle('overlay-active');
}

function checkout() {
    showNotification('Proceeding to checkout...');
    // Checkout logic goes here
}

function showNotification(message) {
    const notification = document.createElement('div');
    notification.className = 'notification';
    notification.textContent = message;
    document.body.appendChild(notification);
    setTimeout(() => notification.classList.add('show'), 100);
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            if (notification.parentNode) notification.remove();
        }, 300);
    }, 3000);
}

// Save/load data
function saveData() {
    localStorage.setItem('restaurantPoints', totalPoints);
    localStorage.setItem('restaurantCart', JSON.stringify(cartItems));
    localStorage.setItem('restaurantCartCount', cartCount);
}

function loadData() {
    const savedPoints = localStorage.getItem('restaurantPoints');
    const savedCart = localStorage.getItem('restaurantCart');
    const savedCartCount = localStorage.getItem('restaurantCartCount');

    if (!isNaN(parseInt(savedPoints))) totalPoints = parseInt(savedPoints);
    if (savedCart) cartItems = JSON.parse(savedCart);
    if (savedCartCount) cartCount = parseInt(savedCartCount);

    updateUI();
   
}
function syncCartAndRedirectToCheckout() {
    const cart = localStorage.getItem('restaurantCart') || '{}'; // ✅ fallback to empty cart

    fetch('/Finalproject/restaurantproject/menu/save_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: cart
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = '/Finalproject/restaurantproject/checkout/checkout.php';
        } else {
            alert('Failed to send cart to server.');
            console.warn('Server error:', data.message);
        }
    })
    .catch(err => {
        console.error('Sync error:', err);
    });
}


function clearCart() {
    localStorage.removeItem('restaurantCart');
    localStorage.removeItem('restaurantCartCount');
    localStorage.removeItem('restaurantPoints');
    cartItems = {};
    cartCount = 0;
    totalPoints = 0;
    updateUI();
    showNotification("Cart cleared.");
}


window.addEventListener('load', loadData);


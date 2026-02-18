// Checkout JavaScript Functions

// ===== NEW ENHANCED FUNCTIONS =====

// Copy to clipboard functionality

function copyToClipboard(elementId) {
    const element = document.getElementById(elementId);
    if (!element) return;

    const text = element.textContent;

    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(() => {
            showNotification('Copied to clipboard!', 'success');
        }).catch(() => {
            fallbackCopyTextToClipboard(text);
        });
    } else {
        fallbackCopyTextToClipboard(text);
    }
}

function fallbackCopyTextToClipboard(text) {
    const textArea = document.createElement("textarea");
    textArea.value = text;
    textArea.style.top = "0";
    textArea.style.left = "0";
    textArea.style.position = "fixed";

    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();

    try {
        const successful = document.execCommand('copy');
        if (successful) {
            showNotification('Copied to clipboard!', 'success');
        } else {
            showNotification('Failed to copy', 'error');
        }
    } catch (err) {
        showNotification('Failed to copy', 'error');
    }

    document.body.removeChild(textArea);
}

// ✅ New: Generate QR code (placeholder for now)
function generateQRCode(link) {
    const qrContainer = document.getElementById('qrCodeContainer');
    const qrDiv = document.getElementById('qrCode');
    const qrLink = document.getElementById('qrLink');

    if (!qrContainer || !qrDiv || !qrLink) {
        showNotification('QR container not found on page.', 'error');
        return;
    }

    // امسح القديم
    qrDiv.innerHTML = '';

    // أنشئ QR جديد
    new QRCode(qrDiv, {
        text: link,
        width: 200,
        height: 200
    });

    qrLink.textContent = link;
    qrContainer.style.display = 'block';
}


function showQRCodeModal(qrLink) {
    const existingModal = document.getElementById('qrModal');
    if (existingModal) existingModal.remove();

    const modal = document.createElement('div');
    modal.id = 'qrModal';
    modal.innerHTML = `
        <div class="qr-backdrop">
            <div class="qr-content">
                <h2>Manual Payment Required</h2>
                <p>
                    Please complete the payment manually using the QR code below,<br>
                    then upload a screenshot of the transaction before placing your order.
                </p>
                <div class="qr-code-box">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?data=${encodeURIComponent(qrLink)}&size=200x200" alt="QR Code">
                </div>
                <p class="qr-link">${qrLink}</p>
                <button onclick="document.getElementById('qrModal').remove()" class="qr-close-btn">× Close</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
}


// ✅ استدعاء modal لعرض QR Code
function generateQRCode(link) {
    showQRCodeModal(link);
}
// App redirect functions

// ✅ تم تعديل openInstaPay ليستخدم generateQRCode بدلاً من فتح التطبيق مباشرة
function openInstaPay() {
    console.log('Showing InstaPay QR Code...');
    
    const instaPayUsername = '@restaurant_instapay';
    const fallbackLink = "https://instapay.com/pay/@restaurant_instapay";
     showQRCodeModal(fallbackLink);

    // 👇 هذا هو الكود القديم الذي كان يحاول فتح التطبيق مباشرة
    /*
    const instaPayUrl = 'instapay://';
    const webFallback = 'https://instapay.com';
    const iframe = document.createElement('iframe');
    iframe.style.display = 'none';
    iframe.src = instaPayUrl;
    document.body.appendChild(iframe);
    setTimeout(() => {
        if (document.body.contains(iframe)) {
            document.body.removeChild(iframe);
        }
        window.open(webFallback, '_blank');
    }, 1000);
    */
}

// ✅ تم تعديل openPayPal ليعرض QR بدلًا من الفتح المباشر

    function openPayPal() {
    console.log('Showing PayPal QR Code...');
    const paypalLink = "https://paypal.me/payments@restaurant.com";
    showQRCodeModal(paypalLink);


    // 👇 الكود القديم الذي كان يفتح PayPal مباشرة:
    /*
    const paypalUrl = 'https://www.paypal.com/signin';
    const newWindow = window.open(paypalUrl, '_blank');
    if (!newWindow || newWindow.closed || typeof newWindow.closed == 'undefined') {
        showNotification('Please allow popups to open PayPal', 'error');
        setTimeout(() => {
            window.location.href = paypalUrl;
        }, 2000);
    } else {
        showNotification('Opening PayPal...', 'success');
    }
    */
}

// باقي الكود كما هو تمامًا بدون تعديل…

// Enhanced file upload with drag & drop
function initializeFileUpload() {
    const fileInput = document.getElementById('paymentProof');
    const uploadArea = document.getElementById('fileUploadArea');
    const filePreview = document.getElementById('filePreview');
    const previewImage = document.getElementById('previewImage');
    const fileName = document.getElementById('fileName');

    if (!fileInput || !uploadArea) return;

    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        uploadArea.classList.add('dragover');
    });

    uploadArea.addEventListener('dragleave', function(e) {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
    });

    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        uploadArea.classList.remove('dragover');

        const files = e.dataTransfer.files;
        if (files.length > 0) {
            handleFileSelect(files[0]);
        }
    });

    fileInput.addEventListener('change', function(e) {
        if (e.target.files.length > 0) {
            handleFileSelect(e.target.files[0]);
        }
    });

    function handleFileSelect(file) {
        if (!file.type.startsWith('image/')) {
            showNotification('Please select an image file', 'error');
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            showNotification('File size must be less than 5MB', 'error');
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            if (previewImage && fileName && filePreview) {
                previewImage.src = e.target.result;
                fileName.textContent = file.name;
                uploadArea.style.display = 'none';
                filePreview.style.display = 'flex';
            }
        };
        reader.readAsDataURL(file);
    }
}

function removeFile() {
    const fileInput = document.getElementById('paymentProof');
    const uploadArea = document.getElementById('fileUploadArea');
    const filePreview = document.getElementById('filePreview');

    if (fileInput) fileInput.value = '';
    if (uploadArea) uploadArea.style.display = 'block';
    if (filePreview) filePreview.style.display = 'none';
}

function showNotification(message, type = 'success') {
    const existingNotifications = document.querySelectorAll('.notification');
    existingNotifications.forEach(notification => notification.remove());

    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
        <span>${message}</span>
        <button class="close-notification" onclick="this.parentElement.remove()">×</button>
    `;

    document.body.appendChild(notification);

    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}
// ===== EXISTING CODE (PRESERVED) =====

        // Cart management functions
        function getCartFromStorage() {
            try {
                const cart = localStorage.getItem('cart');
                if (!cart) {
                    return [];
                }
                return JSON.parse(cart);
            } catch (error) {
                console.error('Error parsing cart from localStorage:', error);
                return [];
            }
        }

        function displayCartItems() {
    const cart = getCartFromStorage();
    const orderItemsContainer = document.getElementById('orderItemsContainer');
    const emptyCartState = document.getElementById('emptyCartState');
    const summaryTotals = document.getElementById('summaryTotals');
    const pointsEarned = document.getElementById('pointsEarned');
    const placeOrderBtn = document.getElementById('placeOrderBtn');

    if (!orderItemsContainer || !emptyCartState || !summaryTotals || !pointsEarned || !placeOrderBtn) {
        console.error("One or more cart-related DOM elements not found.");
        return;
    }

    if (cart.length === 0) {
        emptyCartState.style.display = 'block';
        summaryTotals.style.display = 'none';
        pointsEarned.style.display = 'none';
        placeOrderBtn.disabled = true;
        placeOrderBtn.innerHTML = '<i class="fas fa-shopping-bag"></i> Cart is Empty';
        return;
    }

    emptyCartState.style.display = 'none';
    summaryTotals.style.display = 'block';
    pointsEarned.style.display = 'block';
    placeOrderBtn.disabled = false;

    orderItemsContainer.innerHTML = '';

    let subtotal = 0;
    let totalPoints = 0;

    cart.forEach((item) => {
        const itemTotal = item.price * item.quantity;
        const itemPoints = item.points * item.quantity;

        subtotal += itemTotal;
        totalPoints += itemPoints;

        const orderItem = document.createElement('div');
        orderItem.className = 'order-item';
        orderItem.innerHTML = `
            <div class="item-details">
                <div class="item-name">${item.name}</div>
                <div class="item-quantity">Quantity: ${item.quantity} | Points: +${itemPoints}</div>
            </div>
            <div class="item-price">$${itemTotal.toFixed(2)}</div>
        `;
        orderItemsContainer.appendChild(orderItem);
    });

    updateTotals(subtotal, totalPoints);
}


        function updateTotals(subtotal, totalPoints) {
            const orderType = document.querySelector('input[name="orderType"]:checked').value;
            const deliveryFee = orderType === 'delivery' ? 4.99 : 0;
            const taxRate = 0.14; // 14% tax
            const taxAmount = subtotal * taxRate;
            const discountAmount = subtotal > 50 ? subtotal * 0.05 : 0; // 5% discount for orders over $50
            const grandTotal = subtotal + deliveryFee + taxAmount - discountAmount;

            document.getElementById('subtotalAmount').textContent = subtotal.toFixed(2);
            document.getElementById('deliveryFee').textContent = deliveryFee.toFixed(2);
            document.getElementById('taxAmount').textContent = taxAmount.toFixed(2);
            document.getElementById('discountAmount').textContent = discountAmount.toFixed(2);
            document.getElementById('grandTotal').textContent = grandTotal.toFixed(2);
            // document.getElementById('finalOrderTotal').textContent = grandTotal.toFixed(2);
            document.getElementById('totalPointsEarned').textContent = totalPoints;

            // Show/hide delivery fee row
            const deliveryFeeRow = document.getElementById('deliveryFeeRow');
            deliveryFeeRow.style.display = orderType === 'delivery' ? 'flex' : 'none';
        }

        // Order type toggle
        document.querySelectorAll('input[name="orderType"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const deliveryInfo = document.getElementById('deliveryInfo');
                const addressField = document.getElementById('address');
                const cityField = document.getElementById('city');
                const areaField = document.getElementById('area');
                
                if (this.value === 'delivery') {
                    deliveryInfo.classList.add('active');
                    addressField.required = true;
                    cityField.required = true;
                    areaField.required = true;
                } else {
                    deliveryInfo.classList.remove('active');
                    addressField.required = false;
                    cityField.required = false;
                    areaField.required = false;
                }
                
                // Update totals when order type changes
                const cart = getCartFromStorage();
                if (cart.length > 0) {
                    let subtotal = 0;
                    let totalPoints = 0;
                    cart.forEach(item => {
                        subtotal += item.price * item.quantity;
                        totalPoints += item.points * item.quantity;
                    });
                    updateTotals(subtotal, totalPoints);
                }
            });
        });

        // Payment method toggle
        document.querySelectorAll('input[name="paymentMethod"]').forEach(radio => {
            radio.addEventListener('change', function() {
                // Hide all payment details
                document.querySelectorAll('.payment-details').forEach(detail => {
                    detail.classList.remove('active');
                });
                
                // Show relevant payment details
                if (this.value === 'instapay') {
                    document.getElementById('instapayDetails').classList.add('active');
                } else if (this.value === 'vodafone') {
                    document.getElementById('vodafoneDetails').classList.add('active');
                } else if (this.value === 'paypal') {
                    document.getElementById('paypalDetails').classList.add('active');
                }
            });
        });

        // File upload handling
        function handleFileUpload(inputId, uploadedFileId) {
            const input = document.getElementById(inputId);
            const uploadedFile = document.getElementById(uploadedFileId);
            
            input.addEventListener('change', function(e) {
                if (e.target.files.length > 0) {
                    uploadedFile.style.display = 'block';
                    uploadedFile.querySelector('span').textContent = `${e.target.files[0].name} uploaded successfully!`;
                } else {
                    uploadedFile.style.display = 'none';
                }
            });
        }

        // Initialize file upload handlers
        handleFileUpload('instapayReceipt', 'instapayUploadedFile');
        handleFileUpload('vodafoneReceipt', 'vodafoneUploadedFile');
        handleFileUpload('paypalReceipt', 'paypalUploadedFile');

        // Phone number formatting
        document.getElementById('phone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.startsWith('20')) {
                value = value.substring(2);
            }
            if (value.length > 0) {
                if (value.length <= 3) {
                    value = `+20 ${value}`;
                } else if (value.length <= 6) {
                    value = `+20 ${value.slice(0, 3)} ${value.slice(3)}`;
                } else if (value.length <= 9) {
                    value = `+20 ${value.slice(0, 3)} ${value.slice(3, 6)} ${value.slice(6)}`;
                } else {
                    value = `+20 ${value.slice(0, 3)} ${value.slice(3, 6)} ${value.slice(6, 10)}`;
                }
            }
            e.target.value = value;
        });


        // Form submission
 document.getElementById('checkoutForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const cart = getCartFromStorage();
    if (cart.length === 0) {
        alert('Your cart is empty. Please add items before placing an order.');
        return;
    }

    const paymentMethod = document.querySelector('input[name="paymentMethod"]:checked').value;

    // Check receipt
    if (paymentMethod !== 'cash') {
        const receiptInput = document.getElementById(paymentMethod + 'Receipt');
        if (receiptInput && receiptInput.files.length === 0) {
            alert('Please upload the payment receipt before placing your order.');
            return;
        }
    }

    // Show loading
    document.getElementById('loadingOverlay').classList.add('active');

    const form = document.getElementById('checkoutForm');
    const formData = new FormData(form);

    // Add receipt manually
    if (paymentMethod !== 'cash') {
        const receiptInput = document.getElementById(paymentMethod + 'Receipt');
        formData.append('receipt', receiptInput.files[0]);
    }

    // Send cart items (serialize to JSON)
    formData.append('cart', JSON.stringify(cart));

    fetch('process_checkout.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        document.getElementById('loadingOverlay').classList.remove('active');

        if (data.status === 'success') {
            alert('Order placed successfully! 🎉');
            localStorage.removeItem('cart');
            window.location.href = 'thankyou.php?order=' + data.order_id;
        } else {
            alert(data.message || 'Error placing order.');
        }
    })
    .catch(err => {
        document.getElementById('loadingOverlay').classList.remove('active');
        alert('Something went wrong. Please try again.');
        console.error(err);
    });
});


        // Input validation and styling
        document.querySelectorAll('input[required]').forEach(input => {
            input.addEventListener('blur', function() {
                if (this.value.trim() === '') {
                    this.style.borderColor = '#ff4444';
                } else {
                    this.style.borderColor = 'var(--white-alpha-20)';
                }
            });
        });

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            displayCartItems();
        });
    // 1. هذا الجزء يرسل cart من localStorage إلى PHP
document.addEventListener('DOMContentLoaded', () => {
    const storedCart = localStorage.getItem('cart');
    if (storedCart) {
        fetch(window.location.href, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: 'sync_cart=' + encodeURIComponent(storedCart)
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                console.log('✅ Cart synced to PHP session.');
                localStorage.removeItem('cart');
                window.location.reload(); // ✨ reload to reflect session cart
            } else {
                console.error('❌ Sync failed.');
            }
        })
        .catch(err => {
            console.error('⚠️ Error syncing cart:', err);
        });
    }
});

// 2. بعد المزامنة (أو لو السلة جاية من الجلسة) نفعل الزر
document.addEventListener('DOMContentLoaded', function() {
    const storedCart = localStorage.getItem('cart');

    if (!storedCart) {
        const placeOrderBtn = document.getElementById('placeOrderBtn');
        if (placeOrderBtn) {
            placeOrderBtn.disabled = false;
            placeOrderBtn.innerHTML = '<i class="fas fa-shopping-bag"></i> Place Order';
        }
    }

    displayCartItems();
});


document.addEventListener('DOMContentLoaded', function() {
    const orderTypeRadios = document.querySelectorAll('input[name="orderType"]');
    const deliveryInfo = document.getElementById('deliveryInfo');
    const deliveryFeeRow = document.getElementById('deliveryFeeRow');
    const checkoutForm = document.getElementById('checkoutForm');
    const placeOrderBtn = document.getElementById('placeOrderBtn');
    const loadingOverlay = document.getElementById('loadingOverlay');

    // تبديل معلومات التوصيل
    function toggleDeliveryInfo() {
        const selectedOrderType = document.querySelector('input[name="orderType"]:checked').value;
        
        if (selectedOrderType === 'delivery') {
            deliveryInfo.classList.add('active');
            deliveryFeeRow.style.display = 'flex';
            
            // جعل حقول التوصيل مطلوبة
            document.getElementById('address').required = true;
            document.getElementById('city').required = true;
            document.getElementById('area').required = true;
        } else {
            deliveryInfo.classList.remove('active');
            deliveryFeeRow.style.display = 'none';
            
            // إزالة متطلبات حقول التوصيل
            document.getElementById('address').required = false;
            document.getElementById('city').required = false;
            document.getElementById('area').required = false;
        }
        
        // إعادة حساب الإجمالي
        updateTotal();
    }

    // إعادة حساب الإجمالي
    function updateTotal() {
        const selectedOrderType = document.querySelector('input[name="orderType"]:checked').value;
        const subtotal = parseFloat(document.querySelector('.total-row span:last-child').textContent.replace('$', ''));
        const deliveryFee = selectedOrderType === 'delivery' ? 4.99 : 0;
        const taxRate = 0.14;
        const taxAmount = subtotal * taxRate;
        const grandTotal = subtotal + deliveryFee + taxAmount;
        
        // تحديث زر الطلب
        placeOrderBtn.innerHTML = `
            <i class="fas fa-shopping-bag"></i>
            Place Order - $${grandTotal.toFixed(2)}
        `;
    }

    // إضافة مستمعي الأحداث لأزرار نوع الطلب
    orderTypeRadios.forEach(radio => {
        radio.addEventListener('change', toggleDeliveryInfo);
    });

    // التحقق من صحة النموذج
    function validateForm() {
        const requiredFields = document.querySelectorAll('input[required], select[required]');
        let isValid = true;
        let firstInvalidField = null;

        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                field.classList.add('error');
                if (!firstInvalidField) {
                    firstInvalidField = field;
                }
            } else {
                field.classList.remove('error');
            }
        });

        // التحقق من صحة البريد الإلكتروني
        const email = document.getElementById('email');
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (email.value && !emailPattern.test(email.value)) {
            isValid = false;
            email.classList.add('error');
            if (!firstInvalidField) {
                firstInvalidField = email;
            }
        }

        // التحقق من صحة رقم الهاتف
        const phone = document.getElementById('phone');
        const phonePattern = /^(\+20|0)?1[0-9]{9}$/;
        if (phone.value && !phonePattern.test(phone.value.replace(/\s/g, ''))) {
            isValid = false;
            phone.classList.add('error');
            if (!firstInvalidField) {
                firstInvalidField = phone;
            }
        }

        if (!isValid && firstInvalidField) {
            firstInvalidField.focus();
            firstInvalidField.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        return isValid;
    }

    // معالجة إرسال النموذج
    checkoutForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // التحقق من صحة النموذج
        if (!validateForm()) {
            showNotification('يرجى ملء جميع الحقول المطلوبة بشكل صحيح', 'error');
            return;
        }

        // التحقق من وجود عناصر في السلة
        const cartItems = document.querySelectorAll('.cart-item-card');
        if (cartItems.length === 0) {
            showNotification('السلة فارغة! يرجى إضافة عناصر من القائمة', 'error');
            return;
        }

        // عرض مؤشر التحميل
        loadingOverlay.style.display = 'flex';
        placeOrderBtn.disabled = true;
        placeOrderBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري معالجة الطلب...';

        // إرسال النموذج
        const formData = new FormData(checkoutForm);
        
        fetch('process_checkout.php', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('حدث خطأ في الخادم');
            }
            return response.json();
        })
        .then(data => {
            // إخفاء مؤشر التحميل
            loadingOverlay.style.display = 'none';
            
            if (data.status === 'success') {
                // عرض رسالة نجاح
                showNotification('تم تأكيد الطلب بنجاح!', 'success');
                
                // إعادة توجيه إلى صفحة الشكر
                setTimeout(() => {
                    window.location.href = data.redirect_url || 'thankyou.php?order_id=' + data.order_id;
                }, 1500);
            } else {
                // عرض رسالة خطأ
                showNotification(data.message || 'حدث خطأ في معالجة الطلب', 'error');
                placeOrderBtn.disabled = false;
                placeOrderBtn.innerHTML = '<i class="fas fa-shopping-bag"></i> إعادة المحاولة';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            loadingOverlay.style.display = 'none';
            placeOrderBtn.disabled = false;
            placeOrderBtn.innerHTML = '<i class="fas fa-shopping-bag"></i> إعادة المحاولة';
            showNotification('حدث خطأ في الاتصال. يرجى المحاولة مرة أخرى', 'error');
        });
    });

    // عرض الإشعارات
    function showNotification(message, type = 'info') {
        // إزالة الإشعارات السابقة
        const existingNotification = document.querySelector('.notification');
        if (existingNotification) {
            existingNotification.remove();
        }

        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        
        let iconClass = 'info-circle';
        if (type === 'error') iconClass = 'exclamation-triangle';
        if (type === 'success') iconClass = 'check-circle';
        
        notification.innerHTML = `
            <i class="fas fa-${iconClass}"></i>
            <span>${message}</span>
            <button class="close-notification">&times;</button>
        `;

        document.body.appendChild(notification);

        // إضافة مستمع للإغلاق
        notification.querySelector('.close-notification').addEventListener('click', function() {
            notification.remove();
        });

        // إزالة الإشعار تلقائياً بعد 5 ثوانٍ
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }

    // إزالة رسائل الخطأ عند الكتابة
    document.querySelectorAll('input, select, textarea').forEach(field => {
        field.addEventListener('input', function() {
            this.classList.remove('error');
        });
    });

    // تنسيق رقم الهاتف
    document.getElementById('phone').addEventListener('input', function() {
        let value = this.value.replace(/\D/g, '');
        if (value.startsWith('20')) {
            value = '+' + value;
        } else if (value.startsWith('1') && value.length <= 10) {
            value = '+20' + value;
        }
        this.value = value;
    });

    // تهيئة الصفحة
    toggleDeliveryInfo();
});

// Remove notification on click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('close-notification')) {
        e.target.parentElement.remove();
    }
});

// Handle form field focus/blur for better UX
document.addEventListener('DOMContentLoaded', function() {
    const formFields = document.querySelectorAll('input, select, textarea');
    
    formFields.forEach(field => {
        field.addEventListener('focus', function() {
            this.classList.remove('error');
        });
        
        field.addEventListener('blur', function() {
            if (this.required && !this.value.trim()) {
                this.classList.add('error');
            }
        });
    });
});

function handleLivePreview(input) {
    const file = input.files[0];
    if (!file) return;

    if (!file.type.startsWith('image/')) {
        showNotification('Please select an image file', 'error');
        return;
    }

    const reader = new FileReader();
    reader.onload = function(e) {
        const previewImage = document.getElementById('previewImage');
        const fileName = document.getElementById('fileName');
        const filePreview = document.getElementById('filePreview');
        const uploadArea = document.getElementById('fileUploadArea');

        if (previewImage && fileName && filePreview && uploadArea) {
            previewImage.src = e.target.result;
            fileName.textContent = file.name;
            uploadArea.style.display = 'none';
            filePreview.style.display = 'flex';
        }
    };
    reader.readAsDataURL(file);
}


console.log(JSON.parse(localStorage.getItem('cart')));
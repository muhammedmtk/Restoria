// Order Confirmation JavaScript Functions

/**
 * Print the order confirmation page
 */
function printOrder() {
    // Add a small delay to ensure styles are loaded
    setTimeout(() => {
        window.print();
    }, 100);
}

/**
 * Navigate back to home page
 */
function goHome() {
    // Update this path to match your actual home page location
    window.location.href = '/Finalproject/restaurantproject/menu/index.php';
}

/**
 * Initialize page animations and interactions
 */
document.addEventListener('DOMContentLoaded', function() {
    // Add smooth scroll behavior
    document.documentElement.style.scrollBehavior = 'smooth';
    
    // Add loading animation to buttons
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('click', function() {
            // Add loading state
            const originalText = this.innerHTML;
            this.style.opacity = '0.7';
            this.style.pointerEvents = 'none';
            
            // Reset after a short delay (for visual feedback)
            setTimeout(() => {
                this.style.opacity = '1';
                this.style.pointerEvents = 'auto';
            }, 200);
        });
    });
    
    // Add hover effects to cards
    const cards = document.querySelectorAll('.order-card, .items-card, .total-card, .qr-card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-4px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
    
    // Add click animation to items
    const items = document.querySelectorAll('.item');
    items.forEach(item => {
        item.addEventListener('click', function() {
            this.style.transform = 'scale(0.98)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 150);
        });
    });
    
    // Auto-hide success message after some time (optional)
    const successHeader = document.querySelector('.success-header');
    if (successHeader) {
        // Add a subtle pulse animation to the success icon
        const successIcon = document.querySelector('.success-icon');
        if (successIcon) {
            setInterval(() => {
                successIcon.style.transform = 'scale(1.05)';
                setTimeout(() => {
                    successIcon.style.transform = 'scale(1)';
                }, 200);
            }, 3000);
        }
    }
    
    // Add keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + P for print
        if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
            e.preventDefault();
            printOrder();
        }
        
        // Escape key to go home
        if (e.key === 'Escape') {
            goHome();
        }
    });
    
    // Add copy order number functionality
    const orderNumber = document.querySelector('.order-number');
    if (orderNumber) {
        orderNumber.style.cursor = 'pointer';
        orderNumber.title = 'Click to copy order number';
        
        orderNumber.addEventListener('click', function() {
            const orderNum = this.textContent.replace('#', '');
            
            // Try to copy to clipboard
            if (navigator.clipboard) {
                navigator.clipboard.writeText(orderNum).then(() => {
                    showToast('Order number copied to clipboard!');
                }).catch(() => {
                    fallbackCopyTextToClipboard(orderNum);
                });
            } else {
                fallbackCopyTextToClipboard(orderNum);
            }
        });
    }
});

/**
 * Fallback function for copying text to clipboard
 */
function fallbackCopyTextToClipboard(text) {
    const textArea = document.createElement("textarea");
    textArea.value = text;
    
    // Avoid scrolling to bottom
    textArea.style.top = "0";
    textArea.style.left = "0";
    textArea.style.position = "fixed";
    
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    
    try {
        const successful = document.execCommand('copy');
        if (successful) {
            showToast('Order number copied to clipboard!');
        } else {
            showToast('Failed to copy order number');
        }
    } catch (err) {
        showToast('Failed to copy order number');
    }
    
    document.body.removeChild(textArea);
}

/**
 * Show a toast notification
 */
function showToast(message) {
    // Create toast element
    const toast = document.createElement('div');
    toast.textContent = message;
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: hsl(142, 76%, 36%);
        color: white;
        padding: 12px 20px;
        border-radius: 8px;
        font-family: 'DM Sans', sans-serif;
        font-weight: 500;
        z-index: 1000;
        opacity: 0;
        transform: translateY(-20px);
        transition: all 0.3s ease;
        box-shadow: 0 4px 16px hsla(142, 76%, 36%, 0.3);
    `;
    
    document.body.appendChild(toast);
    
    // Animate in
    setTimeout(() => {
        toast.style.opacity = '1';
        toast.style.transform = 'translateY(0)';
    }, 100);
    
    // Remove after 3 seconds
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-20px)';
        setTimeout(() => {
            document.body.removeChild(toast);
        }, 300);
    }, 3000);
}

/**
 * Handle window resize for responsive adjustments
 */
window.addEventListener('resize', function() {
    // Adjust layout for mobile devices
    const isMobile = window.innerWidth <= 768;
    const actionButtons = document.querySelector('.action-buttons');
    
    if (actionButtons) {
        if (isMobile) {
            actionButtons.style.flexDirection = 'column';
        } else {
            actionButtons.style.flexDirection = 'row';
        }
    }
});

/**
 * Add smooth transitions when page loads
 */
window.addEventListener('load', function() {
    document.body.style.opacity = '1';
    
    // Stagger animation for cards
    const cards = document.querySelectorAll('.order-card, .items-card, .total-card, .qr-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.6s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 200 + (index * 100));
    });
});
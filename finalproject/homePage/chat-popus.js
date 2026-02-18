// Chat Popup JavaScript
class ChatPopup {
    constructor() {
        this.init();
        this.checkForNewMessages();
        this.startMessagePolling();
    }

    init() {
        this.createChatPopup();
        this.bindEvents();
        this.showWelcomeAnimation();
    }

    createChatPopup() {
        const chatHTML = `
            <div class="chat-popup-container" id="chatPopup">
                <div class="chat-tooltip">Need help? Chat with us!</div>
                <div class="chat-icon" id="chatIcon">
                    <i class="fas fa-comments"></i>
                    <div class="notification-badge" id="notificationBadge" style="display: none;">!</div>
                </div>
            </div>

            <div class="chat-modal" id="chatModal">
                <div class="chat-modal-content">
                    <div class="chat-modal-header">
                        <h3>
                            <i class="fas fa-headset"></i>
                            Customer Support
                        </h3>
                        <button class="close-modal" id="closeModal">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="welcome-message">
                        <p class="greeting">👋 Hello! Welcome to Restoria</p>
                        <p class="help-text">Can I help you with anything today?</p>
                        <p class="help-text">If you need anything, you can contact our admin!</p>
                    </div>
                    <div class="chat-modal-body">
                        <iframe id="chatFrame" src="" style="display: none;"></iframe>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', chatHTML);
    }

    bindEvents() {
        const chatIcon = document.getElementById('chatIcon');
        const chatModal = document.getElementById('chatModal');
        const closeModal = document.getElementById('closeModal');
        const chatFrame = document.getElementById('chatFrame');

        chatIcon.addEventListener('click', () => {
            this.openChat();
        });

        closeModal.addEventListener('click', () => {
            this.closeChat();
        });

        chatModal.addEventListener('click', (e) => {
            if (e.target === chatModal) {
                this.closeChat();
            }
        });

        // ESC key to close modal
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && chatModal.classList.contains('active')) {
                this.closeChat();
            }
        });
    }

    openChat() {
        const chatModal = document.getElementById('chatModal');
        const chatFrame = document.getElementById('chatFrame');
        const notificationBadge = document.getElementById('notificationBadge');
        
        // Hide notification badge when opening chat
        notificationBadge.style.display = 'none';
        
        // Set iframe source and show it
        chatFrame.src = '/Finalproject/restaurantproject/admin/messages.php';
        chatFrame.style.display = 'block';
        
        // Show modal
        chatModal.classList.add('active');
        document.body.style.overflow = 'hidden';

        // Add loading animation
        this.showLoadingState();
        
        chatFrame.onload = () => {
            this.hideLoadingState();
        };
    }

    closeChat() {
        const chatModal = document.getElementById('chatModal');
        const chatFrame = document.getElementById('chatFrame');
        
        chatModal.classList.remove('active');
        document.body.style.overflow = 'auto';
        
        // Clear iframe after animation
        setTimeout(() => {
            chatFrame.src = '';
            chatFrame.style.display = 'none';
        }, 300);
    }

    showLoadingState() {
        const welcomeMessage = document.querySelector('.welcome-message');
        welcomeMessage.innerHTML = `
            <p class="greeting">
                <i class="fas fa-spinner fa-spin"></i> Loading chat...
            </p>
            <p class="help-text">Please wait a moment</p>
        `;
    }

    hideLoadingState() {
        const welcomeMessage = document.querySelector('.welcome-message');
        welcomeMessage.style.display = 'none';
    }

    showWelcomeAnimation() {
        // Show popup after 3 seconds with a bounce animation
        setTimeout(() => {
            const chatIcon = document.getElementById('chatIcon');
            chatIcon.style.animation = 'bounce 0.6s ease-in-out 3';
        }, 3000);
    }

    checkForNewMessages() {
        // Check if user is logged in and has new messages
        fetch('/Finalproject/restaurantproject/admin/check_messages.php')
            .then(response => response.json())
            .then(data => {
                if (data.hasNewMessages) {
                    this.showNotification();
                }
            })
            .catch(error => {
                console.log('Message check failed:', error);
            });
    }

    startMessagePolling() {
        // Check for new messages every 30 seconds
        setInterval(() => {
            this.checkForNewMessages();
        }, 30000);
    }

    showNotification() {
        const notificationBadge = document.getElementById('notificationBadge');
        notificationBadge.style.display = 'flex';
        
        // Add extra attention animation
        const chatIcon = document.getElementById('chatIcon');
        chatIcon.style.animation = 'pulse 1s infinite, bounce 0.6s ease-in-out 2';
    }
}

// Initialize chat popup when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new ChatPopup();
});

// Auto-show chat popup for first-time visitors
if (!localStorage.getItem('chatPopupShown')) {
    setTimeout(() => {
        const tooltip = document.querySelector('.chat-tooltip');
        if (tooltip) {
            tooltip.style.opacity = '1';
            tooltip.style.visibility = 'visible';
            
            setTimeout(() => {
                tooltip.style.opacity = '0';
                tooltip.style.visibility = 'hidden';
            }, 4000);
        }
        localStorage.setItem('chatPopupShown', 'true');
    }, 5000);
}
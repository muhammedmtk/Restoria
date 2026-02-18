// Beautiful Notification System
class NotificationSystem {
    constructor() {
        this.notifications = [];
        this.container = null;
        this.init();
    }

    init() {
        // Create notification container
        this.container = document.createElement('div');
        this.container.id = 'notification-container';
        this.container.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 10000;
            pointer-events: none;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        `;
        
        const notificationWrapper = document.createElement('div');
        notificationWrapper.id = 'notification-wrapper';
        notificationWrapper.style.cssText = `
            display: flex;
            flex-direction: column;
            gap: 16px;
            max-width: 400px;
            width: 100%;
        `;
        
        this.container.appendChild(notificationWrapper);
        document.body.appendChild(this.container);
        
        // Add CSS styles
        this.addStyles();
    }

    addStyles() {
        const style = document.createElement('style');
        style.textContent = `
            .notification-card {
                pointer-events: auto;
                background: hsla(210, 4%, 9%, 1);
                border-radius: 16px;
                box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
                border: 2px solid;
                backdrop-filter: blur(10px);
                overflow: hidden;
                transform: translateY(20px) scale(0.95);
                opacity: 0;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                position: relative;
                max-width: 400px;
                width: 100%;
                font-family: 'DM Sans', sans-serif;
            }

            .notification-card.show {
                transform: translateY(0) scale(1);
                opacity: 1;
            }

            .notification-card.hide {
                transform: translateY(-10px) scale(0.95);
                opacity: 0;
            }

            .notification-card.success {
                border-color: hsl(38, 61%, 73%);
                background: hsla(210, 4%, 9%, 1);
            }

            .notification-card.error {
                border-color: #ef4444;
                background: hsla(210, 4%, 9%, 1);
            }

            .notification-card.info {
                border-color: #3b82f6;
                background: hsla(210, 4%, 9%, 1);
            }

            .notification-card.warning {
                border-color: #f59e0b;
                background: hsla(210, 4%, 9%, 1);
            }

            .notification-content {
                padding: 24px;
                display: flex;
                align-items: flex-start;
                gap: 16px;
                position: relative;
            }

            .notification-icon {
                flex-shrink: 0;
                width: 24px;
                height: 24px;
                margin-top: 2px;
            }

            .notification-icon.success {
                color: hsl(38, 61%, 73%);
            }

            .notification-icon.error {
                color: #ef4444;
            }

            .notification-icon.info {
                color: #3b82f6;
            }

            .notification-icon.warning {
                color: #f59e0b;
            }

            .notification-text {
                flex: 1;
                min-width: 0;
            }

            .notification-title {
                font-size: 18px;
                font-weight: 600;
                color: hsl(38, 61%, 73%);
                margin: 0 0 8px 0;
                line-height: 1.4;
                font-family: 'DM Sans', sans-serif;
            }

            .notification-message {
                font-size: 14px;
                color: hsl(38, 61%, 73%);
                margin: 0;
                line-height: 1.5;
                font-family: 'DM Sans', sans-serif;
            }

            .notification-close {
                flex-shrink: 0;
                width: 20px;
                height: 20px;
                border: none;
                background: none;
                cursor: pointer;
                color: hsl(38, 61%, 73%);
                padding: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 50%;
                transition: all 0.2s ease;
            }

            .notification-close:hover {
                background: rgba(255, 255, 255, 0.1);
                color: hsl(38, 61%, 83%);
            }

            .notification-progress {
                position: absolute;
                bottom: 0;
                left: 0;
                right: 0;
                height: 3px;
                background: rgba(255, 255, 255, 0.1);
                overflow: hidden;
            }

            .notification-progress-bar {
                height: 100%;
                width: 100%;
                transform: translateX(-100%);
                transition: transform linear;
            }

            .notification-progress-bar.success {
                background: hsl(38, 61%, 73%);
            }

            .notification-progress-bar.error {
                background: #ef4444;
            }

            .notification-progress-bar.info {
                background: #3b82f6;
            }

            .notification-progress-bar.warning {
                background: #f59e0b;
            }

            .notification-background-animation {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: linear-gradient(45deg, transparent 30%, rgba(255, 255, 255, 0.05) 50%, transparent 70%);
                transform: translateX(-100%);
                animation: shimmer 2s infinite;
            }

            @keyframes shimmer {
                0% { transform: translateX(-100%); }
                100% { transform: translateX(100%); }
            }

            @media (max-width: 480px) {
                #notification-container {
                    padding: 16px;
                }
                
                .notification-card {
                    max-width: none;
                }
                
                .notification-content {
                    padding: 20px;
                }
                
                .notification-title {
                    font-size: 16px;
                }
            }
        `;
        document.head.appendChild(style);
    }

    show(type, title, message, duration = 4000) {
        const id = Date.now() + Math.random();
        const notification = this.createNotification(id, type, title, message, duration);
        
        this.notifications.push({ id, element: notification, duration });
        document.getElementById('notification-wrapper').appendChild(notification);
        
        // Trigger show animation
        setTimeout(() => {
            notification.classList.add('show');
        }, 50);
        
        // Auto remove
        if (duration > 0) {
            setTimeout(() => {
                this.remove(id);
            }, duration);
        }
        
        return id;
    }

    createNotification(id, type, title, message, duration) {
        const notification = document.createElement('div');
        notification.className = `notification-card ${type}`;
        notification.dataset.id = id;
        
        const icons = {
            success: `<svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>`,
            error: `<svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>`,
            info: `<svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>`,
            warning: `<svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>`
        };
        
        notification.innerHTML = `
            <div class="notification-background-animation"></div>
            <div class="notification-content">
                <div class="notification-icon ${type}">
                    ${icons[type] || icons.info}
                </div>
                <div class="notification-text">
                    <h3 class="notification-title">${title}</h3>
                    <p class="notification-message">${message}</p>
                </div>
                <button class="notification-close" onclick="notificationSystem.remove(${id})">
                    <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                    </svg>
                </button>
            </div>
            ${duration > 0 ? `
                <div class="notification-progress">
                    <div class="notification-progress-bar ${type}" style="transition-duration: ${duration}ms; transform: translateX(0);"></div>
                </div>
            ` : ''}
        `;
        
        return notification;
    }

    remove(id) {
        const notification = document.querySelector(`[data-id="${id}"]`);
        if (notification) {
            notification.classList.add('hide');
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
                this.notifications = this.notifications.filter(n => n.id !== id);
            }, 300);
        }
    }

    success(title, message, duration = 4000) {
        return this.show('success', title, message, duration);
    }

    error(title, message, duration = 5000) {
        return this.show('error', title, message, duration);
    }

    info(title, message, duration = 4000) {
        return this.show('info', title, message, duration);
    }

    warning(title, message, duration = 4000) {
        return this.show('warning', title, message, duration);
    }

    clear() {
        this.notifications.forEach(notification => {
            this.remove(notification.id);
        });
    }
}

// Initialize notification system
const notificationSystem = new NotificationSystem();

// Global functions for easy access
window.showNotification = {
    success: (title, message, duration) => notificationSystem.success(title, message, duration),
    error: (title, message, duration) => notificationSystem.error(title, message, duration),
    info: (title, message, duration) => notificationSystem.info(title, message, duration),
    warning: (title, message, duration) => notificationSystem.warning(title, message, duration)
};

// Global variables
let currentRating = 0;
let wheelSpinning = false;
let lastSpinDate = null;

// Initialize the page
document.addEventListener('DOMContentLoaded', function() {
    initializeSpinWheel();
    checkSpinAvailability();
    initializeStarRating(); // استدعاء الدالة
    initializePhotoUpload();
    animateCounters();
});

// Animate number counters
function animateCounters() {
    const counters = document.querySelectorAll('.points-value');
    counters.forEach(counter => {
        const target = parseInt(counter.textContent);
        const increment = target / 50;
        let current = 0;
        
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                counter.textContent = target;
                clearInterval(timer);
            } else {
                counter.textContent = Math.floor(current);
            }
        }, 20);
    });
}

// Initialize spin wheel
function initializeSpinWheel() {
    const canvas = document.getElementById('wheelCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    
    const segments = [
        { text: '50 Points', color: '#FF6B6B', value: 50 },
        { text: '100 Points', color: '#4ECDC4', value: 100 },
        { text: '25 Points', color: '#45B7D1', value: 25 },
        { text: '150 Points', color: '#96CEB4', value: 150 },
        { text: '75 Points', color: '#FFEAA7', value: 75 },
        { text: 'Try Again', color: '#DDA0DD', value: 0 },
        { text: '200 Points', color: '#FD79A8', value: 200 },
        { text: '30 Points', color: '#FDCB6E', value: 30 }
    ];
    
    function drawWheel() {
        const centerX = canvas.width / 2;
        const centerY = canvas.height / 2;
        const radius = 140;
        
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        
        segments.forEach((segment, index) => {
            const startAngle = (index * 2 * Math.PI) / segments.length;
            const endAngle = ((index + 1) * 2 * Math.PI) / segments.length;
            
            ctx.beginPath();
            ctx.moveTo(centerX, centerY);
            ctx.arc(centerX, centerY, radius, startAngle, endAngle);
            ctx.closePath();
            ctx.fillStyle = segment.color;
            ctx.fill();
            ctx.strokeStyle = '#fff';
            ctx.lineWidth = 2;
            ctx.stroke();
            
            ctx.save();
            ctx.translate(centerX, centerY);
            ctx.rotate(startAngle + (endAngle - startAngle) / 2);
            ctx.textAlign = 'center';
            ctx.fillStyle = '#fff';
            ctx.font = 'bold 12px Arial';
            ctx.fillText(segment.text, radius * 0.7, 5);
            ctx.restore();
        });
    }
    
    drawWheel();
    window.wheelSegments = segments;
}

// Check if user can spin today
function checkSpinAvailability() {
    fetch('check_spin.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' }
    })
    .then(response => response.json())
    .then(data => {
        const spinButton = document.getElementById('spinButton');
        const spinStatus = document.getElementById('spinStatus');
        const lastSpin = document.getElementById('lastSpin');
        
        if (data.canSpin) {
            spinButton.disabled = false;
            spinStatus.textContent = 'You can spin today!';
            spinStatus.style.color = '#4ECDC4';
        } else {
            spinButton.disabled = true;
            spinStatus.textContent = 'Come back tomorrow for another spin!';
            spinStatus.style.color = '#FF6B6B';
            if (data.lastSpinDate) lastSpin.textContent = `Last spin: ${data.lastSpinDate}`;
        }
    })
    .catch(error => console.error('Error checking spin availability:', error));
}

// Spin wheel function
function spinWheel() {
    if (wheelSpinning) return;
    
    const spinButton = document.getElementById('spinButton');
    const canvas = document.getElementById('wheelCanvas');
    
    wheelSpinning = true;
    spinButton.disabled = true;
    spinButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> SPINNING...';
    
    const spinDuration = 3000 + Math.random() * 2000;
    const finalAngle = Math.random() * 360 + 1440;
    let startTime = null;
    let startAngle = 0;
    
    function animate(currentTime) {
        if (!startTime) startTime = currentTime;
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / spinDuration, 1);
        const easeOut = 1 - Math.pow(1 - progress, 3);
        const currentAngle = startAngle + (finalAngle * easeOut);
        
        canvas.style.transform = `rotate(${currentAngle}deg)`;
        
        if (progress < 1) requestAnimationFrame(animate);
        else {
            const normalizedAngle = (360 - (currentAngle % 360)) % 360;
            const segmentAngle = 360 / window.wheelSegments.length;
            const winningIndex = Math.floor(normalizedAngle / segmentAngle);
            const winningSegment = window.wheelSegments[winningIndex];
            
            fetch('spin_wheel.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ result: winningSegment.value, segment: winningSegment.text })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showSpinResult(winningSegment);
                    updatePointsDisplay(data.newPoints);
                } else {
                    showNotification.error('Spin Error', 'Error processing spin result');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification.error('Spin Error', 'Error processing spin result');
            });
            
            wheelSpinning = false;
            spinButton.innerHTML = '<i class="fas fa-sync-alt"></i> SPIN NOW';
            checkSpinAvailability();
        }
    }
    
    requestAnimationFrame(animate);
}

// Show spin result modal
function showSpinResult(segment) {
    const modal = document.getElementById('spinResultModal');
    const title = document.getElementById('spinResultTitle');
    const message = document.getElementById('spinResultMessage');
    
    if (segment.value > 0) {
        title.textContent = `You Won ${segment.value} Points!`;
        message.textContent = `Congratulations! ${segment.value} points have been added to your account.`;
    } else {
        title.textContent = 'Try Again Tomorrow!';
        message.textContent = 'Better luck next time! Come back tomorrow for another spin.';
    }
    
    modal.style.display = 'flex';
}

// Initialize star rating
function initializeStarRating() {
    const stars = document.querySelectorAll('#starRating .fas');
    
    stars.forEach((star, index) => {
        star.addEventListener('click', () => {
            currentRating = index + 1;
            updateStarDisplay();
        });
        
        star.addEventListener('mouseover', () => {
            highlightStars(index + 1);
        });
    });
    
    document.getElementById('starRating').addEventListener('mouseleave', () => {
        updateStarDisplay();
    });
}

function updateStarDisplay() {
    const stars = document.querySelectorAll('#starRating .fas');
    stars.forEach((star, index) => {
        if (index < currentRating) star.style.color = '#FFD700';
        else star.style.color = '#ddd';
    });
}

function highlightStars(rating) {
    const stars = document.querySelectorAll('#starRating .fas');
    stars.forEach((star, index) => {
        if (index < rating) star.style.color = '#FFD700';
        else star.style.color = '#ddd';
    });
}

// Initialize photo upload
function initializePhotoUpload() {
    const uploadArea = document.getElementById('uploadArea');
    const photoInput = document.getElementById('photoInput');
    
    if (!uploadArea || !photoInput) {
        console.error('uploadArea or photoInput not found');
        return;
    }

    uploadArea.addEventListener('click', () => {
        photoInput.click();
    });

    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadArea.style.backgroundColor = '#f0f0f0';
    });

    uploadArea.addEventListener('dragleave', () => {
        uploadArea.style.backgroundColor = '';
    });

    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadArea.style.backgroundColor = '';
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            photoInput.files = files;
            handlePhotoSelect();
        }
    });

    photoInput.addEventListener('change', handlePhotoSelect);
}

function handlePhotoSelect() {
    const photoInput = document.getElementById('photoInput');
    const uploadArea = document.getElementById('uploadArea');
    
    if (photoInput && photoInput.files.length > 0) {
        const file = photoInput.files[0];
        uploadArea.innerHTML = `
            <i class="fas fa-check-circle" style="color: #4ECDC4;"></i>
            <p>Photo selected: ${file.name}</p>
        `;
    }
}

// Modal functions
function openReviewModal() {
    document.getElementById('reviewModal').style.display = 'flex';
    initializeStarRating(); // تهيئة النجوم لما النافذة تفتح
}

// Modal functions
function openPhotoModal() {
    document.getElementById('photoModal').style.display = 'flex';
    // Reset upload area when opening modal
    const uploadArea = document.getElementById('uploadArea');
    if (uploadArea) {
        uploadArea.innerHTML = `
            <i class="fas fa-camera"></i>
            <p>Click to upload or drag and drop your photo</p>
        `;
    }
}

function openReferralModal() {
    document.getElementById('referralModal').style.display = 'flex';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    
    // إعادة تعيين النافذة المنبثقة للصورة عند الإغلاق
    if (modalId === 'photoModal') {
        const photoInput = document.getElementById('photoInput');
        const uploadArea = document.getElementById('uploadArea');
        const photoCaption = document.getElementById('photoCaption');
        
        if (photoInput) photoInput.value = '';
        if (photoCaption) photoCaption.value = '';
        if (uploadArea) {
            uploadArea.innerHTML = `
                <i class="fas fa-camera"></i>
                <p>Click to upload or drag and drop your photo</p>
            `;
        }
    }
}

// Submit review
function submitReview() {
    const reviewText = document.getElementById('reviewText').value;
    
    if (currentRating === 0) {
        showNotification.warning('Rating Required', 'Please select a rating before submitting your review');
        return;
    }
    
    if (reviewText.trim() === '') {
        showNotification.warning('Review Required', 'Please write a review before submitting');
        return;
    }
    
    fetch('submit_review.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ rating: currentRating, review: reviewText })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification.success('Review Submitted!', 'Review submitted successfully! You earned 100 points.');
            updatePointsDisplay(data.newPoints);
            closeModal('reviewModal');
            document.getElementById('reviewText').value = '';
            currentRating = 0;
            updateStarDisplay();
        } else {
            showNotification.error('Submission Failed', data.message || 'Error submitting review');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification.error('Network Error', 'Error submitting review. Please try again.');
    });
}

function refreshLoyaltyData() {
    fetch('get_loyalty_data.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ user_id: window.loyaltyInitialData.userId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updatePointsDisplay(data.currentPoints);
            document.getElementById('totalEarned').textContent = data.totalEarned;
            document.getElementById('totalRedeemed').textContent = data.totalRedeemed;
            document.querySelector('#userLevel').textContent = `${data.userLevel} Member`;
            document.getElementById('progressFill').style.width = `${Math.min(100, Math.round((data.progressToNext / data.nextLevelRequirement) * 100))}%`;
            document.querySelector('.progress-info span:nth-child(1)').textContent = `${data.userLevel} Member`;
            document.querySelector('.progress-info span:nth-child(2)').textContent = `${data.progressToNext} / ${data.nextLevelRequirement} points to ${data.userLevel === 'Platinum' ? 'Max' : 'Next Level'}`;
        }
    });
}

// Submit photo - الحل الأساسي للمشكلة
function submitPhoto() {
    // استخدام getElementById مباشرة بدلاً من البحث داخل photoModal
    const photoInput = document.getElementById('photoInput');
    const caption = document.getElementById('photoCaption')?.value || '';

    // التحقق من وجود العنصر أولاً
    if (!photoInput) {
        showNotification.error('System Error', 'Photo input not found! Please contact support.');
        console.error('photoInput element not found');
        return;
    }

    // التحقق من وجود ملفات محددة
    if (!photoInput.files || photoInput.files.length === 0) {
        showNotification.warning('Photo Required', 'Please select a photo before submitting');
        console.log('No files selected. Files:', photoInput.files);
        return;
    }

    // إنشاء FormData وإضافة الصورة
    const formData = new FormData();
    formData.append('photo', photoInput.files[0]);
    formData.append('caption', caption);

    // إرسال الطلب
    fetch('upload_photo.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification.success('Photo Uploaded!', 'Photo uploaded successfully! You earned 75 points.');
            updatePointsDisplay(data.newPoints);
            closeModal('photoModal');
            
            // إعادة تعيين الحقول
            document.getElementById('photoCaption').value = '';
            photoInput.value = '';
            
            // إعادة تعيين upload area
            const uploadArea = document.getElementById('uploadArea');
            if (uploadArea) {
                uploadArea.innerHTML = `
                    <i class="fas fa-camera"></i>
                    <p>Click to upload or drag and drop your photo</p>
                `;
            }
        } else {
            showNotification.error('Upload Failed', data.error || 'Error uploading photo');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification.error('Network Error', 'Error uploading photo. Please try again.');
    });
}

function redeemReward(title, points) {
      const currentPoints = parseInt(document.getElementById('currentPoints').textContent);
      
      if (currentPoints < points) {
          showNotification.error('Insufficient Points', `You don't have enough points for this reward. You need ${points} points but only have ${currentPoints}.`);
          return;
      }
      
      // Direct redemption without confirmation
      fetch('redeem_reward.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ title: title, points: points })
      })
      .then(response => response.json())
      .then(data => {
          if (data.success) {
              // Show congratulations modal only
              document.getElementById('rewardTitle').textContent = title;
              document.getElementById('rewardMessage').textContent = 'Your reward has been redeemed successfully!';
              document.getElementById('rewardCode').textContent = data.code;
              document.getElementById('rewardModal').style.display = 'flex';
              updatePointsDisplay(data.newPoints);
              // No notification for success - only modal
          } else {
              showNotification.error('Redemption Failed', data.message || data.error || 'Error redeeming reward');
          }
      })
      .catch(error => {
          console.error('Error:', error);
          showNotification.error('Network Error', 'Error redeeming reward. Please try again.');
      });
  }

// Earn social points
function earnSocialPoints(platform, points) {
    let url = '';
    if (platform === 'facebook') url = 'https://facebook.com/yourrestaurant';
    else if (platform === 'instagram') url = 'https://instagram.com/yourrestaurant';
    
    window.open(url, '_blank');
    
    setTimeout(() => {
        fetch('earn_social_points.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ platform: platform, points: points })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification.success('Points Earned!', `Thank you for following us! You earned ${points} points.`);
                updatePointsDisplay(data.newPoints);
            } else {
                showNotification.error('Points Error', data.message || 'Error awarding points');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification.error('Network Error', 'Error awarding points. Please try again.');
        });
    }, 3000);
}

// Copy referral code
function copyReferralCode() {
    const referralCode = document.getElementById('referralCode');
    referralCode.select();
    document.execCommand('copy');
    
    const copyBtn = document.querySelector('.copy-btn');
    const originalText = copyBtn.innerHTML;
    copyBtn.innerHTML = '<i class="fas fa-check"></i>';
    copyBtn.style.backgroundColor = '#4ECDC4';
    
    showNotification.success('Code Copied!', 'Referral code copied to clipboard');
    
    setTimeout(() => {
        copyBtn.innerHTML = originalText;
        copyBtn.style.backgroundColor = '';
    }, 2000);
}

// Share referral
function shareReferral(platform) {
    const referralCode = document.getElementById('referralCode').value;
    const message = `Join our amazing restaurant loyalty program and earn points with every order! Use my referral code: ${referralCode}`;
    
    let url = '';
    if (platform === 'whatsapp') url = `https://wa.me/?text=${encodeURIComponent(message)}`;
    else if (platform === 'facebook') url = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(window.location.href)}&quote=${encodeURIComponent(message)}`;
    else if (platform === 'twitter') url = `https://twitter.com/intent/tweet?text=${encodeURIComponent(message)}`;
    
    window.open(url, '_blank');
    showNotification.info('Share Opened', `Sharing your referral code on ${platform.charAt(0).toUpperCase() + platform.slice(1)}`);
}

// Update points display
function updatePointsDisplay(newPoints) {
    document.getElementById('currentPoints').textContent = newPoints;
    window.loyaltyInitialData.currentPoints = newPoints;
}

// Event listeners
document.getElementById('spinButton').addEventListener('click', spinWheel);

// Close modals when clicking outside
window.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal')) e.target.style.display = 'none';
});
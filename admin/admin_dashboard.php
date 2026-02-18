<?php
session_start();
include('inc/connection.php');

// تأكد أن المستخدم هو أدمن فقط
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Register/login.php");
    exit();
}

// جلب إحصائيات سريعة
$total_items = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM menu_items"))['count'] ?? 0;
$total_orders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM orders"))['count'] ?? 0;
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'customer'"))['count'] ?? 0;
$total_employees = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'employee'"))['count'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard</title>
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
      overflow-x: hidden;
    }

    .container {
      display: flex;
      min-height: 100vh;
    }

    /* Sidebar Styles */
    .sidebar {
      width: 280px;
      background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
      padding: 0;
      height: 100vh;
      position: fixed;
      left: 0;
      top: 0;
      box-shadow: 4px 0 20px rgba(0, 0, 0, 0.3);
      transition: transform 0.3s ease;
      z-index: 1000;
    }

    .sidebar.collapsed {
      transform: translateX(-280px);
    }

    .sidebar-header {
      padding: 30px 25px;
      border-bottom: 1px solid hsla(210, 4%, 25%, 1);
      background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
      color: hsla(210, 4%, 9%, 1);
    }

    .sidebar-header h2 {
      font-size: 1.5em;
      font-weight: 700;
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .sidebar-header .admin-badge {
      background: hsla(210, 4%, 9%, 0.2);
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 0.7em;
      font-weight: 500;
    }

    .nav-menu {
      padding: 20px 0;
    }

    .nav-item {
      margin: 5px 15px;
    }

    .nav-link {
      display: flex;
      align-items: center;
      gap: 15px;
      color: hsl(38, 61%, 73%);
      text-decoration: none;
      padding: 15px 20px;
      border-radius: 12px;
      transition: all 0.3s ease;
      font-weight: 500;
      position: relative;
      overflow: hidden;
    }

    .nav-link::before {
      content: '';
      position: absolute;
      left: 0;
      top: 0;
      width: 0;
      height: 100%;
      background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
      transition: width 0.3s ease;
      z-index: -1;
    }

    .nav-link:hover::before {
      width: 100%;
    }

    .nav-link:hover {
      color: hsla(210, 4%, 9%, 1);
      transform: translateX(8px);
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    }

    .nav-link i {
      font-size: 1.1em;
      width: 20px;
      text-align: center;
    }

    .homepage-link {
      background: linear-gradient(135deg, #28a745, #20c997);
      color: white !important;
      margin-bottom: 15px;
    }

    .homepage-link:hover {
      background: linear-gradient(135deg, #20c997, #17a2b8);
      transform: translateY(-2px);
    }

    .logout-section {
      position: absolute;
      bottom: 20px;
      left: 15px;
      right: 15px;
    }

    .logout-link {
      background: linear-gradient(135deg, #dc3545, #c82333);
      color: white !important;
      justify-content: center;
    }

    .logout-link:hover {
      background: linear-gradient(135deg, #c82333, #bd2130);
      transform: translateY(-2px);
    }

    /* Main Content */
    .main-content {
      flex: 1;
      margin-left: 280px;
      padding: 30px;
      transition: margin-left 0.3s ease;
    }

    .main-content.expanded {
      margin-left: 0;
    }

    /* Header */
    .main-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 40px;
      flex-wrap: wrap;
      gap: 20px;
    }

    .welcome-section h1 {
      font-size: 2.5em;
      font-weight: 700;
      background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      margin-bottom: 8px;
    }

    .welcome-section p {
      opacity: 0.8;
      font-size: 1.1em;
    }

    .header-actions {
      display: flex;
      gap: 15px;
      align-items: center;
    }

    .toggle-sidebar {
      background: hsla(210, 4%, 15%, 1);
      border: 1px solid hsl(38, 61%, 73%);
      color: hsl(38, 61%, 73%);
      padding: 12px;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.3s ease;
      display: none;
    }

    .toggle-sidebar:hover {
      background: hsl(38, 61%, 73%);
      color: hsla(210, 4%, 9%, 1);
    }

    .time-display {
      background: hsla(210, 4%, 15%, 1);
      padding: 12px 20px;
      border-radius: 8px;
      border: 1px solid hsl(38, 61%, 73%);
      font-weight: 500;
    }

    /* Stats Grid */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 25px;
      margin-bottom: 40px;
    }

    .stat-card {
      background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
      padding: 30px;
      border-radius: 15px;
      border: 1px solid hsla(210, 4%, 25%, 1);
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }

    .stat-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
    }

    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
      border-color: hsl(38, 61%, 73%);
    }

    .stat-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 15px;
    }

    .stat-icon {
      width: 50px;
      height: 50px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5em;
      background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
      color: hsla(210, 4%, 9%, 1);
    }

    .stat-number {
      font-size: 2.5em;
      font-weight: 700;
      color: hsl(38, 61%, 73%);
      margin-bottom: 5px;
    }

    .stat-label {
      opacity: 0.8;
      font-weight: 500;
    }

    /* Cards Grid */
    .cards-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
      gap: 25px;
      margin-bottom: 40px;
    }

    .card {
      background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
      padding: 30px;
      border-radius: 15px;
      border: 1px solid hsla(210, 4%, 25%, 1);
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }

    .card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
    }

    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
      border-color: hsl(38, 61%, 73%);
    }

    .card h3 {
      font-size: 1.4em;
      margin-bottom: 15px;
      color: hsl(38, 61%, 73%);
      font-weight: 600;
    }

    .card p {
      line-height: 1.6;
      opacity: 0.9;
      margin-bottom: 20px;
    }

    .quick-links {
      list-style: none;
    }

    .quick-links li {
      margin-bottom: 12px;
    }

    .quick-links a {
      color: hsl(38, 61%, 73%);
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 15px;
      border-radius: 8px;
      transition: all 0.3s ease;
      border: 1px solid transparent;
    }

    .quick-links a:hover {
      background: hsla(210, 4%, 20%, 1);
      border-color: hsl(38, 61%, 73%);
      transform: translateX(5px);
    }

    .quick-links i {
      width: 16px;
      text-align: center;
    }

    /* Recent Activity */
    .activity-item {
      display: flex;
      align-items: center;
      gap: 15px;
      padding: 15px;
      border-radius: 10px;
      margin-bottom: 10px;
      background: hsla(210, 4%, 18%, 1);
      transition: all 0.3s ease;
    }

    .activity-item:hover {
      background: hsla(210, 4%, 20%, 1);
      transform: translateX(5px);
    }

    .activity-icon {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
      color: hsla(210, 4%, 9%, 1);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.9em;
    }

    .activity-content h4 {
      font-size: 0.95em;
      margin-bottom: 4px;
      color: hsl(38, 61%, 73%);
    }

    .activity-content p {
      font-size: 0.85em;
      opacity: 0.7;
      margin: 0;
    }

    /* Responsive Design */
    @media (max-width: 1024px) {
      .toggle-sidebar {
        display: block;
      }

      .sidebar {
        transform: translateX(-280px);
      }

      .sidebar.open {
        transform: translateX(0);
      }

      .main-content {
        margin-left: 0;
      }

      .stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      }

      .cards-grid {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 768px) {
      .main-content {
        padding: 20px;
      }

      .main-header {
        flex-direction: column;
        align-items: flex-start;
      }

      .welcome-section h1 {
        font-size: 2em;
      }

      .stats-grid {
        grid-template-columns: 1fr;
      }

      .stat-card {
        padding: 20px;
      }

      .card {
        padding: 20px;
      }
    }

    /* Animations */
    @keyframes fadeInUp {
      from {
        opacity: 0;
        transform: translateY(30px);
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

    /* Loading Animation */
    .loading {
      display: inline-block;
      width: 20px;
      height: 20px;
      border: 3px solid hsla(210, 4%, 25%, 1);
      border-radius: 50%;
      border-top-color: hsl(38, 61%, 73%);
      animation: spin 1s ease-in-out infinite;
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    /* Overlay for mobile sidebar */
    .sidebar-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.5);
      z-index: 999;
      opacity: 0;
      visibility: hidden;
      transition: all 0.3s ease;
    }

    .sidebar-overlay.active {
      opacity: 1;
      visibility: visible;
    }
  </style>
</head>
<body>
  <div class="container">
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
      <div class="sidebar-header">
        <h2>
          <i class="fas fa-crown"></i>
          Admin Panel
          <span class="admin-badge">PRO</span>
        </h2>
      </div>

      <nav class="nav-menu">
        <div class="nav-item">
          <a href="/Finalproject/restaurantproject/finalproject/homepage/index.php" class="nav-link homepage-link">
            <i class="fas fa-home"></i>
            <span>Return to Homepage</span>
          </a>
        </div>
        <div class="nav-item">
          <a href="add_item.php" class="nav-link">
            <i class="fas fa-plus-circle"></i>
            <span>Add Product</span>
          </a>
        </div>
        <div class="nav-item">
          <a href="edit_items.php" class="nav-link">
            <i class="fas fa-edit"></i>
            <span>Edit Products</span>
          </a>
        </div>
        <div class="nav-item">
          <a href="/Finalproject/restaurantproject/Register/admin_register_user.php" class="nav-link">
            <i class="fas fa-user-plus"></i>
            <span>Add Employee</span>
          </a>
        </div>
        <div class="nav-item">
          <a href="view_orders.php" class="nav-link">
            <i class="fas fa-receipt"></i>
            <span>View Orders</span>
          </a>
        </div>
        <div class="nav-item">
          <a href="manage_rewards.php" class="nav-link">
            <i class="fas fa-gift"></i>
            <span>Manage Rewards</span>
          </a>
        </div>
        <div class="nav-item">
          <a href="view_user.php" class="nav-link">
            <i class="fas fa-users"></i>
            <span>View Users</span>
          </a>
        </div>
        <div class="nav-item">
          <a href="users_list_chat.php" class="nav-link">
            <i class="fas fa-comments"></i>
            <span>Chat with Users</span>
          </a>
        </div>
        <div class="nav-item">
          <a href="/Finalproject/restaurantproject/admin/dashboard_status.php" class="nav-link">
            <i class="fas fa-chart-bar"></i>
            <span>Dashboard Stats</span>
          </a>
        </div>
      </nav>

      <div class="logout-section">
        <a href="/Finalproject/restaurantproject/Register/login.php" class="nav-link logout-link">
          <i class="fas fa-sign-out-alt"></i>
          <span>Logout</span>
        </a>
      </div>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
      <header class="main-header">
        <div class="welcome-section">
          <h1>Welcome Back, Admin</h1>
          <p>Manage your restaurant with ease and efficiency</p>
        </div>
        <div class="header-actions">
          <button class="toggle-sidebar" id="toggleSidebar">
            <i class="fas fa-bars"></i>
          </button>
          <div class="time-display" id="currentTime">
            <i class="fas fa-clock"></i>
            <span id="timeText">Loading...</span>
          </div>
        </div>
      </header>

      <!-- Statistics Grid -->
      <div class="stats-grid">
        <div class="stat-card fade-in">
          <div class="stat-header">
            <div class="stat-icon">
              <i class="fas fa-utensils"></i>
            </div>
          </div>
          <div class="stat-number"><?= $total_items ?></div>
          <div class="stat-label">Menu Items</div>
        </div>

        <div class="stat-card fade-in">
          <div class="stat-header">
            <div class="stat-icon">
              <i class="fas fa-shopping-cart"></i>
            </div>
          </div>
          <div class="stat-number"><?= $total_orders ?></div>
          <div class="stat-label">Total Orders</div>
        </div>

        <div class="stat-card fade-in">
          <div class="stat-header">
            <div class="stat-icon">
              <i class="fas fa-users"></i>
            </div>
          </div>
          <div class="stat-number"><?= $total_users ?></div>
          <div class="stat-label">Customers</div>
        </div>

        <div class="stat-card fade-in">
          <div class="stat-header">
            <div class="stat-icon">
              <i class="fas fa-user-tie"></i>
            </div>
          </div>
          <div class="stat-number"><?= $total_employees ?></div>
          <div class="stat-label">Employees</div>
        </div>
      </div>

      <!-- Cards Grid -->
      <div class="cards-grid">
        <div class="card fade-in">
          <h3><i class="fas fa-tachometer-alt"></i> System Overview</h3>
          <p>This dashboard gives you full control over the restaurant system including menu items, orders, rewards, employees, and comprehensive analytics.</p>
          
          <div class="activity-item">
            <div class="activity-icon">
              <i class="fas fa-check"></i>
            </div>
            <div class="activity-content">
              <h4>System Status</h4>
              <p>All systems operational</p>
            </div>
          </div>
        </div>

        <div class="card fade-in">
          <h3><i class="fas fa-rocket"></i> Quick Actions</h3>
          <ul class="quick-links">
            <li>
              <a href="add_item.php">
                <i class="fas fa-plus"></i>
                <span>Add New Menu Item</span>
              </a>
            </li>
            <li>
              <a href="/Finalproject/restaurantproject/Register/admin_register_user.php">
                <i class="fas fa-user-plus"></i>
                <span>Register New Employee</span>
              </a>
            </li>
            <li>
              <a href="users_list_chat.php">
                <i class="fas fa-comments"></i>
                <span>Chat with Customers</span>
              </a>
            </li>
            <li>
              <a href="check_new_orders.php">
                <i class="fas fa-eye"></i>
                <span>Check New Orders</span>
              </a>
            </li>
            <li>
              <a href="view_analytics.php">
                <i class="fas fa-chart-line"></i>
                <span>View Analytics</span>
              </a>
            </li>
          </ul>
        </div>

        <div class="card fade-in">
          <h3><i class="fas fa-bell"></i> Recent Activity</h3>
          <div class="activity-item">
            <div class="activity-icon">
              <i class="fas fa-plus"></i>
            </div>
            <div class="activity-content">
              <h4>New Menu Item Added</h4>
              <p>2 hours ago</p>
            </div>
          </div>
          
          <div class="activity-item">
            <div class="activity-icon">
              <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="activity-content">
              <h4>New Order Received</h4>
              <p>5 hours ago</p>
            </div>
          </div>
          
          <div class="activity-item">
            <div class="activity-icon">
              <i class="fas fa-user"></i>
            </div>
            <div class="activity-content">
              <h4>New Customer Registered</h4>
              <p>1 day ago</p>
            </div>
          </div>
        </div>

        <div class="card fade-in">
          <h3><i class="fas fa-cog"></i> System Settings</h3>
          <p>Configure restaurant settings, manage user permissions, and customize the system according to your needs.</p>
          
          <ul class="quick-links">
            <li>
              <a href="/Finalproject/restaurantproject/loyalty_points/loyalty_points.php">
                <i class="fas fa-gift"></i>
                <span>Reward System</span>
              </a>
            </li>
            <li>
              <a href="manage_user.php">
                <i class="fas fa-users-cog"></i>
                <span>User Management</span>
              </a>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Sidebar Toggle Functionality
    const toggleSidebar = document.getElementById('toggleSidebar');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    toggleSidebar.addEventListener('click', () => {
      sidebar.classList.toggle('open');
      sidebarOverlay.classList.toggle('active');
    });

    sidebarOverlay.addEventListener('click', () => {
      sidebar.classList.remove('open');
      sidebarOverlay.classList.remove('active');
    });

    // Real-time Clock
    function updateTime() {
      const now = new Date();
      const timeString = now.toLocaleTimeString('en-US', {
        hour12: true,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
      });
      const dateString = now.toLocaleDateString('en-US', {
        weekday: 'short',
        month: 'short',
        day: 'numeric'
      });
      
      document.getElementById('timeText').textContent = `${dateString} ${timeString}`;
    }

    // Update time immediately and then every second
    updateTime();
    setInterval(updateTime, 1000);

    // Smooth scrolling for internal links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
          target.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
          });
        }
      });
    });

    // Add loading states to navigation links
    document.querySelectorAll('.nav-link').forEach(link => {
      link.addEventListener('click', function(e) {
        if (this.href && !this.href.includes('#')) {
          const icon = this.querySelector('i');
          const originalClass = icon.className;
          icon.className = 'loading';
          
          // Restore original icon after a short delay if navigation fails
          setTimeout(() => {
            icon.className = originalClass;
          }, 3000);
        }
      });
    });

    // Add hover effects to stat cards
    document.querySelectorAll('.stat-card').forEach(card => {
      card.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-8px) scale(1.02)';
      });
      
      card.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(-5px) scale(1)';
      });
    });

    // Animate numbers on page load
    function animateNumbers() {
      document.querySelectorAll('.stat-number').forEach(element => {
        const finalNumber = parseInt(element.textContent);
        let currentNumber = 0;
        const increment = finalNumber / 50;
        
        const timer = setInterval(() => {
          currentNumber += increment;
          if (currentNumber >= finalNumber) {
            element.textContent = finalNumber;
            clearInterval(timer);
          } else {
            element.textContent = Math.floor(currentNumber);
          }
        }, 30);
      });
    }

    // Start number animation when page loads
    window.addEventListener('load', () => {
      setTimeout(animateNumbers, 500);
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

    // Add ripple effect styles
    const style = document.createElement('style');
    style.textContent = `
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
    `;
    document.head.appendChild(style);

    // Apply ripple effect to buttons
    document.querySelectorAll('.nav-link, .toggle-sidebar').forEach(button => {
      button.style.position = 'relative';
      button.style.overflow = 'hidden';
      button.addEventListener('click', createRipple);
    });

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
      // Alt + M to toggle sidebar
      if (e.altKey && e.key === 'm') {
        e.preventDefault();
        toggleSidebar.click();
      }
      
      // Escape to close sidebar on mobile
      if (e.key === 'Escape') {
        sidebar.classList.remove('open');
        sidebarOverlay.classList.remove('active');
      }
    });

    // Add tooltip functionality
    function addTooltips() {
      document.querySelectorAll('[title]').forEach(element => {
        element.addEventListener('mouseenter', function(e) {
          const tooltip = document.createElement('div');
          tooltip.className = 'tooltip';
          tooltip.textContent = this.title;
          tooltip.style.cssText = `
            position: absolute;
            background: hsla(210, 4%, 15%, 0.95);
            color: hsl(38, 61%, 73%);
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 0.85em;
            z-index: 1000;
            pointer-events: none;
            border: 1px solid hsl(38, 61%, 73%);
            backdrop-filter: blur(10px);
          `;
          
          document.body.appendChild(tooltip);
          this.removeAttribute('title');
          this.setAttribute('data-original-title', tooltip.textContent);
          
          const updatePosition = (e) => {
            tooltip.style.left = e.pageX + 10 + 'px';
            tooltip.style.top = e.pageY - 30 + 'px';
          };
          
          updatePosition(e);
          this.addEventListener('mousemove', updatePosition);
          
          this.addEventListener('mouseleave', () => {
            tooltip.remove();
            this.setAttribute('title', this.getAttribute('data-original-title'));
            this.removeAttribute('data-original-title');
          }, { once: true });
        });
      });
    }

    // Initialize tooltips
    addTooltips();

    // Performance monitoring
    window.addEventListener('load', () => {
      const loadTime = performance.now();
      console.log(`Dashboard loaded in ${Math.round(loadTime)}ms`);
    });
  </script>
</body>
</html>
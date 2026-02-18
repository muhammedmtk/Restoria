<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include('inc/connection.php');

// تحقق إن اللي فاتح الصفحة هو مدير فقط
if (!isset($_SESSION['id']) || !isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// جلب بيانات المستخدم الحالي
$user_id = $_SESSION['id'];
$res = mysqli_query($conn, "SELECT role FROM users WHERE id = '$user_id'");
$row = mysqli_fetch_assoc($res);

if ($row['role'] !== 'admin') {
    echo "🚫 Access Denied";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin - Create User</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body {
      background-color: hsla(210, 4%, 9%, 1);
      color: hsl(38, 61%, 73%);
      font-family: 'DM Sans', sans-serif;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
    }

    .form-container {
      background-color: #111;
      padding: 30px 40px;
      border-radius: 12px;
      box-shadow: 0 0 15px rgba(255, 215, 0, 0.2);
      width: 100%;
      max-width: 420px;
    }

    h2 {
      text-align: center;
      margin-bottom: 25px;
      color: hsl(38, 61%, 73%);
    }

    input, select, button {
      width: 100%;
      padding: 10px 12px;
      margin-bottom: 15px;
      border: none;
      border-radius: 6px;
      background-color: #1a1a1a;
      color: hsl(38, 61%, 73%);
      font-size: 0.95em;
      transition: 0.3s ease;
    }

    input:focus, select:focus {
      outline: 2px solid hsl(38, 61%, 73%);
      background-color: #222;
    }

    button {
      background-color: hsl(38, 61%, 73%);
      color: #111;
      font-weight: bold;
      cursor: pointer;
      transition: 0.3s ease;
    }

    button:hover {
      background-color: #e0b14b;
    }

    .error {
      color: #ff4c4c;
      margin: -10px 0 10px;
      font-size: 0.9em;
    }
          .back-button {
    position: absolute;
    top: 30px;
    left: 30px;
    background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
    color: hsl(38, 61%, 73%);
    padding: 12px 20px;
    border-radius: 10px;
    text-decoration: none;
    border: 1px solid hsl(38, 61%, 73%);
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
}
.back-button:hover {
    background: hsl(38, 61%, 73%);
    color: hsla(210, 4%, 9%, 1);
    transform: translateY(-2px);
}

  </style>
</head>
<body>
 <a href="../admin/admin_dashboard.php" class="back-button">
    <i class="fas fa-arrow-left"></i>
    Back to Dashboard
</a>
  <div class="form-container">
    <h2>Create New User</h2>
    <form method="POST" action="admin_register_user_post.php">
      
      <?php if (isset($user_error)) echo "<div class='error'>$user_error</div>"; ?>
      <input type="text" name="username" placeholder="Username" required>

      <?php if (isset($email_error)) echo "<div class='error'>$email_error</div>"; ?>
      <input type="email" name="email" placeholder="Email" required>

      <?php if (isset($phone_error)) echo "<div class='error'>$phone_error</div>"; ?>
      <input type="text" name="phone" placeholder="Phone Number" required>

      <?php if (isset($pass_error)) echo "<div class='error'>$pass_error</div>"; ?>
      <input type="password" name="password" placeholder="Password" required>

      <select name="role" required>
        <option value="" disabled selected>Select Role</option>
        <option value="employee">Employee</option>
        <option value="admin">Manager</option>
      </select>

      <button type="submit" name="submit">Create User</button>
    </form>
  </div>

</body>
</html>

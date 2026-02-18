<?php
session_start();
include('inc/connection.php');

// Handle stage switching
$stage = 'verify';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['username'], $_POST['email']) && !isset($_POST['new_password'])) {
        // Stage 1: Verify User
        $username = mysqli_real_escape_string($conn, $_POST['username']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);

        $sql = "SELECT * FROM users WHERE username='$username' AND email='$email'";
        $result = mysqli_query($conn, $sql);

        if (mysqli_num_rows($result) > 0) {
            $_SESSION['reset_user'] = $username;
            $stage = 'reset';
        } else {
            $error = "Incorrect username or email.";
        }

    } elseif (isset($_POST['new_password'])) {
        // Stage 2: Update Password
        if (!isset($_SESSION['reset_user'])) {
            $error = "Session not set. Please try again.";
        } else {
            $username = trim($_SESSION['reset_user']);
            $new_pass = $_POST['new_password'];
            $md5_pass = md5($new_pass);

            $check = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
            if (mysqli_num_rows($check) == 0) {
                $error = "User not found in database.";
            } else {
                $sql = "UPDATE users SET md5_pass='$md5_pass' WHERE username='$username'";
                if (mysqli_query($conn, $sql)) {
                    if (mysqli_affected_rows($conn) > 0) {
                        $success = "Password updated successfully. <a href='login.php'>Login now</a>";
                        session_unset();
                        session_destroy();
                        $stage = 'done';
                    } else {
                        $error = "Password might be the same as the old one.";
                    }
                } else {
                    $error = "SQL Error: " . mysqli_error($conn);
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Forgot Password</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    body {
      margin: 0;
      padding: 0;
      background-color: #000;
      color: #FFD700;
      font-family: 'Segoe UI', sans-serif;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }

    .form-container {
      background-color: #1a1a1a;
      padding: 30px 35px;
      border-radius: 12px;
      box-shadow: 0 0 20px rgba(255, 215, 0, 0.2);
      width: 90%;
      max-width: 400px;
      opacity: 0;
      transform: translateY(-20px);
      text-align: center;
    }

    .form-container.show {
      opacity: 1;
      transform: translateY(0);
      transition: 0.6s ease;
    }

    h2 {
      margin-bottom: 20px;
    }

    label {
      display: block;
      text-align: left;
      margin: 10px 0 5px;
      font-weight: bold;
      color: #FFD700;
    }

    input {
      width: 100%;
      padding: 10px;
      border-radius: 6px;
      border: 1px solid #FFD700;
      background-color: #000;
      color: #FFD700;
      font-size: 1em;
    }

    button {
      margin-top: 20px;
      width: 100%;
      padding: 12px;
      background-color: #FFD700;
      border: none;
      border-radius: 6px;
      color: #000;
      font-weight: bold;
      font-size: 1em;
      cursor: pointer;
      transition: background 0.3s ease;
    }

    button:hover {
      background-color: #e6be00;
    }

    .back-link {
      margin-top: 15px;
      display: inline-block;
      color: #FFD700;
      text-decoration: none;
      font-size: 0.9em;
    }

    .back-link:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <form method="post" class="form-container" id="forgotBox">
    <?php if ($stage === 'verify'): ?>
      <h2>Forgot Your Password?</h2>
      <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>

      <label>Username:</label>
      <input type="text" name="username" required>

      <label>Email:</label>
      <input type="email" name="email" required>

      <button type="submit">Verify</button>
      <a href="login.php" class="back-link">← Back to Login</a>

    <?php elseif ($stage === 'reset'): ?>
      <h2>Reset Password for <?php echo htmlspecialchars($_SESSION['reset_user']); ?></h2>
      <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>

      <label>New Password:</label>
      <input type="password" name="new_password" required>
      <button type="submit">Update Password</button>

    <?php elseif ($stage === 'done'): ?>
      <h2>✅ Done!</h2>
      <p><?php echo $success; ?></p>
    <?php endif; ?>
  </form>

  <script>
    window.onload = () => {
      document.getElementById("forgotBox").classList.add("show");
    };

    const clickSound = new Audio("https://cdn.pixabay.com/download/audio/2023/03/20/audio_e0a4a220d6.mp3?filename=click-124467.mp3");
    document.querySelector("button")?.addEventListener("click", () => {
      clickSound.play();
    });
  </script>
</body>
</html>
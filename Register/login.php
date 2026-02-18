<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - Restoria</title>
  <link rel="shortcut icon" href="/Finalproject/restaurantproject/Register/images/logo1.png" type="media/svg+xml">
  <style>
    body {
      margin: 0;
      background-color: hsla(210, 4%, 9%, 1);
      font-family: 'Forum', cursive;
      color:hsl(38, 61%, 73%);
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }

    .main {
      background-color: hsla(0, 0%, 13%, 1);
      padding: 30px 35px;
      border-radius: 12px;
      box-shadow: 0 0 25px hsla(0, 0%, 0%, 0.25);
      text-align: center;
      width: 90%;
      max-width: 400px;
      transform: translateY(-20px);
      opacity: 0;
    }

    .contain{
      display: inline;
    }

    .main h1 {
      margin-bottom: 10px;
      font-size: 2em;
    }

    .main i {
      font-size: 0.9em;
      color: hsl(38, 61%, 73%);
    }
/* //////////////////////////////////////// */
/* #check{
  display: inline;
} */
input{
      display: inline;
      width: 100%;
      margin: 10px 0;
      padding: 10px;
      background-color:hsla(210, 4%, 9%, 1);
      color:hsl(38, 61%, 73%);
      border: 1px solid hsl(38, 61%, 73%);
      border-radius: 6px;
      font-size: 1em;
    }

.keep{
      display: inline;

}
/* ////////////////////////////////////////// */
    input[type="submit"] {
      width: 50%;
      background-color:hsl(38, 61%, 73%);
      color: hsla(0, 0%, 13%, 1);
      cursor: pointer;
      font-weight: bold;
      transition: 0.3s ease;
    }

    input[type="submit"]:hover {
      background-color:hsla(38, 60.90%, 72.90%, 0.62);
    }

    a {
      color: hsl(38, 61%, 73%);
      text-decoration: none;
      font-size: 0.9em;
    }

    a:hover {
      text-decoration: underline;
    }

    .logo {
      font-size: 1.8em;
      font-weight: bold;
      margin-bottom: 20px;
      color: hsl(38, 61%, 73%);
      text-shadow: 0 0 10px hsla(38, 60.90%, 72.90%, 0.71);
      transition: transform 0.4s ease;
    }

    .logo-img {
      width: 60px;
      height: auto;
    }

    .main.show {
      opacity: 1;
      transform: translateY(0);
      transition: 0.6s ease;
    }

    .text{
      display: inline;
    }
  </style>
</head>
<body>

  <div class="main" id="loginBox">
    <div class="contain">
      <!-- <div class="logo" id="logo">Restoria</div> -->
      <img src="./images/logo.png" class="logo">
    </div>
  <br><br>

    <form action="login_post.php" method="POST">
      <?php if (isset($user_error)) echo $user_error; ?>
      <input type="text" name="username" placeholder="username"
        value="<?php if (isset($_COOKIE['username'])) echo $_COOKIE['username']; ?>">

      <?php if (isset($pass_error)) echo $pass_error; ?>
      <input type="password" name="password" placeholder="password"
        value="<?php if (isset($_COOKIE['password'])) echo $_COOKIE['password']; ?>">

<!-- <div id="check">
  <input type="checkbox" name="keep" value="1" class="keep">
  <p for="Keep" class="keep">Keep me logged in</p>
</div> -->

      <input type="submit" name="submit" value="Log in">
    </form>
    <div class="text">
        <a href="forgot_password.php">Forget password?</a>
        <p style="margin: 10px 0;">Or</p>
        <a href="/Finalproject/restaurantproject/Register/register.php">Register</a>
    </div>
  </div>

  <script>
    // إظهار تدريجي للصندوق
    window.onload = () => {
      document.getElementById("loginBox").classList.add("show");
    };

    // تأثير على شعار Restoria
    const logo = document.getElementById("logo");
    logo.addEventListener("mouseenter", () => {
      logo.style.transform = "scale(1.05)";
    });
    logo.addEventListener("mouseleave", () => {
      logo.style.transform = "scale(1)";
    });

    // صوت عند الضغط
    const clickSound = new Audio("https://cdn.pixabay.com/download/audio/2023/03/20/audio_e0a4a220d6.mp3?filename=click-124467.mp3");
    document.querySelector("input[type='submit']").addEventListener("click", () => {
      clickSound.play();
    });
  </script>

</body>
</html>

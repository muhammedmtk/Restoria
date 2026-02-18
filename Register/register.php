<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register</title>
  <style>
    body {
      margin: 0;
      font-family: 'Forum', cursive;
      background-color: hsla(210, 4%, 9%, 1);
      color:hsl(38, 61%, 73%);
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }

    .main {
      background-color:hsla(0, 0%, 13%, 1);
      padding: 25px 30px;
      border-radius: 12px;
      box-shadow: 0 0 25px hsla(38, 60.90%, 72.90%, 0.68);
      width: 90%;
      max-width: 400px;
      max-height: 95vh;
      text-align: center;
      overflow-y: auto;
      opacity: 0;
      transform: translateY(-30px);
    }

    .main h1 {
      font-size: 2em;
      margin-bottom: 5px;
    }

    .logo {
      /* display: inline;
      font-size: 1.8em;
      font-weight: bold;
      color: hsl(38, 61%, 73%);
      margin-bottom: 15px;
      transition: 0.4s ease;
      text-shadow: 0 0 10px hsl(38, 61%, 73%); */
      /* display: flex;
      justify-content: center;
      align-items: center; */
    }

    /* label {
      margin:5px 0;
    } */

    input, select {
      width: 100%;
      padding: 8px 10px;
      margin: 8px 0;
      border-radius: 6px;
      border: none;
      background-color: #000;
      color:hsl(38, 61%, 73%);
      font-size: 0.95em;
      transition: 0.3s ease;
    }

    input:focus, select:focus {
      outline: 2px solid hsl(38, 61%, 73%);
      background-color: hsla(0, 0%, 13%, 1);
    }

    input[type="submit"] {
      background-color:hsl(38, 61%, 73%);
      color: hsla(0, 0%, 13%, 1);
      cursor: pointer;
      font-weight: bold;
      transition: 0.3s ease;
    }

    input[type="submit"]:hover {
      background-color:hsla(38, 60.90%, 72.90%, 0.66);
    }

    a {
      color: hsl(38, 61%, 73%);
      text-decoration: none;
      font-size: 0.9em;
    }

    a:hover {
      text-decoration: underline;
    }

    .shake {
      animation: shake 0.3s;
    }

    @keyframes shake {
      0% { transform: translateX(0); }
      25% { transform: translateX(-5px); }
      50% { transform: translateX(5px); }
      75% { transform: translateX(-5px); }
      100% { transform: translateX(0); }
    }
  </style>
</head>
<body>

  <div class="main" id="formBox">
  <img src="./images/logo.png" class="logo">
    <!-- <div class="logo" id="logo">Restoria</div> -->
    <br><br>
    <!-- <h3>Register</h3> -->
    <!-- <i style="font-size: 0.9em;">It's very easy</i><br><br> -->

    <form action="register_post.php" method="POST">
      <?php if (isset($user_error)) echo $user_error; ?>
      <input type="text" name="username" placeholder="Username">

      <?php if (isset($email_error)) echo $email_error; ?>
      <input type="email" name="email" placeholder="Mobile number or Email">

      <?php if (isset($pass_error)) echo $pass_error; ?>
      <input type="password" name="password" placeholder="New Password">

      <label>Gender</label>
      <?php if (isset($gender_error)) echo $gender_error; ?>
      <select name="gender" required>
        <option value="">-- Select Gender --</option>
        <option value="male">Male</option>
        <option value="female">Female</option>
      </select>

      <label>Birthday</label>
      <?php if (isset($birthday_error)) echo $birthday_error; ?>
      <select name="birthday_day">
        <option disabled selected>Day</option>
        <?php for ($i = 1; $i <= 31; $i++) echo "<option value='$i'>$i</option>"; ?>
      </select>

      <select name="birthday_month">
        <option disabled selected>Month</option>
        <?php
        $months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
        foreach ($months as $index => $month) echo "<option value='".($index+1)."'>$month</option>";
        ?>
      </select>

      <select name="birthday_year">
        <option disabled selected>Year</option>
        <?php for ($y = date('Y'); $y >= 1905; $y--) echo "<option value='$y'>$y</option>"; ?>
      </select>

      <input type="submit" name="submit" id="submit" value="Register">
    </form>

    <h3 style="margin: 10px 0;">Or</h3>
    <a href="login.php">Log in</a>
  </div>

  <script>
    // إظهار تدريجي
    window.addEventListener("DOMContentLoaded", () => {
      const box = document.getElementById("formBox");
      setTimeout(() => {
        box.style.opacity = 1;
        box.style.transform = "translateY(0)";
        box.style.transition = "0.6s ease";
      }, 100);
    });

    // تفاعل الحقول
    document.querySelectorAll("input, select").forEach(el => {
      el.addEventListener("focus", () => {
        el.style.outline = "2px solid hsl(38, 61%, 73%);";
        el.style.backgroundColor = "#111";
      });
      el.addEventListener("blur", () => {
        el.style.outline = "none";
        el.style.backgroundColor = "#000";
      });
    });

    // شعار Restoria يتحرك
    const logo = document.getElementById("logo");
    logo.addEventListener("mouseenter", () => {
      logo.style.transform = "scale(1.05) rotate(-1deg)";
    });
    logo.addEventListener("mouseleave", () => {
      logo.style.transform = "scale(1)";
    });

    // هزة عند النقص
    const form = document.querySelector("form");
    form.addEventListener("submit", e => {
      const username = form.querySelector("[name='username']");
      const password = form.querySelector("[name='password']");
      if (username.value.trim() === "" || password.value.trim() === "") {
        e.preventDefault();
        form.classList.add("shake");
        setTimeout(() => form.classList.remove("shake"), 500);
      }
    });

    // صوت عند الضغط
    const clickSound = new Audio("https://cdn.pixabay.com/download/audio/2023/03/20/audio_e0a4a220d6.mp3?filename=click-124467.mp3");
    document.getElementById("submit").addEventListener("click", () => {
      clickSound.play();
    });
  </script>

</body>
</html>
<?php
session_start();
include('inc/connection.php');
session_unset();
session_destroy();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Logging out...</title>
</head>
<body>
    <script>
        // 🧹 امسح بيانات السلة والنقاط من localStorage
        localStorage.removeItem('restaurantCart');
        localStorage.removeItem('restaurantCartCount');
        localStorage.removeItem('restaurantPoints');

        // ⏩ بعد كده حوّله لصفحة تسجيل الدخول
        window.location.href = "login.php";
    </script>
</body>
</html>

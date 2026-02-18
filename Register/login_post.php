<?php
session_start();
include('inc/connection.php');

if (isset($_POST['username']) && isset($_POST['password'])) {
    $username = mysqli_real_escape_string($conn, strtolower(trim($_POST['username'])));
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $md5_pass = md5($password);

    if (empty($username)) {
        $user_error = '<p id="error"> Please enter user name </p><br>';
        $err_s = 1;
    }

    if (empty($password)) {
        $pass_error = '<p id="error"> Please insert password </p><br>';
        $err_s = 1;
    }

    // لو فيه خطأ نعرض صفحة الدخول مع الرسائل
    if (isset($err_s)) {
        include_once('login.php');
        exit();
    }

    // التحقق من الباسورد المشفرة
    $sql = "SELECT * FROM users WHERE username = '$username' AND md5_pass = '$md5_pass' LIMIT 1";
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);

    if ($row) {
        $_SESSION['username'] = $row['username'];
        $_SESSION['id'] = $row['id'];
        $_SESSION['role'] = $row['role']; // 🆕 حفظ الدور

        // حفظ الكوكيز إذا طلب المستخدم
        if (isset($_POST['keep']) && $_POST['keep'] == 1) {
            setcookie('username', $username, time() + 86400, "/");
            setcookie('password', $password, time() + 86400, "/");
        }

        switch ($row['role']) {
    case 'admin':
        header('Location: /Finalproject/restaurantproject/finalproject/homepage/index.php');
        break;

    case 'employee':
        header('Location: /Finalproject/restaurantproject/finalproject/homepage/index.php');
        break;

    case 'customer':
    default:
        header('Location: /Finalproject/restaurantproject/finalproject/homepage/index.php');
        break;
}
exit();

        exit();
    } else {
        $user_error = '<p id="error"> Wrong username or password </p><br>';
        include('login.php');
        exit();
    }
}
?>

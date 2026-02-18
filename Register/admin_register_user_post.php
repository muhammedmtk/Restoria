<?php
session_start();
include('inc/connection.php');

// التحقق من تسجيل الدخول
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['id'];
$res = mysqli_query($conn, "SELECT role FROM users WHERE id = '$admin_id'");
$row = mysqli_fetch_assoc($res);

// التحقق من أن المستخدم الحالي مدير
if ($row['role'] !== 'admin') {
    echo "🚫 Access Denied";
    exit();
}

if (isset($_POST['submit'])) {
    // استلام البيانات وتطهيرها
    $username = mysqli_real_escape_string($conn, $_POST['username'] ?? '');
    $email = mysqli_real_escape_string($conn, $_POST['email'] ?? '');
    $phone = htmlentities(mysqli_real_escape_string($conn, $_POST['phone'] ?? ''));
    $password = mysqli_real_escape_string($conn, $_POST['password'] ?? '');
    $role = $_POST['role'] ?? '';
    $md5_pass = md5($password);

    $err_s = 0;

    // تحقق من صحة البيانات
    if (empty($username)) {
        $user_error = '<p id="error">Please enter username.</p>';
        $err_s = 1;
    } elseif (strlen($username) < 6) {
        $user_error = '<p id="error">Username must be at least 6 characters.</p>';
        $err_s = 1;
    } elseif (filter_var($username, FILTER_VALIDATE_INT)) {
        $user_error = '<p id="error">Username cannot be a number.</p>';
        $err_s = 1;
    }

    if (empty($email)) {
        $email_error = '<p id="error">Please enter email.</p>';
        $err_s = 1;
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email_error = '<p id="error">Invalid email format.</p>';
        $err_s = 1;
    }

    if (empty($phone)) {
        $phone_error = '<p id="error">Please enter phone number.</p>';
        $err_s = 1;
    } elseif (!preg_match('/^01[0125][0-9]{8}$/', $phone)) {
        $phone_error = '<p id="error">Invalid phone number. Must be 11 digits starting with 010, 011, 012, or 015.</p>';
        $err_s = 1;
    }

    if (empty($password)) {
        $pass_error = '<p id="error">Please enter password.</p>';
        $err_s = 1;
    } elseif (strlen($password) < 6) {
        $pass_error = '<p id="error">Password must be at least 6 characters.</p>';
        $err_s = 1;
    }

    if (!in_array($role, ['employee', 'admin'])) {
        echo "❌ Invalid role.";
        exit();
    }

    // لو فيه أخطاء، أعد تحميل الفورم مع الرسائل
    if ($err_s == 1) {
        include('admin_register_user.php');
        exit();
    }

    // تنفيذ الإدخال في قاعدة البيانات
    $sql = "INSERT INTO users (username, email, phone, password, md5_pass, role) 
            VALUES ('$username', '$email', '$phone', '$password', '$md5_pass', '$role')";

    if (mysqli_query($conn, $sql)) {
        echo "✅ تم إنشاء $role بنجاح!";
        header("Location: ../admin/view_user.php");
        exit();
    } else {
        echo "❌ خطأ في الحفظ: " . mysqli_error($conn);
    }
}
?>
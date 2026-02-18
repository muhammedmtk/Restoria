<?php
$err_s = 0;
include('inc/connection.php');
if (isset($_GET['ref'])) {
    $_SESSION['referrer_code'] = $_GET['ref'];
}

// ثم استلام بيانات المستخدم الجديد وتوليد referral_code
$referral_code = strtoupper(substr(md5(uniqid()), 0, 8));

if(isset($_POST['submit'])){
    $username = stripcslashes(strtolower($_POST['username']));
    $email = stripcslashes($_POST['email']);
    $password = stripcslashes($_POST['password']);
    if(isset($_POST['birthday_day'])&& isset($_POST['birthday_month']) && isset($_POST['birthday_year'])){
        $birthday_day = (int)$_POST['birthday_day'];
        $birthday_month = (int)$_POST['birthday_month'];
        $birthday_year = (int)$_POST['birthday_year'];
        $birthday = htmlentities(mysqli_real_escape_string($conn,$birthday_day.'-'.$birthday_month.'-'.$birthday_year));
    }
    $username = htmlentities(mysqli_real_escape_string($conn,$_POST['username']));
    $email = htmlentities(mysqli_real_escape_string($conn,$_POST['email']));
    $phone = htmlentities(mysqli_real_escape_string($conn, $_POST['phone'] ?? ''));
    $password = htmlentities(mysqli_real_escape_string($conn,$_POST['password']));
    $md5_pass = md5($password);

    // if(isset($_POST['gender'])){
    //     $gender = ($_POST['gender']);
    //     $gender = htmlentities(mysqli_real_escape_string($conn,$_POST['gender']));
        
    //     if(!in_array($gender,['male','female'])){
    //     $gender_error = '<p id="error" > Please choose gender not a text ! <p><br>';
    //     $err_s = 1;
    // }
    // }

    if (isset($_POST['gender']) && in_array($_POST['gender'], ['male', 'female'])) {
    $gender = htmlentities(mysqli_real_escape_string($conn, $_POST['gender']));
} else {
    $gender_error = '<p id="error"> Please choose a valid gender </p><br>';
    $err_s = 1;
}

    $check_user = "SELECT * FROM users WHERE username= '$username'";
    $check_result = mysqli_query($conn,$check_user);
    $num_rows = mysqli_num_rows($check_result);
    if($num_rows != 0){
       $user_error = '<p id="error"> Sorry username already exist , change another one </p> <br>'; 
    }




    if(empty($username)){
        $user_error = '<p id="error"> Please enter user name </p> <br>';
        $err_s= 1;
    }elseif(strlen($username) < 6){
        $user_error= '<p id="error" > Your username needs to have a minimum of 6 letters </p> <br>';
        $err_s= 1;
    }elseif(filter_var($username,FILTER_VALIDATE_INT)){
        $user_error = '<p id="error"> Please enter a valid username not a number </p><br>';
        $err_s= 1;
    }
    if(empty($email)){
        $email_error = '<p id="error"> Please insert email </p> <br>';
        $err_s= 1;
    }elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)){
        $email_error = '<p id="error"> Please insert a valid email </p> <br>';
        $err_s= 1;
    }
    if (empty($phone)) {
    $phone_error = '<p id="error">Please enter phone number.</p><br>';
    $err_s = 1;
} elseif (!preg_match('/^01[0125][0-9]{8}$/', $phone)) {
    $phone_error = '<p id="error">Invalid phone number. Must start with 010, 011, 012, or 015 and be 11 digits.</p><br>';
    $err_s = 1;
}

    // if(empty($gender)){
    //     $gender_error = '<p id="error"> Please choose gender </p> <br>';
    //     $err_s= 1;
    // }
    if(empty($birthday)){
        $birthday_error = '<p id="error"> Please insert date of birthday </p> <br>';
        $err_s= 1;
    }
    if(empty($password)){
        $pass_error = '<p id="error"> Please insert password </p> <br>';
        $err_s= 1;
        include('register.php');

    }elseif(strlen($password) < 6){
        $pass_error= '<p id="error"> Your password needs to have a minimum of 6 letters </p> <br>';
        $err_s= 1;
        include('register.php');
    }else{
        if (($err_s == 0) && ($num_rows == 0)) {

    // تحديد صورة البروفايل
    // if ($gender == 'male') {
    //     $picture = 'man.avif';
    // } elseif ($gender == 'female') {
    //     $picture = 'girl.jpg';
    // } else {
    //     $picture = 'default.jpg';
    }
    } 
}         
$role = 'customer';
            $sql = "INSERT INTO users(username, email, password, birthday, gender, md5_pass, referral_code, role) 
        VALUES('$username', '$email', '$password', '$birthday', '$gender', '$md5_pass', '$referral_code' ,'$role' )";

if (mysqli_query($conn, $sql)) {
    $new_user_id = mysqli_insert_id($conn);

    // التحقق من وجود كود إحالة
    if (isset($_SESSION['referrer_code'])) {
        $ref_code = $_SESSION['referrer_code'];

        // جلب بيانات المحيل
        $referrer_query = mysqli_query($conn, "SELECT id FROM users WHERE referral_code = '$ref_code'");
        if (mysqli_num_rows($referrer_query) > 0) {
            $referrer = mysqli_fetch_assoc($referrer_query);
            $referrer_id = $referrer['id'];

            // التأكد من أن المستخدم لم يُحال من قبل
            $alreadyReferred = mysqli_query($conn, "SELECT * FROM referrals WHERE referred_user_id = '$new_user_id'");
            if (mysqli_num_rows($alreadyReferred) == 0) {
                // تسجيل الإحالة
                mysqli_query($conn, "INSERT INTO referrals (referrer_id, referred_user_id, referral_date)
                                     VALUES ('$referrer_id', '$new_user_id', NOW())");

                // تسجيل نقاط المكافأة
                mysqli_query($conn, "INSERT INTO points_transactions (user_id, points, type, description, transaction_date)
                                     VALUES ('$referrer_id', 200, 'earn', 'Referral Bonus', NOW())");

                // تحديث إجمالي النقاط
                mysqli_query($conn, "UPDATE users SET total_points = total_points + 200 WHERE id = '$referrer_id'");
            }
        }

        // إزالة الكود من الجلسة بعد الاستخدام
        unset($_SESSION['referrer_code']);
    }

    // التحويل بعد التسجيل
    header('location:login.php');
} else {
    include('register.php');
}

?>
<?php
session_start();
include('inc/connection.php');

if (!isset($_SESSION['id'])) {
    echo "❌ You must be logged in to make a reservation.";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['id'];
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $people_count = intval($_POST['person']); // اسم السلكت هو person
    $reservation_date = $_POST['reservation_date'];
    $reservation_time = $_POST['reservation_time'];
    $message = mysqli_real_escape_string($conn, $_POST['message']);

    $sql = "INSERT INTO reservations (user_id, name, phone, people_count, reservation_date, reservation_time, message)
            VALUES ('$user_id', '$name', '$phone', '$people_count', '$reservation_date', '$reservation_time', '$message')";

    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('✅ Reservation submitted successfully!'); window.location.href='../index.php';</script>";
    } else {
        echo "❌ Error: " . mysqli_error($conn);
    }
}
?>

<?php
session_start();
include('inc/connection.php');
if(isset($_SESSION['id']) && isset($_SESSION['username']))
{
    $id = $_SESSION['id'];
    $user = $_SESSION['username'];
    $info = mysqli_query($conn,"select * from users where username= '$user'");
    while($data = mysqli_fetch_array($info)){
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            background-color: #000;
            color: #FFD700;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }
        .container {
            text-align: center;
            margin-top: 50px;
        }
        .photo img {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #FFD700;
            box-shadow: 0 0 10px #FFD700;
            margin-bottom: 20px;
        }
        form {
            margin-bottom: 30px;
        }
        input[type="file"] {
            margin: 10px;
            color: white;
        }
        input[type="submit"] {
            background-color: #FFD700;
            color: black;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        input[type="submit"]:hover {
            background-color: #e6be00;
        }
        h1 {
            font-size: 2.5em;
        }
        a {
            display: inline-block;
            margin-top: 20px;
            text-decoration: none;
            color: #FFD700;
            font-weight: bold;
        }
        .restoria-logo {
            font-size: 40px;
            color: #FFD700;
            font-weight: bold;
            margin-top: 20px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="restoria-logo">Restoria</div>
    <a href="logout.php">Log out</a>

    <div class="photo">
        <img src="images/<?php echo $data['profile_picture']; ?>" alt="Profile Picture">
    </div>

    <?php if(isset($error)){echo $error;}?>

    <form action="upload_image.php" method="POST" enctype="multipart/form-data">
        <input type="file" name="file" id="file">
        <input type="submit" name="submit" value="UPLOAD">
    </form>

    <h1>Hello, <?php echo htmlspecialchars($user); ?></h1>
</div>

</body>
</html>
<?php
    }
}else{
    header('location:login.php');
    exit();
}
?>
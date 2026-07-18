<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['order_id'])) {
    header("Location: browse.php");
    exit();
}

$order_id = $_GET['order_id'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>FoodEase - Order Placed</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1>✅</h1>
        </div>
        <p class="subtitle" style="font-size: 18px; color: #222; font-weight: 600;">
            Order #<?= $order_id ?> placed successfully!
        </p>
        <p class="subtitle">We'll notify you once a rider is assigned.</p>
        <a href="browse.php"><button type="button">Back to Restaurants</button></a>
    </div>
</body>
</html>
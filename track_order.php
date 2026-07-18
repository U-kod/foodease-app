<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];

$result = mysqli_query($conn, "
    SELECT o.order_id, o.delivery_address, o.total_amount, o.status, o.created_at,
           r.name AS restaurant_name
    FROM orders o
    JOIN restaurants r ON o.restaurant_id = r.restaurant_id
    WHERE o.customer_id = $customer_id
    ORDER BY o.created_at DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>FoodEase - My Orders</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="browse.css">
    <link rel="stylesheet" href="track_order.css">
</head>
<body>
    <div class="top-bar">
        <h2>🍔 FoodEase</h2>
        <div class="top-bar-right">
            <a href="browse.php" class="nav-link">Browse</a>
            <span>Hi, <?= htmlspecialchars($_SESSION['name']) ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <div class="page-wrap">
        <h1>My Orders</h1>
        <p class="page-subtitle">Track the status of your past orders</p>

        <?php if (mysqli_num_rows($result) == 0) { ?>
            <p class="empty-cart">No orders yet. <a href="browse.php">Order something now</a>.</p>
        <?php } else { ?>

            <div class="order-list">
                <?php while ($order = mysqli_fetch_assoc($result)) {

                    // Determine which steps are completed for the progress bar
                    $steps = ['Pending', 'Preparing', 'Picked', 'Delivered'];
                    $currentIndex = array_search($order['status'], $steps);
                ?>
                    <div class="order-card">
                        <div class="order-card-header">
                            <div>
                                <h3><?= htmlspecialchars($order['restaurant_name']) ?></h3>
                                <p class="order-meta">Order #<?= $order['order_id'] ?> · <?= date('d M, h:i A', strtotime($order['created_at'])) ?></p>
                            </div>
                            <p class="order-total">Rs. <?= $order['total_amount'] ?></p>
                        </div>

                        <p class="order-address">📍 <?= htmlspecialchars($order['delivery_address']) ?></p>

                        <div class="status-tracker">
                            <?php foreach ($steps as $i => $step) { ?>
                                <div class="status-step <?= $i <= $currentIndex ? 'completed' : '' ?>">
                                    <div class="status-dot"></div>
                                    <span><?= $step ?></span>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </div>

        <?php } ?>
    </div>
</body>
</html>
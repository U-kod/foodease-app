<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Handle item removal
if (isset($_GET['remove'])) {
    unset($_SESSION['cart'][$_GET['remove']]);
    header("Location: cart.php");
    exit();
}

$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$restaurant_id = isset($_SESSION['cart_restaurant_id']) ? $_SESSION['cart_restaurant_id'] : null;

$total = 0;
foreach ($cart as $item) {
    $total += $item['price'] * $item['quantity'];
}

$restaurant = null;
if ($restaurant_id) {
    $r = mysqli_query($conn, "SELECT name FROM restaurants WHERE restaurant_id = $restaurant_id");
    $restaurant = mysqli_fetch_assoc($r);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>FoodEase - Your Cart</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="browse.css">
    <link rel="stylesheet" href="cart.css">
</head>
<body>
    <div class="top-bar">
        <h2>🍔 FoodEase</h2>
        <div class="top-bar-right">
            <span>Hi, <?= htmlspecialchars($_SESSION['name']) ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <div class="page-wrap">
        <a href="browse.php" class="back-link">← Back to restaurants</a>
        <h1>Your Cart</h1>

        <?php if (empty($cart)) { ?>
            <p class="empty-cart">Your cart is empty. <a href="browse.php">Browse restaurants</a> to add items.</p>
        <?php } else { ?>

            <p class="cart-restaurant-name">Ordering from: <strong><?= htmlspecialchars($restaurant['name']) ?></strong></p>

            <div class="cart-list">
                <?php foreach ($cart as $item_id => $item) { ?>
                    <div class="cart-item">
                        <div>
                            <h3><?= htmlspecialchars($item['name']) ?></h3>
                            <p>Qty: <?= $item['quantity'] ?> × Rs. <?= $item['price'] ?></p>
                        </div>
                        <div class="cart-item-right">
                            <p class="subtotal">Rs. <?= $item['price'] * $item['quantity'] ?></p>
                            <a href="cart.php?remove=<?= $item_id ?>" class="remove-link">Remove</a>
                        </div>
                    </div>
                <?php } ?>
            </div>

            <div class="cart-total">
                <span>Total</span>
                <span>Rs. <?= $total ?></span>
            </div>

            <a href="checkout.php" class="checkout-btn">Proceed to Checkout</a>

        <?php } ?>
    </div>
</body>
</html>
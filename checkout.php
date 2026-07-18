<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$restaurant_id = isset($_SESSION['cart_restaurant_id']) ? $_SESSION['cart_restaurant_id'] : null;

if (empty($cart)) {
    header("Location: cart.php");
    exit();
}

$total = 0;
foreach ($cart as $item) {
    $total += $item['price'] * $item['quantity'];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_id = $_SESSION['user_id'];
    $address     = mysqli_real_escape_string($conn, $_POST['address']);
    $method      = mysqli_real_escape_string($conn, $_POST['payment_method']);

    // Step 1: Insert the order directly (with total_amount included)
    $orderSql = "INSERT INTO orders (customer_id, restaurant_id, delivery_address, total_amount, status)
                 VALUES ($customer_id, $restaurant_id, '$address', $total, 'Pending')";

    if (!mysqli_query($conn, $orderSql)) {
        die("Order insert failed: " . mysqli_error($conn));
    }    

    $order_id = mysqli_insert_id($conn);

    // Step 2: Insert payment record
    $paymentSql = "INSERT INTO payments (order_id, method, status)
                   VALUES ($order_id, '$method', 'Pending')";

    if (!mysqli_query($conn, $paymentSql)) {
        die("Payment insert failed: " . mysqli_error($conn));
    }

    // Step 3: Insert each cart item
    foreach ($cart as $item_id => $item) {
        $qty   = (int)$item['quantity'];
        $price = (float)$item['price'];

        $itemSql = "INSERT INTO order_items (order_id, item_id, quantity, unit_price)
                    VALUES ($order_id, $item_id, $qty, $price)";

        if (!mysqli_query($conn, $itemSql)) {
            die("Order item insert failed: " . mysqli_error($conn));
        }
    }

    // Step 4: Clear the cart
    unset($_SESSION['cart']);
    unset($_SESSION['cart_restaurant_id']);

    header("Location: order_success.php?order_id=$order_id");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>FoodEase - Checkout</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="browse.css">
    <link rel="stylesheet" href="checkout.css">
</head>
<body>
    <div class="top-bar">
        <h2>🍔 FoodEase</h2>
        <div class="top-bar-right">
            <span>Hi, <?= htmlspecialchars($_SESSION['name']) ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <div class="page-wrap-narrow">
        <a href="cart.php" class="back-link">← Back to cart</a>
        <h1>Checkout</h1>

        <div class="order-summary">
            <h3>Order Summary</h3>
            <?php foreach ($cart as $item) { ?>
                <div class="summary-row">
                    <span><?= htmlspecialchars($item['name']) ?> × <?= $item['quantity'] ?></span>
                    <span>Rs. <?= $item['price'] * $item['quantity'] ?></span>
                </div>
            <?php } ?>
            <div class="summary-total">
                <span>Total</span>
                <span>Rs. <?= $total ?></span>
            </div>
        </div>

        <form method="POST" class="checkout-form">
            <div class="form-group">
                <label>Delivery Address</label>
                <input type="text" name="address" placeholder="House #, Street, Area, Lahore" required>
            </div>

            <div class="form-group">
                <label>Payment Method</label>
                <select name="payment_method">
                    <option value="Cash on Delivery">Cash on Delivery</option>
                    <option value="Credit Card">Credit Card</option>
                </select>
            </div>

            <button type="submit">Place Order — Rs. <?= $total ?></button>
        </form>
    </div>
</body>
</html>
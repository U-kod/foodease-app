<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$restaurant_id = $_GET['restaurant_id'];

// Get restaurant info
$rest_result = mysqli_query($conn, "SELECT * FROM restaurants WHERE restaurant_id = $restaurant_id");
$restaurant = mysqli_fetch_assoc($rest_result);

// Get menu items for this restaurant
$menu_result = mysqli_query($conn, "
    SELECT m.item_id, m.item_name, m.description, m.price, m.is_veg, c.category_name
    FROM menus m
    LEFT JOIN categories c ON m.category_id = c.category_id
    WHERE m.restaurant_id = $restaurant_id AND m.is_available = 1
");

// Handle "Add to Cart"
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item_id   = $_POST['item_id'];
    $item_name = $_POST['item_name'];
    $price     = $_POST['price'];
    $qty       = $_POST['quantity'];

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
        $_SESSION['cart_restaurant_id'] = $restaurant_id;
    }

    // Prevent mixing items from two different restaurants in one cart
    if ($_SESSION['cart_restaurant_id'] != $restaurant_id) {
        $_SESSION['cart'] = [];
        $_SESSION['cart_restaurant_id'] = $restaurant_id;
    }

    // If item already in cart, increase quantity, else add new
    if (isset($_SESSION['cart'][$item_id])) {
        $_SESSION['cart'][$item_id]['quantity'] += $qty;
    } else {
        $_SESSION['cart'][$item_id] = [
            'name'     => $item_name,
            'price'    => $price,
            'quantity' => $qty
        ];
    }

    $addedMessage = "$item_name added to cart!";
}

$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>

<!DOCTYPE html>
<html>
<head>
    <title>FoodEase - <?= htmlspecialchars($restaurant['name']) ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="browse.css">
    <link rel="stylesheet" href="menu.css">
</head>
<body>
    <div class="top-bar">
        <h2>🍔 FoodEase</h2>
        <div class="top-bar-right">
            <span>Hi, <?= htmlspecialchars($_SESSION['name']) ?></span>
            <a href="cart.php" class="cart-btn">🛒 Cart (<?= $cart_count ?>)</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <div class="page-wrap">
        <a href="browse.php" class="back-link">← Back to restaurants</a>

        <div class="restaurant-header">
            <h1><?= htmlspecialchars($restaurant['name']) ?></h1>
            <p><?= htmlspecialchars($restaurant['cuisine_type']) ?> · ⭐ <?= $restaurant['rating'] ?></p>
        </div>

        <?php if (isset($addedMessage)) { ?>
            <div class="message success"><?= $addedMessage ?></div>
        <?php } ?>

        <div class="menu-list">
            <?php while ($item = mysqli_fetch_assoc($menu_result)) { ?>
                <form method="POST" class="menu-item">
                    <div class="menu-item-info">
                        <h3><?= htmlspecialchars($item['item_name']) ?>
                            <?php if ($item['is_veg']) { ?><span class="veg-tag">🟢 Veg</span><?php } ?>
                        </h3>
                        <p class="item-desc"><?= htmlspecialchars($item['description']) ?></p>
                        <p class="item-category"><?= htmlspecialchars($item['category_name']) ?></p>
                    </div>
                    <div class="menu-item-action">
                        <p class="price">Rs. <?= $item['price'] ?></p>
                        <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
                        <input type="hidden" name="item_name" value="<?= htmlspecialchars($item['item_name']) ?>">
                        <input type="hidden" name="price" value="<?= $item['price'] ?>">
                        <input type="number" name="quantity" value="1" min="1" class="qty-input">
                        <button type="submit">Add to Cart</button>
                    </div>
                </form>
            <?php } ?>
        </div>
    </div>
</body>
</html>
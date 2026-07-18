<?php
session_start();
include 'db.php';

// Protect this page - only logged in users can see it
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$result = mysqli_query($conn, "
    SELECT r.restaurant_id, r.name, r.cuisine_type, r.rating, r.address
    FROM restaurants r
    WHERE r.is_active = 1
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>FoodEase - Browse Restaurants</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="browse.css">
</head>
<body>
    <div class="top-bar">
        <h2>🍔 FoodEase</h2>
        <div class="top-bar-right">
            <span>Hi, <?= htmlspecialchars($_SESSION['name']) ?></span>
         <a href="track_order.php" class="nav-link">My Orders</a>
<a href="logout.php" class="logout-btn">Logout</a>        </div>
    </div>

    <div class="page-wrap">
        <h1>Restaurants Near You</h1>
        <p class="page-subtitle">Order from the best local eateries in Lahore</p>

        <div class="restaurant-grid">
            <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                <a href="menu.php?restaurant_id=<?= $row['restaurant_id'] ?>" class="restaurant-card">
                    <div class="card-image">🍽️</div>
                    <div class="card-body">
                        <h3><?= htmlspecialchars($row['name']) ?></h3>
                        <p class="cuisine"><?= htmlspecialchars($row['cuisine_type']) ?></p>
                        <p class="address"><?= htmlspecialchars($row['address']) ?></p>
                        <div class="rating">⭐ <?= $row['rating'] ?></div>
                    </div>
                </a>
            <?php } ?>
        </div>
    </div>
</body>
</html>
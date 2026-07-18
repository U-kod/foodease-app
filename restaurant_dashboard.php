<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'restaurant_owner') {
    header("Location: login.php");
    exit();
}

$owner_id = $_SESSION['user_id'];

// Find this owner's restaurant
$rest_result = mysqli_query($conn, "SELECT * FROM restaurants WHERE owner_id = $owner_id");
$restaurant = mysqli_fetch_assoc($rest_result);

if (!$restaurant) {
    die("No restaurant found for this account. Please ask admin to create one for you.");
}

$restaurant_id = $restaurant['restaurant_id'];

// Handle ADD new item
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_item'])) {
    $name = mysqli_real_escape_string($conn, $_POST['item_name']);
    $desc = mysqli_real_escape_string($conn, $_POST['description']);
    $price = (float)$_POST['price'];
    $category_id = (int)$_POST['category_id'];
    $is_veg = isset($_POST['is_veg']) ? 1 : 0;

    mysqli_query($conn, "
        INSERT INTO menus (restaurant_id, category_id, item_name, description, price, is_veg, is_available)
        VALUES ($restaurant_id, $category_id, '$name', '$desc', $price, $is_veg, 1)
    ");
    header("Location: restaurant_dashboard.php");
    exit();
}

// Handle DELETE item
if (isset($_GET['delete'])) {
    $item_id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM menus WHERE item_id = $item_id AND restaurant_id = $restaurant_id");
    header("Location: restaurant_dashboard.php");
    exit();
}

// Handle TOGGLE availability
if (isset($_GET['toggle'])) {
    $item_id = (int)$_GET['toggle'];
    mysqli_query($conn, "
        UPDATE menus SET is_available = NOT is_available
        WHERE item_id = $item_id AND restaurant_id = $restaurant_id
    ");
    header("Location: restaurant_dashboard.php");
    exit();
}

// Handle EDIT item (price/name update)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_item'])) {
    $item_id = (int)$_POST['item_id'];
    $name = mysqli_real_escape_string($conn, $_POST['item_name']);
    $price = (float)$_POST['price'];

    mysqli_query($conn, "
        UPDATE menus SET item_name = '$name', price = $price
        WHERE item_id = $item_id AND restaurant_id = $restaurant_id
    ");
    header("Location: restaurant_dashboard.php");
    exit();
}

// Get categories for dropdown
$categories = mysqli_query($conn, "SELECT * FROM categories");

// Get this restaurant's menu items
$menu_items = mysqli_query($conn, "
    SELECT m.*, c.category_name
    FROM menus m
    LEFT JOIN categories c ON m.category_id = c.category_id
    WHERE m.restaurant_id = $restaurant_id
    ORDER BY m.item_id DESC
");

// Get reviews for this restaurant
$reviews = mysqli_query($conn, "
    SELECT rv.food_rating, rv.service_rating, rv.comment, u.name AS customer_name
    FROM reviews rv
    JOIN orders o ON rv.order_id = o.order_id
    JOIN users u ON rv.customer_id = u.user_id
    WHERE o.restaurant_id = $restaurant_id
    ORDER BY rv.created_at DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html>
<head>
<title>FoodEase - Restaurant Dashboard</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="browse.css">
<link rel="stylesheet" href="admin.css">
<link rel="stylesheet" href="restaurant.css">
</head>
<body>

<div class="top-bar">
    <h2>FoodEase Owner</h2>
    <div class="top-bar-right">
        <span>Hi, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<div class="page-wrap">
    <h1><?php echo htmlspecialchars($restaurant['name']); ?></h1>
    <p class="page-subtitle"><?php echo htmlspecialchars($restaurant['cuisine_type']); ?> &middot; Rating: <?php echo $restaurant['rating']; ?></p>

    <!-- Add new item form -->
    <div class="admin-section">
        <h2>Add New Menu Item</h2>
        <form method="POST" class="add-item-form">
            <div class="form-row">
                <input type="text" name="item_name" placeholder="Item name" required>
                <input type="number" name="price" placeholder="Price (Rs)" step="0.01" required>
                <select name="category_id">
                    <?php while ($cat = mysqli_fetch_assoc($categories)) { ?>
                    <option value="<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <input type="text" name="description" placeholder="Short description" class="desc-input">
                <label class="veg-checkbox"><input type="checkbox" name="is_veg"> Veg</label>
                <button type="submit" name="add_item">Add Item</button>
            </div>
        </form>
    </div>

    <!-- Current menu -->
    <div class="admin-section">
        <h2>Your Menu</h2>
        <table class="admin-table">
            <tr>
                <th>Item</th>
                <th>Category</th>
                <th>Price</th>
                <th>Veg</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            <?php while ($item = mysqli_fetch_assoc($menu_items)) { ?>
            <tr>
                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                <td>Rs. <?php echo $item['price']; ?></td>
                <td><?php echo $item['is_veg'] ? 'Yes' : 'No'; ?></td>
                <td>
                    <?php if ($item['is_available']) { ?>
                        <span class="status-badge status-delivered">Available</span>
                    <?php } else { ?>
                        <span class="status-badge status-pending">Unavailable</span>
                    <?php } ?>
                </td>
                <td class="action-cell">
                    <a href="restaurant_dashboard.php?toggle=<?php echo $item['item_id']; ?>" class="action-link">Toggle</a>
                    <a href="restaurant_dashboard.php?delete=<?php echo $item['item_id']; ?>" class="action-link delete-link" onclick="return confirm('Delete this item?');">Delete</a>
                </td>
            </tr>
            <?php } ?>
        </table>
    </div>

    <!-- Recent reviews -->
    <div class="admin-section">
        <h2>Recent Customer Reviews</h2>
        <?php if (mysqli_num_rows($reviews) == 0) { ?>
            <p class="no-delay">No reviews yet.</p>
        <?php } else { ?>
            <?php while ($r = mysqli_fetch_assoc($reviews)) { ?>
            <div class="review-card">
                <p class="review-name"><?php echo htmlspecialchars($r['customer_name']); ?></p>
                <p class="review-rating">Food: <?php echo $r['food_rating']; ?>/5 &middot; Service: <?php echo $r['service_rating']; ?>/5</p>
                <p class="review-comment"><?php echo htmlspecialchars($r['comment']); ?></p>
            </div>
            <?php } ?>
        <?php } ?>
    </div>

</div>
</body>
</html>
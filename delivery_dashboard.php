<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'delivery_staff') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$staff_result = mysqli_query($conn, "SELECT * FROM delivery_staff WHERE user_id = $user_id");
$staff = mysqli_fetch_assoc($staff_result);

if (!$staff) {
    die("No delivery staff profile found for this account. Ask admin to set one up.");
}

$staff_id = $staff['staff_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_delivery'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['new_status'];

    mysqli_query($conn, "UPDATE orders SET status = '$new_status' WHERE order_id = $order_id");

    if ($new_status == 'Picked') {
        mysqli_query($conn, "UPDATE delivery_assignments SET picked_at = NOW() WHERE order_id = $order_id");
    } elseif ($new_status == 'Delivered') {
        mysqli_query($conn, "UPDATE delivery_assignments SET delivered_at = NOW() WHERE order_id = $order_id");
    }

    header("Location: delivery_dashboard.php");
    exit();
}

$assigned_orders = mysqli_query($conn, "
    SELECT o.order_id, o.delivery_address, o.total_amount, o.status, o.created_at,
           r.name AS restaurant_name, u.name AS customer_name, u.phone AS customer_phone
    FROM delivery_assignments da
    JOIN orders o ON da.order_id = o.order_id
    JOIN restaurants r ON o.restaurant_id = r.restaurant_id
    JOIN users u ON o.customer_id = u.user_id
    WHERE da.staff_id = $staff_id
    ORDER BY o.created_at DESC
");
?>
<!DOCTYPE html>
<html>
<head>
<title>FoodEase - Delivery Dashboard</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="browse.css">
<link rel="stylesheet" href="admin.css">
<link rel="stylesheet" href="delivery.css">
</head>
<body>

<div class="top-bar">
    <h2>FoodEase Rider</h2>
    <div class="top-bar-right">
        <span>Hi, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<div class="page-wrap">
    <h1>My Deliveries</h1>
    <p class="page-subtitle">Area: <?php echo htmlspecialchars($staff['area']); ?></p>

    <?php if (mysqli_num_rows($assigned_orders) == 0) { ?>
        <p class="no-delay">No orders assigned to you right now.</p>
    <?php } else { ?>
        <div class="order-list">
            <?php while ($o = mysqli_fetch_assoc($assigned_orders)) { ?>
            <div class="delivery-card">
                <div class="order-card-header">
                    <div>
                        <h3><?php echo htmlspecialchars($o['restaurant_name']); ?> &rarr; <?php echo htmlspecialchars($o['customer_name']); ?></h3>
                        <p class="order-meta">Order #<?php echo $o['order_id']; ?> &middot; Rs. <?php echo $o['total_amount']; ?></p>
                    </div>
                    <span class="status-badge status-<?php echo strtolower($o['status']); ?>"><?php echo $o['status']; ?></span>
                </div>

                <p class="order-address">Deliver to: <?php echo htmlspecialchars($o['delivery_address']); ?></p>
                <p class="order-address">Customer phone: <?php echo htmlspecialchars($o['customer_phone']); ?></p>

                <?php if ($o['status'] != 'Delivered') { ?>
                <form method="POST" class="delivery-action-form">
                    <input type="hidden" name="order_id" value="<?php echo $o['order_id']; ?>">
                    <?php if ($o['status'] == 'Pending' || $o['status'] == 'Preparing') { ?>
                        <input type="hidden" name="new_status" value="Picked">
                        <button type="submit" name="update_delivery">Mark as Picked Up</button>
                    <?php } elseif ($o['status'] == 'Picked') { ?>
                        <input type="hidden" name="new_status" value="Delivered">
                        <button type="submit" name="update_delivery" class="deliver-btn">Mark as Delivered</button>
                    <?php } ?>
                </form>
                <?php } else { ?>
                    <p class="delivered-tag">Completed</p>
                <?php } ?>
            </div>
            <?php } ?>
        </div>
    <?php } ?>

</div>
</body>
</html>
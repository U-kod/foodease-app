<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['new_status'];
    mysqli_query($conn, "UPDATE orders SET status = '$new_status' WHERE order_id = $order_id");
    header("Location: admin.php");
    exit();
}

// Handle delivery staff assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_rider'])) {
    $order_id = (int)$_POST['order_id'];
    $staff_id = (int)$_POST['staff_id'];

    $check = mysqli_query($conn, "SELECT * FROM delivery_assignments WHERE order_id = $order_id");
    if (mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "INSERT INTO delivery_assignments (order_id, staff_id) VALUES ($order_id, $staff_id)");
    }
    header("Location: admin.php");
    exit();
}

// --- Stats for top cards ---
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users"))['c'];
$total_restaurants = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM restaurants"))['c'];
$total_orders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM orders"))['c'];
$total_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_amount),0) AS s FROM orders"))['s'];

// --- All orders (with customer + restaurant names) ---
$orders = mysqli_query($conn, "
    SELECT o.order_id, u.name AS customer, r.name AS restaurant, o.total_amount, o.status, o.created_at
    FROM orders o
    JOIN users u ON o.customer_id = u.user_id
    JOIN restaurants r ON o.restaurant_id = r.restaurant_id
    ORDER BY o.created_at DESC
");

// --- Report 1: Top selling items ---
$top_items = mysqli_query($conn, "
    SELECT m.item_name, SUM(oi.quantity) AS total_sold
    FROM order_items oi
    JOIN menus m ON oi.item_id = m.item_id
    GROUP BY m.item_name
    ORDER BY total_sold DESC
    LIMIT 5
");

// --- Report 2: Most active customers ---
$active_customers = mysqli_query($conn, "
    SELECT u.name, COUNT(o.order_id) AS total_orders
    FROM orders o
    JOIN users u ON o.customer_id = u.user_id
    GROUP BY u.name
    ORDER BY total_orders DESC
    LIMIT 5
");

// --- Available delivery staff for assignment dropdown ---
$staff_list = mysqli_query($conn, "
    SELECT ds.staff_id, u.name, ds.area
    FROM delivery_staff ds
    JOIN users u ON ds.user_id = u.user_id
    WHERE ds.is_available = 1
");

// --- Existing assignments (to show who's assigned to what) ---
$assignments = mysqli_query($conn, "
    SELECT da.order_id, u.name AS rider_name
    FROM delivery_assignments da
    JOIN delivery_staff ds ON da.staff_id = ds.staff_id
    JOIN users u ON ds.user_id = u.user_id
");
$assignment_map = [];
while ($a = mysqli_fetch_assoc($assignments)) {
    $assignment_map[$a['order_id']] = $a['rider_name'];
}

// --- Report 3: Delayed deliveries (Pending/Preparing for over 30 mins) ---
$delayed = mysqli_query($conn, "
    SELECT o.order_id, u.name AS customer, o.status, o.created_at,
           TIMESTAMPDIFF(MINUTE, o.created_at, NOW()) AS minutes_ago
    FROM orders o
    JOIN users u ON o.customer_id = u.user_id
    WHERE o.status IN ('Pending','Preparing')
    AND TIMESTAMPDIFF(MINUTE, o.created_at, NOW()) > 30
");
?>
<!DOCTYPE html>
<html>
<head>
<title>FoodEase - Admin Dashboard</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="browse.css">
<link rel="stylesheet" href="admin.css">
</head>
<body>

<div class="top-bar">
    <h2>FoodEase Admin</h2>
    <div class="top-bar-right">
        <span>Hi, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<div class="page-wrap">
    <h1>Admin Dashboard</h1>

    <div class="stat-grid">
        <div class="stat-card">
            <p class="stat-label">Total Users</p>
            <p class="stat-value"><?php echo $total_users; ?></p>
        </div>
        <div class="stat-card">
            <p class="stat-label">Restaurants</p>
            <p class="stat-value"><?php echo $total_restaurants; ?></p>
        </div>
        <div class="stat-card">
            <p class="stat-label">Total Orders</p>
            <p class="stat-value"><?php echo $total_orders; ?></p>
        </div>
        <div class="stat-card">
            <p class="stat-label">Total Revenue</p>
            <p class="stat-value">Rs. <?php echo number_format($total_revenue); ?></p>
        </div>
    </div>

    <div class="admin-section">
        <h2>All Orders</h2>
        <table class="admin-table">
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Restaurant</th>
                <th>Total</th>
                <th>Status</th>
                <th>Update</th>
                <th>Rider</th>
            </tr>
            <?php while ($o = mysqli_fetch_assoc($orders)) { ?>
            <tr>
                <td>#<?php echo $o['order_id']; ?></td>
                <td><?php echo htmlspecialchars($o['customer']); ?></td>
                <td><?php echo htmlspecialchars($o['restaurant']); ?></td>
                <td>Rs. <?php echo $o['total_amount']; ?></td>
                <td><span class="status-badge status-<?php echo strtolower($o['status']); ?>"><?php echo $o['status']; ?></span></td>
                <td>
                    <form method="POST" class="status-form">
                        <input type="hidden" name="order_id" value="<?php echo $o['order_id']; ?>">
                        <select name="new_status">
                            <option value="Pending" <?php if ($o['status']=='Pending') echo 'selected'; ?>>Pending</option>
                            <option value="Preparing" <?php if ($o['status']=='Preparing') echo 'selected'; ?>>Preparing</option>
                            <option value="Picked" <?php if ($o['status']=='Picked') echo 'selected'; ?>>Picked</option>
                            <option value="Delivered" <?php if ($o['status']=='Delivered') echo 'selected'; ?>>Delivered</option>
                        </select>
                        <button type="submit" name="update_status">Update</button>
                    </form>
                </td>
                <td>
                    <?php if (isset($assignment_map[$o['order_id']])) { ?>
                        <span class="rider-assigned"><?php echo htmlspecialchars($assignment_map[$o['order_id']]); ?></span>
                    <?php } else { ?>
                        <form method="POST" class="status-form">
                            <input type="hidden" name="order_id" value="<?php echo $o['order_id']; ?>">
                            <select name="staff_id">
                                <?php
                                mysqli_data_seek($staff_list, 0);
                                while ($s = mysqli_fetch_assoc($staff_list)) { ?>
                                <option value="<?php echo $s['staff_id']; ?>"><?php echo htmlspecialchars($s['name']); ?> (<?php echo htmlspecialchars($s['area']); ?>)</option>
                                <?php } ?>
                            </select>
                            <button type="submit" name="assign_rider">Assign</button>
                        </form>
                    <?php } ?>
                </td>
            </tr>
            <?php } ?>
        </table>
    </div>

    <div class="report-grid">
        <div class="admin-section">
            <h2>Top Selling Items</h2>
            <table class="admin-table">
                <tr><th>Item</th><th>Sold</th></tr>
                <?php while ($item = mysqli_fetch_assoc($top_items)) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td><?php echo $item['total_sold']; ?></td>
                </tr>
                <?php } ?>
            </table>
        </div>

        <div class="admin-section">
            <h2>Most Active Customers</h2>
            <table class="admin-table">
                <tr><th>Customer</th><th>Orders</th></tr>
                <?php while ($cust = mysqli_fetch_assoc($active_customers)) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($cust['name']); ?></td>
                    <td><?php echo $cust['total_orders']; ?></td>
                </tr>
                <?php } ?>
            </table>
        </div>
    </div>

    <div class="admin-section">
        <h2>Delayed Deliveries (Pending/Preparing more than 30 min)</h2>
        <?php if (mysqli_num_rows($delayed) == 0) { ?>
        <p class="no-delay">No delayed orders right now.</p>
        <?php } else { ?>
        <table class="admin-table">
            <tr><th>Order ID</th><th>Customer</th><th>Status</th><th>Minutes Delayed</th></tr>
            <?php while ($d = mysqli_fetch_assoc($delayed)) { ?>
            <tr>
                <td>#<?php echo $d['order_id']; ?></td>
                <td><?php echo htmlspecialchars($d['customer']); ?></td>
                <td><?php echo $d['status']; ?></td>
                <td><?php echo $d['minutes_ago']; ?> min</td>
            </tr>
            <?php } ?>
        </table>
        <?php } ?>
    </div>

</div>
</body>
</html>
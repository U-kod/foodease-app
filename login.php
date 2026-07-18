<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email = '$email' AND password = '$password'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);

        // Store user info in session
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['role']    = $user['role'];

        // Role-based redirection
        if ($user['role'] == 'admin') {
            header("Location: admin.php");
        } elseif ($user['role'] == 'restaurant_owner') {
            header("Location: restaurant_dashboard.php");
        } elseif ($user['role'] == 'delivery_staff') {
            header("Location: delivery_dashboard.php");
        } else {
            header("Location: browse.php");
        }
        exit();
    } else {
        $message = "Invalid email or password.";
        $messageType = "error";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>FoodEase - Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1>🍔 FoodEase</h1>
        </div>
        <p class="subtitle">Login to continue ordering</p>

        <?php if (isset($message)) { ?>
            <div class="message <?= $messageType ?>"><?= $message ?></div>
        <?php } ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="you@example.com" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Your password" required>
            </div>

            <button type="submit">Login</button>
        </form>

        <p class="footer-link">Don't have an account? <a href="register.php">Register here</a></p>
    </div>
</body>
</html>
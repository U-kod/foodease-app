<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name     = $_POST['name'];
    $email    = $_POST['email'];
    $password = $_POST['password'];
    $phone    = $_POST['phone'];
    $role     = $_POST['role'];

    $check = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email'");

    if (mysqli_num_rows($check) > 0) {
        $message = "Email already registered. Try logging in.";
        $messageType = "error";
    } else {
        $sql = "INSERT INTO users (name, email, password, phone, role)
                VALUES ('$name', '$email', '$password', '$phone', '$role')";

        if (mysqli_query($conn, $sql)) {
            $message = "Registration successful! You can now login.";
            $messageType = "success";
        } else {
            $message = "Error: " . mysqli_error($conn);
            $messageType = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>FoodEase - Register</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1>🍔 FoodEase</h1>
        </div>
        <p class="subtitle">Create your account to get started</p>

        <?php if (isset($message)) { ?>
            <div class="message <?= $messageType ?>"><?= $message ?></div>
        <?php } ?>

        <form method="POST" action="register.php">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" placeholder="e.g. Ali Raza" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="you@example.com" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Min 6 characters" required>
            </div>

            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" placeholder="03001234567" required>
            </div>

            <div class="form-group">
                <label>Register as</label>
                <select name="role">
                    <option value="customer">Customer</option>
                    <option value="restaurant_owner">Restaurant Owner</option>
                    <option value="delivery_staff">Delivery Staff</option>
                </select>
            </div>

            <button type="submit">Create Account</button>
        </form>

        <p class="footer-link">Already have an account? <a href="login.php">Login here</a></p>
    </div>
</body>
</html>
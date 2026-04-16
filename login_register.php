<?php
session_start();
include 'config.php';

$msg = "";

if (isset($_POST['login'])) {
    // PROTEKSYON: Siguraduhin na 'username' ang name ng input sa form
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    // I-query ang database gamit ang username
    $query = "SELECT * FROM users WHERE username='$username' AND password='$password'";
    $res = $conn->query($query);

    if ($res && $res->num_rows > 0) {
        $user = $res->fetch_assoc();
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        header("Location: user_page.php");
        exit();
    } else {
        $msg = "<p style='color: red; font-weight: bold;'>Mali ang Username o Password!</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CraveCast - Access</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f7f6; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .container { background: #fff; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); width: 350px; text-align: center; }
        h2 { margin-bottom: 20px; font-weight: 800; color: #333; }
        input, select { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ddd; border-radius: 10px; background: #f9f9f9; box-sizing: border-box; font-size: 14px; }
        button { width: 100%; padding: 12px; background: #000; color: #fff; border: none; border-radius: 10px; font-weight: bold; cursor: pointer; transition: 0.3s; margin-top: 10px; }
        button:hover { background: #333; }
        .toggle { margin-top: 20px; font-size: 0.85rem; color: #666; cursor: pointer; text-decoration: underline; }
    </style>
</head>
<body>

    <div class="container" id="loginBox">
        <h2>CraveCast Login</h2>
        <?php echo $msg; ?>
        <form method="POST" action="login_register.php">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login">Login</button>
        </form>
        <div class="toggle" onclick="toggleForm()">Don't have an account? Register</div>
    </div>

    <div class="container" id="registerBox" style="display: none;">
        <h2>Create Account</h2>
        <form method="POST" action="login_register.php">
            <input type="text" name="username" placeholder="Username" required>
            <input type="email" name="email" placeholder="Email Address" required>
            <input type="password" name="password" placeholder="Password" required>
            <select name="role">
                <option value="Staff">Staff</option>
                <option value="Owner">Owner</option>
            </select>
            <button type="submit" name="register">Register</button>
        </form>
        <div class="toggle" onclick="toggleForm()">Already have an account? Login</div>
    </div>

    <script>
        function toggleForm() {
            var l = document.getElementById('loginBox');
            var r = document.getElementById('registerBox');
            if (l.style.display === "none") {
                l.style.display = "block"; r.style.display = "none";
            } else {
                l.style.display = "none"; r.style.display = "block";
            }
        }
    </script>
</body>
</html>
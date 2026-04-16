<?php
session_start();
include 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: user_page.php");
    exit();
}

$msg = "";

if (isset($_POST['register'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']); 
    $role = mysqli_real_escape_string($conn, $_POST['role']);

    // Double-check both username AND email
    $checkUser = $conn->query("SELECT * FROM users WHERE username='$username' OR email='$email'");
    
    if ($checkUser->num_rows == 0) {
        // Force clear any id=0 issue
        $conn->query("DELETE FROM users WHERE user_id = 0 LIMIT 1");
        
        $sql = "INSERT INTO users (username, email, password, role) VALUES ('$username', '$email', '$password', '$role')";
        
        if ($conn->query($sql)) {
            echo "<div style='color:green;font-weight:bold;'>✅ Registration Successful!</div>";
            header("Refresh:2; url=login.php"); // Redirect after 2s
        } else {
            echo "<div style='color:red;'>❌ Error: " . $conn->error . "</div>";
        }
    } else {
        echo "<div style='color:orange;font-weight:bold;'>⚠️ Username or Email already exists!</div>";
    }
}

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $res = $conn->query("SELECT * FROM users WHERE username='$username' AND password='$password'");
    if ($res && $res->num_rows > 0) {
        $user = $res->fetch_assoc();
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        $u_id = $user['user_id'];
        $u_name = $user['username'];
        $conn->query("INSERT INTO activity_log (user_id, username, action, action_details) 
                      VALUES ('$u_id', '$u_name', 'LOGIN', 'User successfully logged into the system')");

        header("Location: user_page.php");
        exit();
    } else {
        $msg = "<p style='color: #d9534f; font-weight:bold;'>Invalid Username or Password!</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CraveCast - Access</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        :root { --white: #ffffff; --dark-blue: #2B4560; --soft-brown: #8B4513; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: var(--white); display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .main-wrapper { display: flex; background: var(--white); width: 900px; height: 550px; border-radius: 20px; overflow: hidden; box-shadow: 0 15px 35px rgba(0,0,0,0.1); }
        .brand-side { flex: 1; background-color: var(--dark-blue); display: flex; flex-direction: column; justify-content: center; align-items: center; color: white; padding: 40px; text-align: center; }
        .brand-side img { width: 150px; margin-bottom: 20px; filter: brightness(0) invert(1); }
        .brand-side h1 { font-size: 2.5rem; margin: 0; letter-spacing: 2px; }
        .brand-side p { opacity: 0.8; font-weight: 300; }
        .form-side { flex: 1; padding: 50px; display: flex; flex-direction: column; justify-content: center; background: linear-gradient(135deg, #ffffff 0%, #fcf9f2 100%); }
        h2 { font-weight: 800; color: var(--dark-blue); margin-bottom: 10px; }
        .subtitle { color: #888; margin-bottom: 30px; font-size: 0.9rem; }
        input, select { width: 100%; padding: 14px; margin: 10px 0; border: 1px solid #ddd; border-radius: 12px; background: #fff; box-sizing: border-box; transition: 0.3s; }
        input:focus { border-color: var(--dark-blue); outline: none; box-shadow: 0 0 5px rgba(43,69,96,0.2); }
        button { width: 100%; padding: 14px; background: var(--dark-blue); color: #fff; border: none; border-radius: 12px; font-weight: bold; cursor: pointer; margin-top: 20px; font-size: 1rem; transition: 0.3s; }
        button:hover { background: #1e3246; transform: translateY(-2px); }
        .toggle { text-align: center; margin-top: 20px; font-size: 0.85rem; color: var(--dark-blue); cursor: pointer; font-weight: 600; }
        .toggle:hover { text-decoration: underline; }
        @media (max-width: 768px) { .main-wrapper { width: 90%; height: auto; flex-direction: column; } .brand-side { padding: 30px; } .brand-side img { width: 80px; } }
    </style>
</head>
<body>

<div class="main-wrapper">
    <div class="brand-side">
        <img src="logo.png" alt="CraveCast Logo">
        <h1>CraveCast</h1>
        <p>Predictive Demand Engine</p>
    </div>

    <div class="form-side">
        <div id="loginBox">
            <h2>Welcome Back</h2>
            <p class="subtitle">Enter your credentials to access the engine.</p>
            <?php echo $msg; ?>
            <form method="POST" action="index.php" autocomplete="off">
                <input type="text" name="username" placeholder="Username" required autocomplete="new-username">
                <input type="password" name="password" placeholder="Password" required autocomplete="new-password">
                <button type="submit" name="login">Sign In</button>
            </form>
            <div class="toggle" onclick="toggleForm()">Don't have an account? Register here</div>
        </div>

        <div id="registerBox" style="display: none;">
            <h2>Create Account</h2>
            <p class="subtitle">Join CraveCast and start forecasting.</p>
            <form method="POST" action="index.php" autocomplete="off">
                <input type="text" name="username" placeholder="Username" required autocomplete="new-username">
                <input type="email" name="email" placeholder="Email Address" required>
                <input type="password" name="password" placeholder="Password" required autocomplete="new-password">
                <select name="role">
                    <option value="Staff">Staff</option>
                    <option value="Owner">Owner</option>
                </select>
                <button type="submit" name="register">Get Started</button>
            </form>
            <div class="toggle" onclick="toggleForm()">Already have an account? Login</div>
        </div>
    </div>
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
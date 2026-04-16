<?php
include 'config.php';

$id = $_GET['id'] ?? $_GET['user_id'] ?? null;
if (!$id) { header("Location: admin_login.php"); exit; }

// Kunin ang current data ng user
$result = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $id");
$user = mysqli_fetch_assoc($result);

if (isset($_POST['update_user'])) {
    $new_user = mysqli_real_escape_string($conn, $_POST['username']);
    $new_role = $_POST['role'];
    
    $update = "UPDATE users SET username = '$new_user', role = '$new_role' WHERE user_id = $id";
    if (mysqli_query($conn, $update)) {
        echo "<script>alert('User Updated!'); window.location.href='admin_login.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit User - CraveCast</title>
    <link rel="stylesheet" href="Dstyle.css"> <style>
        .edit-container { max-width: 400px; margin: 50px auto; padding: 20px; background: white; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        input, select { width: 100%; padding: 10px; margin: 10px 0; border-radius: 5px; border: 1px solid #ddd; }
        .btn-save { background: #3C91E6; color: white; border: none; padding: 10px; width: 100%; cursor: pointer; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="edit-container">
        <h2>Edit User Account</h2>
        <form method="POST">
            <label>Username</label>
            <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
            
            <label>Role</label>
            <select name="role">
                <option value="Staff" <?php if($user['role'] == 'Staff') echo 'selected'; ?>>Staff</option>
                <option value="Owner" <?php if($user['role'] == 'Owner') echo 'selected'; ?>>Owner</option>
            </select>
            
            <button type="submit" name="update_user" class="btn-save">Update Changes</button>
            <a href="admin_login.php" style="display:block; text-align:center; margin-top:10px; color:#666; text-decoration:none;">Cancel</a>
        </form>
    </div>
</body>
</html>
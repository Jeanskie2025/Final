<?php
include 'config.php';
session_start();

if (isset($_POST['add_user'])) {
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    // Password hashing para sa security
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT); 
    $role = $_POST['role'];

    $sql = "INSERT INTO users (username, password, role, created_at) VALUES ('$user', '$pass', '$role', NOW())";
    
    if (mysqli_query($conn, $sql)) {
        // Optional: I-log ang action sa Audit Trail
        header("Location: admin_login.php?msg=success");
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>
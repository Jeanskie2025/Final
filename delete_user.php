<?php
include 'config.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Bura sa database
    $sql = "DELETE FROM users WHERE user_id = $id";
    
    if (mysqli_query($conn, $sql)) {
        header("Location: admin_login.php?msg=deleted");
    } else {
        echo "Error deleting record: " . mysqli_error($conn);
    }
}
?>
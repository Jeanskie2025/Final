<?php
session_start();

// Check kung ang user ay naka-login. 
// Kung walang user_id sa session, ibabalik sila sa login page.
if (!isset($_SESSION['user_id'])) {
    header("Location: admin_login.php");
    exit();
}

/**
 * Strict Mode Function
 * Isasama natin ito para magamit sa pages na pang-Owner lang.
 */
function restrictToOwner() {
    if ($_SESSION['user_role'] !== 'Owner') {
        echo "<script>
                alert('Access Denied: Only the Shop Owner can access this page.');
                window.location.href='user_page.php';
              </script>";
        exit();
    }
}
?>
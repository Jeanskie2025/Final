<?php
// session_check.php

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'Admin';
}

function restrictToAdmin() {
    if (!isAdmin()) {
        // Kung hindi admin, itatapon natin sa error page o block ang access
        echo "<script>alert('Access Denied: Admins Only'); window.location.href='user_page.php';</script>";
        exit();
    }
}
?>
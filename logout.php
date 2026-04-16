<?php
session_start();
session_destroy();
header("Location: index.php"); // Dapat dito sila babalik
exit();
?>
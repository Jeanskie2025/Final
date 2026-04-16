<?php
session_start();
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_SESSION['role'] == 'Owner') {
    $user_id = $_SESSION['user_id'];
    $current_pass_input = $_POST['current_pass']; // Verification password

    // 1. I-CHECK ANG IDENTITY (Current Password check)
    $user_query = mysqli_query($conn, "SELECT password FROM users WHERE user_id = $user_id");
    $user_data = mysqli_fetch_assoc($user_query);
    
    if ($current_pass_input !== $user_data['password']) {
        // MALI ANG PASSWORD - Ibalik sa settings na may error
        header("Location: settings.php?status=error&msg=WrongPassword");
        exit();
    }

    // 2. KUNG TAMA ANG PASSWORD, KUNIN ANG MGA BAGONG INPUTS
    $store_name = mysqli_real_escape_string($conn, $_POST['store_name']);
    $contact = mysqli_real_escape_string($conn, $_POST['contact']);
    $threshold = (int)$_POST['stock_threshold'];
    $api_key = mysqli_real_escape_string($conn, $_POST['api_key']);
    $mode = $_POST['forecast_mode'];

    // 3. LOGIC PARA SA BAGONG PASSWORD (Kung gustong mag-change password)
    $password_update = "";
    if (!empty($_POST['new_pass'])) {
        if ($_POST['new_pass'] === $_POST['confirm_pass']) {
            $new_p = mysqli_real_escape_string($conn, $_POST['new_pass']);
            $password_update = ", password = '$new_p'";
        } else {
            header("Location: settings.php?status=error&msg=Mismatch");
            exit();
        }
    }

    // 4. ISAVE NA SA DATABASE
    $update_sys = "UPDATE system_settings SET 
                   store_name = '$store_name', 
                   contact_number = '$contact', 
                   stock_threshold = $threshold, 
                   weather_api_key = '$api_key', 
                   forecast_mode = '$mode' 
                   WHERE id = 1";
    
    $update_user = "UPDATE users SET username = username $password_update WHERE user_id = $user_id";

    if (mysqli_query($conn, $update_sys) && mysqli_query($conn, $update_user)) {
        // Mag-log sa Activity Log
        mysqli_query($conn, "INSERT INTO activity_log (user_id, username, action, action_details) 
                            VALUES ($user_id, '{$_SESSION['username']}', 'UPDATE_SETTINGS', 'Changed system configuration')");
        
        header("Location: settings.php?status=success");
    } else {
        header("Location: settings.php?status=error&msg=SystemError");
    }
}
?>
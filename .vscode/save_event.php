<?php
include 'config.php';

if (isset($_POST['add_event'])) {
    $name = mysqli_real_escape_string($conn, $_POST['event_name']);
    $date = $_POST['event_date'];
    $type = $_POST['event_type'];
    $impact = $_POST['impact'];
    $increase = mysqli_real_escape_string($conn, $_POST['sales_increase']);
    $desc = mysqli_real_escape_string($conn, $_POST['description']);

    $query = "INSERT INTO events (event_name, event_date, event_type, impact, sales_increase, description) 
              VALUES ('$name', '$date', '$type', '$impact', '$increase', '$desc')";

    if (mysqli_query($conn, $query)) {
        header("Location: events.php?status=success");
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>
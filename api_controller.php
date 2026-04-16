<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Content-Type: application/json");
include 'config.php';
session_start();

$action = $_GET['action'] ?? '';

// Dito natin pagsasama-samahin ang logic ng lahat ng PHP mo
switch($action) {
    case 'get_inventory':
        $res = $conn->query("SELECT * FROM inventory_data");
        echo json_encode($res->fetch_all(MYSQLI_ASSOC));
        break;
        
    case 'get_logs':
        $res = $conn->query("SELECT * FROM activity_log ORDER BY timestamp DESC LIMIT 10");
        echo json_encode($res->fetch_all(MYSQLI_ASSOC));
        break;

    case 'get_prediction':
        // Dito papasok yung logic mo sa Weather at XGBoost
        echo json_encode(["predicted_cups" => 24, "temp" => 34.6]);
        break;

    default:
        echo json_encode(["message" => "CraveCast API is Running"]);
}
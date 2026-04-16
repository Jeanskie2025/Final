<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
include 'config.php';
session_start();

$action = $_GET['action'] ?? '';

switch($action) {
    case 'get_dashboard':
        // Mula sa user_page.php logic mo
        $daily_sold = $conn->query("SELECT SUM(quantity) as total FROM sales_data WHERE DATE(sale_date) = CURDATE()")->fetch_assoc()['total'] ?? 0;
        $weekly_rev = $conn->query("SELECT SUM(quantity * price) as total FROM sales_data WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetch_assoc()['total'] ?? 0;
        $recent_orders = $conn->query("SELECT * FROM sales_data ORDER BY sale_date DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
        
        echo json_encode([
            "daily_sold" => $daily_sold,
            "weekly_revenue" => $weekly_rev,
            "orders" => $recent_orders,
            "prediction" => 24 // Dito papasok yung XGBoost mo
        ]);
        break;

    case 'add_user':
        // Mula sa admin_actions.php logic mo
        $data = json_decode(file_get_contents("php://input"), true);
        $user = $data['username'];
        $pass = password_hash($data['password'], PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (username, password, role) VALUES ('$user', '$pass', 'Staff')";
        echo json_encode(["success" => $conn->query($sql)]);
        break;
}
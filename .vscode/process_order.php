<?php
include 'config.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'No data received']);
    exit;
}

mysqli_begin_transaction($conn);

try {
    foreach ($data as $item) {
        $id = $item['id'];
        
        // 1. Bawasan ang inventory stock_qty
        $update_stock = "UPDATE inventory SET stock_qty = stock_qty - 1 WHERE item_id = '$id'";
        mysqli_query($conn, $update_stock);

        // 2. I-record sa sales_data para sa XGBoost
        $item_name = mysqli_real_escape_string($conn, $item['name']);
        $price = $item['price'];
        $save_sale = "INSERT INTO sales_data (product_name, quantity, price, sale_date) 
                      VALUES ('$item_name', 1, '$price', NOW())";
        mysqli_query($conn, $save_sale);
    }

    mysqli_commit($conn);
    echo json_encode(['status' => 'success']);
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
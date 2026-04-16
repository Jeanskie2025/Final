<?php
session_start();
require 'config.php';

if (isset($_POST['import'])) {
    $file = $_FILES['csv_file']['tmp_name'];

    if ($_FILES['csv_file']['size'] > 0) {
        $handle = fopen($file, "r");
        fgetcsv($handle); // Skip ang header/unang row ng CSV

        // Gamit tayo ng Transaction para siguradong sabay mag-uupdate ang dalawang table
        mysqli_begin_transaction($conn);

        try {
            while (($column = fgetcsv($handle, 1000, ",")) !== FALSE) {
                // Mapping base sa structure mo:
                // Column Index 0: Date | 1: Product Name | 2: Qty | 3: Price
                $sale_date = mysqli_real_escape_string($conn, $column[0]);
                $p_name    = mysqli_real_escape_string($conn, $column[1]);
                $qty       = (int)$column[2];
                $price     = (float)$column[3];

                // --- ACTION 1: MAG-INSERT SA SALES_DATA (Para sa Dashboard) ---
                $sql_sales = "INSERT INTO sales_data (product_name, quantity, price, sale_date) 
                              VALUES ('$p_name', '$qty', '$price', '$sale_date')";
                mysqli_query($conn, $sql_sales);

                // --- ACTION 2: MAG-DEDUCT SA INVENTORY (Para sa Inventory Management) ---
                // DITO MAG-MAMATCH: product_name (CSV) vs item_name (DB)
                $sql_inventory = "UPDATE inventory 
                                  SET stock_qty = stock_qty - $qty 
                                  WHERE item_name = '$p_name' AND item_type = 'Stock'";
                mysqli_query($conn, $sql_inventory);
            }

            mysqli_commit($conn); // I-save ang lahat ng changes
            fclose($handle);
            header("Location: upload_data.php?msg=Success");
            exit();

        } catch (Exception $e) {
            mysqli_rollback($conn); // I-cancel lahat kung may error para hindi magulo ang data
            header("Location: upload_data.php?msg=Error");
            exit();
        }
    }
}
?>
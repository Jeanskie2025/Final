<?php
include 'config.php';
include 'session_check.php';

// --- BACKEND LOGIC: DITO NA RIN ISASAVE ANG ORDER ---
if (isset($_POST['process_transaction'])) {
    $item_id = $_POST['item_id'];
    $item_name = $_POST['item_name'];
    $price = $_POST['price'];

    // 1. Bawasan ang stock sa inventory
    $update_stock = mysqli_query($conn, "UPDATE inventory SET stock_qty = stock_qty - 1 WHERE item_id = '$item_id'");

    // 2. I-record sa sales_data (Para sa XGBoost AI mo)
    $save_sale = mysqli_query($conn, "INSERT INTO sales_data (product_name, quantity, price, sale_date) 
                                     VALUES ('$item_name', 1, '$price', NOW())");

    if ($update_stock && $save_sale) {
        echo "<script>alert('Order Successful! Stock updated.'); window.location='pos_entry.php';</script>";
    }
}

// Kunin ang mga items para sa UI
$inventory = mysqli_query($conn, "SELECT * FROM inventory");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="Dstyle.css">
    <title>CraveCast - Staff POS</title>
    <style>
        .pos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 20px; padding: 20px; }
        .product-card { 
            background: white; border-radius: 20px; padding: 25px; text-align: center; 
            border: 1px solid #eee; transition: 0.3s; cursor: pointer;
        }
        .product-card:hover { border-color: #3C91E6; transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        .product-card i { font-size: 3rem; color: #3C91E6; }
        .product-card h3 { margin-top: 15px; font-size: 1rem; color: #333; }
        .product-card p { color: #888; font-size: 0.8rem; }
    </style>
</head>
<body>
    <div class="content" style="width: 100%; left: 0;">
        <main>
            <div class="header">
                <div class="left">
                    <h1>Order Entry (POS)</h1>
                    <p>Click a product to record a sale and update inventory.</p>
                </div>
                <a href="user_page.php" class="btn-blue" style="text-decoration:none; background:#333; padding:10px 20px; border-radius:10px; color:white;">Back to Dashboard</a>
            </div>

            <div class="pos-grid">
                <?php while($row = mysqli_fetch_assoc($inventory)): ?>
                    <form action="" method="POST" class="product-card" onclick="this.submit()">
                        <i class='bx bxs-drink'></i>
                        <h3><?php echo $row['item_name']; ?></h3>
                        <p>Stock: <?php echo $row['stock_qty']; ?> pcs</p>
                        
                        <input type="hidden" name="item_id" value="<?php echo $row['item_id']; ?>">
                        <input type="hidden" name="item_name" value="<?php echo $row['item_name']; ?>">
                        <input type="hidden" name="price" value="85"> <input type="hidden" name="process_transaction" value="1">
                    </form>
                <?php endwhile; ?>
            </div>
        </main>
    </div>
</body>
</html>
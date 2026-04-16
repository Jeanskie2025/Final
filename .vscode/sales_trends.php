<?php include 'config.php';
include 'session_check.php';

if ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'Owner') {
    // Kung hindi admin, ibalik sa dashboard
    header("Location: user_page.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="Dstyle.css"> <title>CraveCast - Sales Trends</title>
</head>
<body>
  <div class="sidebar">
    <a href="user_page.php" class="logo">
        <div class="logo-name"><span>Crave</span>Cast</div>
    </a>
    <ul class="side-menu">
        <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'user_page.php') ? 'active' : ''; ?>">
            <a href="user_page.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
        </li>
        <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'sales_trends.php') ? 'active' : ''; ?>">
            <a href="sales_trends.php"><i class='bx bx-store-alt'></i>Sales Trends</a>
        </li>
        <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'forecast.php') ? 'active' : ''; ?>">
            <a href="forecast.php"><i class='bx bx-analyse'></i>Forecast</a>
        </li>
        <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'events.php') ? 'active' : ''; ?>">
            <a href="events.php"><i class='bx bx-message-square-dots'></i>Events</a>
        </li>
        <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'upload_data.php') ? 'active' : ''; ?>">
            <a href="upload_data.php"><i class='bx bx-cloud-upload'></i>Upload Data</a>
        </li>
        <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin_login.php') ? 'active' : ''; ?>">
            <a href="admin_login.php"><i class='bx bx-user-circle'></i>Admin & Login</a>
        </li>
        <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'settings.php') ? 'active' : ''; ?>">
            <a href="settings.php"><i class='bx bx-cog'></i>Settings</a>
        </li>
    </ul>
    <ul class="side-menu">
        <li>
            <a href="logout.php" class="logout"><i class='bx bx-log-out-circle'></i>Logout</a>
        </li>
    </ul>
</div>
    <ul class="side-menu">
        <li>
            <a href="logout.php" class="logout"><i class='bx bx-log-out-circle'></i>Logout</a>
        </li>
    </ul>
</div>

    <div class="content">
        <main>
            <div class="header">
                <div class="left">
                    <h1>Sales Trends</h1>
                </div>
                <div class="action-btns" style="display:flex; gap:10px;">
                    <a href="export_sales.php" class="report" style="background: #388E3C;">
                        <i class='bx bx-download'></i> Export CSV
                    </a>
                </div>
            </div>

            <div class="bottom-data">
                <div class="orders">
    <div class="header">
        <i class='bx bx-package'></i>
        <h3>Inventory Management</h3>
    </div>
    
    <form action="add_inventory.php" method="POST" style="padding: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
        <input type="text" name="item_name" placeholder="Item Name" required style="flex: 1; padding: 8px; border-radius: 5px; border: 1px solid #ddd;">
        <input type="number" name="stock_qty" placeholder="Qty" required style="width: 80px; padding: 8px; border-radius: 5px; border: 1px solid #ddd;">
        <button type="submit" name="add_stock" class="report" style="border: none; cursor: pointer;">Add Item</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Item Name</th>
                <th>Stock Level</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $inv_res = mysqli_query($conn, "SELECT * FROM inventory_data ORDER BY stock_qty ASC");
            while($inv_row = mysqli_fetch_assoc($inv_res)) {
                // Determine status color based on quantity
                $status_class = ($inv_row['stock_qty'] <= 5) ? 'process' : 'completed'; 
                $status_text = ($inv_row['stock_qty'] <= 5) ? 'Low Stock' : 'In Stock';

                echo "<tr>
                        <td>".$inv_row['item_name']."</td>
                        <td>".$inv_row['stock_qty']."</td>
                        <td><span class='status ".$status_class."'>".$status_text."</span></td>
                      </tr>";
            }
            ?>
        </tbody>
    </table>
</div>
                <div class="orders">
                    <div class="header">
                        <i class='bx bx-history'></i><h3>Recent Sales</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Price</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $res = mysqli_query($conn, "SELECT * FROM sales_data LIMIT 10");
                            while($row = mysqli_fetch_assoc($res)) {
                                echo "<tr>
                                    <td>".$row['product_name']."</td>
                                    <td>".$row['quantity']."</td>
                                    <td>₱".$row['price']."</td>
                                    <td>".$row['sale_date']."</td>
                                </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
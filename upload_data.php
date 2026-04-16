<?php 
session_start();
require 'config.php';
if (!isset($_SESSION['user_id'])) {

    header("Location: index.php"); // Huwag nang gagamit ng login_register.php

    exit();

}

// 1. DITO NATIN I-DEFINE SI ALERT COUNT PARA SA SIDEBAR BADGE
$alert_count_query = mysqli_query($conn, "SELECT COUNT(*) as alerts FROM inventory WHERE stock_qty <= 20");
$alert_count = ($alert_count_query) ? (mysqli_fetch_assoc($alert_count_query)['alerts'] ?? 0) : 0;

// 2. SALES SUBMIT LOGIC (Kung kailangan mo pa ito sa page na ito)
if (isset($_POST['submit_sales'])) {
    $product_id = $_POST['product_id'];
    $qty = $_POST['qty'];
    $total = $_POST['total'];

    $sql = "INSERT INTO sales (product_id, quantity, total_amount) VALUES ('$product_id', '$qty', '$total')";
    
    if ($conn->query($sql)) {
        $uid = $_SESSION['user_id'] ?? 0;
        $uname = $_SESSION['username'] ?? 'Admin';
        $action = "Uploaded Sales Data";
        $details = "Sold $qty units of Product ID: $product_id";
        
        $log_query = "INSERT INTO activity_log (user_id, username, action, action_details) 
                      VALUES ('$uid', '$uname', '$action', '$details')";
        $conn->query($log_query);

        header("Location: upload_data.php?msg=Success");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="Dstyle.css">
    <title>CraveCast - Upload Data</title>
    <style>
        /* UI Consistency Fix */
        .sidebar .side-menu li.active::before, .sidebar .side-menu li.active::after { display: none !important; }
        .sidebar .side-menu li.active { border: none !important; background: var(--grey) !important; }
        .sidebar .side-menu li.active a { color: #000 !important; }
    </style>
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
            <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'inventory.php') ? 'active' : ''; ?>">
                <a href="inventory.php">
                    <i class='bx bx-package'></i>
                    <span>Inventory</span>
                    <?php if($alert_count > 0): ?>
                        <span style="background: #000; color: #fff; border-radius: 50%; padding: 2px 7px; font-size: 10px; margin-left: 8px; font-weight: bold; display: inline-block; min-width: 18px; text-align: center;">
                            <?php echo $alert_count; ?>
                        </span>
                    <?php endif; ?>
                </a>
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
                <a href="admin_login.php"><i class='bx bx-user-pin'></i>Admin & Login</a>
            </li>
            
            <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'settings.php') ? 'active' : ''; ?>">
                <a href="settings.php"><i class='bx bx-cog'></i>Settings</a>
            </li>
        </ul>
        <ul class="side-menu">
            <li><a href="logout.php" class="logout"><i class='bx bx-log-out-circle'></i>Logout</a></li>
        </ul>
    </div>

    <div class="content">
        <nav>
            <i class='bx bx-menu'></i>
            <form action="#" style="flex-grow: 1;"></form> 
            <a href="#" class="profile"><img src="logo.png"></a>
        </nav>

        <main>
            <?php if(isset($_GET['msg'])): ?>
                <div style="padding: 15px; border-radius: 10px; margin-bottom: 20px; font-weight: 600; 
                    <?php 
                        if($_GET['msg'] == 'Success') echo 'background: #BBF7D0; color: #388E3C;';
                        elseif($_GET['msg'] == 'InvalidFormat') echo 'background: #FECDD3; color: #D32F2F;';
                        else echo 'background: #FFF2C6; color: #FBC02D;';
                    ?>">
                    <?php
                        if($_GET['msg'] == 'Success') echo "Data fetched successfully! Inventory updated.";
                        if($_GET['msg'] == 'InvalidFormat') echo "Restriction Error: CSV header must follow required format.";
                        if($_GET['msg'] == 'PartialSuccess') echo "Imported ".$_GET['count']." rows.";
                    ?>
                </div>
            <?php endif; ?>

            <div class="header">
                <div class="left">
                    <h1>Data Management</h1>
                    <p style="color: var(--dark-grey);">Upload historical data and manage inventory levels</p>
                </div>
            </div>

            <div class="bottom-data">
                <div class="orders">
                    <div class="upload-container" id="drop-area" style="text-align: center; padding: 30px; border: 2px dashed #eee; border-radius: 20px;">
                        <form action="import_sales.php" method="POST" enctype="multipart/form-data" id="uploadForm">
                            <i class='bx bx-cloud-upload' style="font-size: 5rem; color: #333;"></i>
                            <h3>Upload Historical Sales Data</h3>
                            <p>Select your CSV file to update inventory</p>
                            <input type="file" name="csv_file" id="fileElem" accept=".csv" hidden onchange="handleFiles(this.files)">
                            <button type="button" class="status process" style="border:none; cursor:pointer; padding: 12px 30px; margin-top: 15px;" onclick="document.getElementById('fileElem').click()">Select File</button>
                            <div id="gallery" style="margin-top: 15px; font-weight: 600; color: #388E3C;"></div>
                            <button type="submit" name="import" class="report" style="border:none; cursor:pointer; background: #000; color: white; padding: 10px 20px; border-radius: 8px; margin-top: 10px; display: none;" id="uploadBtn">
                                Confirm Upload
                            </button>
                        </form>
                    </div>
                </div>

                <div class="reminders">
                    <div class="header">
                        <i class='bx bx-list-check'></i>
                        <h3>File Requirements</h3>
                    </div>
                    <ul class="task-list">
                        <li><p><i class='bx bx-check-circle' style='color:green;'></i> Date (YYYY-MM-DD)</p></li>
                        <li><p><i class='bx bx-check-circle' style='color:green;'></i> Product Name</p></li>
                        <li><p><i class='bx bx-check-circle' style='color:green;'></i> Quantity Sold</p></li>
                        <li><p><i class='bx bx-check-circle' style='color:green;'></i> Unit Price (₱)</p></li>
                    </ul>
                </div>
            </div>

            <div class="bottom-data">
                <div class="orders">
                    <div class="header">
                        <i class='bx bx-history'></i>
                        <h3>Recently Uploaded Records</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $result = mysqli_query($conn, "SELECT * FROM sales_data ORDER BY id DESC LIMIT 5");
                            if($result && mysqli_num_rows($result) > 0) {
                                while($row = mysqli_fetch_assoc($result)) {
                                    echo "<tr>
                                            <td><strong>".htmlspecialchars($row['product_name'])."</strong></td>
                                            <td>{$row['quantity']}</td>
                                            <td>₱".number_format($row['price'], 2)."</td>
                                            <td>{$row['sale_date']}</td>
                                          </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' style='text-align:center;'>No records found.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script src="Dindex.js"></script>
    <script>
        function handleFiles(files) {
            if (files.length > 0) {
                document.getElementById('gallery').innerText = "Selected File: " + files[0].name;
                document.getElementById('uploadBtn').style.display = "inline-block";
            }
        }
    </script>
</body>
</html>
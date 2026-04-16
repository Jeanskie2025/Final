<?php 
session_start();
include 'config.php';

// 1. SECURITY: Owner lang ang pwedeng makakita ng Trends/Pera
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Owner') {
    header("Location: user_page.php?msg=Restricted");
    exit();
}

// 2. SIDEBAR BADGE
$alert_count_query = mysqli_query($conn, "SELECT COUNT(*) as alerts FROM inventory WHERE stock_qty <= 20");
$alert_count = mysqli_fetch_assoc($alert_count_query)['alerts'] ?? 0;

// 3. TRENDS LOGIC: Kunin natin ang Top Selling Items (Audit)
$trends_query = mysqli_query($conn, "SELECT product_name, SUM(quantity) as total_qty, SUM(quantity * price) as total_revenue 
                                     FROM sales_data 
                                     GROUP BY product_name 
                                     ORDER BY total_qty DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="Dstyle.css"> 
    <title>CraveCast - Sales Trends</title>
    <style>
        .sidebar .side-menu li.active { border: none !important; background: var(--grey) !important; }
        .sidebar .side-menu li.active a { color: #000 !important; border-left: 4px solid #000; }
        main { padding: 20px !important; }
        .status.completed { background: #BBF7D0 !important; color: #166534 !important; }
    </style>
</head>
<body>

    <div class="sidebar">
        <a href="user_page.php" class="logo"><div class="logo-name"><span>Crave</span>Cast</div></a>
        <ul class="side-menu">
            <li><a href="user_page.php"><i class='bx bxs-dashboard'></i>Dashboard</a></li>
            <li><a href="inventory.php"><i class='bx bx-package'></i>Inventory</a></li>
            <li><a href="forecast.php"><i class='bx bx-analyse'></i>Forecast</a></li>
            <li><a href="events.php"><i class='bx bx-message-square-dots'></i>Events</a></li>
            
            <li class="active"><a href="sales_trends.php"><i class='bx bx-line-chart'></i>Sales Trends</a></li>
            <li><a href="admin_login.php"><i class='bx bx-user-pin'></i>Admin & Login</a></li>
            <li><a href="upload_data.php"><i class='bx bx-cloud-upload'></i>Upload Data</a></li>
            <li><a href="settings.php"><i class='bx bx-cog'></i>Settings</a></li>
        </ul>
        <ul class="side-menu"><li><a href="logout.php" class="logout"><i class='bx bx-log-out-circle'></i>Logout</a></li></ul>
    </div>

    <div class="content">
        <nav><i class='bx bx-menu'></i><form style="flex-grow:1;"></form><a href="#" class="profile"><img src="logo.png"></a></nav>

        <main>
            <div class="header">
                <div class="left">
                    <h1>Sales Performance Trends</h1>
                    <p style="color: #888;">Analyze which milk tea flavors are dominating the market</p>
                </div>
            </div>

            <div class="bottom-data">
                <div class="orders">
                    <div class="header">
                        <i class='bx bx-trending-up'></i>
                        <h3>Product Ranking (By Volume)</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Flavor / Item</th>
                                <th style="text-align: center;">Total Sold</th>
                                <th style="text-align: center;">Total Revenue</th>
                                <th style="text-align: center;">Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($trends_query && mysqli_num_rows($trends_query) > 0) {
                                while($trend = mysqli_fetch_assoc($trends_query)) {
                                    echo "<tr>
                                            <td><strong>".htmlspecialchars($trend['product_name'])."</strong></td>
                                            <td style='text-align: center;'>".number_format($trend['total_qty'])." cups</td>
                                            <td style='text-align: center;'>₱".number_format($trend['total_revenue'], 2)."</td>
                                            <td style='text-align: center;'><span class='status completed'>High Demand</span></td>
                                          </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' style='text-align:center; padding:30px;'>No sales data found. Upload CSV first.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script src="Dindex.js"></script>
</body>
</html>
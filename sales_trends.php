<?php 
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['role'] ?? 'Staff';

// SECURITY: Owner lang ang dapat dito
if ($role !== 'Owner') {
    header("Location: user_page.php");
    exit();
}

// --- INITIALIZATION NG MGA VARIABLES ---
$daily_data = ['qty' => 0, 'orders' => 0];
$weekly_sales = 0;
$monthly_sales = 0;
$top_product = "None";

if ($conn) {
    // 1. Daily Data (Sold & Orders Today)
    $daily_query = mysqli_query($conn, "SELECT SUM(quantity) as qty, COUNT(*) as orders FROM sales_data WHERE DATE(sale_date) = CURDATE()");
    $daily_data = mysqli_fetch_assoc($daily_query);

    // 1.1 Top Product Today para sa Tooltip
    $top_query = mysqli_query($conn, "SELECT product_name FROM sales_data WHERE DATE(sale_date) = CURDATE() GROUP BY product_name ORDER BY SUM(quantity) DESC LIMIT 1");
    $top_product = mysqli_fetch_assoc($top_query)['product_name'] ?? "No sales";

    // 2. Weekly Revenue
    $weekly_query = mysqli_query($conn, "SELECT SUM(quantity * price) as total FROM sales_data WHERE YEARWEEK(sale_date, 1) = YEARWEEK(CURDATE(), 1)");
    $weekly_sales = mysqli_fetch_assoc($weekly_query)['total'] ?? 0;

    // 3. Monthly Revenue
    $monthly_query = mysqli_query($conn, "SELECT SUM(quantity * price) as total FROM sales_data WHERE MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE())");
    $monthly_sales = mysqli_fetch_assoc($monthly_query)['total'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="Dstyle.css"> 
    <title>CraveCast - Sales Performance Analytics</title>
    <style>
        :root {
            --brand-black: #000000;
            --white-bg: #ffffff;
            --grey-text: #666;
            --border-color: #eeeeee;
        }

        /* Sidebar Professional Fix */
        .sidebar .side-menu li.active { border: none !important; background: #eee !important; }
        .sidebar .side-menu li.active a { color: #000 !important; border-left: 4px solid var(--brand-black); font-weight: bold; }
        
        /* 4-Column Grid */
        .inventory-sales-grid { 
            display: grid; 
            grid-template-columns: repeat(4, 1fr); 
            gap: 15px; 
            margin-bottom: 25px; 
        }
        
        /* --- TOOLTIP & HOVER LOGIC --- */
        .sales-card { 
            background: #fff; 
            padding: 20px; 
            border-radius: 0; 
            border: 1px solid var(--border-color); 
            border-top: 4px solid var(--brand-black); 
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            position: relative; /* Para sa tooltip positioning */
            transition: all 0.3s ease;
            cursor: default;
        }

        .sales-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.05);
            border-color: var(--brand-black);
        }

        .summary-tooltip {
            visibility: hidden;
            width: 190px;
            background-color: var(--brand-black);
            color: #fff;
            text-align: center;
            padding: 10px;
            position: absolute;
            z-index: 100;
            bottom: 110%; /* Lalabas sa itaas ng card */
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.65rem;
            line-height: 1.4;
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
            border-radius: 0;
        }

        /* Arrow ng tooltip */
        .summary-tooltip::after {
            content: "";
            position: absolute;
            top: 100%;
            left: 50%;
            margin-left: -5px;
            border-width: 5px;
            border-style: solid;
            border-color: var(--brand-black) transparent transparent transparent;
        }

        .sales-card:hover .summary-tooltip {
            visibility: visible;
            opacity: 1;
        }

        .sales-card h3 { font-size: 1.4rem; font-weight: 800; color: #000; margin-bottom: 5px; }
        .sales-card p { font-size: 0.65rem; color: var(--grey-text); text-transform: uppercase; letter-spacing: 1px; font-weight: 700; }

        /* Action Buttons */
        .btn-action { 
            padding: 10px 18px; 
            border-radius: 0; 
            text-decoration: none; 
            font-weight: 700; 
            font-size: 0.75rem; 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: 0.3s;
            border: 2px solid var(--brand-black);
        }
        .btn-black { background: var(--brand-black); color: #fff; }
        .btn-black:hover { background: #fff; color: var(--brand-black); }
        
        .btn-white { background: #fff; color: var(--brand-black); border: 2px solid #eee; }
        .btn-white:hover { border-color: var(--brand-black); }

        .bottom-data > div { border-radius: 0 !important; border: 1px solid var(--border-color) !important; background: #fff !important; }
        table thead th { background: #f9f9f9; padding: 15px; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; font-weight: 700; color: #333; }
        table tbody td { padding: 12px; font-size: 0.85rem; border-bottom: 1px solid #f5f5f5; }

        main { padding: 30px !important; background-color: var(--white-bg) !important; min-height: 100vh; }

        @media screen and (max-width: 1024px) {
            .inventory-sales-grid { grid-template-columns: repeat(2, 1fr); }
        }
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
        <?php if ($role == 'Owner'): ?>
            <li class="active"><a href="sales_trends.php"><i class='bx bx-line-chart'></i>Sales Trends</a></li>
            <li><a href="upload_data.php"><i class='bx bx-cloud-upload'></i>Upload Data</a></li>
            <li><a href="admin_login.php"><i class='bx bx-user-pin'></i>Admin & Login</a></li>
            <li><a href="settings.php"><i class='bx bx-cog'></i>Settings</a></li>
        <?php endif; ?>
    </ul>
    <ul class="side-menu"><li><a href="logout.php" class="logout"><i class='bx bx-log-out-circle'></i>Logout</a></li></ul>
</div>

<div class="content">
    <nav><i class='bx bx-menu'></i><form style="flex-grow:1;"></form><a href="#" class="profile"><img src="logo.png"></a></nav>

    <main>
        <div class="header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:30px;">
            <div class="left">
                <h1 style="font-weight: 800; font-size: 2.2rem;">Sales Analytics</h1>
                <p style="color: #888; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px;">Store Performance Tracking</p>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="upload_data.php" class="btn-action btn-white"><i class='bx bx-upload'></i> Import CSV</a>
                <a href="export_sales.php" class="btn-action btn-black"><i class='bx bx-download'></i> Export</a>
            </div>
        </div>

        <div class="inventory-sales-grid">
            <div class="sales-card">
                <div class="summary-tooltip">
                    <strong>TOP PRODUCT:</strong><br>
                    <?php echo $top_product; ?>
                </div>
                <h3><?php echo number_format($daily_data['qty'] ?? 0); ?></h3>
                <p>Units Sold Today</p>
            </div>

            <div class="sales-card">
                <div class="summary-tooltip">
                    <strong>AVERAGE VALUE:</strong><br>
                    ₱<?php echo ($daily_data['orders'] > 0) ? number_format(($daily_sales_total / $daily_data['orders']), 2) : '0.00'; ?> per order
                </div>
                <h3><?php echo number_format($daily_data['orders'] ?? 0); ?></h3>
                <p>Total Orders Today</p>
            </div>

            <div class="sales-card">
                <div class="summary-tooltip">
                    <strong>WEEKLY SUMMARY:</strong><br>
                    Total gross revenue from the last 7 days.
                </div>
                <h3>₱<?php echo number_format($weekly_sales, 2); ?></h3>
                <p>Weekly Revenue</p>
            </div>

            <div class="sales-card">
                <div class="summary-tooltip">
                    <strong>MONTHLY TARGET:</strong><br>
                    Tracking performance for the current month.
                </div>
                <h3>₱<?php echo number_format($monthly_sales, 2); ?></h3>
                <p>Monthly Revenue</p>
            </div>
        </div>

        <div class="bottom-data">
            <div class="orders">
                <div class="header" style="padding: 20px; border-bottom: 1px solid #f5f5f5;">
                    <h3 style="font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; font-weight: 800;">Recent Transaction History</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Product Detail</th>
                            <th style="text-align:center;">Qty</th>
                            <th style="text-align:center;">Price Point</th>
                            <th style="text-align:center;">Date Recorded</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $res = mysqli_query($conn, "SELECT * FROM sales_data ORDER BY sale_date DESC LIMIT 15");
                        if(mysqli_num_rows($res) > 0) {
                            while($row = mysqli_fetch_assoc($res)) {
                                echo "<tr>
                                        <td><strong>".htmlspecialchars($row['product_name'])."</strong></td>
                                        <td style='text-align:center;'>{$row['quantity']}</td>
                                        <td style='text-align:center;'>₱".number_format($row['price'], 2)."</td>
                                        <td style='text-align:center; color:#888;'>".date('M d, Y', strtotime($row['sale_date']))."</td>
                                      </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' style='text-align:center; padding:40px; color:#ccc;'>Waiting for uploaded data...</td></tr>";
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
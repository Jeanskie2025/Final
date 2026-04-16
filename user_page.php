<?php 
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['role'] ?? 'Staff';

// --- INITIALIZATION ---
$daily_sold = 0; $daily_orders = 0; $weekly_sales = 0;
$has_data = false; $alert_count = 0;
$chart_labels = [];
$chart_values = [];

if ($conn) {
    // Check data existence
    $check_data = mysqli_query($conn, "SELECT id FROM sales_data LIMIT 1");
    if ($check_data && mysqli_num_rows($check_data) > 0) {
        $has_data = true;
        
        // Stats Overview
        $sold_query = mysqli_query($conn, "SELECT SUM(quantity) as total FROM sales_data WHERE DATE(sale_date) = CURDATE()");
        $daily_sold = mysqli_fetch_assoc($sold_query)['total'] ?? 0;

        $order_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM sales_data WHERE DATE(sale_date) = CURDATE()");
        $daily_orders = mysqli_fetch_assoc($order_query)['total'] ?? 0;

        if ($role == 'Owner') {
            $weekly_query = mysqli_query($conn, "SELECT SUM(quantity * price) as total FROM sales_data WHERE YEARWEEK(sale_date, 1) = YEARWEEK(CURDATE(), 1)");
            $weekly_sales = mysqli_fetch_assoc($weekly_query)['total'] ?? 0;
        }

        // --- CHART DATA GENERATION (Last 7 Days) ---
        $chart_query = mysqli_query($conn, "SELECT DATE(sale_date) as d, SUM(quantity) as t 
                                            FROM sales_data 
                                            GROUP BY DATE(sale_date) 
                                            ORDER BY DATE(sale_date) DESC LIMIT 7");
        while ($row = mysqli_fetch_assoc($chart_query)) {
            $chart_labels[] = date('D', strtotime($row['d'])); // Day name (Mon, Tue, etc.)
            $chart_values[] = (int)$row['t'];
        }
        $chart_labels = array_reverse($chart_labels);
        $chart_values = array_reverse($chart_values);
    }
    
    $alert_count_query = mysqli_query($conn, "SELECT COUNT(*) as alerts FROM inventory WHERE stock_qty <= 20");
    $alert_count = mysqli_fetch_assoc($alert_count_query)['alerts'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="Dstyle.css"> 
    <title>CraveCast - Dashboard</title>
    <style>
        :root { --brand-black: #000000; --white-bg: #ffffff; --grey: #f1f1f1; }
        .sidebar .side-menu li.active { border: none !important; background: var(--grey) !important; }
        .sidebar .side-menu li.active a { color: #000 !important; border-left: 4px solid var(--brand-black); font-weight: bold; }
        
        .dashboard-analytics { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 25px; }
        .analytics-card { 
            background: #fff; padding: 20px; border-radius: 0; border: 1px solid #eee; 
            border-top: 4px solid var(--brand-black); box-shadow: 0 1px 3px rgba(0,0,0,0.05); 
        }
        .analytics-card h3 { font-size: 1.5rem; font-weight: 800; color: #000; }
        .analytics-card p { font-size: 0.7rem; color: #888; text-transform: uppercase; letter-spacing: 1px; font-weight: 700; }

        .bottom-data > div { border-radius: 0 !important; border: 1px solid #eee !important; background: #fff !important; }
        .status { border-radius: 0 !important; padding: 4px 10px; font-weight: bold; text-transform: uppercase; font-size: 0.7rem; }
        .status.process { background: #000 !important; color: #fff !important; } 
        .status.pending { background: #eee !important; color: #333 !important; } 

        main { padding: 30px !important; background-color: #fafafa !important; min-height: 100vh; }
        .chart-container { background: #fff; padding: 20px; border-top: 4px solid #000; border: 1px solid #eee; margin-bottom: 25px; }
   /* Card Hover Effect */
.analytics-link {
    text-decoration: none;
    color: inherit;
    display: block;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.analytics-link:hover .analytics-card {
    transform: translateY(-5px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    border-color: var(--brand-black);
} </style>
</head>
<body>

    <div class="sidebar">
        <a href="user_page.php" class="logo"><div class="logo-name"><span>Crave</span>Cast</div></a>
        <ul class="side-menu">
            <li class="active"><a href="user_page.php"><i class='bx bxs-dashboard'></i>Dashboard</a></li>
            <li><a href="inventory.php"><i class='bx bx-package'></i>Inventory</a></li>
            <li><a href="forecast.php"><i class='bx bx-analyse'></i>Forecast</a></li>
            <li><a href="events.php"><i class='bx bx-message-square-dots'></i>Events</a></li>
            <?php if ($role == 'Owner'): ?>
                <li><a href="sales_trends.php"><i class='bx bx-line-chart'></i>Sales Trends</a></li>
                <li><a href="upload_data.php"><i class='bx bx-cloud-upload'></i>Upload Data</a></li>
                <li><a href="admin_login.php"><i class='bx bx-user-pin'></i>Admin & Login</a></li>
                <li><a href="settings.php"><i class='bx bx-cog'></i>Settings</a></li>
            <?php endif; ?>
        </ul>
        <ul class="side-menu">
            <li><a href="logout.php" class="logout"><i class='bx bx-log-out-circle'></i>Logout</a></li>
        </ul>
    </div>

    <div class="content">
        <nav>
            <i class='bx bx-menu'></i>
            <form style="flex-grow:1;"></form>
            <a href="#" class="profile"><img src="logo.png"></a>
        </nav>

        <main>
            <div class="header">
                <div class="left">
                    <h1 style="font-weight: 800;">Dashboard Overview</h1>
                    <p style="color: #888; font-size: 0.8rem;">Logged as <strong><?php echo $role; ?></strong> | Binangonan Branch</p>
                </div>
            </div>

            <?php if (!$has_data): ?>
                <div class="bottom-data">
                    <div class="orders" style="text-align: center; padding: 50px; border-top: 4px solid #000;">
                        <i class='bx bx-cloud-upload' style='font-size: 3rem; color: #ccc;'></i>
                        <p style="color: #888; margin-top: 15px;">No historical sales data. Please upload a CSV file to begin.</p>
                    </div>
                </div>
            <?php else: ?>
               <div class="dashboard-analytics">
    <a href="sales_trends.php" class="analytics-link">
        <div class="analytics-card">
            <h3><?php echo number_format($daily_sold); ?></h3>
            <p>Units Sold Today</p>
        </div>
    </a>

    <a href="sales_trends.php" class="analytics-link">
        <div class="analytics-card">
            <h3><?php echo number_format($daily_orders); ?></h3>
            <p>Total Transactions</p>
        </div>
    </a>

    <?php if ($role == 'Owner'): ?>
    <a href="sales_trends.php" class="analytics-link">
        <div class="analytics-card">
            <h3>₱<?php echo number_format($weekly_sales, 2); ?></h3>
            <p>Weekly Revenue</p>
        </div>
    </a>
    <?php endif; ?>
</div>

                <div class="chart-container">
                    <h3 style="font-size: 0.8rem; letter-spacing:1px; text-transform:uppercase; margin-bottom: 20px;">7-Day Sales Performance</h3>
                    <canvas id="salesChart" style="width: 100%; max-height: 200px;"></canvas>
                </div>

                <div class="bottom-data">
                    <div class="orders" onclick="window.location.href='forecast.php';" style="cursor: pointer; flex: 1.5; border-top: 4px solid #000;">
                        <div class="header" style="padding-bottom:10px;"><h3 style="font-size: 0.8rem; letter-spacing:1px; text-transform:uppercase;">Demand Engine</h3></div>
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 20px; background: #fafafa; border: 1px solid #f0f0f0;">
                            <div><small style="color: #bbb; font-weight:700;">CONDITION</small><div id="user-weather-status" style="font-weight:600; font-size:0.9rem;">...</div></div>
                            <div style="text-align: center;"><small style="color: #bbb; font-weight:700;">TEMP</small><div id="user-temp-display" style="font-weight: 800; font-size:1.1rem;">--°C</div></div>
                            <div style="text-align: right;"><small style="color: #bbb; font-weight:700;">PREDICTED DEMAND</small>
                                <div style="font-size: 1.5rem; font-weight: 900;"><span id="predictionValue">--</span> <small style="font-size:0.7rem;">cups</small></div>
                            </div>
                        </div>
                    </div>

                    <div class="reminders" style="flex: 1; border-top: 4px solid #000;">
                        <div class="header"><h3>Low Stocks</h3></div>
                        <div style="max-height: 180px; overflow-y: auto;">
                            <table style="width: 100%; font-size: 0.8rem; border:none;">
                                <tbody>
                                    <?php
                                    $stock_query = mysqli_query($conn, "SELECT item_name, stock_qty FROM inventory WHERE stock_qty <= 20 ORDER BY stock_qty ASC LIMIT 5");
                                    if(mysqli_num_rows($stock_query) > 0) {
                                        while($stock = mysqli_fetch_assoc($stock_query)) {
                                            $qty = $stock['stock_qty'];
                                            $status_class = ($qty <= 5) ? 'process' : 'pending'; 
                                            echo "<tr><td style='padding: 10px 0; border-bottom:1px solid #f9f9f9;'><strong>".$stock['item_name']."</strong></td>
                                                  <td style='text-align: right; border-bottom:1px solid #f9f9f9;'><span class='status ".$status_class."'>".$qty."</span></td></tr>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='2' style='text-align:center; padding: 20px; color:#ccc;'>Stocks are stable.</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="Dindex.js"></script> 
    <script src="Fscript.js"></script> 
    <script>
        // Initialize Weather & Prediction
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof getWeatherDetails === "function") { 
                getWeatherDetails("Binangonan"); 
            }

            // Initialize Chart
            const ctx = document.getElementById('salesChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($chart_labels); ?>,
                    datasets: [{
                        label: 'Units Sold',
                        data: <?php echo json_encode($chart_values); ?>,
                        borderColor: '#000',
                        backgroundColor: 'rgba(0, 0, 0, 0.05)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 4,
                        pointBackgroundColor: '#000'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: '#f0f0f0' }, ticks: { font: { size: 10 } } },
                        x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                    }
                }
            });
        });
    </script>
</body>
</html>
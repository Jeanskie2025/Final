<?php 
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['role'] ?? 'Staff';
$current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'Stock';

// --- 1. LIVE SALES CALCULATION & SUMMARIES ---
$daily_sales = 0; $weekly_sales = 0; $monthly_sales = 0;
$top_item_today = "None";

if ($conn) {
    // Daily Sales
    $daily_query = mysqli_query($conn, "SELECT SUM(quantity * price) as total FROM sales_data WHERE DATE(sale_date) = CURDATE()");
    $daily_sales = mysqli_fetch_assoc($daily_query)['total'] ?? 0;

    // Top Item Today
    $top_query = mysqli_query($conn, "SELECT product_name FROM sales_data WHERE DATE(sale_date) = CURDATE() GROUP BY product_name ORDER BY SUM(quantity) DESC LIMIT 1");
    if ($top_query && mysqli_num_rows($top_query) > 0) {
        $top_item_today = mysqli_fetch_assoc($top_query)['product_name'];
    } else {
        $top_item_today = "No benta today";
    }

    // Weekly & Monthly Sales
    $weekly_query = mysqli_query($conn, "SELECT SUM(quantity * price) as total FROM sales_data WHERE YEARWEEK(sale_date, 1) = YEARWEEK(CURDATE(), 1)");
    $weekly_sales = mysqli_fetch_assoc($weekly_query)['total'] ?? 0;

    $monthly_query = mysqli_query($conn, "SELECT SUM(quantity * price) as total FROM sales_data WHERE MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE())");
    $monthly_sales = mysqli_fetch_assoc($monthly_query)['total'] ?? 0;
}

// --- 2. ADD STOCK LOGIC (With Activity Log) ---
if (isset($_POST['save_stock'])) {
    $item_name = mysqli_real_escape_string($conn, $_POST['item_name']);
    $qty = (int)$_POST['stock_qty'];
    $unit = mysqli_real_escape_string($conn, $_POST['unit']);
    $type = mysqli_real_escape_string($conn, $_POST['item_type']);
    
    $insert = "INSERT INTO inventory (item_name, total_stock, stock_qty, unit, item_type) 
               VALUES ('$item_name', '$qty', '$qty', '$unit', '$type')";
    
    if(mysqli_query($conn, $insert)) {
        // Log the activity ONLY after successful insert
        $log_user = $_SESSION['username'];
        $log_id = $_SESSION['user_id'];
        $details = "Added $qty $unit of $item_name to $type";
        
        mysqli_query($conn, "INSERT INTO activity_log (user_id, username, action, action_details) 
                            VALUES ('$log_id', '$log_user', 'ADD_INVENTORY', '$details')");

        header("Location: inventory.php?tab=$type");
        exit();
    }
}

// --- 3. DELETE LOGIC ---
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $tab = mysqli_real_escape_string($conn, $_GET['tab']);
    mysqli_query($conn, "DELETE FROM inventory WHERE item_id = $id");
    header("Location: inventory.php?tab=$tab");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="Dstyle.css"> 
    <title>CraveCast - Inventory Management</title>
    <style>
        :root { --brand-black: #000000; --white-bg: #ffffff; --grey-text: #666666; --light-grey-bg: #f5f5f5; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background-color: #fafafa; margin: 0; }
        
        /* Sidebar & Layout Fixes */
        .sidebar .side-menu li.active { background: #eee !important; }
        .sidebar .side-menu li.active a { color: #000 !important; border-left: 4px solid var(--brand-black); font-weight: bold;}
        
        .inventory-sales-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 25px; }

        .analytics-link { text-decoration: none; color: inherit; display: block; }
        .sales-card { 
            background: var(--white-bg); padding: 20px; border: 1px solid #e0e0e0; 
            border-top: 4px solid var(--brand-black); transition: 0.3s; position: relative;
        }
        .sales-card:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        
        .sales-card h3 { font-size: 1.3rem; font-weight: 800; margin: 0; }
        .sales-card p { font-size: 0.65rem; color: var(--grey-text); text-transform: uppercase; letter-spacing: 1px; font-weight: 700; margin-top: 5px; }

        .tab-menu { display: flex; gap: 0; margin-bottom: 25px; border-bottom: 2px solid #eee; }
        .tab-btn { padding: 12px 25px; text-decoration: none; font-weight: 700; font-size: 0.7rem; text-transform: uppercase; color: #888; }
        .active-tab { background: #000; color: #fff !important; }
        
        .btn-black-rect {
            background: #000; color: #fff; border: 2px solid #000; padding: 10px 18px;
            font-weight: 700; font-size: 0.7rem; text-transform: uppercase;
            cursor: pointer; display: inline-flex; align-items: center; gap: 8px;
        }
        .btn-black-rect:hover { background: #fff; color: #000; }

        table { width: 100%; border-collapse: collapse; background: #fff; }
        table thead th { background: #fafafa; font-size: 0.65rem; text-transform: uppercase; padding: 15px; border-bottom: 2px solid #eee; text-align: left; }
        table tbody td { padding: 15px; border-bottom: 1px solid #eee; font-size: 0.85rem; }
        
        .status { padding: 4px 10px; font-weight: 800; font-size: 0.6rem; text-transform: uppercase; border-radius: 2px; }
        .status.process { background: #000; color: #fff; } /* Low Stock */
        .status.completed { background: #eee; color: #333; } /* Stable */

        main { padding: 30px !important; min-height: 100vh; }
        .modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:9999; }
    </style>
</head>
<body>

    <div class="sidebar">
        <a href="user_page.php" class="logo"><div class="logo-name"><span>Crave</span>Cast</div></a>
        <ul class="side-menu">
            <li><a href="user_page.php"><i class='bx bxs-dashboard'></i>Dashboard</a></li>
            <li class="active"><a href="inventory.php"><i class='bx bx-package'></i>Inventory</a></li>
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
        <nav><i class='bx bx-menu'></i><form style="flex-grow:1;"></form><a href="#" class="profile"><img src="logo.png"></a></nav>
        
        <main>
            <div class="header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:30px;">
                <h1>Inventory Management</h1>
                <button class="btn-black-rect" onclick="document.getElementById('addStockModal').style.display='block'">
                    <i class='bx bx-plus'></i> Add New Entry
                </button>
            </div>

            <div class="inventory-sales-grid">
                <div class="sales-card">
                    <h3>₱<?php echo number_format($daily_sales, 2); ?></h3>
                    <p>Daily Sales</p>
                    <small style="font-size:10px; color:gray;">Top: <?php echo htmlspecialchars($top_item_today); ?></small>
                </div>
                <div class="sales-card">
                    <h3>₱<?php echo number_format($weekly_sales, 2); ?></h3>
                    <p>Weekly Sales</p>
                </div>
                <div class="sales-card">
                    <h3>₱<?php echo number_format($monthly_sales, 2); ?></h3>
                    <p>Monthly Sales</p>
                </div>
            </div>

            <div class="tab-menu">
                <a href="inventory.php?tab=Stock" class="tab-btn <?php echo ($current_tab == 'Stock') ? 'active-tab' : ''; ?>">Ingredients</a>
                <a href="inventory.php?tab=Supply" class="tab-btn <?php echo ($current_tab == 'Supply') ? 'active-tab' : ''; ?>">Supplies</a>
            </div>

            <div class="bottom-data">
                <table>
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Initial Stock</th>
                            <th>Current Stock</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $tab_safe = mysqli_real_escape_string($conn, $current_tab);
                        $res = mysqli_query($conn, "SELECT * FROM inventory WHERE item_name = '$tab_safe' ORDER BY stock_qty ASC");
                        
                        if ($res && mysqli_num_rows($res) > 0) {
                            while($row = mysqli_fetch_assoc($res)) {
                                $qty = $row['stock_qty'];
                                $status_class = ($qty <= 20) ? 'process' : 'completed';
                                $status_text = ($qty <= 20) ? 'Low Stock' : 'Stable';
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['item_name']); ?></strong></td>
                                    <td style="color:#888;"><?php echo $row['total_stock']." ".$row['unit']; ?></td>
                                    <td><b><?php echo $qty; ?></b> <?php echo $row['unit']; ?></td>
                                    <td><span class="status <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                    <td>
                                        <a href="inventory.php?delete=<?php echo $row['item_id']; ?>&tab=<?php echo $current_tab; ?>" onclick="return confirm('Sigurado ka?')">
                                            <i class='bx bx-trash' style='color:#000; font-size:1.1rem;'></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php
                            }
                        } else {
                            echo "<tr><td colspan='5' style='text-align:center; padding:40px; color:#ccc;'>Walang record para sa $current_tab.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <div id="addStockModal" class="modal">
        <div class="modal-content" style="background:#fff; width:350px; margin:10% auto; padding:30px; border-top:5px solid #000; position:relative;">
            <h2 style="font-weight:800; margin-bottom:20px;">Add New Entry</h2>
            <form method="POST">
                <input type="hidden" name="item_type" value="<?php echo htmlspecialchars($current_tab); ?>">
                
                <label style="font-size:0.6rem; font-weight:800; color:#888; display:block; margin-bottom:5px;">ITEM NAME</label>
                <input type="text" name="item_name" required style="width:100%; padding:10px; margin-bottom:15px; border:1px solid #ddd; box-sizing: border-box;">
                
                <label style="font-size:0.6rem; font-weight:800; color:#888; display:block; margin-bottom:5px;">QUANTITY</label>
                <input type="number" name="stock_qty" required style="width:100%; padding:10px; margin-bottom:15px; border:1px solid #ddd; box-sizing: border-box;">
                
                <label style="font-size:0.6rem; font-weight:800; color:#888; display:block; margin-bottom:5px;">UNIT (e.g. kg, pcs)</label>
                <input type="text" name="unit" required style="width:100%; padding:10px; margin-bottom:20px; border:1px solid #ddd; box-sizing: border-box;">
                
                <button type="submit" name="save_stock" class="btn-black-rect" style="width:100%; justify-content:center;">Save Entry</button>
                <button type="button" onclick="document.getElementById('addStockModal').style.display='none'" style="width:100%; background:none; border:none; color:#888; margin-top:15px; cursor:pointer; font-weight:700; font-size:0.7rem;">CANCEL</button>
            </form>
        </div>
    </div>

    <script src="Dindex.js"></script>
    <script>
        // Close modal if clicked outside
        window.onclick = function(event) {
            let modal = document.getElementById('addStockModal');
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
    </script>
</body>
</html>
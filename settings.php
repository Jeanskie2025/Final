<?php 
session_start();
include 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Owner') {
    header("Location: user_page.php?msg=Restricted");
    exit();
}
$role = $_SESSION['role'];

// --- KUKUHA NG DATA SA DATABASE ---
$settings_query = mysqli_query($conn, "SELECT * FROM system_settings WHERE id = 1");
$settings = mysqli_fetch_assoc($settings_query);

// Fallback values
$s_name = $settings['store_name'] ?? "CraveCast - Binangonan";
$s_contact = $settings['contact_number'] ?? "+63";
$s_threshold = $settings['stock_threshold'] ?? 20;
$s_api = $settings['weather_api_key'] ?? "";
$s_mode = $settings['forecast_mode'] ?? "standard";

// 2. SIDEBAR BADGE
$alert_count_query = mysqli_query($conn, "SELECT COUNT(*) as alerts FROM inventory WHERE stock_qty <= $s_threshold");
$alert_count = ($alert_count_query) ? (mysqli_fetch_assoc($alert_count_query)['alerts'] ?? 0) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="Dstyle.css"> 
    <title>CraveCast - System Settings</title>
    <style>
        :root {
            --brand-black: #000000;
            --white-bg: #ffffff;
            --cream-bg: #fafafa;
            --grey-border: #eeeeee;
        }

        /* Sidebar Professional Fix - Solid Black Highlight */
        .sidebar .side-menu li.active { border: none !important; background: #f1f1f1 !important; }
        .sidebar .side-menu li.active a { color: #000 !important; border-left: 4px solid var(--brand-black); font-weight: bold; }
        
        .settings-container { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px; }
        
        /* Rectangle Card Style - Black Accents */
        .settings-card { 
            background: #fff; 
            padding: 25px; 
            border-radius: 0; 
            border: 1px solid var(--grey-border); 
            border-top: 4px solid var(--brand-black);
            box-shadow: 0 1px 3px rgba(0,0,0,0.02); 
        }
        
        .settings-card h3 { 
            font-size: 0.9rem; 
            font-weight: 800; 
            margin-bottom: 20px; 
            display: flex; 
            align-items: center; 
            gap: 10px; 
            color: #000;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { 
            display: block; 
            font-size: 0.65rem; 
            font-weight: 800; 
            color: #888; 
            margin-bottom: 8px; 
            text-transform: uppercase; 
            letter-spacing: 1px;
        }
        
        /* Rectangle Inputs - No rounded corners */
        .form-group input, .form-group select { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid #ddd; 
            border-radius: 0; 
            background: #fff; 
            font-size: 0.85rem; 
            font-family: inherit;
        }
        
        .form-group input:focus { border-color: var(--brand-black); outline: none; }
        
        /* Solid Black Button - White text, Rectangle */
        .btn-save { 
            background: var(--brand-black); 
            color: #fff; 
            border: 2px solid var(--brand-black);
            padding: 15px 30px; 
            border-radius: 0; 
            font-weight: 800; 
            cursor: pointer; 
            transition: 0.3s; 
            width: 100%; 
            margin-top: 10px; 
            text-transform: uppercase;
            letter-spacing: 2px;
            font-size: 0.75rem;
        }
        
        .btn-save:hover { background: #fff; color: var(--brand-black); }
        
        .full-width { grid-column: span 2; }
        main { padding: 30px !important; background-color: var(--cream-bg); min-height: 100vh; }

        @media (max-width: 768px) { .settings-container { grid-template-columns: 1fr; } .full-width { grid-column: span 1; } }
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
            <li><a href="sales_trends.php"><i class='bx bx-line-chart'></i>Sales Trends</a></li>
            <li><a href="upload_data.php"><i class='bx bx-cloud-upload'></i>Upload Data</a></li>
            <li><a href="admin_login.php"><i class='bx bx-user-pin'></i>Admin & Login</a></li>
            <li class="active"><a href="settings.php"><i class='bx bx-cog'></i>Settings</a></li>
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
                <h1 style="color: #000; font-weight: 900; font-size: 2rem;">System Configuration</h1>
                <p style="color: #888; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px;">Internal Parameters & Security</p>
            </div>
        </div>

        <?php if(isset($_GET['status'])): ?>
            <?php if($_GET['status'] == 'success'): ?>
                <div style="background: #000; color: #fff; padding: 15px; border-radius: 0; margin-bottom: 25px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">
                    <i class='bx bx-check-circle'></i> Configuration Updated Successfully
                </div>
            <?php elseif($_GET['status'] == 'error'): ?>
                <div style="background: #ff4d4d; color: #fff; padding: 15px; border-radius: 0; margin-bottom: 25px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">
                    <i class='bx bx-x-circle'></i> 
                    <?php 
                        if(isset($_GET['msg']) && $_GET['msg'] == 'WrongPassword') echo "Invalid Current Password";
                        else echo "Update Failed";
                    ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <form method="POST" action="update_settings.php" class="settings-container">
            
            <div class="settings-card">
                <h3><i class='bx bx-store-alt'></i> Store Profile</h3>
                <div class="form-group">
                    <label>Store Entity Name</label>
                    <input type="text" name="store_name" value="<?php echo $s_name; ?>" required>
                </div>
                <div class="form-group">
                    <label>Official Contact</label>
                    <input type="text" name="contact" value="<?php echo $s_contact; ?>">
                </div>
                <div class="form-group">
                    <label>Base Currency</label>
                    <input type="text" value="Philippine Peso (PHP)" readonly style="background: #f9f9f9; color: #aaa; cursor: not-allowed;">
                </div>
            </div>

            <div class="settings-card">
                <h3><i class='bx bx-slider-alt'></i> Forecast Engine</h3>
                <div class="form-group">
                    <label>Inventory Warning Threshold</label>
                    <input type="number" name="stock_threshold" value="<?php echo $s_threshold; ?>" min="1">
                </div>
                <div class="form-group">
                    <label>WeatherAPI Access Key</label>
                    <input type="password" name="api_key" value="<?php echo $s_api; ?>">
                </div>
                <div class="form-group">
                    <label>XGBoost Weight Adjustment</label>
                    <select name="forecast_mode">
                        <option value="standard" <?php if($s_mode == 'standard') echo 'selected'; ?>>Standard (Predictive)</option>
                        <option value="aggressive" <?php if($s_mode == 'aggressive') echo 'selected'; ?>>Peak Load (Aggressive)</option>
                        <option value="conservative" <?php if($s_mode == 'conservative') echo 'selected'; ?>>Off-Peak (Conservative)</option>
                    </select>
                </div>
            </div>

            <div class="settings-card full-width">
                <h3><i class='bx bx-shield-quarter'></i> Security Credentials</h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label>Update New Password</label>
                        <input type="password" name="new_pass" placeholder="••••••••">
                    </div>
                    <div class="form-group">
                        <label>Re-type New Password</label>
                        <input type="password" name="confirm_pass" placeholder="••••••••">
                    </div>
                </div>
                <div class="form-group" style="margin-top: 15px; border-top: 1px solid #eee; padding-top: 25px;">
                    <label style="color: #000;">Authorize Changes (Current Password)</label>
                    <input type="password" name="current_pass" placeholder="Confirm your identity to save" required style="border: 2px solid #000;">
                </div>
                <button type="submit" class="btn-save">Execute Configuration Save</button>
            </div>
        </form>
    </main>
</div>
<script src="Dindex.js"></script>
</body>
</html>
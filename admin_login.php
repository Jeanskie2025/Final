<?php
session_start();
include 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Owner') {
    header("Location: admin_page.php?msg=Restricted");
    exit();
}

$role = $_SESSION['role'];

// --- DELETE USER LOGIC ---
if (isset($_GET['delete_user'])) {
    $id = (int)$_GET['delete_user'];
    // Iwasan ma-delete ang sarili
    if ($id != $_SESSION['user_id']) {
        mysqli_query($conn, "DELETE FROM users WHERE user_id = $id");
        header("Location: admin_login.php?msg=Deleted");
        exit();
        $details = "Deleted user ID: " . $id;
mysqli_query($conn, "INSERT INTO activity_log (user_id, username, action, action_details) 
                    VALUES ('{$_SESSION['user_id']}', '{$_SESSION['username']}', 'DELETE_USER', '$details')");
    }
}

// SIDEBAR BADGE
$alert_count_query = mysqli_query($conn, "SELECT COUNT(*) as alerts FROM inventory WHERE stock_qty <= 20");
$alert_count = ($alert_count_query) ? (mysqli_fetch_assoc($alert_count_query)['alerts'] ?? 0) : 0;

// ADD USER LOGIC
if (isset($_POST['add_user'])) {
    $uname = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $pass  = $_POST['password'];
    $u_role = $_POST['role'];

    $sql = "INSERT INTO users (username, email, password, role) VALUES ('$uname', '$email', '$pass', '$u_role')";
    if(mysqli_query($conn, $sql)) {
        header("Location: admin_login.php?msg=Success");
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
    <title>CraveCast - Admin</title>
    <style>
        :root { --brand-black: #000000; --white-bg: #ffffff; }

        .sidebar .side-menu li.active { border: none !important; background: var(--grey) !important; }
        .sidebar .side-menu li.active a { color: #000 !important; border-left: 4px solid var(--brand-black); font-weight: bold; }
        
        .bottom-data > div { border-radius: 0 !important; border: 1px solid #eee !important; background: #fff !important; padding: 15px !important; margin-bottom: 20px; }
        
        .status { border-radius: 0 !important; padding: 3px 8px; font-weight: 700; text-transform: uppercase; font-size: 0.6rem; }
        .status.process { background: var(--brand-black) !important; color: #fff !important; }
        .status.completed { background: #eee !important; color: #333 !important; }

        .btn-black-rect {
            background: var(--brand-black); color: #fff; border: 1px solid var(--brand-black);
            padding: 8px 16px; border-radius: 0; cursor: pointer; font-weight: 700;
            font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; transition: 0.3s;
        }
        .btn-black-rect:hover { background: #fff; color: var(--brand-black); }

        .modal-content { background:#fff; margin:5% auto; padding:25px; width:350px; border-radius: 0; border: 1px solid #eee; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .modal-content input, .modal-content select { border-radius: 0 !important; border: 1px solid #ddd; width: 100%; padding: 10px; margin-bottom: 12px; font-size: 0.8rem; }
        
        main { padding: 25px !important; background-color: var(--white-bg) !important; min-height: 100vh; }
        table thead th { font-size: 0.65rem; padding: 10px !important; background: #fafafa; }
        table tbody td { padding: 10px !important; font-size: 0.8rem; border-bottom: 1px solid #f9f9f9; }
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
                <li class="active"><a href="admin_login.php"><i class='bx bx-user-pin'></i>Admin & Login</a></li>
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
            <div class="header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 20px;">
                <div class="left">
                    <h1 style="font-weight: 800; font-size: 1.8rem;">Accounts Management</h1>
                    <p style="color: #888; font-size: 0.75rem;">Manage user permissions and security</p>
                </div>
                <button class="btn-black-rect" onclick="document.getElementById('userModal').style.display='block'">
                    <i class='bx bx-user-plus'></i> Add User
                </button>
            </div>

            <div class="bottom-data">
                <div class="orders">
                    <div class="header" style="margin-bottom:10px;"><h3>User List</h3></div>
                    <table>
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Email</th>
                                <th style="text-align: center;">Role</th>
                                <th style="text-align: center;">Action</th>
                            </tr>
                        </thead>
                       <tbody>
    <?php
    // Gagamit tayo ng 'timestamp', 'action', at 'action_details' 
    // base sa pinasa mong DB structure kanina.
    $log_res = mysqli_query($conn, "SELECT * FROM activity_log ORDER BY timestamp DESC LIMIT 10");

    if($log_res && mysqli_num_rows($log_res) > 0){
        while($l = mysqli_fetch_assoc($log_res)) {
            echo "<tr>
                    <td style='font-size:0.7rem; color:#888;'>".date('M d, H:i', strtotime($l['timestamp']))."</td>
                    <td><strong>".htmlspecialchars($l['username'])."</strong></td>
                    <td style='text-align: center;'>
                        <span class='status completed' style='font-size:0.55rem; padding: 2px 6px;'>".htmlspecialchars($l['action'])."</span>
                    </td>
                    <td style='font-size:0.75rem; color:#666;'>".htmlspecialchars($l['action_details'])."</td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='4' style='text-align:center; padding:30px; color:#ccc;'>Walang nakitang activity logs.</td></tr>";
    }
    ?>
</tbody>
                    </table>
                </div>
            </div>

           <div class="bottom-data">
    <div class="orders">
        <div class="header" style="margin-bottom:15px; border-bottom: 1px solid #f9f9f9; padding-bottom: 10px;">
            <h3 style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px;">System Audit Trail</h3>
            <p style="font-size: 0.65rem; color: #888;">Live tracking of user activities</p>
        </div>
        <table style="width: 100%;">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>User</th>
                    <th style="text-align: center;">Action</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Ginamit ang 'timestamp', 'action', at 'action_details' base sa db structure mo
                $log_res = mysqli_query($conn, "SELECT * FROM activity_log ORDER BY timestamp DESC LIMIT 10");
                
                if($log_res && mysqli_num_rows($log_res) > 0){
                    while($l = mysqli_fetch_assoc($log_res)) {
                        echo "<tr>
                                <td style='font-size:0.7rem; color:#888;'>".date('M d, H:i', strtotime($l['timestamp']))."</td>
                                <td><strong>".htmlspecialchars($l['username'])."</strong></td>
                                <td style='text-align: center;'>
                                    <span class='status completed' style='font-size:0.55rem; padding: 2px 6px;'>".htmlspecialchars($l['action'])."</span>
                                </td>
                                <td style='font-size:0.75rem; color:#666;'>".htmlspecialchars($l['action_details'])."</td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='4' style='text-align:center; padding:30px; color:#ccc;'>Walang nakitang activity logs.</td></tr>";
                }
                ?>
    
    <?php
    // Gagamit tayo ng tamang column names base sa pinasa mong DB structure
    $log_res = mysqli_query($conn, "SELECT * FROM activity_log ORDER BY timestamp DESC LIMIT 10");

    if($log_res && mysqli_num_rows($log_res) > 0){
        while($l = mysqli_fetch_assoc($log_res)) {
            // Siguraduhing ito LANG ang code sa loob ng while loop:
            $display_time = date('M d, H:i', strtotime($l['timestamp'])); 
            $display_action = htmlspecialchars($l['action']);             
            $display_details = htmlspecialchars($l['action_details']);     
            $display_user = htmlspecialchars($l['username']);

            echo "<tr>
                    <td style='font-size:0.7rem; color:#888;'>{$display_time}</td>
                    <td><strong>{$display_user}</strong></td>
                    <td style='text-align: center;'>
                        <span class='status completed' style='font-size:0.55rem; padding: 2px 6px;'>{$display_action}</span>
                    </td>
                    <td style='font-size:0.75rem; color:#666;'>{$display_details}</td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='4' style='text-align:center; padding:30px; color:#ccc;'>Walang nakitang activity logs.</td></tr>";
    }
    ?>
</tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <div id="userModal" style="display:none; position:fixed; z-index:9999; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
        <div class="modal-content">
            <h2 style="font-weight: 800; margin-bottom: 15px; font-size: 1.1rem;">Create Account</h2>
            <form action="admin_login.php" method="POST">
                <label style="font-size: 0.6rem; font-weight: 700; color: #888;">USERNAME</label>
                <input type="text" name="username" placeholder="e.g. staff_01" required>
                <label style="font-size: 0.6rem; font-weight: 700; color: #888;">EMAIL</label>
                <input type="email" name="email" placeholder="email@cravecast.com" required>
                <label style="font-size: 0.6rem; font-weight: 700; color: #888;">PASSWORD</label>
                <input type="password" name="password" placeholder="••••••••" required>
                <label style="font-size: 0.6rem; font-weight: 700; color: #888;">PERMISSION ROLE</label>
                <select name="role">
                    <option value="Staff">Staff Access</option>
                    <option value="Owner">Full Owner Access</option>
                </select>
                <div style="display:flex; gap:8px; margin-top:10px;">
                    <button type="submit" name="add_user" class="btn-black-rect" style="flex:2;">Create</button>
                    <button type="button" onclick="document.getElementById('userModal').style.display='none'" style="flex:1; background:none; border:none; color:#888; cursor:pointer; font-weight:700; text-transform:uppercase; font-size:0.6rem;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script src="Dindex.js"></script>
</body>
</html>
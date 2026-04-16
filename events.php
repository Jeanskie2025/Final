<?php 
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['role'] ?? 'Staff';

// SIDEBAR BADGE
$alert_count_query = mysqli_query($conn, "SELECT COUNT(*) as alerts FROM inventory WHERE stock_qty <= 20");
$alert_count = mysqli_fetch_assoc($alert_count_query)['alerts'] ?? 0;

// --- ADD EVENT LOGIC ---
if (isset($_POST['add_event'])) {
    $event_name = mysqli_real_escape_string($conn, $_POST['event_name']);
    $event_date = $_POST['event_date'];
    $description = mysqli_real_escape_string($conn, $_POST['description']);

    $sql = "INSERT INTO events (event_name, event_date, description) VALUES ('$event_name', '$event_date', '$description')";
    if(mysqli_query($conn, $sql)) {
        header("Location: events.php?msg=Success");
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
    <title>CraveCast - Events & Promos</title>
    <style>
        :root {
            --brand-black: #000000;
            --white-bg: #ffffff;
            --grey-text: #666666;
            --light-grey-bg: #f5f5f5;
        }

        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; }

        /* Sidebar Professional Fix */
        .sidebar .side-menu li.active { border: none !important; background: var(--grey) !important; }
        .sidebar .side-menu li.active a { color: #000 !important; border-left: 4px solid var(--brand-black); font-weight: bold; }
        
        /* White Background Area */
        main { padding: 30px !important; min-height: 100vh; background-color: var(--white-bg); }
        
        /* Rectangle Table */
        table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #eee; margin-top: 20px;}
        table thead th { background: var(--light-grey-bg); color: #000; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; font-weight: 700; padding: 12px; text-align: left;}
        table tbody td { padding: 12px; border-bottom: 1px solid #eee; font-size: 0.85rem;}

        /* Professional Buttons (Black/White Hover) */
        .btn-black-rect {
            background: var(--brand-black); 
            color: #fff; 
            border: 2px solid var(--brand-black);
            padding: 10px 20px; 
            border-radius: 0; 
            cursor: pointer; 
            font-weight: 700;
            font-size: 0.75rem; 
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-black-rect:hover { 
            background: var(--white-bg); 
            color: var(--brand-black); 
            border-color: var(--brand-black);
            transform: translateY(-1px); 
        }

        /* Modal Style - Rectangle */
        .modal { display:none; position:fixed; z-index:9999; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5); }
        .modal-content { 
            background:#fff; 
            margin:5% auto; 
            padding:35px; 
            width:380px; 
            border-radius: 0; 
            border: 1px solid #eee;
            box-shadow: 0 15px 50px rgba(0,0,0,0.2);
        }
        .modal-content h2 { font-weight: 800; font-size: 1.3rem; margin-bottom: 20px; color: #000;}
        .modal-content label { font-size: 0.65rem; font-weight: 700; color: #666; text-transform: uppercase; display: block; margin-bottom: 5px;}
        .modal-content input, .modal-content textarea {
            border-radius: 0 !important; 
            border: 1px solid #ddd;
            width: 100%; 
            padding: 12px; 
            font-size: 0.85rem;
            margin-bottom: 15px;
            background: #fff;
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
            <div class="header">
                <div class="left">
                    <h1 style="font-weight: 800; font-size: 2rem;">Events & Promos</h1>
                </div>
                <button class="btn-black-rect" onclick="document.getElementById('eventModal').style.display='block'">
                    <i class='bx bx-plus'></i> Add Event/Promo
                </button>
            </div>

            <div class="bottom-data">
                <div class="orders">
                    <table>
                        <thead>
                            <tr>
                                <th>Event Name</th>
                                <th>Date</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $res = mysqli_query($conn, "SELECT * FROM events ORDER BY event_date ASC");
                            if($res && mysqli_num_rows($res) > 0) {
                                while($row = mysqli_fetch_assoc($res)) {
                                    echo "<tr>
                                            <td><strong>".htmlspecialchars($row['event_name'])."</strong></td>
                                            <td>".date('M d, Y', strtotime($row['event_date']))."</td>
                                            <td style='color: var(--grey-text);'>".htmlspecialchars($row['description'])."</td>
                                          </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='3' style='text-align:center; padding:20px;'>No upcoming promos.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <div id="eventModal" class="modal">
        <div class="modal-content">
            <h2>Add New Event</h2>
            <form action="events.php" method="POST">
                <label>EVENT NAME</label>
                <input type="text" name="event_name" placeholder="Fiesta, Holiday, etc." required>
                
                <label>EVENT DATE</label>
                <input type="date" name="event_date" required>
                
                <label>PROMO DETAILS</label>
                <textarea name="description" placeholder="Buy 1 Take 1, etc." style="height:80px;"></textarea>
                
                <div style="display:flex; gap:10px;">
                    <button type="submit" name="add_event" class="btn-black-rect" style="flex:2; justify-content:center;">Save Event</button>
                    <button type="button" onclick="document.getElementById('eventModal').style.display='none'" style="flex:1; background:none; border:none; color:#888; cursor:pointer; font-weight:700; font-size:0.75rem; text-transform:uppercase;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script src="Dindex.js"></script>
</body>
</html>
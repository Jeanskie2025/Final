<?php 
session_start(); 
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['role'] ?? 'Staff';

// --- XGBOOST PREDICTION LOGIC ---
$temp_from_db = mysqli_query($conn, "SELECT temp_c FROM sales_data ORDER BY sale_date DESC LIMIT 1");
$current_temp = mysqli_fetch_assoc($temp_from_db)['temp_c'] ?? 30; 
$current_day = date('N'); 

// Tatawagin ang Python script
$predicted_cups = exec("python predict.py $current_temp $current_day");
$predicted_cups = (is_numeric($predicted_cups)) ? round($predicted_cups) : "--";

// Badge Count para sa Sidebar
$alert_count_query = mysqli_query($conn, "SELECT COUNT(*) as alerts FROM inventory WHERE stock_qty <= 20");
$alert_count = mysqli_fetch_assoc($alert_count_query)['alerts'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CraveCast - Weather & Demand</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://pro.fontawesome.com/releases/v6.0.0-beta3/css/all.css" rel="stylesheet">
    <link rel="stylesheet" href="Dstyle.css"> 
    <link rel="stylesheet" href="Fstyle.css"> 
    <style>
        :root { --brand-black: #000000; --brand-blue: #2B4560; }
        .sidebar .side-menu li.active { border: none !important; background: var(--grey) !important; }
        .sidebar .side-menu li.active a { color: #000 !important; border-left: 4px solid var(--brand-black); }
        .card, .main-card, .forecast-card, .mini-card, .prediction-box { border-radius: 0 !important; border: 1px solid #eee; }
        .weather-input input, .weather-input button { border-radius: 0 !important; height: 45px; }
        .btn-black-rect { background: var(--brand-black); color: white; border: 1px solid var(--brand-black); padding: 10px 20px; cursor: pointer; text-transform: uppercase; font-size: 0.75rem; font-weight: 700; transition: 0.3s; }
        .btn-black-rect:hover { background: white; color: black; }
        main { background-color: white !important; padding: 30px !important; }
    </style>
</head>
<body>

<div class="sidebar">
    <a href="user_page.php" class="logo"><div class="logo-name"><span>Crave</span>Cast</div></a>
    <ul class="side-menu">
        <li><a href="user_page.php"><i class='bx bxs-dashboard'></i>Dashboard</a></li>
        <li><a href="inventory.php"><i class='bx bx-package'></i>Inventory</a></li>
        <li class="active"><a href="forecast.php"><i class='bx bx-analyse'></i>Forecast</a></li>
        <li><a href="events.php"><i class='bx bx-message-square-dots'></i>Events</a></li>
        <?php if ($role == 'Owner'): ?>
            <li><a href="sales_trends.php"><i class='bx bx-line-chart'></i>Sales Trends</a></li>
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
        <div class="header">
            <div class="left">
                <h1 style="font-weight: 800;">Weather & Demand Forecast</h1>
                <p style="color: #888; font-size: 0.8rem;">Location: <strong>Binangonan, Rizal</strong></p>
            </div>
        </div>

        <div class="weather-input" style="display:flex; gap:10px; margin-bottom:20px;">
            <input type="text" id="city_input" placeholder="Enter City Name" style="flex:1; padding:10px; border:1px solid #ddd;">
            <button class="btn-black-rect" id="searchBtn"><i class="fa-regular fa-search"></i> Search</button>
            <button class="btn-black-rect" id="locationBtn" style="background:#666; border-color:#666;"><i class="bx bx-target-lock"></i> GPS</button>
        </div>

        <div class="weather-data">
            <div class="weather-left" style="flex: 1.5;">
                <div class="card main-card" style="padding: 20px; margin-bottom: 20px;">
                    <div class="current-weather" style="display:flex; justify-content:space-between; align-items:center;">
                        <div class="details">
                            <p style="text-transform:uppercase; font-size:0.7rem; font-weight:700;">Current Weather</p>
                            <h2 id="currentTemp" style="font-size: 3rem; font-weight:800;">--°C</h2>
                            <p id="currentStatus" style="font-weight:600; color:var(--brand-blue);">Fetching...</p>
                            <p id="currentLocation" style="font-size:0.8rem;"><i class="bx bx-location-plus"></i> Fetching...</p>
                        </div>
                        <div class="weather-icon">
                            <img src="" id="mainIcon" style="width:100px;">
                        </div>
                    </div>

                    <div class="prediction-box" style="margin-top:20px; padding:20px; background:#f9f9f9; border-left: 5px solid black;">
                        <p style="font-size:0.7rem; font-weight:800; text-transform:uppercase;">XGBoost Demand Prediction</p>
                        <h1 style="font-size:2.5rem; margin:10px 0;"><?php echo $predicted_cups; ?></h1>
                        <p style="font-size:0.8rem; color:#555;">Estimated cups to prepare based on current weather.</p>
                    </div>
                </div>

                <div class="card forecast-card" style="padding:20px;">
                    <h2 style="font-size:1rem; text-transform:uppercase; margin-bottom:15px;">5-Day Forecast</h2>
                    <div id="fiveDayForecast" class="day-forecast"></div>
                </div>
            </div>

            <div class="weather-right" style="flex: 1;">
                <div class="card" style="padding:20px; margin-bottom:20px;">
                    <h2 style="font-size:1rem; text-transform:uppercase; margin-bottom:15px;">Atmospheric Highlights</h2>
                    <div class="highlights-grid" style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                        <div class="mini-card" style="padding:15px; background:#f5f5f5;">
                            <p style="font-size:0.6rem; font-weight:700;">HUMIDITY</p>
                            <h3 id="humidityVal">--%</h3>
                        </div>
                        <div class="mini-card" style="padding:15px; background:#f5f5f5;">
                            <p style="font-size:0.6rem; font-weight:700;">WIND SPEED</p>
                            <h3 id="windSpeedVal">--km/h</h3>
                        </div>
                        <div class="mini-card" style="padding:15px; background:#f5f5f5;">
                            <p style="font-size:0.6rem; font-weight:700;">SUNRISE</p>
                            <h3 id="sunriseTime" style="font-size:0.9rem;">--:--</h3>
                        </div>
                        <div class="mini-card" style="padding:15px; background:#f5f5f5;">
                            <p style="font-size:0.6rem; font-weight:700;">SUNSET</p>
                            <h3 id="sunsetTime" style="font-size:0.9rem;">--:--</h3>
                        </div>
                    </div>
                </div>

                <div class="card" style="padding:20px;">
                    <h2 style="font-size:1rem; text-transform:uppercase; margin-bottom:15px;">Hourly Update</h2>
                    <div id="hourlyContainer" style="display:flex; gap:10px; overflow-x:auto; padding-bottom:10px;"></div>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="Dindex.js"></script>
<script src="Fscript.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof getWeatherDetails === 'function') {
            getWeatherDetails("Binangonan");
        }
    });
</script>
</body>
</html>
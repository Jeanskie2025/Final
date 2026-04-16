<?php
// get_prediction.php
if (isset($_GET['temp'])) {
    $temp = escapeshellarg($_GET['temp']);
    
    // Dito tinatawag ang Python script. Siguraduhin na 'python' o 'py' ang command sa server mo.
    $output = shell_exec("python forecast.py $temp");
    
    echo trim($output);
} else {
    echo "N/A";
}
?>
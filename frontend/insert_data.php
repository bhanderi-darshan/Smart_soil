<?php

require_once __DIR__ . '/../backend/init.php';

$ec = $_GET['ec'];
$moisture = $_GET['moisture'];
$temperature = $_GET['temp'];
$device_id = $_GET['device'];

$sql = "INSERT INTO sensor_data 
(ec, moisture, temperature, device_id)
VALUES 
('$ec', '$moisture', '$temperature', '$device_id')";

if ($conn->query($sql) === TRUE) {
    echo "Success";
} else {
    echo "Failed";
}

$conn->close();

?>

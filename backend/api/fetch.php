<?php
/*
 * fetch.php
 * Run on your server PC after connecting to SoilMonitor WiFi
 * This pulls data from ESP32 and inserts into MySQL
 * ALSO:
 * Sends sensor values to AI API
 * Saves predicted NPK values
 */

require_once __DIR__.'/../init.php';

$esp32_url = "http://192.168.4.1/data";

// Pull data from ESP32
$response = file_get_contents($esp32_url);

if (!$response) {
    die("❌ Cannot reach ESP32 at 192.168.4.1 — Are you connected to SoilMonitor WiFi?");
}

$data = json_decode($response, true);

if ($data['status'] !== 'ready') {

    $done = $data['collected'] ?? 0;

    die("⏳ Not ready yet — ESP32 has collected $done / 15 locations. Try again later.");
}

// Insert each reading
$success = 0;

foreach ($data['readings'] as $r) {

    $device = $conn->real_escape_string($r['device']);

    $moisture = floatval($r['moisture']);

    $ec = floatval($r['ec']);

    $temp = floatval($r['temperature']);

    // ===== SAVE SENSOR DATA =====

    $sql = "INSERT INTO sensor_data
            (device_id, moisture, ec, temperature)
            VALUES
            ('$device', '$moisture', '$ec', '$temp')";

    if ($conn->query($sql)) {

        // ===== SEND TO AI API =====

        $apiData = array(
            "moisture" => $moisture,
            "ec" => $ec,
            "temperature" => $temp,

            // Black Soil mapped to Loamy
            "soil_type" => "Loamy"
        );

        $options = array(
            'http' => array(
                'header' => "Content-Type: application/json\r\n",
                'method' => 'POST',
                'content' => json_encode($apiData)
            )
        );

        $context = stream_context_create($options);

        $apiResponse = file_get_contents(
            "http://10.155.143.1:5000/predict",
            false,
            $context
        );

        // ===== AI RESPONSE =====

        if ($apiResponse !== FALSE) {

            $prediction = json_decode($apiResponse, true);

            $N = floatval($prediction['N'] ?? 0);

            $P = floatval($prediction['P'] ?? 0);

            $K = floatval($prediction['K'] ?? 0);

            // ===== SAVE NPK =====

            $npk_sql = "INSERT INTO predicted_npk
                        (nitrogen, phosphorus, potassium)
                        VALUES
                        ('$N', '$P', '$K')";

            $conn->query($npk_sql);

            $success++;

            echo "✅ Loc {$r['location']} ";
            echo "→ M:{$r['moisture']}% ";
            echo "T:{$r['temperature']}°C ";
            echo "EC:{$r['ec']}µS/cm ";
            echo "| N:$N P:$P K:$K<br>";

        } else {

            echo "❌ AI API Error for Location {$r['location']}<br>";
        }

    } else {

        echo "❌ Loc {$r['location']} DB error: " . $conn->error . "<br>";
    }
}

echo "<br><b>✅ Done — $success / 15 records processed.</b>";

// Optional ESP32 reset
// file_get_contents("http://192.168.4.1/reset");

$conn->close();
?>
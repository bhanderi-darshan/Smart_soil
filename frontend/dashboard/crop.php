<?php
session_start();
require_once __DIR__.'/../../backend/init.php';
if(!isset($_SESSION['user_id'])) { header("Location: ../auth/login.php"); exit(); }
if(!isset($_SESSION['soil_type'])) { header("Location: soil_select.php"); exit(); }
$soil_type = $_SESSION['soil_type'];
$username  = $_SESSION['username'] ?? 'Farmer';
// ===== GET LATEST SENSOR DATA =====

$sensor_result = mysqli_query(
    $conn,
    "SELECT * FROM sensor_data ORDER BY id DESC LIMIT 1"
);

$sensor = mysqli_fetch_assoc($sensor_result);

if (!$sensor) {
    $sensor = [
        'ec' => 0,
        'moisture' => 0,
        'temperature' => 0
    ];
}

$moisture = floatval($sensor['moisture']);
$ec = floatval($sensor['ec']);
$temp = floatval($sensor['temperature']);

$apiData = [
    "moisture" => $moisture,
    "ec" => $ec,
    "temperature" => $temp,
    "soil_type" => "Loamy"
];

$ch = curl_init("http://127.0.0.1:5000/predict");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($apiData));
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
curl_setopt($ch, CURLOPT_TIMEOUT, 3);
$response = curl_exec($ch);
curl_close($ch);

$npk = ['nitrogen' => 0, 'phosphorus' => 0, 'potassium' => 0];

if ($response) {
    $result = json_decode($response, true);
    $npk['nitrogen'] = round($result['N'] ?? 0, 1);
    $npk['phosphorus'] = round($result['P'] ?? 0, 1);
    $npk['potassium'] = round($result['K'] ?? 0, 1);
}

// ===== LOCAL FORMULA FALLBACK (if Python API is offline) =====
if ($npk['nitrogen'] == 0 && $npk['phosphorus'] == 0 && $npk['potassium'] == 0 && ($moisture > 0 || $ec > 0 || $temp > 0)) {
    $npk['nitrogen']   = round(($moisture * 0.7) + ($ec * 0.08) + ($temp * 0.5), 1);
    $npk['phosphorus'] = round(($moisture * 0.5) + ($ec * 0.05) + ($temp * 0.3), 1);
    $npk['potassium']  = round(($moisture * 0.6) + ($ec * 0.07) + ($temp * 0.4), 1);
}

$N=$npk['nitrogen']; $P=$npk['phosphorus']; $K=$npk['potassium'];
// Fetch User Location and Preferences for Filtered Prediction
$pref_result = mysqli_query($conn, "SELECT * FROM farmer_preferences WHERE user_id=".$_SESSION['user_id']);
$prefs = mysqli_fetch_assoc($pref_result) ?: ['prediction_mode'=>'all', 'preferred_crops'=>'', 'district'=>'Rajkot', 'taluka'=>'Gondal'];
$prediction_mode = $prefs['prediction_mode'];
$preferred_crops = explode(',', $prefs['preferred_crops']);
$district = $prefs['district'];
$taluka = $prefs['taluka'];

// Determine Current Season
$month = (int)date('m');
$day = (int)date('d');
$season = 'Kharif'; 
if (($month == 3 && $day >= 16) || ($month > 3 && $month < 6) || ($month == 6 && $day <= 14)) $season = 'Summer';
elseif (($month == 6 && $day >= 15) || ($month > 6 && $month < 10) || ($month == 10 && $day <= 15)) $season = 'Kharif';
else $season = 'Rabi';

// Fetch valid crops for this location and season
$sql = "SELECT crop_name FROM location_crop_mapping WHERE district_name='$district' AND taluka_name='$taluka' AND season='$season'";
$mapping_res = mysqli_query($conn, $sql);
$location_supported_crops = [];
while($m = mysqli_fetch_assoc($mapping_res)) {
    $location_supported_crops[] = $m['crop_name'];
}

$crops_data = [
    'Rice'      => ['n'=>[80, 120], 'p'=>[40, 60], 'k'=>[40, 60], 'soil'=>'Alluvial Soil'],
    'Wheat'     => ['n'=>[60, 90],  'p'=>[40, 50], 'k'=>[30, 50], 'soil'=>'Black Soil'],
    'Cotton'    => ['n'=>[70, 100], 'p'=>[30, 50], 'k'=>[60, 80], 'soil'=>'Black Soil'],
    'Groundnut' => ['n'=>[20, 40],  'p'=>[40, 60], 'k'=>[30, 50], 'soil'=>'Red Soil'],
    'Bajra'     => ['n'=>[40, 60],  'p'=>[20, 40], 'k'=>[20, 40], 'soil'=>'Sandy Soil'],
    'Maize'     => ['n'=>[90, 120], 'p'=>[40, 60], 'k'=>[40, 60], 'soil'=>'Alluvial Soil'],
    'Castor'    => ['n'=>[60, 80],  'p'=>[50, 70], 'k'=>[50, 70], 'soil'=>'Black Soil'],
    'Cumin'     => ['n'=>[30, 50],  'p'=>[30, 50], 'k'=>[20, 40], 'soil'=>'Sandy Soil'],
    'Onion'     => ['n'=>[100, 120],'p'=>[60, 80], 'k'=>[80, 100],'soil'=>'Alluvial Soil'],
    'Potato'    => ['n'=>[120, 150],'p'=>[80, 100],'k'=>[100, 150],'soil'=>'Black Soil'],
    'Gram'      => ['n'=>[20, 30],  'p'=>[40, 60], 'k'=>[20, 30], 'soil'=>'Black Soil'],
    'Tobacco'   => ['n'=>[100, 120],'p'=>[80, 100],'k'=>[120, 150],'soil'=>'Alluvial Soil'],
    'Mango'     => ['n'=>[70, 90],  'p'=>[30, 50], 'k'=>[50, 80], 'soil'=>'Red Soil'],
    'Banana'    => ['n'=>[180, 220],'p'=>[50, 70], 'k'=>[250, 300],'soil'=>'Alluvial Soil'],
    'Jowar'     => ['n'=>[60, 80],  'p'=>[30, 50], 'k'=>[30, 50], 'soil'=>'Sandy Soil'],
    'Chilli'    => ['n'=>[90, 120], 'p'=>[50, 70], 'k'=>[50, 80], 'soil'=>'Black Soil'],
    'Sugarcane' => ['n'=>[200, 250],'p'=>[70, 90], 'k'=>[100, 140],'soil'=>'Alluvial Soil'],
    'Onion'     => ['n'=>[100, 120],'p'=>[60, 80], 'k'=>[80, 100],'soil'=>'Alluvial Soil'],
];

$best_crop = 'Wheat';
$max_score = -999;

foreach ($crops_data as $name => $c) {
    if (!in_array($name, $location_supported_crops)) continue;
    if ($prediction_mode === 'regular' && !in_array($name, $preferred_crops)) continue;
    
    $score = 0;
    if ($soil_type === $c['soil']) $score += 50;
    
    $target_n = ($c['n'][0] + $c['n'][1]) / 2;
    $target_p = ($c['p'][0] + $c['p'][1]) / 2;
    $target_k = ($c['k'][0] + $c['k'][1]) / 2;
    
    $score -= abs($target_n - $N);
    $score -= abs($target_p - $P);
    $score -= abs($target_k - $K);
    
    if ($score > $max_score) {
        $max_score = $score;
        $best_crop = $name;
    }
}
$crop = $best_crop;

$crop_images = [
    // Grains & Cereals
    'Rice'        => 'https://images.unsplash.com/photo-1586201375761-83865001e31c?auto=format&fit=crop&w=800&q=80',
    'Wheat'       => 'https://images.unsplash.com/photo-1574323347407-f5e1ad6d020b?auto=format&fit=crop&w=800&q=80',
    'Maize'       => 'https://images.unsplash.com/photo-1601593768799-76b3a5b9e4da?auto=format&fit=crop&w=800&q=80',
    'Bajra'       => 'https://images.unsplash.com/photo-1628164010534-754e17ea6588?auto=format&fit=crop&w=800&q=80',
    'Jowar'       => 'https://images.unsplash.com/photo-1628164010534-754e17ea6588?auto=format&fit=crop&w=800&q=80',
    'Sugarcane'   => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?auto=format&fit=crop&w=800&q=80',
    // Pulses
    'Gram'        => 'https://images.unsplash.com/photo-1515544832961-29fd833034aa?auto=format&fit=crop&w=800&q=80',
    'Soybean'     => 'https://images.unsplash.com/photo-1594611624608-aa750808246d?auto=format&fit=crop&w=800&q=80',
    // Cash Crops
    'Cotton'      => 'https://images.unsplash.com/photo-1594904351111-a072f80b1a71?auto=format&fit=crop&w=800&q=80',
    'Groundnut'   => 'https://images.unsplash.com/photo-1575218823251-f9f379d9a531?auto=format&fit=crop&w=800&q=80',
    'Castor'      => 'https://images.unsplash.com/photo-1634125895782-951ee51a66fd?auto=format&fit=crop&w=800&q=80',
    'Tobacco'     => 'https://images.unsplash.com/photo-1536640112957-671297c88ae0?auto=format&fit=crop&w=800&q=80',
    'Sesamum'     => 'https://images.unsplash.com/photo-1587334274328-64186a80aeee?auto=format&fit=crop&w=800&q=80',
    'Mustard'     => 'https://images.unsplash.com/photo-1508748010834-39655685dfb9?auto=format&fit=crop&w=800&q=80',
    // Vegetables
    'Onion'       => 'https://images.unsplash.com/photo-1508747703725-71977713d540?auto=format&fit=crop&w=800&q=80',
    'Potato'      => 'https://images.unsplash.com/photo-1518977676601-b53f02ac10dd?auto=format&fit=crop&w=800&q=80',
    'Tomato'      => 'https://images.unsplash.com/photo-1546470427-227f2a9135d8?auto=format&fit=crop&w=800&q=80',
    'Chilli'      => 'https://images.unsplash.com/photo-1588253508112-9c9861298497?auto=format&fit=crop&w=800&q=80',
    'Okra'        => 'https://images.unsplash.com/photo-1449339043519-7d3a95baf50e?auto=format&fit=crop&w=800&q=80',
    'Garlic'      => 'https://images.unsplash.com/photo-1540148426945-6cf22a6b2383?auto=format&fit=crop&w=800&q=80',
    'Coriander'   => 'https://images.unsplash.com/photo-1589315830021-f79b1695de0c?auto=format&fit=crop&w=800&q=80',
    // Spices
    'Cumin'       => 'https://images.unsplash.com/photo-1599909533731-0b8ea4bdeef2?auto=format&fit=crop&w=800&q=80',
    'Isabgol'     => 'https://images.unsplash.com/photo-1530263673322-a964f40d4f40?auto=format&fit=crop&w=800&q=80',
    // Fruits
    'Mango'       => 'https://images.unsplash.com/photo-1591073113125-e46713c829ed?auto=format&fit=crop&w=800&q=80',
    'Banana'      => 'https://images.unsplash.com/photo-1528825871115-3581a5387919?auto=format&fit=crop&w=800&q=80',
    'Papaya'      => 'https://images.unsplash.com/photo-1526609132717-3abc3665492d?auto=format&fit=crop&w=800&q=80',
    'Pomegranate' => 'https://images.unsplash.com/photo-1541344999736-83eca872f241?auto=format&fit=crop&w=800&q=80',
    'Guava'       => 'https://images.unsplash.com/photo-1534073133331-c4b62aede5e9?auto=format&fit=crop&w=800&q=80',
    'Chikoo'      => 'https://images.unsplash.com/photo-1622350796853-912f71f6bed3?auto=format&fit=crop&w=800&q=80',
    'Coconut'     => 'https://images.unsplash.com/photo-1543362906-acfc16c67564?auto=format&fit=crop&w=800&q=80',
];
// Default fallback: clean green wheat/grain close-up
$crop_image = $crop_images[$crop] ?? 'https://images.unsplash.com/photo-1574323347407-f5e1ad6d020b?auto=format&fit=crop&w=800&q=80';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crop Recommendation - SmartSoil Analyzer</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* SmartSoil – Colorful #F2B759 & #0A4A3C Palette */
        :root {
            --primary: #0A4A3C;
            --secondary: #1f6153;
            --bg-light: #fdfbf7;
            --bg-alt: #f1ebd8;
            --card-bg: #ffffff;
            --text-light: #ffffff;
            --border-color: #e6d8bc;
            --accent: #F2B759;
            --accent-hover: #e09e36;
            --accent-warm: #f5c77e;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
        }

        h1, h2, h3, h4, .logo, .btn {
            font-family: 'Outfit', sans-serif;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            color: var(--primary);
            line-height: 1.7;
            background-color: var(--bg-light);
            overflow-x: hidden;
        }

        /* Navbar */
        .navbar {
            width: 100%;
            background: var(--card-bg);
            border-bottom: 2px solid var(--accent);
            box-shadow: 0 4px 20px rgba(10, 74, 60, 0.15);
            height: 68px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 50px;
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .nav-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            font-size: 1.4rem;
            color: var(--primary);
            text-decoration: none;
            letter-spacing: 0.5px;
        }

        .nav-logo span { color: var(--accent); }

        .nav-logo-icon {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, var(--accent), var(--accent-hover));
            color: var(--primary);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            box-shadow: 0 4px 10px rgba(242, 183, 89, 0.4);
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .nav-links a {
            padding: 8px 18px;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--secondary);
            border-radius: 6px;
            transition: all 0.25s ease;
            font-family: 'Inter', sans-serif;
            text-decoration: none;
        }

        .nav-links a:hover { color: var(--primary); background: rgba(242, 183, 89, 0.15); }
        .nav-links a.danger { color: #c62828; }
        .nav-links a.danger:hover { background: #ffebee; color: #b71c1c; }

        .nav-chip {
            display: flex;
            align-items: center;
            gap: 6px;
            background: rgba(242, 183, 89, 0.15);
            border: 1px solid var(--accent);
            border-radius: 20px;
            padding: 6px 14px;
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--primary);
            white-space: nowrap;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 28px;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 700;
            font-family: 'Outfit', sans-serif;
            letter-spacing: 0.5px;
            border: none;
            cursor: pointer;
            transition: all 0.25s ease;
            text-decoration: none;
        }

        .btn-green {
            background: linear-gradient(135deg, #0A4A3C 0%, #177864 100%);
            color: var(--text-light);
            box-shadow: 0 4px 14px rgba(10, 74, 60, 0.35);
        }
        .btn-green:hover {
            background: linear-gradient(135deg, #0d5e4d, #0A4A3C);
            color: var(--text-light);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(10, 74, 60, 0.5);
        }

        .btn-white {
            background: linear-gradient(135deg, var(--accent), var(--accent-hover));
            color: var(--primary);
            box-shadow: 0 4px 14px rgba(242, 183, 89, 0.35);
        }
        .btn-white:hover {
            background: linear-gradient(135deg, #e09e36, #cc8c29);
            color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(242, 183, 89, 0.5);
        }

        /* Layout */
        .container { max-width: 1200px; margin: 0 auto; padding: 0 40px; }
        .page-section { padding: 60px 0 80px; }

        .page-head { text-align: center; margin-bottom: 50px; }
        .page-head h1 {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 12px;
            letter-spacing: -0.5px;
        }
        .page-head h1::after {
            content: '';
            display: block;
            width: 60px;
            height: 5px;
            background: linear-gradient(135deg, #F2B759 0%, #e09e36 100%);
            margin: 14px auto 0;
            border-radius: 3px;
        }
        .page-head p { font-size: 1.05rem; color: var(--secondary); max-width: 600px; margin: 0 auto; }

        .crop-hero {
            width: 260px;
            height: 260px;
            margin: 0 auto 28px;
            border-radius: 16px;
            overflow: hidden;
            border: 3px solid var(--accent);
            box-shadow: 0 10px 30px rgba(10, 74, 60, 0.15);
            background: var(--bg-alt);
            flex-shrink: 0;
        }

        .crop-hero img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            display: block;
            transition: transform 0.4s ease;
        }
        .crop-hero img:hover { transform: scale(1.05); }

        /* Cards */
        .fcard {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-top: 4px solid var(--primary);
            border-radius: 12px;
            padding: 28px 24px;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(10, 74, 60, 0.05);
        }

        .fcard:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 35px rgba(242, 183, 89, 0.2);
            border-top-color: var(--accent);
        }

        .fcard-icon { font-size: 2.2rem; margin-bottom: 16px; }
        .fcard h3 { font-size: 1.05rem; font-weight: 700; color: var(--primary); margin-bottom: 10px; }
        .fcard p { font-size: 0.9rem; color: var(--secondary); line-height: 1.65; }

        /* Features Grid */
        .card-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 40px;
        }

        /* Footer */
        footer.site-footer {
            background: linear-gradient(135deg, #0A4A3C, #177864);
            color: rgba(255,255,255,0.8);
            text-align: center;
            padding: 30px 40px;
            font-size: 0.95rem;
            border-top: 5px solid var(--accent);
        }
        footer.site-footer strong { color: var(--accent); font-weight: 800; }

        /* Responsive */
        @media (max-width: 1024px) {
            .card-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .navbar { padding: 0 20px; }
            .nav-links a:not(.nav-cta):not(.danger) { display: none; }
            .card-grid { grid-template-columns: 1fr; padding: 0 20px; }
            .page-head h1 { font-size: 1.8rem; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="../index.php" class="nav-logo">
        <div class="nav-logo-icon">SS</div>
        Smart<span>Soil</span>
    </a>
    <div class="nav-links">
        <a href="../index.php">Home</a>
        <a href="../index.php#contact">Contact</a>
        <span class="nav-chip">🌍 <?php echo htmlspecialchars($soil_type); ?></span>
        <span class="nav-chip" style="background:#fdfbf7; color:#0A4A3C; border-color:#e6d8bc;">👤 <?php echo htmlspecialchars($username); ?></span>
        <a href="dashboard.php">Dashboard</a>
        <a href="../../backend/api/recommendation.php">Recommendations</a>
        <a href="../auth/logout.php" class="danger">Logout</a>
    </div>
</nav>

<div class="page-section">
    <div class="container" style="max-width:820px">
        <div class="page-head">
            <h1>Crop Recommendation</h1>
            <p>Targeted guidance modeled from live sensor statistics and your selected soil profile.</p>
        </div>

        <div class="rec-card hl" style="text-align:center; padding:55px 40px; border-top-color: var(--accent); background: linear-gradient(135deg, rgba(242, 183, 89, 0.1), rgba(242, 183, 89, 0.02)); box-shadow: 0 8px 30px rgba(242, 183, 89, 0.2); border-radius: 12px; border: 1px solid var(--border-color);">
            <div class="crop-hero">
                <img src="<?php echo htmlspecialchars($crop_image); ?>" alt="<?php echo htmlspecialchars($crop); ?> crop image" loading="lazy">
            </div>
            <h3>AI Recommended Crop Strategy</h3>
            <div class="rv" style="font-size:3rem; font-weight: 800; color: var(--primary); font-family: 'Outfit', sans-serif;"><?php echo htmlspecialchars($crop); ?></div>
            <p style="margin-top:20px; font-size:1.05rem; max-width:420px; margin-left:auto; margin-right:auto">
                Based on <strong><?php echo htmlspecialchars($soil_type); ?></strong> characteristics.<br>
                <span style="color:#0A4A3C; font-weight:800">N: <?php echo $N; ?></span> &nbsp;
                <span style="color:#F2B759; font-weight:800">P: <?php echo $P; ?></span> &nbsp;
                <span style="color:#1f6153; font-weight:800">K: <?php echo $K; ?></span> mg/kg
            </p>
        </div>

    </div>
</div>

<footer class="site-footer">
    &copy; 2026 <strong>SmartSoil Analyzer</strong> &mdash; Next-Gen Agricultural Intelligence.
</footer>

</body>
</html>

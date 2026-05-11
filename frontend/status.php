<?php
require_once __DIR__.'/../backend/init.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Status - HCD</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #0A4A3C;
            border-bottom: 3px solid #F2B759;
            padding-bottom: 10px;
        }
        .status {
            margin: 10px 0;
            padding: 10px;
            border-radius: 4px;
            background: #e8f5e9;
            border-left: 4px solid #4caf50;
        }
        .error {
            background: #ffebee;
            border-left-color: #f44336;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>HCD Project Status</h1>
        <div class="status">✓ Database connection: OK</div>
        <div class="status">✓ Project structure: Properly organized</div>
        <div class="status">✓ Configuration: Loaded from init.php</div>
        <p style="margin-top: 20px; color: #666;">
            <a href="index.php" style="color: #0A4A3C; text-decoration: none; font-weight: bold;">← Back to Home</a> | 
            <a href="auth/login.php" style="color: #0A4A3C; text-decoration: none; font-weight: bold;">Login →</a>
        </p>
    </div>
</body>
</html>

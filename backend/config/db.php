<?php

$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'soil_project';

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS);
if ($conn->connect_error) {
    die('Database server connection failed: ' . $conn->connect_error);
}

if (!$conn->select_db($DB_NAME)) {
    if (!$conn->query("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci")) {
        die('Failed to create database "' . $DB_NAME . '": ' . $conn->error);
    }
    $conn->select_db($DB_NAME);
}

$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL
)");

$conn->query("CREATE TABLE IF NOT EXISTS queries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Ensure columns exist (for existing tables) - only add if not already present
$colCheck = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='$DB_NAME' AND TABLE_NAME='users' AND COLUMN_NAME='role'");
if ($colCheck && $colCheck->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN role VARCHAR(50) DEFAULT 'user'");
}
$colCheck2 = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='$DB_NAME' AND TABLE_NAME='users' AND COLUMN_NAME='hardware_id'");
if ($colCheck2 && $colCheck2->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN hardware_id VARCHAR(100) DEFAULT NULL");
}

// If no admin exists, create a default admin
$adminCheck = $conn->query("SELECT id FROM users WHERE role='admin'");
if ($adminCheck && $adminCheck->num_rows == 0) {
    // default admin username: admin, password: admin_password
    $conn->query("INSERT INTO users (username, password, role) VALUES ('admin', 'admin', 'admin')");
}

$conn->query("CREATE TABLE IF NOT EXISTS farmer_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    preferred_crops TEXT NOT NULL,
    prediction_mode VARCHAR(20) DEFAULT 'regular',
    district VARCHAR(100) DEFAULT NULL,
    taluka VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

$conn->query("CREATE TABLE IF NOT EXISTS location_crop_mapping (
    id INT AUTO_INCREMENT PRIMARY KEY,
    district_name VARCHAR(100),
    taluka_name VARCHAR(100),
    season VARCHAR(20),
    crop_name VARCHAR(100)
)");

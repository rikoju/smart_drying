<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * DATABASE CONNECTION (PDO)
 * =========================================================
 */

require_once __DIR__ . '/config.php';

// Set PHP timezone to match MySQL's GMT+7 to prevent time-travel bugs
date_default_timezone_set('Asia/Jakarta');

try {
    // First connect without database name to ensure the database exists
    $dsnNoDb = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
    $pdoInit = new PDO($dsnNoDb, DB_USER, DB_PASSWORD, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    $pdoInit->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "`");
    $pdoInit = null;

    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, $options);
    
    // Auto Migrations / Schema Setup
    $pdo->exec("CREATE TABLE IF NOT EXISTS system_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        source VARCHAR(50) NOT NULL,
        log_level VARCHAR(20) NOT NULL,
        message VARCHAR(255) NOT NULL,
        details TEXT
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS system_settings (
        setting_key VARCHAR(50) PRIMARY KEY,
        setting_value VARCHAR(255)
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS device_status (
        id INT PRIMARY KEY,
        last_seen DATETIME NOT NULL,
        device_name VARCHAR(100) DEFAULT 'ESP32 Smart Drying',
        temperature DOUBLE DEFAULT 0,
        humidity DOUBLE DEFAULT 0,
        pressure DOUBLE DEFAULT 0,
        ldradc INT DEFAULT 0,
        rain_adc INT DEFAULT 4095,
        delta_pressure DOUBLE DEFAULT 0,
        moving_avg_humidity DOUBLE DEFAULT 0,
        moving_avg_pressure DOUBLE DEFAULT 0,
        humidity_trend DOUBLE DEFAULT 0,
        pressure_trend DOUBLE DEFAULT 0,
        light_trend INT DEFAULT 0,
        rf_probability DOUBLE DEFAULT 0,
        prediction_label VARCHAR(20) DEFAULT 'NORMAL',
        rule_status VARCHAR(20) DEFAULT 'NORMAL',
        hybrid_status VARCHAR(20) DEFAULT 'NORMAL'
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS sensor_data (
        id INT AUTO_INCREMENT PRIMARY KEY,
        created_at DATETIME NOT NULL,
        device_project VARCHAR(100),
        firmware_version VARCHAR(30),
        device_timestamp DATETIME,
        temperature DOUBLE,
        humidity DOUBLE,
        pressure DOUBLE,
        ldradc INT,
        rain_adc INT,
        delta_pressure DOUBLE,
        moving_avg_humidity DOUBLE,
        moving_avg_pressure DOUBLE,
        humidity_trend DOUBLE,
        pressure_trend DOUBLE,
        light_trend INT,
        rf_probability DOUBLE,
        prediction_label VARCHAR(20),
        rule_status VARCHAR(20),
        hybrid_status VARCHAR(20),
        ground_truth VARCHAR(20) DEFAULT ''
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS bmkg_data (
        id INT AUTO_INCREMENT PRIMARY KEY,
        created_at DATETIME NOT NULL,
        forecast_time DATETIME UNIQUE,
        temperature DOUBLE,
        humidity DOUBLE,
        pressure DOUBLE,
        wind_speed DOUBLE,
        wind_direction INT,
        cloud_cover DOUBLE,
        visibility INT,
        weather_code INT,
        weather_desc VARCHAR(100),
        precipitation DOUBLE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS fusion_data (
        id INT AUTO_INCREMENT PRIMARY KEY,
        created_at DATETIME NOT NULL,
        sensor_id INT UNIQUE,
        bmkg_id INT,
        sensor_time DATETIME,
        forecast_time DATETIME,
        temperature DOUBLE,
        humidity DOUBLE,
        pressure DOUBLE,
        ldradc INT,
        rain_adc INT,
        delta_pressure DOUBLE,
        moving_avg_humidity DOUBLE,
        moving_avg_pressure DOUBLE,
        humidity_trend DOUBLE,
        pressure_trend DOUBLE,
        light_trend INT,
        bmkg_temperature DOUBLE,
        bmkg_humidity DOUBLE,
        bmkg_pressure DOUBLE,
        bmkg_wind_speed DOUBLE,
        bmkg_wind_direction INT,
        bmkg_cloud_cover DOUBLE,
        bmkg_visibility INT,
        bmkg_weather_code INT,
        bmkg_weather_desc VARCHAR(100),
        bmkg_precipitation DOUBLE,
        prediction_label VARCHAR(20),
        ground_truth VARCHAR(20) DEFAULT ''
    )");

    // Auto-migration for existing tables
    try {
        $pdo->exec("ALTER TABLE bmkg_data ADD COLUMN pressure DOUBLE AFTER humidity");
    } catch (Exception $e) {}
    try {
        $pdo->exec("ALTER TABLE fusion_data ADD COLUMN bmkg_pressure DOUBLE AFTER bmkg_humidity");
    } catch (Exception $e) {}
    
    // 7. System Settings Table (for Buzzer Override, etc)
    $pdo->exec("CREATE TABLE IF NOT EXISTS system_settings (
        setting_key VARCHAR(50) PRIMARY KEY,
        setting_value VARCHAR(100) NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

} catch (PDOException $e) {
    // Return JSON error response if DB connection fails in API requests
    if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed: ' . $e->getMessage()
        ]);
        exit();
    } else {
        die("Connection failed: " . $e->getMessage());
    }
}

function logSystem($pdo, $source, $logLevel, $message, $details = null) {
    try {
        $stmt = $pdo->prepare("INSERT INTO system_logs (source, log_level, message, details) VALUES (:source, :level, :message, :details)");
        $stmt->execute([
            ':source'  => $source,
            ':level'   => $logLevel,
            ':message' => $message,
            ':details' => is_array($details) || is_object($details) ? json_encode($details) : $details
        ]);
    } catch (Exception $e) {
        error_log("Failed to log: " . $e->getMessage());
    }
}


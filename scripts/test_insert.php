<?php
require_once __DIR__ . '/../core/db.php';

$deviceTime = date('Y-m-d H:i:s');

try {
    $sql = "INSERT INTO sensor_data (
                created_at, device_project, firmware_version, device_timestamp,
                temperature, humidity, pressure, ldradc, rain_adc,
                delta_pressure, moving_avg_humidity, moving_avg_pressure,
                humidity_trend, pressure_trend, light_trend,
                rf_probability, prediction_label, rule_status, hybrid_status, ground_truth
            ) VALUES (
                NOW(), :device_project, :firmware_version, :device_timestamp,
                :temperature, :humidity, :pressure, :ldradc, :rain_adc,
                :delta_pressure, :moving_avg_humidity, :moving_avg_pressure,
                :humidity_trend, :pressure_trend, :light_trend,
                :rf_probability, :prediction_label, :rule_status, :hybrid_status, :ground_truth
            )";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':device_project'      => 'SMART DRYING',
        ':firmware_version'    => '1.0.0',
        ':device_timestamp'    => $deviceTime,
        ':temperature'         => 0.0,
        ':humidity'            => 0.0,
        ':pressure'            => 0.0,
        ':ldradc'              => 0,
        ':rain_adc'            => 4095,
        ':delta_pressure'      => 0.0,
        ':moving_avg_humidity' => 0.0,
        ':moving_avg_pressure' => 0.0,
        ':humidity_trend'      => 0.0,
        ':pressure_trend'      => 0.0,
        ':light_trend'         => 0,
        ':rf_probability'      => 0.0,
        ':prediction_label'    => 'NORMAL',
        ':rule_status'         => 'NORMAL',
        ':hybrid_status'       => 'NORMAL',
        ':ground_truth'        => ''
    ]);
    
    echo "INSERT SUCCESSFUL.\n";
} catch (Exception $e) {
    echo "INSERT FAILED: " . $e->getMessage() . "\n";
}

try {
    logSystem($pdo, 'TEST', 'INFO', 'Test log');
    echo "LOG SUCCESSFUL.\n";
} catch (Exception $e) {
    echo "LOG FAILED: " . $e->getMessage() . "\n";
}

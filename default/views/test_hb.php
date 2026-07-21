<?php
// Set headers for plain text
header('Content-Type: text/plain');

require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../router.php';

$payload = [
    "device" => [
        "project" => "SMART DRYING MONITORING SYSTEM",
        "firmware" => "2.0.0",
        "rssi" => -50
    ],
    "timestamp" => "2026-07-17T18:22:00",
    "sensor" => [
        "temperature" => 99.9,
        "humidity" => 88.8,
        "pressure" => 1010.0,
        "ldr_adc" => 1234,
        "rain_adc" => 5678
    ],
    "feature" => [
        "delta_pressure" => 0.0,
        "moving_avg_humidity" => 88.8,
        "moving_avg_pressure" => 1010.0,
        "humidity_trend" => 0.0,
        "pressure_trend" => 0.0,
        "light_trend" => 0
    ],
    "kb" => [
        "kb01" => false, "kb02" => false, "kb03" => false, "kb04" => false, "kb05" => false,
        "kb06" => false, "kb07" => false, "kb08" => false, "kb09" => false, "kb10" => false
    ],
    "rule" => [
        "r1" => false, "r2" => false, "r3" => false, "r4" => false, "r5" => false, "r6" => true
    ],
    "prediction" => [
        "probability" => 0.0,
        "label" => "NO RAIN"
    ],
    "decision" => [
        "status" => "NORMAL"
    ]
];

echo "Calling recordDeviceHeartbeat...\n";
try {
    recordDeviceHeartbeat($pdo, $payload);
    echo "Called successfully without exception.\n";
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}

$stmt = $pdo->query("SELECT * FROM device_status WHERE id = 1");
$row = $stmt->fetch();
echo "Read back: Temp=" . $row['temperature'] . " Hum=" . $row['humidity'] . "\n";

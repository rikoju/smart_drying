<?php
require_once __DIR__ . '/db.php';

$tables = [
    'sensor_data' => 'SELECT COUNT(*) as cnt, MAX(created_at) as latest FROM sensor_data',
    'fusion_data' => 'SELECT COUNT(*) as cnt, MAX(created_at) as latest FROM fusion_data',
    'bmkg_data' => 'SELECT COUNT(*) as cnt, MAX(created_at) as latest FROM bmkg_data',
    'system_logs' => 'SELECT COUNT(*) as cnt, MAX(created_at) as latest FROM system_logs',
    'device_status' => 'SELECT rf_probability, prediction_label, hybrid_status, last_seen FROM device_status WHERE id=1'
];

foreach ($tables as $table => $sql) {
    echo "=== $table ===\n";
    try {
        $r = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        print_r($r);
    } catch(Exception $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
    }
    echo "\n";
}

echo "=== UNPROCESSED SENSORS ===\n";
$unfused = $pdo->query("SELECT COUNT(*) FROM sensor_data WHERE id NOT IN (SELECT sensor_id FROM fusion_data)")->fetchColumn();
echo "Count: $unfused\n\n";

echo "=== PREDICTION SAMPLES ===\n";
$samples = $pdo->query("SELECT rf_probability, prediction_label, hybrid_status FROM sensor_data ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
print_r($samples);

$resp = @file_get_contents(RF_API_URL . '/health');
echo "\nPython Health: " . ($resp ?: "DOWN") . "\n";

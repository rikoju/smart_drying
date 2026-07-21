<?php
require_once __DIR__ . '/../core/db.php';

$tables = [
    'sensor_data' => 'SELECT COUNT(*) as cnt, MAX(created_at) as latest FROM sensor_data',
    'fusion_data' => 'SELECT COUNT(*) as cnt, MAX(created_at) as latest FROM fusion_data',
    'bmkg_data' => 'SELECT COUNT(*) as cnt, MAX(created_at) as latest FROM bmkg_data',
    'system_logs' => 'SELECT COUNT(*) as cnt, MAX(created_at) as latest FROM system_logs',
    'device_status' => 'SELECT rf_probability, prediction_label, hybrid_status, last_seen FROM device_status WHERE id=1',
    'system_settings' => 'SELECT * FROM system_settings'
];

foreach ($tables as $table => $sql) {
    echo "=== $table ===\n";
    try {
        $r = $pdo->query($sql)->fetchAll();
        print_r($r);
    } catch(Exception $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
    }
    echo "\n";
}

// Check pending unfused sensors
echo "=== PENDING UNFUSED SENSORS ===\n";
$r = $pdo->query("SELECT COUNT(*) as cnt FROM sensor_data WHERE id NOT IN (SELECT sensor_id FROM fusion_data)")->fetchColumn();
echo "Unfused sensor count: $r\n\n";

// Check PHP timezone vs MySQL timezone
echo "=== TIMEZONE CHECK ===\n";
echo "PHP time():          " . date('Y-m-d H:i:s') . "\n";
$mysqlTime = $pdo->query("SELECT NOW()")->fetchColumn();
echo "MySQL NOW():         $mysqlTime\n";
$diff = abs(strtotime(date('Y-m-d H:i:s')) - strtotime($mysqlTime));
echo "Diff (seconds):      $diff\n";
echo "Timezone OK:         " . ($diff < 10 ? "YES" : "NO - MISMATCH DETECTED!") . "\n\n";

// Check if Python is running
echo "=== PYTHON SERVER CHECK ===\n";
$resp = @file_get_contents(RF_API_URL . '/health');
echo "Response: " . ($resp ?: "UNREACHABLE") . "\n\n";

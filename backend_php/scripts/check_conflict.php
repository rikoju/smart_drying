<?php
require_once __DIR__ . '/../core/db.php';
$stmt = $pdo->query('SELECT id FROM sensor_data LIMIT 5');
$sensorIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "New Sensor IDs: " . implode(', ', $sensorIds) . "\n";

$stmt = $pdo->query('SELECT sensor_id FROM fusion_data ORDER BY id ASC LIMIT 5');
$fusionSensorIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "Old Fusion Sensor IDs: " . implode(', ', $fusionSensorIds) . "\n";

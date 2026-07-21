<?php
require_once __DIR__ . '/../core/db.php';
$stmt = $pdo->query('SELECT COUNT(*) FROM sensor_data');
$count = $stmt->fetchColumn();
echo "Sensor Logs Count: " . $count . "\n";

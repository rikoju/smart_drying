<?php
require_once __DIR__ . '/../core/db.php';

$deviceTime = '2026-07-12T01:58:32';
$parsedTime = strtotime($deviceTime);
$formattedDeviceTime = date('Y-m-d H:i:s', $parsedTime);

echo "Parsed Device Time: " . $formattedDeviceTime . "\n";

$timeCheckStmt = $pdo->query("SELECT device_timestamp FROM sensor_data ORDER BY device_timestamp DESC LIMIT 1");
$lastRecord = $timeCheckStmt->fetch();

$lastSavedTime = strtotime($lastRecord['device_timestamp']);
$incomingTime = strtotime($formattedDeviceTime);

echo "Last Saved Time: " . $lastRecord['device_timestamp'] . " (" . $lastSavedTime . ")\n";
echo "Incoming Time: " . $formattedDeviceTime . " (" . $incomingTime . ")\n";
echo "Difference: " . ($incomingTime - $lastSavedTime) . " seconds\n";

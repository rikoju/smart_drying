<?php
require_once __DIR__ . '/../core/db.php';

$deviceTime = '2026-07-12 01:58:32';

$saveToHistory = false;
$timeCheckStmt = $pdo->query("SELECT device_timestamp FROM sensor_data ORDER BY device_timestamp DESC LIMIT 1");
$lastRecord = $timeCheckStmt->fetch();

if (!$lastRecord) {
    echo "No last record found.\n";
    $saveToHistory = true;
} else {
    $lastSavedTime = strtotime($lastRecord['device_timestamp']);
    $incomingTime = strtotime($deviceTime);

    echo "Last Record TS: " . $lastRecord['device_timestamp'] . "\n";
    echo "Parsed Last: " . $lastSavedTime . "\n";
    echo "Parsed Incoming: " . $incomingTime . "\n";
    
    if ($incomingTime < $lastSavedTime) {
        echo "Incoming is older.\n";
    } else if ($incomingTime - $lastSavedTime >= 870) {
        echo "Condition Met: " . ($incomingTime - $lastSavedTime) . " >= 870\n";
        $saveToHistory = true;
    } else {
        echo "Condition NOT Met: " . ($incomingTime - $lastSavedTime) . " < 870\n";
    }
}

echo "Save To History: " . ($saveToHistory ? "TRUE" : "FALSE") . "\n";

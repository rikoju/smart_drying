<?php
require_once __DIR__ . '/../core/db.php';

echo "========================================================\n";
echo "SMART DRYING MONITORING SYSTEM - FULL CLEANUP\n";
echo "========================================================\n\n";

try {
    echo "[CLEAN] Wiping all data from system_logs...\n";
    $pdo->exec("TRUNCATE TABLE system_logs");
    
    echo "[CLEAN] Wiping all data from fusion_data...\n";
    $pdo->exec("TRUNCATE TABLE fusion_data");

    echo "[CLEAN] Wiping all data from sensor_data...\n";
    $pdo->exec("TRUNCATE TABLE sensor_data");

    echo "[CLEAN] Wiping all data from bmkg_data...\n";
    $pdo->exec("TRUNCATE TABLE bmkg_data");

    echo "[SUCCESS] All dummy/old data cleared completely!\n";
} catch (Exception $e) {
    echo "[ERROR] Failed to clear tables: " . $e->getMessage() . "\n";
}
echo "========================================================\n";

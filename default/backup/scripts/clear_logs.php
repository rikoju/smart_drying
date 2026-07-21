<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * TRUNCATE SYSTEM LOGS (WIPE FAKE LOGS)
 * =========================================================
 */

require_once __DIR__ . '/../core/db.php';

echo "========================================================\n";
echo "SMART DRYING MONITORING SYSTEM - CLEAR LOGS\n";
echo "========================================================\n\n";

try {
    echo "[CLEAN] Wiping all data from system_logs...\n";
    $pdo->exec("TRUNCATE TABLE system_logs");
    echo "[SUCCESS] system_logs table has been cleared completely!\n";
} catch (Exception $e) {
    echo "[ERROR] Failed to clear logs: " . $e->getMessage() . "\n";
}
echo "========================================================\n";

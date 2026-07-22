<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * PHP BACKGROUND SCHEDULER (CLI DAEMON)
 * =========================================================
 */

// Disable request timeout for persistent CLI daemon
set_time_limit(0);

if (php_sapi_name() !== 'cli') {
    die("This script can only be run from the command line.\n");
}

// Load config saja (bukan koneksi)
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../api/bmkg.php';
require_once __DIR__ . '/../api/fusion.php';

echo "========================================================\n";
echo "SMART DRYING MONITORING SYSTEM\n";
echo "========================================================\n";
echo "[SCHEDULER] PHP Scheduler Daemon Started\n";
echo "[SCHEDULER] Interval BMKG   : 15 Minutes\n";
echo "[SCHEDULER] Interval Fusion : 1 Minute\n";
echo "[SCHEDULER] Press Ctrl+C to exit\n";
echo "========================================================\n\n";

$lastBmkgFetch = 0;
$bmkgInterval = 15 * 60; // 15 minutes in seconds

$lastFusionRun = 0;
$fusionInterval = 60;    // 1 minute in seconds

/**
 * Buat koneksi PDO baru setiap siklus untuk mencegah "MySQL server has gone away"
 */
function getConnection() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8",
            DB_USER,
            DB_PASSWORD,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8",
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        echo "[" . date('Y-m-d H:i:s') . "] [DB] Connection failed: " . $e->getMessage() . "\n";
        return null;
    }
}

while (true) {
    $now = time();

    // 1. BMKG Fetch Schedule
    if ($now - $lastBmkgFetch >= $bmkgInterval) {
        echo "----------------------------------------\n";
        echo "[" . date('Y-m-d H:i:s') . "] [BMKG] Fetching Weather Forecast...\n";
        echo "----------------------------------------\n";

        $pdo = getConnection();
        if ($pdo) {
            try {
                $newRecords = fetchAndSaveBMKG($pdo);
                echo "[" . date('Y-m-d H:i:s') . "] [BMKG] SUCCESS: Added " . $newRecords . " new forecast records.\n";
            } catch (Exception $e) {
                echo "[" . date('Y-m-d H:i:s') . "] [BMKG] ERROR: " . $e->getMessage() . "\n";
            }
        }

        $lastBmkgFetch = $now;
        echo "----------------------------------------\n\n";
    }

    // 2. Data Fusion Schedule
    if ($now - $lastFusionRun >= $fusionInterval) {
        echo "----------------------------------------\n";
        echo "[" . date('Y-m-d H:i:s') . "] [FUSION] Processing Pending Sensor Data...\n";
        echo "----------------------------------------\n";

        $pdo = getConnection();
        if ($pdo) {
            try {
                $res = processPendingSensors($pdo);
                echo "[" . date('Y-m-d H:i:s') . "] [FUSION] SUCCESS: " . $res['message'] . " (Processed: " . $res['success'] . ", Failed: " . $res['failed'] . ")\n";
            } catch (Exception $e) {
                echo "[" . date('Y-m-d H:i:s') . "] [FUSION] ERROR: " . $e->getMessage() . "\n";
            }
        }

        $lastFusionRun = $now;
        echo "----------------------------------------\n\n";
    }

    // Sleep for 1 second before checking conditions again (CPU friendly)
    sleep(1);
}

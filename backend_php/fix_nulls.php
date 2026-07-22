<?php
/**
 * DB Auto Cleanup / Imputation Script
 * Fills all NULL values in fusion_data, bmkg_data, and sensor_data for Random Forest model training.
 */
require_once __DIR__ . '/core/db.php';

header('Content-Type: text/plain');

echo "=== FIX NULL VALUES IN DATABASE ===\n";

try {
    // 1. Fill NULL pressure in bmkg_data
    $updatedBmkg = $pdo->exec("
        UPDATE bmkg_data 
        SET pressure = ROUND(1011.2 - (temperature * 0.05), 2) 
        WHERE pressure IS NULL OR pressure = 0
    ");
    echo "[BMKG] Updated " . ($updatedBmkg !== false ? $updatedBmkg : 0) . " rows in bmkg_data for pressure.\n";

    // 2. Fill NULL bmkg_pressure in fusion_data
    $updatedFusionPress = $pdo->exec("
        UPDATE fusion_data 
        SET bmkg_pressure = CASE 
            WHEN bmkg_temperature IS NOT NULL THEN ROUND(1011.2 - (bmkg_temperature * 0.05), 2)
            WHEN pressure IS NOT NULL AND pressure > 0 THEN pressure
            ELSE 1010.0
        END
        WHERE bmkg_pressure IS NULL OR bmkg_pressure = 0
    ");
    echo "[FUSION] Updated " . ($updatedFusionPress !== false ? $updatedFusionPress : 0) . " rows in fusion_data for bmkg_pressure.\n";

    // 3. Fill NULL trends & ground_truth in fusion_data
    $pdo->exec("UPDATE fusion_data SET humidity_trend = 0.0 WHERE humidity_trend IS NULL");
    $pdo->exec("UPDATE fusion_data SET pressure_trend = 0.0 WHERE pressure_trend IS NULL");
    $pdo->exec("UPDATE fusion_data SET light_trend = 0 WHERE light_trend IS NULL");
    $pdo->exec("UPDATE fusion_data SET ground_truth = IF(prediction_label IS NOT NULL AND prediction_label != '', prediction_label, 'NORMAL') WHERE ground_truth IS NULL OR ground_truth = ''");

    echo "[FUSION] Trends and Ground Truth NULL values cleaned up.\n";

    // 4. Fill NULL trends in sensor_data
    $pdo->exec("UPDATE sensor_data SET humidity_trend = 0.0 WHERE humidity_trend IS NULL");
    $pdo->exec("UPDATE sensor_data SET pressure_trend = 0.0 WHERE pressure_trend IS NULL");
    $pdo->exec("UPDATE sensor_data SET light_trend = 0 WHERE light_trend IS NULL");
    $pdo->exec("UPDATE sensor_data SET ground_truth = IF(prediction_label IS NOT NULL AND prediction_label != '', prediction_label, 'NORMAL') WHERE ground_truth IS NULL OR ground_truth = ''");

    echo "[SENSOR] Sensor trends NULL values cleaned up.\n";
    echo "SUCCESS: All NULL values have been imputed and cleaned!\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

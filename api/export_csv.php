<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * API: EXPORT CSV HISTORICAL DATA
 * =========================================================
 */
require_once __DIR__ . '/../core/db.php';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=fusion_history_' . date('Y-m-d_H-i') . '.csv');

$output = fopen('php://output', 'w');

// Header row
fputcsv($output, [
    'Waktu Fusi', 
    'Temp Lokal (C)', 
    'Hum Lokal (%)', 
    'Press Lokal (hPa)', 
    'LDR', 
    'Rain ADC', 
    'Temp BMKG (C)', 
    'Hum BMKG (%)', 
    'Wind BMKG (Knot)', 
    'Dir BMKG (o)', 
    'Cloud BMKG (%)', 
    'Vis BMKG (Km)', 
    'Precip BMKG (mm)', 
    'Delta Press (hPa)',
    'RF Prob (%)',
    'Prediksi (Label)',
    'Hujan Aktual (Ground Truth)'
]);

$where = [];
$params = [];

if (isset($_GET['start_date']) && !empty($_GET['start_date'])) {
    $where[] = "f.sensor_time >= :start";
    $params[':start'] = $_GET['start_date'] . " 00:00:00";
}

if (isset($_GET['end_date']) && !empty($_GET['end_date'])) {
    $where[] = "f.sensor_time <= :end";
    $params[':end'] = $_GET['end_date'] . " 23:59:59";
}

$sql = "SELECT f.*, s.rf_probability FROM fusion_data f LEFT JOIN sensor_data s ON f.sensor_id = s.id";
if (count($where) > 0) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY f.sensor_time DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $prob = $row['rf_probability'] !== null ? $row['rf_probability'] . '%' : '-';
    fputcsv($output, [
        $row['sensor_time'],
        $row['temperature'],
        $row['humidity'],
        $row['pressure'],
        $row['ldradc'],
        $row['rain_adc'],
        $row['bmkg_temperature'],
        $row['bmkg_humidity'],
        $row['bmkg_wind_speed'],
        $row['bmkg_wind_direction'],
        $row['bmkg_cloud_cover'],
        $row['bmkg_visibility'],
        $row['bmkg_precipitation'],
        $row['delta_pressure'],
        $prob,
        $row['prediction_label'],
        $row['ground_truth']
    ]);
}

fclose($output);
exit();

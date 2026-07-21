<?php
require_once __DIR__ . '/../core/db.php';

// Simulate what fusion.php sends to /predict
$stmt = $pdo->query("SELECT * FROM fusion_data ORDER BY sensor_time DESC LIMIT 4");
$fusions = $stmt->fetchAll();
echo "=== FUSION RECORDS ===\n";
echo "Count: " . count($fusions) . "\n";
foreach($fusions as $f) {
    echo "  id={$f['id']} sensor_time={$f['sensor_time']}\n";
}

if (count($fusions) < 4) {
    echo "\nNOT ENOUGH DATA FOR PREDICTION (need 4, have " . count($fusions) . ")\n";
    exit;
}

$pastFusions = array_reverse(array_slice($fusions, 1));
$currentFused = $fusions[0];

$mapping = [
    't'    => $currentFused,
    't_15' => $pastFusions[2],
    't_30' => $pastFusions[1],
    't_45' => $pastFusions[0]
];

$featureColumns = [
    "temperature", "humidity", "pressure", "ldradc", "delta_pressure",
    "moving_avg_humidity", "moving_avg_pressure", "humidity_trend",
    "pressure_trend", "light_trend", "bmkg_temperature", "bmkg_humidity",
    "bmkg_wind_speed", "bmkg_wind_direction", "bmkg_cloud_cover",
    "bmkg_visibility", "bmkg_weather_code", "bmkg_precipitation"
];

$features = [];
foreach (['t', 't_15', 't_30', 't_45'] as $suffix) {
    $row = $mapping[$suffix];
    foreach ($featureColumns as $col) {
        $features[$col . '_' . $suffix] = floatval($row[$col] ?? 0.0);
    }
}

echo "\n=== FEATURES (" . count($features) . ") ===\n";
echo implode(', ', array_keys($features)) . "\n";

$payload = json_encode(['features' => $features]);
echo "\n=== TEST /predict ===\n";

$context = stream_context_create([
    "http" => [
        "method" => "POST",
        "header" => "Content-Type: application/json\r\n",
        "content" => $payload,
        "timeout" => 10,
        "ignore_errors" => true
    ]
]);

$resp = file_get_contents(RF_API_URL . '/predict', false, $context);
$headers = $http_response_header ?? [];
echo "Status: " . ($headers[0] ?? 'NO RESPONSE') . "\n";
echo "Body: " . $resp . "\n";

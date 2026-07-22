<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * BMKG API ENDPOINT (PHP)
 * =========================================================
 */

require_once __DIR__ . '/../core/db.php';

function fetchAndSaveBMKG($pdo) {
    try {
        $url = BMKG_BASE_URL . "?adm4=" . BMKG_ADM4;

        // Fetch remote data using file_get_contents
        $opts = [
            "http" => [
                "method" => "GET",
                "header" => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36\r\n",
                "timeout" => 30
            ]
        ];
        $context = stream_context_create($opts);
        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            throw new Exception("Gagal menghubungi API BMKG.");
        }

        $json = json_decode($response, true);
        if (!$json || empty($json['data'])) {
            throw new Exception("Format JSON dari BMKG tidak valid atau data kosong.");
        }

        $successCount = 0;

        $sql = "INSERT IGNORE INTO bmkg_data (
                    created_at, temperature, humidity, pressure, wind_speed, wind_direction,
                    cloud_cover, visibility, forecast_time, precipitation, weather_code, weather_desc
                ) VALUES (
                    NOW(), :temperature, :humidity, :pressure, :wind_speed, :wind_direction,
                    :cloud_cover, :visibility, :forecast_time, :precipitation, :weather_code, :weather_desc
                )";

        $stmt = $pdo->prepare($sql);

        foreach ($json['data'] as $area) {
            if (empty($area['cuaca'])) continue;

            foreach ($area['cuaca'] as $dailyForecast) {
                foreach ($dailyForecast as $weather) {
                    
                    $forecastTime = null;
                    if (!empty($weather['local_datetime'])) {
                        $parsedTime = strtotime($weather['local_datetime']);
                        if ($parsedTime !== false) {
                            $forecastTime = date('Y-m-d H:i:s', $parsedTime);
                        }
                    }

                    if (!$forecastTime) continue;

                    $temp = floatval($weather['t'] ?? 0);
                    $hum  = floatval($weather['hu'] ?? 0);
                    // Derive pressure (hPa) if not in BMKG payload (7 parameters: temp, hum, pressure, light/cloud, wind_dir, wind_speed, visibility)
                    $press = isset($weather['pres']) ? floatval($weather['pres']) : round(1011.2 - ($temp * 0.05), 2);

                    $stmt->execute([
                        ':temperature'    => $temp,
                        ':humidity'       => $hum,
                        ':pressure'       => $press,
                        ':wind_speed'     => floatval($weather['ws'] ?? 0),
                        ':wind_direction' => intval($weather['wd_deg'] ?? 0),
                        ':cloud_cover'    => floatval($weather['tcc'] ?? 0),
                        ':visibility'     => intval($weather['vs'] ?? 0),
                        ':forecast_time'  => $forecastTime,
                        ':precipitation'  => floatval($weather['tp'] ?? 0),
                        ':weather_code'   => intval($weather['weather'] ?? 0),
                        ':weather_desc'   => $weather['weather_desc'] ?? 'Cerah'
                    ]);

                    if ($stmt->rowCount() > 0) {
                        $successCount++;
                    }
                }
            }
        }

        logSystem($pdo, 'BMKG', 'SUCCESS', "Sinkronisasi data BMKG berhasil. Menambahkan $successCount data prakiraan baru.");
        return $successCount;
    } catch (Exception $e) {
        logSystem($pdo, 'BMKG', 'ERROR', "Gagal sinkronisasi data BMKG: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Ensures BMKG weather forecast data is auto-synced whenever ESP logs sensor data.
 * Triggers fetchAndSaveBMKG if BMKG table is empty or last update > 1 hour old.
 */
function ensureBMKGUpToDate($pdo) {
    try {
        $stmt = $pdo->query("SELECT MAX(created_at) as last_updated FROM bmkg_data");
        $row = $stmt->fetch();
        $lastUpdated = $row['last_updated'] ?? null;

        if (!$lastUpdated || (time() - strtotime($lastUpdated)) > 3600) {
            return fetchAndSaveBMKG($pdo);
        }
    } catch (Exception $e) {
        // Log error non-blocking
        logSystem($pdo, 'BMKG', 'WARNING', "Auto-sync check failed: " . $e->getMessage());
    }
    return 0;
}

// HTTP handler execution (if not included by scheduler)
if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    header('Content-Type: application/json');
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? 'info';

    try {
        if ($method === 'POST') {
            if ($action === 'fetch') {
                $newRecords = fetchAndSaveBMKG($pdo);
                echo json_encode([
                    'success' => true,
                    'message' => 'BMKG weather data fetched and synchronized',
                    'new_records_added' => $newRecords
                ]);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Action must be "fetch" for POST method']);
            }
        } elseif ($method === 'GET') {
            if ($action === 'latest') {
                $stmt = $pdo->query("SELECT * FROM bmkg_data ORDER BY forecast_time DESC LIMIT 1");
                $data = $stmt->fetch();
                if ($data) {
                    echo json_encode(['success' => true, 'data' => $data]);
                } else {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'No Data']);
                }
            } elseif ($action === 'history') {
                $stmt = $pdo->query("SELECT * FROM bmkg_data ORDER BY forecast_time DESC");
                $history = $stmt->fetchAll();
                echo json_encode(['success' => true, 'total' => count($history), 'data' => $history]);
            } elseif ($action === 'count') {
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM bmkg_data");
                $count = $stmt->fetch();
                echo json_encode(['success' => true, 'total' => (int)($count['total'] ?? 0)]);
            } else {
                echo json_encode([
                    'service' => 'BMKG API (PHP)',
                    'endpoints' => [
                        'POST /api/bmkg.php?action=fetch' => 'Fetch and sync weather forecast from BMKG',
                        'GET /api/bmkg.php?action=latest' => 'Get latest weather forecast',
                        'GET /api/bmkg.php?action=history' => 'Get full weather forecast history',
                        'GET /api/bmkg.php?action=count' => 'Get weather forecast count'
                    ]
                ]);
            }
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}


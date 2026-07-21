<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * PHP ROUTER / CONTROLLER (DROP-IN GO REPLACEMENT)
 * =========================================================
 */

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/core/config.php';
require_once __DIR__ . '/core/db.php';


$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Calculate subfolder path dynamically relative to document root
$basePath = '';
if (isset($_SERVER['DOCUMENT_ROOT']) && isset($_SERVER['SCRIPT_FILENAME'])) {
    $docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
    $scriptFile = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']);
    if (strpos($scriptFile, $docRoot) === 0) {
        $relativeScript = substr($scriptFile, strlen($docRoot));
        $basePath = dirname($relativeScript);
        $basePath = str_replace('\\', '/', $basePath);
        if ($basePath === '/' || $basePath === '\\') {
            $basePath = '';
        }
    }
}

// Strip subdirectory base path if present
if ($basePath !== '' && strpos($requestUri, $basePath) === 0) {
    $requestUri = substr($requestUri, strlen($basePath));
}


// Helper function to return JSON response
function jsonResponse($success, $dataOrMessage, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    if (is_string($dataOrMessage)) {
        echo json_encode(['success' => $success, 'message' => $dataOrMessage]);
    } else {
        echo json_encode(array_merge(['success' => $success], $dataOrMessage));
    }
    exit();
}



function recordDeviceHeartbeat($pdo, $telemetry = null) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS device_status (
            id INT PRIMARY KEY,
            last_seen DATETIME NOT NULL,
            device_name VARCHAR(100) DEFAULT 'ESP32 Smart Drying',
            temperature DOUBLE DEFAULT 0,
            humidity DOUBLE DEFAULT 0,
            pressure DOUBLE DEFAULT 0,
            ldradc INT DEFAULT 0,
            rain_adc INT DEFAULT 4095,
            delta_pressure DOUBLE DEFAULT 0,
            moving_avg_humidity DOUBLE DEFAULT 0,
            moving_avg_pressure DOUBLE DEFAULT 0,
            humidity_trend DOUBLE DEFAULT 0,
            pressure_trend DOUBLE DEFAULT 0,
            light_trend INT DEFAULT 0,
            rf_probability DOUBLE DEFAULT 0,
            prediction_label VARCHAR(20) DEFAULT 'NORMAL',
            rule_status VARCHAR(20) DEFAULT 'NORMAL',
            hybrid_status VARCHAR(20) DEFAULT 'NORMAL',
            wifi_rssi INT DEFAULT 0,
            kb_json TEXT,
            rule_json TEXT
        )");
        
        if ($telemetry) {
            $ruleData = $telemetry['rule'] ?? [];
            $ruleStatus = "NORMAL";
            if (!empty($ruleData['r1'])) {
                $ruleStatus = "DANGER";
            } else if (!empty($ruleData['r5'])) {
                $ruleStatus = "HIGH RISK";
            } else if (!empty($ruleData['r2']) || !empty($ruleData['r3']) || !empty($ruleData['r4'])) {
                $ruleStatus = "WARNING";
            }

            $stmt = $pdo->prepare("INSERT INTO device_status (
                id, last_seen, device_name,
                temperature, humidity, pressure, ldradc, rain_adc,
                delta_pressure, moving_avg_humidity, moving_avg_pressure,
                humidity_trend, pressure_trend, light_trend,
                rf_probability, prediction_label, rule_status, hybrid_status,
                wifi_rssi, kb_json, rule_json
            ) VALUES (
                1, NOW(), 'ESP32 Smart Drying',
                :temperature, :humidity, :pressure, :ldradc, :rain_adc,
                :delta_pressure, :moving_avg_humidity, :moving_avg_pressure,
                :humidity_trend, :pressure_trend, :light_trend,
                :rf_probability, :prediction_label, :rule_status, :hybrid_status,
                :wifi_rssi, :kb_json, :rule_json
            ) ON DUPLICATE KEY UPDATE 
                last_seen = NOW(),
                temperature = VALUES(temperature),
                humidity = VALUES(humidity),
                pressure = VALUES(pressure),
                ldradc = VALUES(ldradc),
                rain_adc = VALUES(rain_adc),
                delta_pressure = VALUES(delta_pressure),
                moving_avg_humidity = VALUES(moving_avg_humidity),
                moving_avg_pressure = VALUES(moving_avg_pressure),
                humidity_trend = VALUES(humidity_trend),
                pressure_trend = VALUES(pressure_trend),
                light_trend = VALUES(light_trend),
                wifi_rssi = VALUES(wifi_rssi),
                kb_json = VALUES(kb_json),
                rule_json = VALUES(rule_json)");
            
            $stmt->execute([
                ':temperature'         => floatval($telemetry['sensor']['temperature'] ?? 0),
                ':humidity'            => floatval($telemetry['sensor']['humidity'] ?? 0),
                ':pressure'            => floatval($telemetry['sensor']['pressure'] ?? 0),
                ':ldradc'              => intval($telemetry['sensor']['ldr_adc'] ?? 0),
                ':rain_adc'            => intval($telemetry['sensor']['rain_adc'] ?? 4095),
                ':delta_pressure'      => floatval($telemetry['feature']['delta_pressure'] ?? 0),
                ':moving_avg_humidity' => floatval($telemetry['feature']['moving_avg_humidity'] ?? 0),
                ':moving_avg_pressure' => floatval($telemetry['feature']['moving_avg_pressure'] ?? 0),
                ':humidity_trend'      => floatval($telemetry['feature']['humidity_trend'] ?? 0),
                ':pressure_trend'      => floatval($telemetry['feature']['pressure_trend'] ?? 0),
                ':light_trend'         => intval($telemetry['feature']['light_trend'] ?? 0),
                ':rf_probability'      => floatval($telemetry['prediction']['probability'] ?? 0),
                ':prediction_label'    => $telemetry['prediction']['label'] ?? 'NORMAL',
                ':rule_status'         => $ruleStatus,
                ':hybrid_status'       => $telemetry['decision']['status'] ?? 'NORMAL',
                ':wifi_rssi'           => intval($telemetry['device']['rssi'] ?? 0),
                ':kb_json'             => json_encode($telemetry['kb'] ?? []),
                ':rule_json'           => json_encode($telemetry['rule'] ?? [])
            ]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO device_status (id, last_seen, device_name) 
                                   VALUES (1, NOW(), 'ESP32 Smart Drying') 
                                   ON DUPLICATE KEY UPDATE last_seen = NOW()");
            $stmt->execute();
        }
    } catch (Exception $e) {
        error_log("Heartbeat error: " . $e->getMessage());
    }
}

// ---------------------------------------------------------
// ROUTE REGISTRY
// ---------------------------------------------------------

// GET /api/health
if ($requestUri === '/api/health' && $method === 'GET') {
    recordDeviceHeartbeat($pdo);
    jsonResponse(true, ['status' => 'healthy', 'service' => 'PHP API Server']);
}

// GET /api/device-status
if ($requestUri === '/api/device-status' && $method === 'GET') {
    try {
        $stmt = $pdo->query("SELECT *, TIMESTAMPDIFF(SECOND, last_seen, NOW()) as diff_seconds FROM device_status WHERE id = 1");
        $statusRow = $stmt->fetch();
        if ($statusRow) {
            $diffSeconds = isset($statusRow['diff_seconds']) ? intval($statusRow['diff_seconds']) : 999;
            // 20 seconds heartbeat checking window
            $online = ($diffSeconds >= 0 && $diffSeconds <= 20);
            $overrideStmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'buzzer_override'");
            $overrideRow = $overrideStmt->fetch();
            $buzzerOverride = $overrideRow ? $overrideRow['setting_value'] : 'AUTO';

            $lastPredictStmt = $pdo->query("SELECT sensor_time FROM fusion_data ORDER BY sensor_time DESC LIMIT 1");
            $lastPredictTime = $lastPredictStmt->fetchColumn() ?: '-';

            jsonResponse(true, [
                'online' => $online,
                'last_seen' => $statusRow['last_seen'],
                'last_predict_time' => $lastPredictTime,
                'diff_seconds' => $diffSeconds,
                'temperature' => $statusRow['temperature'] ?? 0,
                'humidity' => $statusRow['humidity'] ?? 0,
                'pressure' => $statusRow['pressure'] ?? 0,
                'ldradc' => $statusRow['ldradc'] ?? 0,
                'rain_adc' => $statusRow['rain_adc'] ?? 4095,
                'delta_pressure' => $statusRow['delta_pressure'] ?? 0,
                'moving_avg_humidity' => $statusRow['moving_avg_humidity'] ?? 0,
                'moving_avg_pressure' => $statusRow['moving_avg_pressure'] ?? 0,
                'humidity_trend' => $statusRow['humidity_trend'] ?? 0,
                'pressure_trend' => $statusRow['pressure_trend'] ?? 0,
                'light_trend' => $statusRow['light_trend'] ?? 0,
                'rf_probability' => $statusRow['rf_probability'] ?? 0,
                'prediction_label' => $statusRow['prediction_label'] ?? 'NORMAL',
                'rule_status' => $statusRow['rule_status'] ?? 'NORMAL',
                'hybrid_status' => $statusRow['hybrid_status'] ?? 'NORMAL',
                'buzzer_override' => $buzzerOverride,
                'wifi_rssi' => intval($statusRow['wifi_rssi'] ?? 0),
                'kb' => json_decode($statusRow['kb_json'] ?? '{}', true),
                'rule' => json_decode($statusRow['rule_json'] ?? '{}', true)
            ]);
        } else {
            jsonResponse(true, [
                'online' => false,
                'last_seen' => 'Never',
                'diff_seconds' => 999999
            ]);
        }
    } catch (PDOException $e) {
        // Table doesn't exist (SQLSTATE 42S02 / Error 1146)
        if ($e->getCode() == '42S02' || strpos($e->getMessage(), '1146') !== false) {
            try {
                $pdo->exec("CREATE TABLE IF NOT EXISTS device_status (
                    id INT PRIMARY KEY,
                    last_seen DATETIME NOT NULL,
                    device_name VARCHAR(100) DEFAULT 'ESP32 Smart Drying',
                    temperature DOUBLE DEFAULT 0,
                    humidity DOUBLE DEFAULT 0,
                    pressure DOUBLE DEFAULT 0,
                    ldradc INT DEFAULT 0,
                    rain_adc INT DEFAULT 4095,
                    delta_pressure DOUBLE DEFAULT 0,
                    moving_avg_humidity DOUBLE DEFAULT 0,
                    moving_avg_pressure DOUBLE DEFAULT 0,
                    humidity_trend DOUBLE DEFAULT 0,
                    pressure_trend DOUBLE DEFAULT 0,
                    light_trend INT DEFAULT 0,
                    rf_probability DOUBLE DEFAULT 0,
                    prediction_label VARCHAR(20) DEFAULT 'NORMAL',
                    rule_status VARCHAR(20) DEFAULT 'NORMAL',
                    hybrid_status VARCHAR(20) DEFAULT 'NORMAL',
                    wifi_rssi INT DEFAULT 0,
                    kb_json TEXT,
                    rule_json TEXT
                )");
            } catch (Exception $ex) {}
            jsonResponse(true, [
                'online' => false,
                'last_seen' => 'Never',
                'diff_seconds' => 999999
            ]);
        } else {
            jsonResponse(false, $e->getMessage(), 500);
        }
    } catch (Exception $e) {
        jsonResponse(false, $e->getMessage(), 500);
    }
}


// Generic proxy routing for Python Random Forest Flask API
if (strpos($requestUri, '/api/rf/') === 0) {
    $subPath = substr($requestUri, strlen('/api/rf/'));
    $targetUrl = RF_API_URL . '/' . $subPath;
    if (!empty($_SERVER['QUERY_STRING'])) {
        $targetUrl .= '?' . $_SERVER['QUERY_STRING'];
    }
    
    $opts = [
        "http" => [
            "method" => $_SERVER['REQUEST_METHOD'],
            "header" => "Content-Type: " . ($_SERVER['CONTENT_TYPE'] ?? 'application/json') . "\n",
            "content" => $_SERVER['REQUEST_METHOD'] === 'POST' ? file_get_contents('php://input') : null,
            "timeout" => 30,
            "ignore_errors" => true
        ]
    ];
    $context = stream_context_create($opts);
    $response = @file_get_contents($targetUrl, false, $context);
    
    $contentType = 'application/json';
    $statusCode = 200;
    if (isset($http_response_header) && is_array($http_response_header)) {
        foreach ($http_response_header as $header) {
            if (preg_match('#HTTP/[0-9\.]+\s+([0-9]+)#i', $header, $matches)) {
                $statusCode = intval($matches[1]);
            }
            if (preg_match('/Content-Type:\s*([^\s;]+)/i', $header, $matches)) {
                $contentType = $matches[1];
            }
        }
    }
    
    if ($response === false) {
        jsonResponse(false, 'Gagal terhubung ke server prediksi Python Flask.', 500);
    }
    
    http_response_code($statusCode);
    header("Content-Type: " . $contentType);
    echo $response;
    exit();
}


// POST /api/predict
if ($requestUri === '/api/predict') {
    if ($method !== 'POST') {
        jsonResponse(false, 'Predict endpoint requires POST method.', 405);
    }
    recordDeviceHeartbeat($pdo);
    $input = file_get_contents('php://input');


    
    // Proxy request to Python Flask server
    $opts = [
        "http" => [
            "method" => "POST",
            "header" => "Content-Type: application/json\r\n",
            "content" => $input,
            "timeout" => 10,
            "ignore_errors" => true
        ]
    ];
    $context = stream_context_create($opts);
    $response = @file_get_contents(RF_API_URL . '/predict', false, $context);
    
    // Extract status code from Flask response headers
    $statusCode = 200;
    if (isset($http_response_header) && is_array($http_response_header)) {
        foreach ($http_response_header as $header) {
            if (preg_match('#HTTP/[0-9\.]+\s+([0-9]+)#i', $header, $matches)) {
                $statusCode = intval($matches[1]);
                break;
            }
        }
    }
    
    if ($response === false) {
        jsonResponse(false, 'Gagal terhubung ke server prediksi Python Flask.', 500);
    }
    
    // Return Flask response directly with matching status code
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo $response;
    exit();
}


// --- COMPATIBILITY ROUTES FOR OLD HARDWARE ---
if ($requestUri === '/esp.php') {
    $requestUri = '/api/sensor';
}
if ($requestUri === '/bmkg.php') {
    $requestUri = '/api/bmkg/fetch';
}


// --- SENSOR ROUTES ---
// GET /api/sensor
if ($requestUri === '/api/sensor' && $method === 'GET') {
    jsonResponse(true, ['description' => 'SMART DRYING MONITORING SYSTEM - SENSOR ENDPOINT']);
}

// POST /api/sensor
if ($requestUri === '/api/sensor' && $method === 'POST') {
    $input = file_get_contents('php://input');
    file_put_contents(__DIR__ . '/raw_payload.log', date('Y-m-d H:i:s') . " - " . $input . "\n", FILE_APPEND);
    $data = json_decode($input, true);
    if (!$data) {
        jsonResponse(false, 'Invalid JSON payload', 400);
    }
    
    // Always record real-time telemetry state into device_status cache table
    recordDeviceHeartbeat($pdo, $data);

    // Detailed logging for ESP
    try {
        $activeKbs = [];
        if (!empty($data['kb'])) {
            foreach ($data['kb'] as $kbKey => $val) {
                if ($val) $activeKbs[] = strtoupper($kbKey);
            }
        }
        $activeRules = [];
        if (!empty($data['rule'])) {
            foreach ($data['rule'] as $rKey => $val) {
                if ($val) $activeRules[] = strtoupper($rKey);
            }
        }
        $activeKbsStr = empty($activeKbs) ? 'None' : implode(', ', $activeKbs);
        $activeRulesStr = empty($activeRules) ? 'None' : implode(', ', $activeRules);
        
        $logMessage = sprintf("ESP Telemetry: Status=%s, RSSI=%d, Temp=%.1fC, RH=%.1f%%, KB=[%s], Rule=[%s]",
            $data['decision']['status'] ?? 'NORMAL',
            $data['device']['rssi'] ?? 0,
            $data['sensor']['temperature'] ?? 0.0,
            $data['sensor']['humidity'] ?? 0.0,
            $activeKbsStr,
            $activeRulesStr
        );
        
        logSystem($pdo, 'ESP', 'INFO', $logMessage, $data);
    } catch (Exception $e) {
        error_log("Failed to log ESP telemetry: " . $e->getMessage());
    }

    try {
        $deviceTime = null;
        if (!empty($data['timestamp'])) {
            $parsedTime = strtotime($data['timestamp']);
            if ($parsedTime !== false) {
                $deviceTime = date('Y-m-d H:i:s', $parsedTime);
            }
        }
        if (!$deviceTime) {
            $deviceTime = date('Y-m-d H:i:s');
        }

        // Check if 15 minutes (870 seconds) have passed or if this is buffered offline data
        $saveToHistory = false;
        $isOfflineBufferSync = false;

        $timeCheckStmt = $pdo->query("SELECT device_timestamp FROM sensor_data ORDER BY device_timestamp DESC LIMIT 1");
        $lastRecord = $timeCheckStmt->fetch();
        if (!$lastRecord) {
            $saveToHistory = true;
        } else {
            $lastSavedTime = strtotime($lastRecord['device_timestamp']);
            $incomingTime = strtotime($deviceTime);

            if ($incomingTime < $lastSavedTime) {
                // Historical data (offline buffer sync)
                $isOfflineBufferSync = true;
                // Avoid duplicates
                $dupCheck = $pdo->prepare("SELECT COUNT(*) FROM sensor_data WHERE device_timestamp = :ts");
                $dupCheck->execute([':ts' => $deviceTime]);
                if ($dupCheck->fetchColumn() == 0) {
                    $saveToHistory = true;
                }
            } else if ($incomingTime - $lastSavedTime >= 870) {
                $saveToHistory = true;
            }
        }

        // Fetch latest RF probability from server cache (NOT from ESP payload which is always 0)
        $statusStmt = $pdo->query("SELECT rf_probability, prediction_label, hybrid_status FROM device_status WHERE id = 1");
        $statusRow = $statusStmt->fetch();
        $rfProb = $statusRow ? floatval($statusRow['rf_probability']) : 0.0;
        $predLabel = $statusRow ? $statusRow['prediction_label'] : 'NO RAIN';
        $hybridStatus = $statusRow ? $statusRow['hybrid_status'] : 'NORMAL';

        $overrideStmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'buzzer_override'");
        $overrideRow = $overrideStmt->fetch();
        $buzzerOverride = $overrideRow ? $overrideRow['setting_value'] : 'AUTO';

        if ($saveToHistory) {
            if ($isOfflineBufferSync) {
                logSystem($pdo, 'BUFFER', 'SUCCESS', "Synchronized offline buffered data from ESP32. Timestamp: " . $deviceTime);
            }

            $sql = "INSERT INTO sensor_data (
                        created_at, device_project, firmware_version, device_timestamp,
                        temperature, humidity, pressure, ldradc, rain_adc,
                        delta_pressure, moving_avg_humidity, moving_avg_pressure,
                        humidity_trend, pressure_trend, light_trend,
                        rf_probability, prediction_label, rule_status, hybrid_status, ground_truth
                    ) VALUES (
                        NOW(), :device_project, :firmware_version, :device_timestamp,
                        :temperature, :humidity, :pressure, :ldradc, :rain_adc,
                        :delta_pressure, :moving_avg_humidity, :moving_avg_pressure,
                        :humidity_trend, :pressure_trend, :light_trend,
                        :rf_probability, :prediction_label, :rule_status, :hybrid_status, :ground_truth
                    )";

            $ruleData = $data['rule'] ?? [];
            $ruleStatus = "NORMAL";
            if (!empty($ruleData['r1'])) {
                $ruleStatus = "DANGER";
            } else if (!empty($ruleData['r5'])) {
                $ruleStatus = "HIGH RISK";
            } else if (!empty($ruleData['r2']) || !empty($ruleData['r3']) || !empty($ruleData['r4'])) {
                $ruleStatus = "WARNING";
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':device_project'      => $data['device']['project'] ?? 'SMART DRYING MONITORING SYSTEM',
                ':firmware_version'    => $data['device']['firmware'] ?? '1.0.0',
                ':device_timestamp'    => $deviceTime,
                ':temperature'         => $data['sensor']['temperature'] ?? 0.0,
                ':humidity'            => $data['sensor']['humidity'] ?? 0.0,
                ':pressure'            => $data['sensor']['pressure'] ?? 0.0,
                ':ldradc'              => $data['sensor']['ldr_adc'] ?? 0,
                ':rain_adc'            => $data['sensor']['rain_adc'] ?? 4095,
                ':delta_pressure'      => $data['feature']['delta_pressure'] ?? 0.0,
                ':moving_avg_humidity' => $data['feature']['moving_avg_humidity'] ?? 0.0,
                ':moving_avg_pressure' => $data['feature']['moving_avg_pressure'] ?? 0.0,
                ':humidity_trend'      => $data['feature']['humidity_trend'] ?? 0.0,
                ':pressure_trend'      => $data['feature']['pressure_trend'] ?? 0.0,
                ':light_trend'         => $data['feature']['light_trend'] ?? 0,
                ':rf_probability'      => $rfProb,       // Use server cache, NOT ESP payload (ESP sends 0)
                ':prediction_label'    => $predLabel,
                ':rule_status'         => $ruleStatus,
                ':hybrid_status'       => $hybridStatus,
                ':ground_truth'        => ''
            ]);

            // Auto-trigger fusion pipeline immediately after saving new sensor log
            // This ensures predictions are made without waiting for scheduler
            try {
                require_once __DIR__ . '/api/fusion.php';
                $fusionResult = processPendingSensors($pdo);
                if ($fusionResult['success'] > 0) {
                    // After fusion, refresh rf_probability from updated device_status
                    $statusStmt2 = $pdo->query("SELECT rf_probability, prediction_label, hybrid_status FROM device_status WHERE id = 1");
                    $statusRow2 = $statusStmt2->fetch();
                    if ($statusRow2) {
                        $rfProb      = floatval($statusRow2['rf_probability']);
                        $predLabel   = $statusRow2['prediction_label'];
                        $hybridStatus = $statusRow2['hybrid_status'];
                    }
                }
            } catch (Exception $fe) {
                error_log("Auto-fusion error: " . $fe->getMessage());
            }

            jsonResponse(true, [
                'message'          => 'Sensor data saved to database history',
                'rf_probability'   => $rfProb,
                'prediction_label' => $predLabel,
                'hybrid_status'    => $hybridStatus,
                'buzzer_override'  => $buzzerOverride
            ], 201);
        } else {
            jsonResponse(true, [
                'message'          => 'Real-time telemetry updated (history write skipped)',
                'rf_probability'   => $rfProb,
                'prediction_label' => $predLabel,
                'hybrid_status'    => $hybridStatus,
                'buzzer_override'  => $buzzerOverride
            ], 200);
        }
    } catch (Exception $e) {
        jsonResponse(false, $e->getMessage(), 500);
    }
}

// GET /api/sensor/latest
if ($requestUri === '/api/sensor/latest' && $method === 'GET') {
    try {
        $stmt = $pdo->query("SELECT * FROM sensor_data ORDER BY created_at DESC LIMIT 1");
        $sensor = $stmt->fetch();
        if ($sensor) {
            jsonResponse(true, ['data' => $sensor]);
        } else {
            jsonResponse(false, 'No Data', 404);
        }
    } catch (Exception $e) {
        jsonResponse(false, $e->getMessage(), 500);
    }
}

// GET /api/sensor/history
if ($requestUri === '/api/sensor/history' && $method === 'GET') {
    try {
        $stmt = $pdo->query("SELECT * FROM sensor_data ORDER BY created_at DESC");
        $sensors = $stmt->fetchAll();
        jsonResponse(true, ['total' => count($sensors), 'data' => $sensors]);
    } catch (Exception $e) {
        jsonResponse(false, $e->getMessage(), 500);
    }
}

// GET /api/sensor/count
if ($requestUri === '/api/sensor/count' && $method === 'GET') {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM sensor_data");
        $count = $stmt->fetch();
        jsonResponse(true, ['total' => (int)($count['total'] ?? 0)]);
    } catch (Exception $e) {
        jsonResponse(false, $e->getMessage(), 500);
    }
}

// --- SYSTEM LOGS ROUTE ---
// GET /api/logs
if ($requestUri === '/api/logs' && $method === 'GET') {
    try {
        $source = $_GET['source'] ?? null;
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 100;
        
        if ($source) {
            $stmt = $pdo->prepare("SELECT * FROM system_logs WHERE source = :source ORDER BY created_at DESC LIMIT :limit");
            $stmt->bindValue(':source', $source, PDO::PARAM_STR);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM system_logs ORDER BY created_at DESC LIMIT :limit");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        }
        $stmt->execute();
        $logs = $stmt->fetchAll();
        jsonResponse(true, ['total' => count($logs), 'data' => $logs]);
    } catch (Exception $e) {
        jsonResponse(false, $e->getMessage(), 500);
    }
}

// --- BMKG ROUTES ---
require_once __DIR__ . '/api/bmkg.php';

// GET /api/bmkg/raw
if ($requestUri === '/api/bmkg/raw' && $method === 'GET') {
    try {
        $url = BMKG_BASE_URL . "?adm4=" . BMKG_ADM4;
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
        header('Content-Type: application/json');
        echo $response;
        exit();
    } catch (Exception $e) {
        jsonResponse(false, $e->getMessage(), 500);
    }
}

// POST /api/bmkg/fetch (Also allow GET for backward compatibility with /bmkg.php)
if ($requestUri === '/api/bmkg/fetch' && ($method === 'POST' || $method === 'GET')) {
    try {
        $newRecords = fetchAndSaveBMKG($pdo);
        jsonResponse(true, [
            'message' => 'BMKG weather data fetched and synchronized',
            'new_records_added' => $newRecords
        ]);
    } catch (Exception $e) {
        jsonResponse(false, $e->getMessage(), 500);
    }
}

// GET /api/bmkg/latest
if ($requestUri === '/api/bmkg/latest' && $method === 'GET') {
    try {
        $stmt = $pdo->query("SELECT * FROM bmkg_data ORDER BY forecast_time DESC LIMIT 1");
        $data = $stmt->fetch();
        if ($data) {
            jsonResponse(true, ['data' => $data]);
        } else {
            jsonResponse(false, 'No Data', 404);
        }
    } catch (Exception $e) {
        jsonResponse(false, $e->getMessage(), 500);
    }
}

// GET /api/bmkg/history
if ($requestUri === '/api/bmkg/history' && $method === 'GET') {
    try {
        $stmt = $pdo->query("SELECT * FROM bmkg_data ORDER BY forecast_time DESC");
        $history = $stmt->fetchAll();
        jsonResponse(true, ['total' => count($history), 'data' => $history]);
    } catch (Exception $e) {
        jsonResponse(false, $e->getMessage(), 500);
    }
}

// GET /api/bmkg/count
if ($requestUri === '/api/bmkg/count' && $method === 'GET') {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM bmkg_data");
        $count = $stmt->fetch();
        jsonResponse(true, ['total' => (int)($count['total'] ?? 0)]);
    } catch (Exception $e) {
        jsonResponse(false, $e->getMessage(), 500);
    }
}

// --- FUSION ROUTES ---
require_once __DIR__ . '/api/fusion.php';

// GET /api/fusion/history
if ($requestUri === '/api/fusion/history' && $method === 'GET') {
    try {
        $where = [];
        $params = [];

        if (isset($_GET['start_date']) && !empty($_GET['start_date'])) {
            $where[] = "sensor_time >= :start";
            $params[':start'] = $_GET['start_date'] . " 00:00:00";
        }

        if (isset($_GET['end_date']) && !empty($_GET['end_date'])) {
            $where[] = "sensor_time <= :end";
            $params[':end'] = $_GET['end_date'] . " 23:59:59";
        }

        $sql = "SELECT f.*, s.rf_probability FROM fusion_data f LEFT JOIN sensor_data s ON f.sensor_id = s.id";
        if (count($where) > 0) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY f.sensor_time DESC LIMIT 50";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $fusions = $stmt->fetchAll();
        jsonResponse(true, ['total' => count($fusions), 'data' => $fusions]);
    } catch (Exception $e) {
        jsonResponse(false, $e->getMessage(), 500);
    }
}

// POST /api/fusion/process
if ($requestUri === '/api/fusion/process' && $method === 'POST') {
    try {
        $result = processPendingSensors($pdo);
        jsonResponse(true, [
            'message' => $result['message'],
            'processed' => $result['success'],
            'failed' => $result['failed']
        ]);
    } catch (Exception $e) {
        jsonResponse(false, $e->getMessage(), 500);
    }
}

// Serve static index.php dashboard if user requests the root "/"
if ($requestUri === '/' || $requestUri === '/index.php') {
    require_once __DIR__ . '/views/index.php';
    exit();
}

// Map any other .php requests to the views folder
if (substr($requestUri, -4) === '.php') {
    // Check if it's simulate_pipeline
    if ($requestUri === '/simulate_pipeline.php') {
        require_once __DIR__ . '/simulate_pipeline.php';
        exit();
    }
    
    $viewFile = __DIR__ . '/views' . $requestUri;
    if (file_exists($viewFile) && is_file($viewFile)) {
        require_once $viewFile;
        exit();
    }
}

// Default fallback for built-in PHP web server static files (CSS, JS, images, etc.)
if (php_sapi_name() === 'cli-server' && file_exists(__DIR__ . $requestUri)) {
    return false;
}

// 404 Route Not Found
jsonResponse(false, 'Route Not Found', 404);

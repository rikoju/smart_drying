<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * SENSOR API ENDPOINT (PHP)
 * =========================================================
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/bmkg.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    // -----------------------------------------------------
    // CREATE SENSOR RECORD & AUTO SYNC BMKG
    // -----------------------------------------------------
    ensureBMKGUpToDate($pdo);

    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
        exit();
    }

    try {
        // Parse device timestamp, use current server time if invalid or empty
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
            ':rf_probability'      => $data['prediction']['probability'] ?? 0.0,
            ':prediction_label'    => $data['prediction']['label'] ?? 'NORMAL',
            ':rule_status'         => $data['decision']['status'] ?? 'NORMAL',
            ':hybrid_status'       => $data['decision']['status'] ?? 'NORMAL',
            ':ground_truth'        => ''
        ]);

        http_response_code(201);
        echo json_encode(['success' => true, 'message' => 'Sensor data saved']);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} elseif ($method === 'GET') {
    // -----------------------------------------------------
    // RETRIEVE SENSOR DATA
    // -----------------------------------------------------
    $action = $_GET['action'] ?? 'info';

    try {
        if ($action === 'latest') {
            $stmt = $pdo->query("SELECT * FROM sensor_data ORDER BY created_at DESC LIMIT 1");
            $sensor = $stmt->fetch();
            if ($sensor) {
                echo json_encode(['success' => true, 'data' => $sensor]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'No Data']);
            }

        } elseif ($action === 'history') {
            $stmt = $pdo->query("SELECT * FROM sensor_data ORDER BY created_at DESC");
            $sensors = $stmt->fetchAll();
            echo json_encode(['success' => true, 'total' => count($sensors), 'data' => $sensors]);

        } elseif ($action === 'count') {
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM sensor_data");
            $count = $stmt->fetch();
            echo json_encode(['success' => true, 'total' => (int)($count['total'] ?? 0)]);

        } else {
            // Return endpoint information by default
            echo json_encode([
                'service' => 'Sensor API (PHP)',
                'method' => 'POST',
                'endpoint' => '/api/sensor.php',
                'description' => 'Endpoint untuk menerima data sensor dari ESP32'
            ]);
        }

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
}

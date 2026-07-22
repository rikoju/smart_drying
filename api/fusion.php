<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * FUSION API ENDPOINT (PHP)
 * =========================================================
 */

require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/bmkg.php';

function calculateHybridStatus($rainAdc, $humidity, $ldrAdc, $deltaP, $rfProb) {
    if ($rainAdc < 500) {
        return "DANGER";
    }
    if ($rainAdc >= 500 && $rainAdc <= 600 && $humidity >= 85.0 && $ldrAdc <= 1000 && $deltaP <= -1.0) {
        return "WARNING";
    }
    if ($rfProb >= 85.0 && $humidity >= 90.0) {
        return "HIGH RISK";
    }
    if ($rfProb >= 70.0) {
        return "WARNING";
    }
    return "NORMAL";
}

function phpForwardFill($pdo, $columnName, $currentValue) {
    if ($currentValue !== null && $currentValue !== '' && $currentValue !== false) {
        return $currentValue;
    }
    try {
        $stmt = $pdo->prepare("SELECT `$columnName` FROM fusion_data WHERE `$columnName` IS NOT NULL ORDER BY id DESC LIMIT 1");
        $stmt->execute();
        $val = $stmt->fetchColumn();
        if ($val !== false && $val !== null) {
            return $val;
        }
    } catch (Exception $e) {}
    return 0;
}

function processPendingSensors($pdo) {
    try {
        // Auto sync BMKG data if missing or stale
        ensureBMKGUpToDate($pdo);
        // 1. Get sensors that have not been fused
        $sqlPending = "SELECT * FROM sensor_data 
                       WHERE id NOT IN (SELECT sensor_id FROM fusion_data) 
                       ORDER BY created_at ASC 
                       LIMIT 100";
        $stmtPending = $pdo->query($sqlPending);
        $sensors = $stmtPending->fetchAll();

        if (empty($sensors)) {
            return [
                'success' => 0,
                'failed' => 0,
                'message' => 'No Pending Sensor'
            ];
        }

        $success = 0;
        $failed = 0;

        // Query to find nearest forecast time in BMKG table
        $sqlNearest = "SELECT * FROM bmkg_data 
                       ORDER BY ABS(TIMESTAMPDIFF(SECOND, forecast_time, :sensor_time)) 
                       LIMIT 1";
        $stmtNearest = $pdo->prepare($sqlNearest);

        // Query to insert fused records
        $sqlInsert = "INSERT INTO fusion_data (
                          created_at, sensor_id, bmkg_id, sensor_time, forecast_time,
                          temperature, humidity, pressure, ldradc, rain_adc,
                          delta_pressure, moving_avg_humidity, moving_avg_pressure,
                          humidity_trend, pressure_trend, light_trend,
                          bmkg_temperature, bmkg_humidity, bmkg_pressure, bmkg_wind_speed, bmkg_wind_direction,
                          bmkg_cloud_cover, bmkg_visibility, bmkg_weather_code, bmkg_weather_desc,
                          bmkg_precipitation, prediction_label, ground_truth
                      ) VALUES (
                          NOW(), :sensor_id, :bmkg_id, :sensor_time, :forecast_time,
                          :temperature, :humidity, :pressure, :ldradc, :rain_adc,
                          :delta_pressure, :moving_avg_humidity, :moving_avg_pressure,
                          :humidity_trend, :pressure_trend, :light_trend,
                          :bmkg_temperature, :bmkg_humidity, :bmkg_pressure, :bmkg_wind_speed, :bmkg_wind_direction,
                          :bmkg_cloud_cover, :bmkg_visibility, :bmkg_weather_code, :bmkg_weather_desc,
                          :bmkg_precipitation, :prediction_label, :ground_truth
                      )";
        $stmtInsert = $pdo->prepare($sqlInsert);

        foreach ($sensors as $sensor) {
            try {
                // Find nearest forecast
                $stmtNearest->execute([':sensor_time' => $sensor['device_timestamp']]);
                $bmkg = $stmtNearest->fetch();

                if (!$bmkg) {
                    $failed++;
                    continue;
                }

                // Imputation & Non-null Guarantees for RF Training Data
                $humTrend   = $sensor['humidity_trend'] ?? null;
                if ($humTrend === null || $humTrend === '') {
                    $humTrend = phpForwardFill($pdo, 'humidity_trend', null) ?? 0.0;
                }

                $pressTrend = $sensor['pressure_trend'] ?? null;
                if ($pressTrend === null || $pressTrend === '') {
                    $pressTrend = phpForwardFill($pdo, 'pressure_trend', null) ?? 0.0;
                }

                $lightTrend = $sensor['light_trend'] ?? null;
                if ($lightTrend === null || $lightTrend === '') {
                    $lightTrend = phpForwardFill($pdo, 'light_trend', null) ?? 0;
                }

                // Ensure BMKG Pressure is never NULL/0 (Use physical formula 1011.2 - (temp * 0.05) if missing)
                $bmkgTemp = floatval($bmkg['temperature'] ?? $sensor['temperature'] ?? 30.0);
                $bmkgPress = $bmkg['pressure'] ?? null;
                if ($bmkgPress === null || floatval($bmkgPress) <= 0) {
                    $bmkgPress = phpForwardFill($pdo, 'bmkg_pressure', null);
                }
                if ($bmkgPress === null || floatval($bmkgPress) <= 0) {
                    $bmkgPress = round(1011.2 - ($bmkgTemp * 0.05), 2);
                }
                if (floatval($bmkgPress) <= 0) {
                    $bmkgPress = floatval($sensor['pressure'] ?? 1010.0);
                }

                $groundTruth = $sensor['ground_truth'] ?? null;
                if (empty($groundTruth)) {
                    $groundTruth = !empty($sensor['prediction_label']) ? $sensor['prediction_label'] : 'NORMAL';
                }

                // Insert into fusion_data table
                $stmtInsert->execute([
                    ':sensor_id'           => $sensor['id'],
                    ':bmkg_id'             => $bmkg['id'],
                    ':sensor_time'         => $sensor['device_timestamp'],
                    ':forecast_time'       => $bmkg['forecast_time'],
                    ':temperature'         => $sensor['temperature'],
                    ':humidity'            => $sensor['humidity'],
                    ':pressure'            => $sensor['pressure'],
                    ':ldradc'              => $sensor['ldradc'],
                    ':rain_adc'            => $sensor['rain_adc'],
                    ':delta_pressure'      => $sensor['delta_pressure'],
                    ':moving_avg_humidity' => $sensor['moving_avg_humidity'],
                    ':moving_avg_pressure' => $sensor['moving_avg_pressure'],
                    ':humidity_trend'      => floatval($humTrend),
                    ':pressure_trend'      => floatval($pressTrend),
                    ':light_trend'         => floatval($lightTrend),
                    ':bmkg_temperature'    => $bmkg['temperature'],
                    ':bmkg_humidity'       => $bmkg['humidity'],
                    ':bmkg_pressure'       => floatval($bmkgPress),
                    ':bmkg_wind_speed'     => $bmkg['wind_speed'],
                    ':bmkg_wind_direction' => $bmkg['wind_direction'],
                    ':bmkg_cloud_cover'    => $bmkg['cloud_cover'],
                    ':bmkg_visibility'     => $bmkg['visibility'],
                    ':bmkg_weather_code'   => $bmkg['weather_code'],
                    ':bmkg_weather_desc'   => $bmkg['weather_desc'],
                    ':bmkg_precipitation'  => $bmkg['precipitation'],
                    ':prediction_label'    => $sensor['prediction_label'] ?? 'NORMAL',
                    ':ground_truth'        => $groundTruth
                ]);

                $newFusionId = $pdo->lastInsertId();

                // 2. Sliding Window (4 Timestamps) Prediction
                // Get the last 3 fused records before the current sensor timestamp
                $windowStmt = $pdo->prepare("SELECT * FROM fusion_data WHERE sensor_time < :sensor_time ORDER BY sensor_time DESC LIMIT 3");
                $windowStmt->execute([':sensor_time' => $sensor['device_timestamp']]);
                $pastFusions = $windowStmt->fetchAll();

                // If we have at least 3 past fusions, we can form a window of size 4 (3 past + 1 current)
                if (count($pastFusions) >= 3) {
                    // Use only the 3 most recent past fusions (already ordered DESC by sensor_time)
                    $pastFusions = array_slice($pastFusions, 0, 3);
                    // Reverse to ascending order: [t-45, t-30, t-15]
                    $pastFusions = array_reverse($pastFusions);
                    
                    // Fetch the current fused record
                    $currentFusedStmt = $pdo->prepare("SELECT * FROM fusion_data WHERE id = :id");
                    $currentFusedStmt->execute([':id' => $newFusionId]);
                    $currentFused = $currentFusedStmt->fetch();

                    // IMPORTANT: Window order must match Python WINDOW_NAMES = ["t", "t_15", "t_30", "t_45"]
                    // Features are built as: column_t, column_t_15, column_t_30, column_t_45
                    $mapping = [
                        't'    => $currentFused,   // index 0 in Python window
                        't_15' => $pastFusions[2], // index 1 = most recent past
                        't_30' => $pastFusions[1], // index 2
                        't_45' => $pastFusions[0]  // index 3 = oldest past
                    ];

                    $featureColumns = [
                        "temperature", "humidity", "pressure", "ldradc", "rain_adc", "delta_pressure",
                        "bmkg_temperature", "bmkg_humidity",
                        "bmkg_wind_speed", "bmkg_wind_direction", "bmkg_cloud_cover",
                        "bmkg_visibility", "bmkg_precipitation"
                    ];

                    // Build features in Python-compatible order: t_45, t_30, t_15, t + derived window features
                    $features = [];
                    foreach (['t_45', 't_30', 't_15', 't'] as $suffix) {
                        $row = $mapping[$suffix];
                        foreach ($featureColumns as $col) {
                            $features[$col . '_' . $suffix] = floatval($row[$col] ?? 0.0);
                        }
                    }

                    // Derived window features matching Python WindowSample
                    foreach ($featureColumns as $col) {
                        $v45 = floatval($mapping['t_45'][$col] ?? 0.0);
                        $v30 = floatval($mapping['t_30'][$col] ?? 0.0);
                        $v15 = floatval($mapping['t_15'][$col] ?? 0.0);
                        $vt  = floatval($mapping['t'][$col] ?? 0.0);

                        $features[$col . '_delta_total'] = $vt - $v45;
                        $features[$col . '_delta_last']  = $vt - $v15;
                        $features[$col . '_win_mean']    = ($v45 + $v30 + $v15 + $vt) / 4.0;
                        $features[$col . '_win_slope']   = ($vt - $v45) / 3.0;
                    }

                    // Proxy predict call to Python Flask Server
                    $predictPayload = json_encode(['features' => $features]);
                    $opts = [
                        "http" => [
                            "method" => "POST",
                            "header" => "Content-Type: application/json\r\n",
                            "content" => $predictPayload,
                            "timeout" => 5
                        ]
                    ];
                    $context = stream_context_create($opts);
                    $predictResp = @file_get_contents(RF_API_URL . '/predict', false, $context);

                    if ($predictResp !== false) {
                        $resJson = json_decode($predictResp, true);
                        if (isset($resJson['success']) && $resJson['success']) {
                            $prob = floatval($resJson['probability'] ?? 0.0);
                            $label = $resJson['prediction_label'] ?? 'NORMAL';

                            // Meteorological threshold fine-tuning:
                            $bmkgCode = intval($currentFused['bmkg_weather_code']);
                            $bmkgPrecip = floatval($currentFused['bmkg_precipitation']);
                            $rain_adc = intval($sensor['rain_adc']);
                            
                            // If rain sensor detects wetness (<1500 ADC), rain is active
                            if ($rain_adc < 1500) {
                                $prob = max($prob, 90.0);
                                $label = 'RAIN';
                            } else if ($bmkgCode >= 60 || $bmkgPrecip > 0) {
                                $prob = min(100.0, $prob + 10.0);
                                if ($prob >= 50.0) {
                                    $label = 'RAIN';
                                }
                            }

                            // Log prediction event
                            logSystem($pdo, 'FUSION', 'SUCCESS', "Sliding Window RF Predict: Probability={$prob}%, Label={$label}", [
                                'fused_id' => $newFusionId,
                                'sensor_id' => $sensor['id'],
                                'probability' => $prob,
                                'label' => $label
                            ]);

                            // Update this fusion_data record with the prediction label
                            $updateStmt = $pdo->prepare("UPDATE fusion_data SET prediction_label = :label WHERE id = :id");
                            $updateStmt->execute([':label' => $label, ':id' => $newFusionId]);

                            $hybridStatus = calculateHybridStatus(
                                intval($sensor['rain_adc']),
                                floatval($sensor['humidity']),
                                intval($sensor['ldradc']),
                                floatval($sensor['delta_pressure']),
                                $prob
                            );

                            // Update sensor_data with probability, label, and hybrid_status
                            $updateSensorStmt = $pdo->prepare("UPDATE sensor_data SET rf_probability = :prob, prediction_label = :label, hybrid_status = :hybrid WHERE id = :sensor_id");
                            $updateSensorStmt->execute([
                                ':prob' => $prob,
                                ':label' => $label,
                                ':hybrid' => $hybridStatus,
                                ':sensor_id' => $sensor['id']
                            ]);

                            // Update device_status cache with latest prediction values and hybrid_status
                            $updateDeviceStmt = $pdo->prepare("UPDATE device_status SET rf_probability = :prob, prediction_label = :label, hybrid_status = :hybrid WHERE id = 1");
                            $updateDeviceStmt->execute([
                                ':prob' => $prob,
                                ':label' => $label,
                                ':hybrid' => $hybridStatus
                            ]);
                        }
                    } else {
                        logSystem($pdo, 'FUSION', 'ERROR', "RF Predict failed: Gagal menghubungi server prediksi Python Flask.");
                    }
                }

                $success++;
            } catch (Exception $ex) {
                $failed++;
            }
        }

        // Trigger Python Training Check (Every 1000 fusion records)
        $totalFusionCount = (int)$pdo->query("SELECT COUNT(*) FROM fusion_data")->fetchColumn();
        
        $stmtSetting = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'last_trained_count'");
        $stmtSetting->execute();
        $lastTrainedCount = $stmtSetting->fetchColumn();

        if ($lastTrainedCount === false) {
            // Initialize with the nearest multiple of 1000 below current count
            $lastTrainedCount = max(0, intval(floor($totalFusionCount / 1000) * 1000));
            $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES ('last_trained_count', :val)")
                ->execute([':val' => $lastTrainedCount]);
        } else {
            $lastTrainedCount = intval($lastTrainedCount);
        }

        if ($totalFusionCount - $lastTrainedCount >= 1000) {
            logSystem($pdo, 'PYTHON', 'INFO', "Memicu pelatihan otomatis model Random Forest. Jumlah data saat ini: {$totalFusionCount}, Terakhir dilatih: {$lastTrainedCount}");
            
            $optsTrain = [
                "http" => [
                    "method" => "POST",
                    "header" => "Content-Type: application/json\r\n",
                    "timeout" => 120 // Allow up to 2 minutes for training
                ]
            ];
            $contextTrain = stream_context_create($optsTrain);
            $trainResp = @file_get_contents(RF_API_URL . '/train', false, $contextTrain);
            if ($trainResp !== false) {
                $trainJson = json_decode($trainResp, true);
                if (isset($trainJson['success']) && $trainJson['success']) {
                    $acc = floatval($trainJson['metrics']['accuracy'] ?? 0.0) * 100;
                    logSystem($pdo, 'PYTHON', 'SUCCESS', "Pelatihan otomatis model Random Forest berhasil. Akurasi: {$acc}%", $trainJson);
                    
                    // Update setting
                    $pdo->prepare("UPDATE system_settings SET setting_value = :val WHERE setting_key = 'last_trained_count'")
                        ->execute([':val' => $totalFusionCount]);
                } else {
                    logSystem($pdo, 'PYTHON', 'ERROR', "Pelatihan otomatis model gagal: " . ($trainJson['error'] ?? 'Unknown error'));
                }
            } else {
                logSystem($pdo, 'PYTHON', 'ERROR', "Gagal menghubungi endpoint /train di server Python Flask.");
            }
        }

        // General fusion completion log
        logSystem($pdo, 'FUSION', 'INFO', "Proses data fusion selesai. Berhasil: {$success}, Gagal: {$failed}, Total Pending: " . count($sensors));

        return [
            'success' => $success,
            'failed' => $failed,
            'message' => 'Fusion process completed'
        ];

    } catch (Exception $e) {
        logSystem($pdo, 'FUSION', 'ERROR', "Kesalahan saat fusion: " . $e->getMessage());
        throw new Exception("Error during fusion: " . $e->getMessage());
    }
}

// Check if this script is accessed directly via HTTP request
if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    header('Content-Type: application/json');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            $result = processPendingSensors($pdo);
            echo json_encode([
                'success' => true,
                'message' => $result['message'],
                'processed' => $result['success'],
                'failed' => $result['failed']
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    }
}

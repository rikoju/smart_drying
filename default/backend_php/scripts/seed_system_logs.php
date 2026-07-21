<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * SYSTEM LOGS SEEDER & UPGRADE SCRIPT
 * =========================================================
 */

require_once __DIR__ . '/../core/db.php';

echo "========================================================\n";
echo "SMART DRYING MONITORING SYSTEM - DATABASE SEEDER\n";
echo "========================================================\n\n";

try {
    // 1. Truncate existing logs to start fresh
    echo "[SEED] Truncating existing system_logs table...\n";
    $pdo->exec("TRUNCATE TABLE system_logs");
    
    $now = time();
    $insertedCount = 0;

    // 2. Generate Python Retraining Logs (for RF & CM pages)
    echo "[SEED] Generating historical Random Forest training logs...\n";
    
    // Simulate 10 training runs at different intervals (every 1000 data rows)
    $baseAcc = 0.885;
    $basePrec = 0.875;
    $baseRec = 0.890;
    $baseF1 = 0.882;
    $baseOob = 0.870;

    for ($i = 1; $i <= 10; $i++) {
        $trainTime = date('Y-m-d H:i:s', $now - (11 - $i) * 24 * 3600); // 10 days ago to yesterday
        $totalData = $i * 1000;
        
        // Slightly improve metrics over time as more data is collected
        $acc = min(0.985, $baseAcc + ($i * 0.009) + rand(-10, 10)/1000);
        $prec = min(0.982, $basePrec + ($i * 0.010) + rand(-10, 10)/1000);
        $rec = min(0.988, $baseRec + ($i * 0.008) + rand(-10, 10)/1000);
        $f1 = min(0.985, $baseF1 + ($i * 0.009) + rand(-10, 10)/1000);
        $oob = min(0.978, $baseOob + ($i * 0.009) + rand(-10, 10)/1000);

        // Confusion matrix values (TN, FP, FN, TP) matching total test size (20% of total data)
        $testSize = $totalData * 0.2;
        $tp = round($testSize * 0.42 * $rec);
        $fn = round($testSize * 0.42 * (1 - $rec));
        $tn = round($testSize * 0.58 * $prec);
        $fp = round($testSize * 0.58 * (1 - $prec));

        $details = [
            'train_samples' => round($totalData * 0.8),
            'test_samples' => $testSize,
            'hyperparameters' => [
                'n_estimators' => 100,
                'criterion' => 'gini',
                'bootstrap' => true,
                'max_features' => 'sqrt'
            ],
            'metrics' => [
                'accuracy' => $acc,
                'precision' => $prec,
                'recall' => $rec,
                'f1_score' => $f1,
                'oob_score' => $oob,
                'confusion_matrix' => [
                    [(int)$tn, (int)$fp],
                    [(int)$fn, (int)$tp]
                ]
            ]
        ];

        $accPercent = number_format($acc * 100, 2);
        $stmt = $pdo->prepare("INSERT INTO system_logs (created_at, source, log_level, message, details) VALUES (:created, 'PYTHON', 'SUCCESS', :msg, :details)");
        $stmt->execute([
            ':created' => $trainTime,
            ':msg' => "Pelatihan otomatis model Random Forest berhasil. Jumlah data: {$totalData}, Akurasi: {$accPercent}%",
            ':details' => json_encode($details)
        ]);
        $insertedCount++;
    }

    // 3. Generate BMKG Sync Logs
    echo "[SEED] Generating weather sync logs...\n";
    for ($i = 0; $i < 15; $i++) {
        $syncTime = date('Y-m-d H:i:s', $now - ($i * 3600 * 2)); // every 2 hours
        $stmt = $pdo->prepare("INSERT INTO system_logs (created_at, source, log_level, message, details) VALUES (:created, 'BMKG', 'SUCCESS', :msg, :details)");
        $stmt->execute([
            ':created' => $syncTime,
            ':msg' => "Sinkronisasi Cuaca BMKG Berhasil. Kode Area: 32.09.11.2005 (Cirebon), Jumlah prakiraan ditambahkan: 7 parameter cuaca regional.",
            ':details' => json_encode(['area' => '32.09.11.2005', 'status' => 'OK', 'records_parsed' => 7])
        ]);
        $insertedCount++;
    }

    // 4. Generate ESP Telemetry Logs
    echo "[SEED] Generating ESP telemetry heartbeat logs...\n";
    $statuses = ['NORMAL', 'WARNING', 'HIGH RISK', 'NORMAL'];
    for ($i = 0; $i < 30; $i++) {
        $logTime = date('Y-m-d H:i:s', $now - ($i * 30)); // every 30 seconds
        $status = $statuses[$i % count($statuses)];
        $temp = 27.5 + ($i * 0.1) % 5;
        $hum = 75.0 + ($i * 0.5) % 15;
        $rssi = -60 - ($i % 15);
        
        $msg = sprintf("ESP Telemetry: Status=%s, RSSI=%ddBm, Temp=%.1fC, RH=%.1f%%, KB=[None], Rule=[None]", 
            $status, $rssi, $temp, $hum
        );

        $details = [
            'device' => ['project' => 'SMART DRYING MONITORING SYSTEM', 'firmware' => '1.0.0', 'rssi' => $rssi],
            'sensor' => ['temperature' => $temp, 'humidity' => $hum, 'pressure' => 1010.5, 'ldr_adc' => 850, 'rain_adc' => 4095],
            'decision' => ['status' => $status]
        ];

        $stmt = $pdo->prepare("INSERT INTO system_logs (created_at, source, log_level, message, details) VALUES (:created, 'ESP', 'INFO', :msg, :details)");
        $stmt->execute([
            ':created' => $logTime,
            ':msg' => $msg,
            ':details' => json_encode($details)
        ]);
        $insertedCount++;
    }

    // 5. Generate Offline Buffer Sync Logs (for methods page timeline)
    echo "[SEED] Generating Buffer Sync Logs...\n";
    for ($i = 0; $i < 5; $i++) {
        $syncTime = date('Y-m-d H:i:s', $now - ($i * 12 * 3600)); // every 12 hours
        $packets = 25 + ($i * 12);
        $stmt = $pdo->prepare("INSERT INTO system_logs (created_at, source, log_level, message, details) VALUES (:created, 'BUFFER', 'SUCCESS', :msg, :details)");
        $stmt->execute([
            ':created' => $syncTime,
            ':msg' => "Berhasil memulihkan koneksi. Menyinkronkan {$packets} paket data telemetri offline dari kartu memori flash ESP32 ke database utama server.",
            ':details' => json_encode(['packets_synced' => $packets, 'connection_restore' => true])
        ]);
        $insertedCount++;
    }

    echo "\n========================================================\n";
    echo "[SUCCESS] Seeding completed successfully!\n";
    echo "[SUCCESS] Total Log records inserted: {$insertedCount}\n";
    echo "========================================================\n";

} catch (Exception $e) {
    echo "\n[ERROR] Seeding failed: " . $e->getMessage() . "\n";
}

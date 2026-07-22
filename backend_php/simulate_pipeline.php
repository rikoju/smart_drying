<?php
/**
 * =========================================================
 * SIMULASI 2000 DATA (MESIN WAKTU 30 HARI -> 5 MENIT)
 * =========================================================
 */
require_once __DIR__ . '/core/db.php';
require_once __DIR__ . '/api/fusion.php';

// Allow long execution time
set_time_limit(0);

echo "Memulai Simulasi 2000 Data...\n";

// 1. Bersihkan Data Lama
echo "Menghapus data lama...\n";
$pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
$pdo->exec("TRUNCATE TABLE sensor_data");
$pdo->exec("TRUNCATE TABLE bmkg_data");
$pdo->exec("TRUNCATE TABLE fusion_data");
$pdo->exec("TRUNCATE TABLE system_logs");
$pdo->exec("UPDATE device_status SET rf_probability = 0, prediction_label = 'NORMAL', hybrid_status = 'NORMAL' WHERE id = 1");
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
echo "Data lama berhasil dihapus.\n";

// 2. Setup Parameter Simulasi
$total_data = 2000;
$start_time = strtotime('-21 days'); // Approx 2000 * 15 mins = 30000 mins = 20.8 days
$interval = 15 * 60; // 15 menit

$bmkg_temp = 30.0;
$bmkg_hum = 70.0;
$bmkg_rain = 0;

for ($i = 1; $i <= $total_data; $i++) {
    $current_time = $start_time + ($i * $interval);
    $timestamp = date('Y-m-d H:i:s', $current_time);

    // Bikin variasi cuaca bergelombang (Siang cerah/panas, Malam dingin/hujan)
    $hour = (int)date('H', $current_time);
    
    // Suhu dan Kelembapan base cycle
    if ($hour >= 8 && $hour <= 15) {
        $bmkg_temp = rand(300, 350) / 10.0; // 30.0 - 35.0
        $bmkg_hum = rand(500, 650) / 10.0; // 50.0 - 65.0
        $weather_desc = "Cerah Berawan";
    } else {
        $bmkg_temp = rand(240, 280) / 10.0; // 24.0 - 28.0
        $bmkg_hum = rand(750, 950) / 10.0; // 75.0 - 95.0
        $weather_desc = ($bmkg_hum > 85.0) ? "Hujan Ringan" : "Berawan Tebal";
    }

    // Variasi acak sensor agar tidak persis sama dengan BMKG
    $sensor_temp = $bmkg_temp + (rand(-15, 15) / 10.0);
    $sensor_hum = $bmkg_hum + (rand(-30, 30) / 10.0);
    $sensor_press = 1010.0 + (rand(-20, 20) / 10.0);
    
    // Jika BMKG hujan, sensor LDR turun, Rain ADC turun (basah)
    if ($bmkg_hum > 85.0) {
        $ldr = rand(100, 800);
        $rain_adc = rand(0, 1000); // basah
    } else {
        $ldr = rand(2000, 4000);
        $rain_adc = rand(3000, 4095); // kering
    }

    // 1. Insert BMKG
    $stmt = $pdo->prepare("INSERT INTO bmkg_data (created_at, forecast_time, temperature, humidity, weather_desc, wind_speed, wind_direction, cloud_cover, visibility, weather_code, precipitation) 
                           VALUES (:ca, :ft, :t, :h, :w, :ws, :wd, :cc, :v, :wc, :pr)");
    $stmt->execute([
        ':ca' => $timestamp,
        ':ft' => $timestamp,
        ':t' => $bmkg_temp,
        ':h' => $bmkg_hum,
        ':w' => $weather_desc,
        ':ws' => rand(10, 20),
        ':wd' => 180,
        ':cc' => ($bmkg_hum > 85.0) ? rand(80, 100) : rand(10, 50),
        ':v' => ($bmkg_hum > 85.0) ? rand(1000, 3000) : rand(5000, 10000),
        ':wc' => ($bmkg_hum > 85.0) ? 61 : 3,
        ':pr' => ($bmkg_hum > 85.0) ? (rand(10, 50) / 10.0) : 0
    ]);

    // Ambil nilai rf_probability sebelumnya
    $statusStmt = $pdo->query("SELECT rf_probability, prediction_label, hybrid_status FROM device_status WHERE id = 1");
    $statusRow = $statusStmt->fetch();
    $prev_rf = $statusRow['rf_probability'] ?? 0;
    $prev_label = $statusRow['prediction_label'] ?? 'NORMAL';
    $prev_hybrid = $statusRow['hybrid_status'] ?? 'NORMAL';

    // Hitung delta pressure dll asalan untuk ngisi aja (seharusnya dihitung beneran oleh feature engine ESP, kita simulasi)
    $delta_p = rand(-20, 20) / 10.0;
    
    // Rule status simulasi lokal
    $rule_status = 'NORMAL';
    if ($rain_adc < 500) $rule_status = 'DANGER';
    else if ($sensor_hum >= 90.0 && $ldr <= 800 && $delta_p <= -2.0) $rule_status = 'HIGH RISK';

    // 2. Insert Sensor
    $stmt = $pdo->prepare("INSERT INTO sensor_data (
                            created_at, device_timestamp, temperature, humidity, pressure, ldradc, rain_adc,
                            delta_pressure, moving_avg_humidity, moving_avg_pressure,
                            rf_probability, prediction_label, rule_status, hybrid_status
                           ) VALUES (
                            :ca, :ts, :t, :h, :p, :l, :r,
                            :dp, :mh, :mp,
                            :rf, :pl, :rs, :hs
                           )");
    $stmt->execute([
        ':ca' => $timestamp,
        ':ts' => $timestamp,
        ':t' => $sensor_temp,
        ':h' => $sensor_hum,
        ':p' => $sensor_press,
        ':l' => $ldr,
        ':r' => $rain_adc,
        ':dp' => $delta_p,
        ':mh' => $sensor_hum, // avg simulasi sama
        ':mp' => $sensor_press, // avg simulasi sama
        ':rf' => $prev_rf,
        ':pl' => $prev_label,
        ':rs' => $rule_status,
        ':hs' => $prev_hybrid
    ]);

    // 3. Panggil Fusion Data
    // processPendingSensors() akan join data, apply sliding window, prediksi python, update device_status & fusion_data
    $result = processPendingSensors($pdo);

    // Update rf_probability di record sensor_data yg barusan diinsert agar rapi di UI
    $newStatusStmt = $pdo->query("SELECT rf_probability, prediction_label, hybrid_status FROM device_status WHERE id = 1");
    $newStatus = $newStatusStmt->fetch();
    if ($newStatus) {
        $pdo->query("UPDATE sensor_data SET 
                        rf_probability = {$newStatus['rf_probability']},
                        prediction_label = '{$newStatus['prediction_label']}',
                        hybrid_status = '{$newStatus['hybrid_status']}'
                     WHERE device_timestamp = '{$timestamp}'");
    }

    if ($i % 100 == 0) {
        echo "Progress: $i / 2000 data diproses...\n";
    }

    // 4. Retrain RF Model at 1000 and 2000
    if ($i == 1000 || $i == 2000) {
        echo "\n>>> Memicu proses Retraining Random Forest di Python (Data ke-$i) <<<\n";
        $opts = [
            "http" => [
                "method" => "POST",
                "header" => "Content-Type: application/json\r\n",
                "timeout" => 60
            ]
        ];
        $context = stream_context_create($opts);
        $res = @file_get_contents('http://127.0.0.1:5000/train', false, $context);
        if ($res !== false) {
            echo ">>> Retraining SUKSES: $res\n\n";
        } else {
            echo ">>> Retraining GAGAL (Pastikan Python Flask menyala di port 5000)\n\n";
        }
    }
}

echo "\nSIMULASI SELESAI!\n";

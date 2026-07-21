<?php
require_once __DIR__ . '/db.php';

echo "Memulai proses reset dan seeding 1000 data...\n";

// 1. Kosongkan semua tabel
$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
$pdo->exec("TRUNCATE TABLE fusion_data");
$pdo->exec("TRUNCATE TABLE sensor_data");
$pdo->exec("TRUNCATE TABLE bmkg_data");
$pdo->exec("TRUNCATE TABLE system_logs");
$pdo->exec("UPDATE device_status SET rf_probability=0, prediction_label='NORMAL', hybrid_status='NORMAL'");
$pdo->exec("UPDATE system_settings SET setting_value='0' WHERE setting_key='last_trained_count'");
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

echo "Database berhasil di-reset.\n";

// 2. Generate 1000 data dengan interval 15 menit mundur ke belakang
$totalData = 1000;
$intervalMins = 15;
$startTime = strtotime("-" . ($totalData * $intervalMins) . " minutes");

$fusionInsert = $pdo->prepare("INSERT INTO fusion_data (
    created_at, sensor_id, bmkg_id, sensor_time, forecast_time,
    temperature, humidity, pressure, ldradc, rain_adc,
    delta_pressure, moving_avg_humidity, moving_avg_pressure,
    humidity_trend, pressure_trend, light_trend,
    bmkg_temperature, bmkg_humidity, bmkg_wind_speed, bmkg_wind_direction,
    bmkg_cloud_cover, bmkg_visibility, bmkg_weather_code, bmkg_weather_desc,
    bmkg_precipitation, prediction_label, ground_truth
) VALUES (
    NOW(), :id1, :id2, :time1, :time2,
    :temp, :hum, :press, :ldr, :rain,
    :d_press, :ma_hum, :ma_press,
    :hum_trend, :press_trend, :light_trend,
    :b_temp, :b_hum, :b_wind, :b_dir,
    :b_cloud, :b_vis, :b_code, :b_desc,
    :b_precip, 'NORMAL', ''
)");

$sensorInsert = $pdo->prepare("INSERT INTO sensor_data (
    created_at, device_project, firmware_version, device_timestamp,
    temperature, humidity, pressure, ldradc, rain_adc,
    delta_pressure, moving_avg_humidity, moving_avg_pressure,
    humidity_trend, pressure_trend, light_trend,
    rf_probability, prediction_label, rule_status, hybrid_status, ground_truth
) VALUES (
    NOW(), 'SEEDER', '1.0', :time,
    :temp, :hum, :press, :ldr, :rain,
    :d_press, :ma_hum, :ma_press,
    :hum_trend, :press_trend, :light_trend,
    0, 'NORMAL', 'NORMAL', 'NORMAL', ''
)");

$bmkgInsert = $pdo->prepare("INSERT INTO bmkg_data (
    created_at, forecast_time,
    temperature, humidity, wind_speed, wind_direction,
    cloud_cover, visibility, weather_code, weather_desc, precipitation
) VALUES (
    NOW(), :time,
    :temp, :hum, :wind, :dir,
    :cloud, :vis, :code, :desc, :precip
)");

for ($i = 1; $i <= $totalData; $i++) {
    $currentTime = $startTime + ($i * $intervalMins * 60);
    $timeStr = date('Y-m-d H:i:s', $currentTime);
    $hour = (int)date('H', $currentTime);

    $baseTemp = 24 + (sin(pi() * ($hour - 6) / 12) * 8); 
    $baseHum = 90 - (sin(pi() * ($hour - 6) / 12) * 30); 
    
    $isRaining = (sin($i / 10) > 0.8); 
    
    if ($isRaining) {
        $b_code = 60; 
        $b_desc = "Hujan Sedang";
        $b_precip = rand(10, 50) / 10;
        $b_temp = $baseTemp - rand(2, 4); 
        $b_hum = min(100, $baseHum + rand(10, 20)); 
        $b_cloud = rand(80, 100);
    } else {
        $b_code = ($hour > 6 && $hour < 18) ? 0 : 1; 
        $b_desc = "Cerah";
        $b_precip = 0;
        $b_temp = $baseTemp;
        $b_hum = $baseHum;
        $b_cloud = rand(10, 40);
    }

    $b_wind = rand(5, 15);
    $b_dir = rand(0, 360);
    $b_vis = $isRaining ? rand(1000, 5000) : rand(8000, 10000);

    // Sensor Data (Variasi dari BMKG sesuai permintaan +/- beberapa poin)
    $temp = $b_temp + (rand(-15, 15) / 10); 
    $hum = min(100, max(0, $b_hum + (rand(-50, 50) / 10))); 
    $press = 1010 + (rand(-5, 5) / 10) - ($isRaining ? rand(2,4) : 0); 
    
    if ($hour < 6 || $hour > 18) $ldr = rand(100, 500);
    else if ($isRaining) $ldr = rand(800, 1200);
    else $ldr = rand(2000, 4000);
    
    if ($isRaining) {
        $rain = rand(100, 550);
    } else {
        $rain = (sin(($i-1)/10) > 0.8) ? rand(1000, 3000) : 4095;
    }

    $d_press = ($isRaining) ? (rand(-25, -10)/10) : (rand(-5, 5)/10);
    $ma_hum = $hum;
    $ma_press = $press;
    $hum_trend = rand(-10, 10)/10;
    $press_trend = rand(-10, 10)/10;
    $light_trend = rand(-100, 100);

    $bmkgInsert->execute([
        ':time' => $timeStr,
        ':temp' => $b_temp, ':hum' => $b_hum, ':wind' => $b_wind, ':dir' => $b_dir,
        ':cloud' => $b_cloud, ':vis' => $b_vis, ':code' => $b_code, ':desc' => $b_desc, ':precip' => $b_precip
    ]);

    $bmkg_id = $pdo->lastInsertId();
    
    $sensorInsert->execute([
        ':time' => $timeStr,
        ':temp' => $temp, ':hum' => $hum, ':press' => $press, ':ldr' => $ldr, ':rain' => $rain,
        ':d_press' => $d_press, ':ma_hum' => $ma_hum, ':ma_press' => $ma_press,
        ':hum_trend' => $hum_trend, ':press_trend' => $press_trend, ':light_trend' => $light_trend
    ]);
    
    $sensor_id = $pdo->lastInsertId();

    $fusionInsert->execute([
        ':id1' => $sensor_id, ':id2' => $bmkg_id, ':time1' => $timeStr, ':time2' => $timeStr,
        ':temp' => $temp, ':hum' => $hum, ':press' => $press, ':ldr' => $ldr, ':rain' => $rain,
        ':d_press' => $d_press, ':ma_hum' => $ma_hum, ':ma_press' => $ma_press,
        ':hum_trend' => $hum_trend, ':press_trend' => $press_trend, ':light_trend' => $light_trend,
        ':b_temp' => $b_temp, ':b_hum' => $b_hum, ':b_wind' => $b_wind, ':b_dir' => $b_dir,
        ':b_cloud' => $b_cloud, ':b_vis' => $b_vis, ':b_code' => $b_code, ':b_desc' => $b_desc, ':b_precip' => $b_precip
    ]);

    if ($i % 100 == 0) {
        echo "Telah memasukkan $i data...\n";
    }
}

echo "Berhasil membuat 1000 data cuaca sintetik!\n";

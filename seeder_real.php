<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/api/bmkg.php';

echo "Memulai proses reset dan injeksi data REAL BMKG...\n";

// 1. Kosongkan semua tabel
$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
$pdo->exec("TRUNCATE TABLE fusion_data");
$pdo->exec("TRUNCATE TABLE sensor_data");
$pdo->exec("TRUNCATE TABLE bmkg_data");
$pdo->exec("TRUNCATE TABLE system_logs");
$pdo->exec("UPDATE device_status SET rf_probability=0, prediction_label='NORMAL', hybrid_status='NORMAL'");
$pdo->exec("UPDATE system_settings SET setting_value='0' WHERE setting_key='last_trained_count'");
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

echo "Database berhasil di-reset. Mengambil data asli dari API BMKG...\n";

// 2. Fetch data BMKG asli hari ini
try {
    $newRecords = fetchAndSaveBMKG($pdo);
    echo "Berhasil mengambil $newRecords data prakiraan BMKG asli.\n";
} catch (Exception $e) {
    die("GAGAL mengambil BMKG: " . $e->getMessage() . "\n");
}

// 3. Baca data asli yang baru saja disimpan
$stmtBmkgReal = $pdo->query("SELECT * FROM bmkg_data ORDER BY forecast_time ASC");
$realBmkg = $stmtBmkgReal->fetchAll(PDO::FETCH_ASSOC);

if (count($realBmkg) === 0) {
    die("Tidak ada data BMKG yang berhasil ditarik.\n");
}

echo "Memulai 'Time-Shifting' dan memanipulasi sensor selama 1000 siklus mundur...\n";

// Hapus lagi bmkg_data agar kita bisa menyisipkan versi time-shifted dengan rapi
$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
$pdo->exec("TRUNCATE TABLE bmkg_data");
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

$totalData = 1000;
$intervalMins = 15;
$startTime = strtotime("-" . ($totalData * $intervalMins) . " minutes");

$bmkgInsert = $pdo->prepare("INSERT INTO bmkg_data (
    created_at, forecast_time,
    temperature, humidity, wind_speed, wind_direction,
    cloud_cover, visibility, weather_code, weather_desc, precipitation
) VALUES (
    NOW(), :time,
    :temp, :hum, :wind, :dir,
    :cloud, :vis, :code, :desc, :precip
)");

$sensorInsert = $pdo->prepare("INSERT INTO sensor_data (
    created_at, device_project, firmware_version, device_timestamp,
    temperature, humidity, pressure, ldradc, rain_adc,
    delta_pressure, moving_avg_humidity, moving_avg_pressure,
    humidity_trend, pressure_trend, light_trend,
    rf_probability, prediction_label, rule_status, hybrid_status, ground_truth
) VALUES (
    NOW(), 'REAL_SEEDER', '1.0', :time,
    :temp, :hum, :press, :ldr, :rain,
    :d_press, :ma_hum, :ma_press,
    :hum_trend, :press_trend, :light_trend,
    0, 'NORMAL', 'NORMAL', 'NORMAL', ''
)");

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
    :b_cloud, :b_vis, :b_code, :b_desc, :b_precip, 'NORMAL', ''
)");

for ($i = 1; $i <= $totalData; $i++) {
    $currentTime = $startTime + ($i * $intervalMins * 60);
    $timeStr = date('Y-m-d H:i:s', $currentTime);
    $hour = (int)date('H', $currentTime);

    // Ambil cuaca asli dari kumpulan realBmkg (berputar / loop)
    // Supaya polanya nyambung, kita ambil perlahan
    // 1 data BMKG asli mencakup 1-3 jam, tapi kita putar saja per 15 menit
    $realIndex = intval(($i / 4)) % count($realBmkg); 
    $base = $realBmkg[$realIndex];
    
    $b_temp = floatval($base['temperature']);
    $b_hum = floatval($base['humidity']);
    $b_code = intval($base['weather_code']);
    $b_desc = $base['weather_desc'];
    $b_precip = floatval($base['precipitation']);
    $b_wind = floatval($base['wind_speed']);
    $b_dir = floatval($base['wind_direction']);
    $b_cloud = floatval($base['cloud_cover']);
    $b_vis = floatval($base['visibility']);

    $isRaining = ($b_code >= 60 || $b_precip > 0);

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

    // INSERT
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

echo "Berhasil membuat 1000 data cuaca berdasarkan REAL BMKG DATA!\n";

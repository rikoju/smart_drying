<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * WEB TRIGGER: RETRAIN AI MODEL (PHP)
 * =========================================================
 */
require_once __DIR__ . '/core/db.php';
require_once __DIR__ . '/api/fusion.php';

header('Content-Type: text/html; charset=utf-8');

echo "<div style='font-family: Arial, sans-serif; max-width: 700px; margin: 40px auto; padding: 25px; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);'>";
echo "<h2 style='color: #1e293b; margin-top: 0;'>🚀 Memicu Pelatihan Ulang (Retrain) Model Random Forest...</h2>";

try {
    // 1. Process pending fusion records
    echo "<p style='color: #64748b;'>1. Memproses fusi data pending...</p>";
    $fusionRes = processPendingSensors($pdo);
    echo "<p style='color: #16a34a;'>✅ Fusi data selesai. Diproses: " . ($fusionRes['success'] ?? 0) . " data.</p>";

    // 2. Call Python Flask /train endpoint or exec python train_rf.py
    echo "<p style='color: #64748b;'>2. Mengirimkan sinyal pelatihan ke Python Server (http://127.0.0.1:5000/train)...</p>";

    $opts = [
        "http" => [
            "method" => "POST",
            "header" => "Content-Type: application/json\r\n",
            "timeout" => 120
        ]
    ];
    $context = stream_context_create($opts);
    $response = @file_get_contents('http://127.0.0.1:5000/train', false, $context);

    if ($response === false) {
        // Fallback execute via shell
        echo "<p style='color: #d97706;'>⚠️ Server Flask port 5000 tidak merespons HTTP, mencoba eksekusi via shell CLI...</p>";
        $pythonScript = __DIR__ . '/python/train_rf.py';
        $output = [];
        $returnVar = 0;
        exec("python3 " . escapeshellarg($pythonScript) . " 2>&1", $output, $returnVar);

        if ($returnVar === 0) {
            echo "<p style='color: #16a34a;'>✅ Pelatihan ulang via CLI Python berhasil!</p>";
            echo "<pre style='background: #f8fafc; padding: 15px; border-radius: 6px; font-size: 12px; overflow-x: auto;'>" . htmlspecialchars(implode("\n", $output)) . "</pre>";
        } else {
            echo "<p style='color: #dc2626;'>❌ Gagal melatih model via CLI. Error: " . htmlspecialchars(implode("\n", $output)) . "</p>";
        }
    } else {
        $json = json_decode($response, true);
        if (isset($json['success']) && $json['success']) {
            $metrics = $json['metrics'] ?? [];
            $acc = floatval($metrics['accuracy'] ?? 0.0) * 100;
            $prec = floatval($metrics['precision'] ?? 0.0) * 100;
            $rec = floatval($metrics['recall'] ?? 0.0) * 100;
            $f1 = floatval($metrics['f1_score'] ?? 0.0) * 100;
            $oob = floatval($metrics['oob_score'] ?? 0.0) * 100;

            echo "<div style='background: #f0fdf4; border: 1px solid #bbf7d0; padding: 15px; border-radius: 8px; margin-top: 15px;'>";
            echo "<h3 style='color: #15803d; margin-top:0;'>🎉 Pelatihan Model Berhasil!</h3>";
            echo "<ul style='color: #166534; line-height: 1.8;'>";
            echo "<li><strong>Akurasi:</strong> " . number_format($acc, 2) . "%</li>";
            echo "<li><strong>OOB Score:</strong> " . number_format($oob, 2) . "%</li>";
            echo "<li><strong>Presisi:</strong> " . number_format($prec, 2) . "%</li>";
            echo "<li><strong>Recall:</strong> " . number_format($rec, 2) . "%</li>";
            echo "<li><strong>F1-Score:</strong> " . number_format($f1, 2) . "%</li>";
            echo "</ul>";
            echo "</div>";
        } else {
            echo "<p style='color: #dc2626;'>❌ Pelatihan gagal: " . htmlspecialchars($json['error'] ?? 'Unknown error') . "</p>";
        }
    }

    echo "<div style='margin-top: 25px; text-align: center;'>";
    echo "<a href='cm.php' style='display: inline-block; background: #2563eb; color: #fff; text-decoration: none; padding: 10px 20px; border-radius: 6px; font-weight: bold;'>Buka Halaman CM (Confusion Matrix)</a>";
    echo "</div>";

} catch (Exception $e) {
    echo "<p style='color: #dc2626;'>❌ Terjadi kesalahan: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</div>";

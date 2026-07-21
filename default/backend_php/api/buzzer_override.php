<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * API: BUZZER OVERRIDE (FR-05)
 * =========================================================
 */
require_once __DIR__ . '/../core/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['mode'])) {
    echo json_encode(['success' => false, 'message' => 'Missing mode parameter. Valid modes: AUTO, ON, OFF']);
    exit();
}

$mode = strtoupper($input['mode']);

if (!in_array($mode, ['AUTO', 'ON', 'OFF'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid mode. Valid modes: AUTO, ON, OFF']);
    exit();
}

try {
    $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES ('buzzer_override', :mode) ON DUPLICATE KEY UPDATE setting_value = :mode2");
    $stmt->execute([':mode' => $mode, ':mode2' => $mode]);
    
    if ($mode === 'OFF') {
        $pdo->exec("UPDATE device_status SET rf_probability = 0.0, prediction_label = 'NORMAL', hybrid_status = 'NORMAL' WHERE id = 1");
    }
    
    logSystem($pdo, 'ADMIN', 'INFO', "Buzzer override changed to: " . $mode);

    echo json_encode(['success' => true, 'message' => 'Buzzer mode updated to ' . $mode]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

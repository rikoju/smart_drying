<?php
require_once __DIR__ . '/../core/db.php';
$stmt = $pdo->query('SELECT id, sensor_time, created_at, prediction_label FROM fusion_data ORDER BY id DESC LIMIT 5');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

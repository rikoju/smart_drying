<?php
require_once __DIR__ . '/db.php';
$stmt = $pdo->query('SELECT * FROM device_status');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

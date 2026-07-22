<?php
require_once __DIR__ . '/../core/db.php';
$stmt = $pdo->query('SELECT * FROM sensor_data');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

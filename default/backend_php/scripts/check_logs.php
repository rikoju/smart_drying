<?php
require_once __DIR__ . '/../core/db.php';
$stmt = $pdo->query('SELECT * FROM system_logs ORDER BY id DESC LIMIT 20');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

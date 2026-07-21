<?php
require_once __DIR__ . '/db.php';
$bmkg = $pdo->query('SELECT weather_code, precipitation FROM bmkg_data ORDER BY created_at DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
print_r($bmkg);

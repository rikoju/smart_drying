<?php
require_once __DIR__ . '/db.php';
$fusionCount = $pdo->query('SELECT COUNT(*) FROM fusion_data')->fetchColumn();
echo "Fusion count: " . $fusionCount . "\n";

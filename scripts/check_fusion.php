<?php
require_once __DIR__ . '/../core/db.php';
$fusionCount = $pdo->query('SELECT COUNT(*) FROM fusion_data')->fetchColumn();
echo "Fusion count: " . $fusionCount . "\n";

<?php
$out = [];
// Check deployment path (subfolder) first, then fallback to local dev path (parallel folder)
$pythonScript = __DIR__ . '/python/test_ai.py';
if (!file_exists($pythonScript)) {
    $pythonScript = __DIR__ . '/../python/test_ai.py';
}
exec("python " . escapeshellarg($pythonScript) . " 2>&1", $out);
echo implode("\n", $out);

<?php
$opts = ['http' => ['method' => 'POST']];
$context = stream_context_create($opts);
$result = file_get_contents('http://127.0.0.1:8000/api/fusion/process', false, $context);
echo $result;

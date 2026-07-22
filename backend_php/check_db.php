<?php
$out = [];
exec("python c:/riko/smart_drying/rule_base/python/test_ai.py 2>&1", $out);
echo implode("\n", $out);

<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * PHP CONFIGURATION
 * =========================================================
 */

// Database Configuration
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'sql_103_247_11_111');
define('DB_USER', 'sql_103_247_11_111');
define('DB_PASSWORD', 'f15e06a28e3f2');

// BMKG Area Code (Desa/Kelurahan Code)
define('BMKG_ADM4', '32.09.11.2005');
define('BMKG_BASE_URL', 'https://api.bmkg.go.id/publik/prakiraan-cuaca');

// Python API URL for Random Forest model
define('RF_API_URL', 'http://127.0.0.1:5000');

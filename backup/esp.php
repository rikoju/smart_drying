<?php
/**
 * Wrapper: esp.php
 * - GET request (browser): tampilkan halaman Log ESP
 * - POST request (ESP32 device): route ke API endpoint
 */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Tampilkan halaman Log ESP (views/esp.php)
    require_once __DIR__ . '/views/esp.php';
    exit();
}

// Jika POST dari ESP32, arahkan ke API route
$_SERVER['REQUEST_URI'] = '/api/sensor';
require_once __DIR__ . '/router.php';

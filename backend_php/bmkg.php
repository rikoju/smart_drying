<?php
/**
 * Wrapper: bmkg.php
 * - GET request (browser): tampilkan halaman Data BMKG
 * - POST request (scheduler): route ke API endpoint fetch BMKG
 */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Tampilkan halaman Data BMKG (views/bmkg.php)
    require_once __DIR__ . '/views/bmkg.php';
    exit();
}

// Jika POST dari scheduler, arahkan ke API route
$_SERVER['REQUEST_URI'] = '/api/bmkg/fetch';
$_SERVER['REQUEST_METHOD'] = 'POST';
require_once __DIR__ . '/router.php';

<?php // konfigurasi sistem ?><?php
// Base URL
define('BASE_URL', 'http://localhost/absensi-online');

// Path
define('ROOT_PATH', $_SERVER['DOCUMENT_ROOT'] . '/absensi-online');

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Session
session_start();

// Error Reporting (development mode)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database
require_once ROOT_PATH . '/config/database.php';
?>
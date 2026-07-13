<?php
// api/db.php

if (!defined('ABSPATH')) {
    // Find wp-config.php path robustly if not in WP
    $path = dirname(__FILE__);
    while (!file_exists($path . '/wp-config.php') && $path != dirname($path)) {
        $path = dirname($path);
    }
    if (file_exists($path . '/wp-config.php')) {
        require_once $path . '/wp-config.php';
    } else {
        // Escapar rápido si no es wordpress (development local crudo)
        if (file_exists(dirname(__FILE__) . '/config.php')) {
             require_once 'config.php'; // Legacy fallback
        } else {
             die("Error: wp-config.php not found.");
        }
    }
}

// Fallback just in case constants aren't loaded (e.g., loaded directly instead of via WP)
if (!defined('DB_HOST')) {
    die("Error: Database constants not accessible. Load inside WordPress environment.");
}

$host = DB_HOST;
$db   = DB_NAME;
$user = DB_USER;
$pass = DB_PASSWORD;
$charset = DB_CHARSET;

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

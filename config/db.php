<?php
declare(strict_types=1);

$httpHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
$isLocalXampp = ($httpHost === 'localhost' || $httpHost === '127.0.0.1' || $httpHost === '[::1]'
    || str_starts_with($httpHost, 'localhost:') || str_starts_with($httpHost, '127.0.0.1:'))
    || (PHP_SAPI === 'cli' && stripos(__DIR__, 'xampp') !== false);

if ($isLocalXampp) {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'shipra_seo_website');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'u555726154_shiprachauhan');
    define('DB_USER', 'u555726154_shipradb');
    define('DB_PASS', 'Shipra@2026#');
}

function db(): PDO
{
    static $pdo;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

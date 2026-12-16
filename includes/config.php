<?php
require_once __DIR__ . '/security_headers.php';
$requiredSettings = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'TAGNOVA_DEVICE_KEY'];
$databaseSettings = [];
$localSettingsPath = __DIR__ . DIRECTORY_SEPARATOR . 'secrets.php';
$localSettings = [];

if (is_file($localSettingsPath)) {
    $localSettings = require $localSettingsPath;
    if (!is_array($localSettings)) {
        throw new RuntimeException('Local database configuration must return an array.');
    }
}

foreach ($requiredSettings as $setting) {
    $value = getenv($setting);
    if ($value === false && array_key_exists($setting, $localSettings)) {
        $value = $localSettings[$setting];
    }

    if ($value === false) {
        error_log('Missing required database environment variable: ' . $setting . '.');
        throw new RuntimeException('Database configuration is incomplete.');
    }

    if (!is_string($value)) {
        throw new RuntimeException('Database configuration values must be strings.');
    }

    $databaseSettings[$setting] = $value;
}

$host = $databaseSettings['DB_HOST'];
$db = $databaseSettings['DB_NAME'];
$user = $databaseSettings['DB_USER'];
$pass = $databaseSettings['DB_PASS'];
$charset = 'utf8mb4';


$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$pdo = new PDO($dsn, $user, $pass, $options);

define('MODO_FILE_PATH', __DIR__ . '/modo.json');
define('DEVICE_API_KEY', $databaseSettings['TAGNOVA_DEVICE_KEY']);
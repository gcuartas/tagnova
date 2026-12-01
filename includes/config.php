<?php
// config.php
$host = '127.0.0.1'; // Your MySQL host
$db = 'tagnova'; // Your database name
$user = 'root'; // Your MySQL username
$pass = ''; // Leave empty if you didn't set a password for root
$charset = 'utf8mb4';

$conn = new mysqli($host, $user, $pass, $db);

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
?>
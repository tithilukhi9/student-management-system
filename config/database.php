<?php
declare(strict_types=1);

$localConfig = [];
$localConfigFile = __DIR__ . '/local.php';
if (is_file($localConfigFile)) {
    $localConfig = require $localConfigFile;
}

$dbHost = getenv('DB_HOST') ?: ($localConfig['host'] ?? '');
$dbName = getenv('DB_NAME') ?: ($localConfig['name'] ?? '');
$dbUser = getenv('DB_USER') ?: ($localConfig['user'] ?? '');
$dbPassword = getenv('DB_PASSWORD');
if ($dbPassword === false) {
    $dbPassword = $localConfig['password'] ?? '';
}

if ($dbHost === '' || $dbName === '' || $dbUser === '') {
    throw new RuntimeException(
        'Database settings are missing. Set DB_HOST, DB_NAME, DB_USER, DB_PASSWORD or create config/local.php.'
    );
}

$dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $dbHost, $dbName);
$pdo = new PDO($dsn, $dbUser, $dbPassword, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

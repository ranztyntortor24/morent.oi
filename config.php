<?php
declare(strict_types=1);
const APP_NAME = 'MotoMonitor';

// Keep local and hosted credentials in separate ignored files.
$requestHost = strtolower((string)(parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST) ?: 'localhost'));
$isIp = filter_var($requestHost, FILTER_VALIDATE_IP) !== false;
$isPrivateIp = $isIp && !filter_var($requestHost, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
$isLocalHost = in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true) || $isPrivateIp;
$selectedConfigFile = __DIR__ . ($isLocalHost ? '/config.local.php' : '/config.hosting.php');
if (!$isLocalHost && !is_file($selectedConfigFile)) {
    throw new RuntimeException('Hosting database config is missing. Add config.hosting.php beside config.php.');
}
$localConfig = is_file($selectedConfigFile) ? require $selectedConfigFile : [];
if (!is_array($localConfig)) {
    throw new RuntimeException(basename($selectedConfigFile) . ' must return an array.');
}
function env_config(string $key, mixed $fallback = null): mixed {
    $value = getenv($key);
    return $value === false ? $fallback : $value;
}
define('DB_HOST', (string)($localConfig['DB_HOST'] ?? env_config('DB_HOST', 'localhost')));
define('DB_NAME', (string)($localConfig['DB_NAME'] ?? env_config('DB_NAME', 'motorcycle_monitoring')));
define('DB_USER', (string)($localConfig['DB_USER'] ?? env_config('DB_USER', 'root')));
define('DB_PASS', (string)($localConfig['DB_PASS'] ?? env_config('DB_PASS', '')));

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
date_default_timezone_set('Asia/Manila');

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

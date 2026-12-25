<?php
$appEnvironment = strtolower((string)(getenv('SFCMS_ENV') ?: 'development'));
if (!defined('SFCMS_ENV')) {
    define('SFCMS_ENV', $appEnvironment);
}

if (SFCMS_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

$databaseConfig = [
    'host' => getenv('SFCMS_DB_HOST') ?: (SFCMS_ENV === 'production' ? '' : '127.0.0.1'),
    'name' => getenv('SFCMS_DB_NAME') ?: (SFCMS_ENV === 'production' ? '' : 'student_food_management'),
    'user' => getenv('SFCMS_DB_USER') ?: (SFCMS_ENV === 'production' ? '' : 'root'),
    'pass' => getenv('SFCMS_DB_PASS') ?: '',
];

if (SFCMS_ENV === 'production') {
    foreach ($databaseConfig as $setting => $value) {
        if ($value === '') {
            error_log('SFCMS production database configuration is incomplete: ' . $setting);
            http_response_code(500);
            exit('Application configuration error. Please contact the administrator.');
        }
    }
    if (strtolower($databaseConfig['user']) === 'root') {
        error_log('SFCMS production must use a dedicated MySQL account.');
        http_response_code(500);
        exit('Application configuration error. Please contact the administrator.');
    }
}

define('DB_HOST', $databaseConfig['host']);
define('DB_NAME', $databaseConfig['name']);
define('DB_USER', $databaseConfig['user']);
define('DB_PASS', $databaseConfig['pass']);

function db(): PDO {
    static $p = null;
    if (!$p) {
        $p = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
    return $p;
}

// The eSSL source is on the office LAN. Do not attempt a direct connection
// from Render. Enable it only when a secure, reachable bridge is implemented.
$esslConfig = getenv('SFCMS_ESSL_CONFIG');
if ($esslConfig && is_file($esslConfig)) {
    require_once $esslConfig;
} elseif (!defined('ESSL_ENABLED')) {
    define('ESSL_ENABLED', false);
}

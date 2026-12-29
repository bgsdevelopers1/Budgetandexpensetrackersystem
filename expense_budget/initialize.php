<?php
// Load .env file if present (for local development)
$envFile = __DIR__ . '/.env';
if (is_file($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $k = trim($parts[0]);
            $v = trim($parts[1], " \t\n\r\0\x0B\"'");
            if (getenv($k) === false) {
                putenv("{$k}={$v}");
                $_ENV[$k] = $v;
            }
        }
    }
}

$dev_data = array(
    'id' => '-1',
    'firstname' => 'Developer',
    'lastname' => '',
    'username' => 'dev_oretnom',
    'password' => '5da283a2d990e8d8512cf967df5bc0d0',
    'last_login' => '',
    'date_updated' => '',
    'date_added' => ''
);

if (!defined('base_url')) {
    $envBaseUrl = getenv('BASE_URL');
    if (!empty($envBaseUrl)) {
        define('base_url', rtrim($envBaseUrl, '/') . '/');
    } else {
        $proto = 'http';
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $proto = explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'])[0];
        } elseif (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $proto = 'https';
        }
        $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) || getenv('RENDER')) {
            $host = preg_replace('/:\d+$/', '', $host);
        }
        define('base_url', trim($proto) . '://' . $host . '/');
    }
}

if (!defined('base_app')) define('base_app', str_replace('\\', '/', __DIR__) . '/');
if (!defined('dev_data')) define('dev_data', $dev_data);

// Cloudflare D1 Configuration
if (!defined('CF_ACCOUNT_ID')) define('CF_ACCOUNT_ID', getenv('CF_ACCOUNT_ID') ?: '');
if (!defined('CF_D1_DATABASE_ID')) define('CF_D1_DATABASE_ID', getenv('CF_D1_DATABASE_ID') ?: '');
if (!defined('CF_D1_DATABASE_NAME')) define('CF_D1_DATABASE_NAME', getenv('CF_D1_DATABASE_NAME') ?: 'bets');
if (!defined('CF_API_TOKEN')) define('CF_API_TOKEN', getenv('CF_API_TOKEN') ?: '');

// Legacy constants kept defined so existing checks do not break
if (!defined('DB_SERVER')) define('DB_SERVER', 'cloudflare-d1');
if (!defined('DB_USERNAME')) define('DB_USERNAME', '');
if (!defined('DB_PASSWORD')) define('DB_PASSWORD', '');
if (!defined('DB_NAME')) define('DB_NAME', CF_D1_DATABASE_NAME);
?>

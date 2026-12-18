<?php
// config/app.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('403 Forbidden - Akses langsung ke file ini tidak diizinkan.');
}

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('APP_NAME', 'SIM-IT Lab TKITI');

if (!defined('BASE_URL')) {
    $envUrl = getenv('APP_URL');
    if ($envUrl) {
        define('BASE_URL', rtrim($envUrl, '/'));
    } else {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $scheme  = $isHttps ? 'https' : 'http';
        $host    = $_SERVER['HTTP_HOST'] ?? 'localhost';

        $projectRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: '');
        $docRoot     = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');

        $subPath = '';
        if ($docRoot !== '' && strpos($projectRoot, $docRoot) === 0) {
            $subPath = substr($projectRoot, strlen($docRoot));
        }

        define('BASE_URL', $scheme . '://' . $host . rtrim($subPath, '/'));
    }
}
<?php

if (defined('APP_BOOTSTRAP_LOADED')) {
    return;
}
define('APP_BOOTSTRAP_LOADED', true);

require_once __DIR__ . '/db_helper.php';
require_once __DIR__ . '/session_handler.php';

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ||
        (($_SERVER['SERVER_PORT'] ?? '') === '443')
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    $pgCfg = db_parse_postgres_config();
    if ($pgCfg !== null) {
        $handler = new DbPgSessionHandler($pgCfg);
        session_set_save_handler($handler, true);
    }
}

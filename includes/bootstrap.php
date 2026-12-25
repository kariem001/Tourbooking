<?php
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('REQUEST_STARTED', microtime(true));

$GLOBALS['config'] = require ROOT_PATH . '/config/config.php';

date_default_timezone_set($GLOBALS['config']['app']['timezone']);
error_reporting(E_ALL);
ini_set('display_errors', $GLOBALS['config']['app']['debug'] ? '1' : '0');

require_once ROOT_PATH . '/includes/log.php';
require_once ROOT_PATH . '/includes/helpers.php';
require_once ROOT_PATH . '/includes/db.php';
require_once ROOT_PATH . '/includes/auth.php';
require_once ROOT_PATH . '/includes/queries.php';
require_once ROOT_PATH . '/includes/components.php';
require_once ROOT_PATH . '/includes/layout.php';

session_name('tourbooking_sid');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

set_exception_handler(function (Throwable $ex): void {
    app_log('error', get_class($ex) . ': ' . $ex->getMessage(), ['file' => basename($ex->getFile()), 'line' => $ex->getLine()]);
    if (!headers_sent()) {
        http_response_code(500);
    }
    $detail = cfg('app.debug') ? '<pre style="white-space:pre-wrap">' . e($ex->getMessage()) . "\n" . e(basename($ex->getFile())) . ':' . $ex->getLine() . '</pre>' : '';
    echo '<!doctype html><meta charset="utf-8"><title>Có lỗi xảy ra</title>'
        . '<body style="font-family:system-ui,sans-serif;max-width:640px;margin:15vh auto;padding:0 1rem">'
        . '<h1>Có lỗi xảy ra</h1><p>Hệ thống chưa xử lý được yêu cầu này. Hãy thử lại sau ít phút.</p>' . $detail . '</body>';
});

register_shutdown_function(function (): void {
    $ms = (microtime(true) - REQUEST_STARTED) * 1000;
    app_log('http', sprintf('%s %s %d %.1fms', $_SERVER['REQUEST_METHOD'] ?? 'CLI', request_path(), http_response_code() ?: 200, $ms));
});

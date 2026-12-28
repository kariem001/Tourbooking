<?php
declare(strict_types=1);

/**
 * Ghi log có mốc thời gian tới từng mili giây.
 * - Chạy bằng `php -S` hoặc CLI: in ra terminal (stderr).
 * - Luôn ghi thêm vào storage/app.log.
 */
function app_log(string $level, string $message, array $context = []): void
{
    $t     = microtime(true);
    $ms    = sprintf('%03d', (int) (($t - floor($t)) * 1000));
    $stamp = date('Y-m-d H:i:s', (int) $t) . '.' . $ms;
    $extra = $context ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
    $line  = sprintf("[%s] %-5s %s%s\n", $stamp, strtoupper($level), $message, $extra);

    if (PHP_SAPI === 'cli-server' || PHP_SAPI === 'cli') {
        @file_put_contents('php://stderr', $line);
    }
    $dir = ROOT_PATH . '/storage';
    if (is_dir($dir) && is_writable($dir)) {
        @file_put_contents($dir . '/app.log', $line, FILE_APPEND | LOCK_EX);
    }
}

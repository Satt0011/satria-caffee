<?php
declare(strict_types=1);

define('ROOT_PATH', __DIR__);
define('APP_PATH', ROOT_PATH . '/app');

require ROOT_PATH . '/app/Core/bootstrap.php';

try {
    $pdo = require ROOT_PATH . '/config/database.php';
    if (!$pdo instanceof PDO) {
        throw new RuntimeException('Koneksi database tidak tersedia.');
    }

    $router = require ROOT_PATH . '/routes/web.php';
    $router->dispatch($_GET['r'] ?? 'dashboard');
} catch (Throwable $e) {
    error_log('[Satria Caffe] ' . $e->getMessage());
    http_response_code(500);
    echo 'Aplikasi mengalami kendala. Periksa konfigurasi dan error log hosting.';
}

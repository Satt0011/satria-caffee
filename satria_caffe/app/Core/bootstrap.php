<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require APP_PATH . '/Helpers/functions.php';
require APP_PATH . '/Core/Controller.php';
require APP_PATH . '/Core/Router.php';
require APP_PATH . '/Models/BaseModel.php';

spl_autoload_register(static function (string $class): void {
    foreach ([APP_PATH . '/Controllers/', APP_PATH . '/Models/'] as $directory) {
        $file = $directory . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

if (!isset($_SESSION['_last_activity'])) {
    $_SESSION['_last_activity'] = time();
} elseif (time() - (int) $_SESSION['_last_activity'] > 3600) {
    $_SESSION = [];
    session_regenerate_id(true);
    flash('warning', 'Sesi berakhir karena tidak ada aktivitas selama 60 menit. Silakan login kembali.');
} else {
    $_SESSION['_last_activity'] = time();
}

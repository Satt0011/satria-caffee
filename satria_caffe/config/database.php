<?php
declare(strict_types=1);

/**
 * Konfigurasi koneksi database Satria Caffe.
 * Isi DB_PASS langsung di File Manager hosting.
 * Jangan membagikan password database kepada siapa pun.
 */

$dbHost = 'host_name';
$dbName = 'db_name';
$dbUser = 'username';
$dbPass = 'password';
$dbCharset = 'utf8mb4';

if ($dbPass === 'GANTI_DENGAN_PASSWORD_DATABASE_ANDA' || $dbPass === '') {
    throw new RuntimeException('Password database belum diatur.');
}

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

return new PDO($dsn, $dbUser, $dbPass, $options);

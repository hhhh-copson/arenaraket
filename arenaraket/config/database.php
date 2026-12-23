<?php
/**
 * Koneksi database (PDO).
 * Untuk XAMPP bawaan: host 127.0.0.1, user root, tanpa kata sandi.
 * Ubah nilai di bawah bila konfigurasi MySQL Anda berbeda.
 */
define('DB_HOST', getenv('AR_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('AR_DB_PORT') ?: '3306');
define('DB_NAME', getenv('AR_DB_NAME') ?: 'arenaraket');
define('DB_USER', getenv('AR_DB_USER') ?: 'root');
define('DB_PASS', getenv('AR_DB_PASS') !== false ? getenv('AR_DB_PASS') : '');

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
            $pdo->exec("SET time_zone = '+07:00'");
        } catch (PDOException $e) {
            http_response_code(500);
            exit('<h3>Koneksi database gagal</h3><p>Pastikan <b>MySQL</b> di XAMPP aktif dan database '
                . '<b>arenaraket</b> sudah diimpor dari <code>database/arenaraket.sql</code>.</p><pre>'
                . htmlspecialchars($e->getMessage()) . '</pre>');
        }
    }
    return $pdo;
}

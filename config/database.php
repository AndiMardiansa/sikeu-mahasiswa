<?php
/**
 * Koneksi database menggunakan PDO.
 * Sesuaikan DB_HOST, DB_NAME, DB_USER, DB_PASS dengan konfigurasi server kamu.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'sikeu_mahasiswa');
define('DB_USER', 'admin');
define('DB_PASS', 'your_password');

function getConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Koneksi database gagal: ' . $e->getMessage(),
            ]);
            exit;
        }
    }

    return $pdo;
}
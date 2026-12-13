<?php
/**
 * Fungsi bantuan yang dipakai di semua endpoint API.
 */

function jsonResponse(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function requireLogin(): int
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['user_id'])) {
        jsonResponse(['success' => false, 'message' => 'Anda belum login.'], 401);
    }

    return (int) $_SESSION['user_id'];
}

/**
 * Ubah "1.500.000" atau "1500000" jadi angka murni (float).
 */
function parseNominal(string $raw): float
{
    $clean = str_replace(['.', ' '], '', trim($raw));
    $clean = str_replace(',', '.', $clean); // jaga-jaga kalau ada koma desimal
    return (float) $clean;
}

function formatRupiah(float $angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
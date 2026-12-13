<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$nama         = trim($input['nama'] ?? '');
$nim          = trim($input['nim'] ?? '');
$programStudi = trim($input['program_studi'] ?? 'Informatika');
$email        = trim($input['email'] ?? '');
$password     = $input['password'] ?? '';
$konfirmasi   = $input['konfirmasi_password'] ?? '';

// --- Validasi dasar ---
if ($nama === '' || $nim === '' || $email === '' || $password === '') {
    jsonResponse(['success' => false, 'message' => 'Semua kolom wajib diisi.'], 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Format email tidak valid.'], 422);
}

if (strlen($password) < 6) {
    jsonResponse(['success' => false, 'message' => 'Password minimal 6 karakter.'], 422);
}

if ($password !== $konfirmasi) {
    jsonResponse(['success' => false, 'message' => 'Konfirmasi password tidak cocok.'], 422);
}

if (!preg_match('/^[0-9]{5,20}$/', $nim)) {
    jsonResponse(['success' => false, 'message' => 'NIM harus berupa angka (5-20 digit).'], 422);
}

$pdo = getConnection();

// --- Cek NIM / email sudah dipakai atau belum ---
$stmt = $pdo->prepare('SELECT id FROM users WHERE nim = ? OR email = ?');
$stmt->execute([$nim, $email]);
if ($stmt->fetch()) {
    jsonResponse(['success' => false, 'message' => 'NIM atau email sudah terdaftar.'], 409);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare(
    'INSERT INTO users (nama, nim, program_studi, email, password)
     VALUES (?, ?, ?, ?, ?)'
);
$stmt->execute([$nama, $nim, $programStudi, $email, $hash]);

$userId = (int) $pdo->lastInsertId();

// Langsung login-kan user setelah berhasil daftar
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION['user_id'] = $userId;
$_SESSION['nama']    = $nama;

jsonResponse([
    'success' => true,
    'message' => 'Registrasi berhasil.',
    'user' => [
        'id'            => $userId,
        'nama'          => $nama,
        'nim'           => $nim,
        'program_studi' => $programStudi,
    ],
], 201);
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$nim      = trim($input['nim'] ?? '');
$password = $input['password'] ?? '';

if ($nim === '' || $password === '') {
    jsonResponse(['success' => false, 'message' => 'NIM dan password wajib diisi.'], 422);
}

$pdo  = getConnection();
$stmt = $pdo->prepare('SELECT id, nama, nim, program_studi, password FROM users WHERE nim = ?');
$stmt->execute([$nim]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    jsonResponse(['success' => false, 'message' => 'NIM atau password salah.'], 401);
}

$_SESSION['user_id'] = $user['id'];
$_SESSION['nama']    = $user['nama'];

jsonResponse([
    'success' => true,
    'user'    => [
        'id'            => $user['id'],
        'nama'          => $user['nama'],
        'nim'           => $user['nim'],
        'program_studi' => $user['program_studi'],
    ],
]);
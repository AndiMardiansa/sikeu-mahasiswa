<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$userId = requireLogin();
$pdo    = getConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->prepare(
        'SELECT id, tanggal, kategori, keterangan, nominal
         FROM pengeluaran
         WHERE user_id = ?
         ORDER BY tanggal DESC, id DESC'
    );
    $stmt->execute([$userId]);
    $data = $stmt->fetchAll();

    $total = array_sum(array_column($data, 'nominal'));

    jsonResponse(['success' => true, 'total' => $total, 'data' => $data]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $tanggal    = $input['tanggal'] ?? '';
    $kategori   = $input['kategori'] ?? 'Lainnya';
    $keterangan = trim($input['keterangan'] ?? '');
    $nominal    = parseNominal((string) ($input['nominal'] ?? '0'));

    $kategoriValid = ['Makan', 'Transport', 'Kos', 'Kuota', 'Lainnya'];
    if (!in_array($kategori, $kategoriValid, true)) {
        $kategori = 'Lainnya';
    }

    $tanggalObj = DateTime::createFromFormat('d/m/Y', $tanggal) ?: DateTime::createFromFormat('Y-m-d', $tanggal);

    if (!$tanggalObj || $keterangan === '' || $nominal <= 0) {
        jsonResponse(['success' => false, 'message' => 'Data tidak valid. Periksa tanggal, keterangan, dan nominal.'], 422);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO pengeluaran (user_id, tanggal, kategori, keterangan, nominal)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $userId,
        $tanggalObj->format('Y-m-d'),
        $kategori,
        $keterangan,
        $nominal,
    ]);

    jsonResponse([
        'success' => true,
        'message' => 'Pengeluaran berhasil disimpan.',
        'id'      => $pdo->lastInsertId(),
    ], 201);
}

if ($method === 'DELETE') {
    $id = (int) ($_GET['id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM pengeluaran WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);

    jsonResponse(['success' => $stmt->rowCount() > 0, 'message' => 'Data dihapus.']);
}

jsonResponse(['success' => false, 'message' => 'Metode tidak diizinkan.'], 405);
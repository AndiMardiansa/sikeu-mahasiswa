<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$userId = requireLogin();
$pdo    = getConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->prepare(
        'SELECT id, tanggal, sumber, keterangan, nominal
         FROM pemasukan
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
    $sumber     = $input['sumber'] ?? 'Lainnya';
    $keterangan = trim($input['keterangan'] ?? '');
    $nominal    = parseNominal((string) ($input['nominal'] ?? '0'));

    $sumberValid = ['Uang saku', 'Freelance', 'Beasiswa', 'Lainnya'];
    if (!in_array($sumber, $sumberValid, true)) {
        $sumber = 'Lainnya';
    }

    $tanggalObj = DateTime::createFromFormat('d/m/Y', $tanggal) ?: DateTime::createFromFormat('Y-m-d', $tanggal);

    if (!$tanggalObj || $keterangan === '' || $nominal <= 0) {
        jsonResponse(['success' => false, 'message' => 'Data tidak valid. Periksa tanggal, keterangan, dan nominal.'], 422);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO pemasukan (user_id, tanggal, sumber, keterangan, nominal)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $userId,
        $tanggalObj->format('Y-m-d'),
        $sumber,
        $keterangan,
        $nominal,
    ]);

    jsonResponse([
        'success' => true,
        'message' => 'Pemasukan berhasil disimpan.',
        'id'      => $pdo->lastInsertId(),
    ], 201);
}

if ($method === 'DELETE') {
    $id = (int) ($_GET['id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM pemasukan WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);

    jsonResponse(['success' => $stmt->rowCount() > 0, 'message' => 'Data dihapus.']);
}

jsonResponse(['success' => false, 'message' => 'Metode tidak diizinkan.'], 405);
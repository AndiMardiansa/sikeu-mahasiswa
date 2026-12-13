<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$userId = requireLogin();
$pdo    = getConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->prepare(
        "SELECT id, nama_target, nominal_target, nominal_terkumpul, target_selesai, status
         FROM target_tabungan
         WHERE user_id = ? AND status = 'berjalan'
         ORDER BY created_at DESC LIMIT 1"
    );
    $stmt->execute([$userId]);
    $target = $stmt->fetch();

    if (!$target) {
        jsonResponse(['success' => true, 'data' => null]);
    }

    $sisa   = max(0, (float) $target['nominal_target'] - (float) $target['nominal_terkumpul']);
    $persen = (float) $target['nominal_target'] > 0
        ? round(((float) $target['nominal_terkumpul'] / (float) $target['nominal_target']) * 100)
        : 0;

    // Rata-rata menabung/bulan dihitung dari total pemasukan dikurangi pengeluaran, dibagi jumlah bulan berjalan sejak dibuat
    $stmtRata = $pdo->prepare(
        "SELECT created_at FROM target_tabungan WHERE id = ?"
    );
    $stmtRata->execute([$target['id']]);
    $dibuat = $stmtRata->fetch()['created_at'];
    $bulanBerjalan = max(1, (int) ((time() - strtotime($dibuat)) / (30 * 24 * 3600)));
    $rataRata = (float) $target['nominal_terkumpul'] / $bulanBerjalan;

    $estimasiBulan = $rataRata > 0 ? ceil($sisa / $rataRata) : null;

    jsonResponse([
        'success' => true,
        'data' => [
            'id'               => $target['id'],
            'nama_target'      => $target['nama_target'],
            'nominal_target'   => (float) $target['nominal_target'],
            'nominal_terkumpul'=> (float) $target['nominal_terkumpul'],
            'sisa_target'      => $sisa,
            'persen'           => $persen,
            'target_selesai'   => $target['target_selesai'],
            'rata_rata_bulan'  => round($rataRata),
            'estimasi_bulan_lagi' => $estimasiBulan,
        ],
    ]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $action = $input['action'] ?? 'buat';

    if ($action === 'tambah_tabungan') {
        // Menambah progres tabungan yang sudah ada
        $id       = (int) ($input['id'] ?? 0);
        $tambahan = parseNominal((string) ($input['nominal'] ?? '0'));

        if ($id <= 0 || $tambahan <= 0) {
            jsonResponse(['success' => false, 'message' => 'Nominal tidak valid.'], 422);
        }

        $stmt = $pdo->prepare(
            'UPDATE target_tabungan
             SET nominal_terkumpul = nominal_terkumpul + ?
             WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([$tambahan, $id, $userId]);

        // Tandai tercapai kalau sudah lunas
        $pdo->prepare(
            "UPDATE target_tabungan SET status = 'tercapai'
             WHERE id = ? AND nominal_terkumpul >= nominal_target"
        )->execute([$id]);

        jsonResponse(['success' => true, 'message' => 'Progres tabungan diperbarui.']);
    }

    // Buat target baru
    $namaTarget    = trim($input['nama_target'] ?? '');
    $nominalTarget = parseNominal((string) ($input['nominal_target'] ?? '0'));
    $targetSelesai = $input['target_selesai'] ?? null;

    if ($namaTarget === '' || $nominalTarget <= 0) {
        jsonResponse(['success' => false, 'message' => 'Nama target dan nominal wajib diisi.'], 422);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO target_tabungan (user_id, nama_target, nominal_target, target_selesai)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $namaTarget, $nominalTarget, $targetSelesai]);

    jsonResponse([
        'success' => true,
        'message' => 'Target tabungan berhasil dibuat.',
        'id'      => $pdo->lastInsertId(),
    ], 201);
}

jsonResponse(['success' => false, 'message' => 'Metode tidak diizinkan.'], 405);
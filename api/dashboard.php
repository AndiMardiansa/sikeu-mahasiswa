<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$userId = requireLogin();
$pdo    = getConnection();

// Info user untuk ditampilkan di sidebar
$stmt = $pdo->prepare('SELECT nama, nim, program_studi FROM users WHERE id = ?');
$stmt->execute([$userId]);
$userInfo = $stmt->fetch();

$bulanIni = date('Y-m');

// Total pemasukan bulan ini
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(nominal), 0) AS total
     FROM pemasukan
     WHERE user_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') = ?"
);
$stmt->execute([$userId, $bulanIni]);
$totalPemasukan = (float) $stmt->fetch()['total'];

// Total pengeluaran bulan ini
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(nominal), 0) AS total
     FROM pengeluaran
     WHERE user_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') = ?"
);
$stmt->execute([$userId, $bulanIni]);
$totalPengeluaran = (float) $stmt->fetch()['total'];

// Saldo keseluruhan (semua waktu, bukan cuma bulan ini)
$stmt = $pdo->prepare('SELECT COALESCE(SUM(nominal), 0) AS total FROM pemasukan WHERE user_id = ?');
$stmt->execute([$userId]);
$totalPemasukanSemua = (float) $stmt->fetch()['total'];

$stmt = $pdo->prepare('SELECT COALESCE(SUM(nominal), 0) AS total FROM pengeluaran WHERE user_id = ?');
$stmt->execute([$userId]);
$totalPengeluaranSemua = (float) $stmt->fetch()['total'];

$saldo = $totalPemasukanSemua - $totalPengeluaranSemua;

// Target tabungan aktif (ambil satu yang paling baru & masih berjalan)
$stmt = $pdo->prepare(
    "SELECT nama_target, nominal_target, nominal_terkumpul
     FROM target_tabungan
     WHERE user_id = ? AND status = 'berjalan'
     ORDER BY created_at DESC LIMIT 1"
);
$stmt->execute([$userId]);
$target = $stmt->fetch();
$persenTarget = 0;
if ($target && (float) $target['nominal_target'] > 0) {
    $persenTarget = round(((float) $target['nominal_terkumpul'] / (float) $target['nominal_target']) * 100);
}

// 5 transaksi terbaru (gabungan pemasukan + pengeluaran)
$stmt = $pdo->prepare(
    "(SELECT 'masuk' AS jenis, tanggal, sumber AS label, keterangan, nominal
      FROM pemasukan WHERE user_id = ?)
     UNION ALL
     (SELECT 'keluar' AS jenis, tanggal, kategori AS label, keterangan, nominal
      FROM pengeluaran WHERE user_id = ?)
     ORDER BY tanggal DESC
     LIMIT 5"
);
$stmt->execute([$userId, $userId]);
$transaksiTerbaru = $stmt->fetchAll();

jsonResponse([
    'success' => true,
    'data' => [
        'user'               => $userInfo,
        'saldo'              => $saldo,
        'pemasukan_bulan_ini' => $totalPemasukan,
        'pengeluaran_bulan_ini' => $totalPengeluaran,
        'target' => $target ? [
            'nama'       => $target['nama_target'],
            'terkumpul'  => (float) $target['nominal_terkumpul'],
            'target'     => (float) $target['nominal_target'],
            'persen'     => $persenTarget,
        ] : null,
        'transaksi_terbaru' => $transaksiTerbaru,
    ],
]);
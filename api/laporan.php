<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$userId = requireLogin();
$pdo    = getConnection();

// Bisa pilih bulan lewat ?bulan=2026-07, default bulan berjalan
$bulan = preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');

$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(nominal), 0) AS total FROM pemasukan
     WHERE user_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') = ?"
);
$stmt->execute([$userId, $bulan]);
$totalMasuk = (float) $stmt->fetch()['total'];

$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(nominal), 0) AS total FROM pengeluaran
     WHERE user_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') = ?"
);
$stmt->execute([$userId, $bulan]);
$totalKeluar = (float) $stmt->fetch()['total'];

// Saldo awal = semua transaksi sebelum bulan ini
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(nominal), 0) AS total FROM pemasukan
     WHERE user_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') < ?"
);
$stmt->execute([$userId, $bulan]);
$masukSebelum = (float) $stmt->fetch()['total'];

$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(nominal), 0) AS total FROM pengeluaran
     WHERE user_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') < ?"
);
$stmt->execute([$userId, $bulan]);
$keluarSebelum = (float) $stmt->fetch()['total'];

$saldoAwal  = $masukSebelum - $keluarSebelum;
$saldoAkhir = $saldoAwal + $totalMasuk - $totalKeluar;

$stmt = $pdo->prepare(
    "(SELECT 'masuk' AS jenis, tanggal, sumber AS label, keterangan, nominal
      FROM pemasukan WHERE user_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') = ?)
     UNION ALL
     (SELECT 'keluar' AS jenis, tanggal, kategori AS label, keterangan, nominal
      FROM pengeluaran WHERE user_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') = ?)
     ORDER BY tanggal ASC"
);
$stmt->execute([$userId, $bulan, $userId, $bulan]);
$rincian = $stmt->fetchAll();

jsonResponse([
    'success' => true,
    'bulan'   => $bulan,
    'ringkasan' => [
        'saldo_awal'   => $saldoAwal,
        'total_masuk'  => $totalMasuk,
        'total_keluar' => $totalKeluar,
        'saldo_akhir'  => $saldoAkhir,
    ],
    'rincian' => $rincian,
]);
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$userId = requireLogin();
$pdo    = getConnection();

$namaBulan = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
];

// Bangun 6 periode bulan terakhir (termasuk bulan berjalan)
$periode = [];
for ($i = 5; $i >= 0; $i--) {
    $waktu = strtotime("first day of -{$i} month");
    $periode[date('Y-m', $waktu)] = $namaBulan[(int) date('n', $waktu)];
}

$stmtIn = $pdo->prepare(
    "SELECT DATE_FORMAT(tanggal, '%Y-%m') AS periode, SUM(nominal) AS total
     FROM pemasukan WHERE user_id = ? AND tanggal >= ?
     GROUP BY periode"
);
$stmtIn->execute([$userId, date('Y-m-01', strtotime('-5 month'))]);
$pemasukanPerBulan = array_column($stmtIn->fetchAll(), 'total', 'periode');

$stmtOut = $pdo->prepare(
    "SELECT DATE_FORMAT(tanggal, '%Y-%m') AS periode, SUM(nominal) AS total
     FROM pengeluaran WHERE user_id = ? AND tanggal >= ?
     GROUP BY periode"
);
$stmtOut->execute([$userId, date('Y-m-01', strtotime('-5 month'))]);
$pengeluaranPerBulan = array_column($stmtOut->fetchAll(), 'total', 'periode');

$hasil = [];
foreach ($periode as $key => $label) {
    $hasil[] = [
        'bulan'   => $label,
        'masuk'   => (float) ($pemasukanPerBulan[$key] ?? 0),
        'keluar'  => (float) ($pengeluaranPerBulan[$key] ?? 0),
    ];
}

jsonResponse(['success' => true, 'data' => $hasil]);
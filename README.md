# SiKeu Mahasiswa — Backend PHP

Backend untuk aplikasi manajemen keuangan mahasiswa (SiKeu Mahasiswa), dibuat dengan PHP native + PDO + MySQL, tanpa framework.

## Struktur folder

```
sikeu-backend/
├── config/
│   ├── database.php   → koneksi PDO ke MySQL
│   └── helpers.php    → fungsi bantuan (session, response JSON, parsing nominal)
├── database/
│   └── schema.sql      → skema tabel + data contoh
├── api/
│   ├── login.php        POST   → login (nim + password)
│   ├── register.php     POST   → registrasi user baru (langsung login setelah berhasil)
│   ├── logout.php        POST/GET → logout
│   ├── dashboard.php     GET    → ringkasan saldo, pemasukan/pengeluaran bulan ini, transaksi terbaru
│   ├── pemasukan.php     GET/POST/DELETE → riwayat & tambah pemasukan
│   ├── pengeluaran.php   GET/POST/DELETE → riwayat & tambah pengeluaran
│   ├── grafik.php        GET    → data 6 bulan terakhir untuk chart
│   ├── target.php        GET/POST → lihat & update target tabungan
│   └── laporan.php       GET    → laporan bulanan (default bulan berjalan, bisa ?bulan=2026-07)
└── public/
    ├── login.html        → halaman login (vanilla HTML/CSS/JS, tanpa framework)
    ├── register.html     → halaman registrasi (vanilla HTML/CSS/JS, tanpa framework)
    └── dashboard.html    → dashboard utama, semua data diambil live dari API (bukan data statis lagi)
```

## Halaman Dashboard (`public/dashboard.html`)

Versi ini **beda dari mockup awal** — sekarang semua bagian betul-betul mengambil data dari database lewat `fetch()`, bukan angka hardcode:

- **Dashboard**: saldo, pemasukan/pengeluaran bulan ini, kartu target, dan transaksi terbaru → dari `api/dashboard.php`.
- **Pemasukan / Pengeluaran**: form "Tambah" langsung `POST` ke `api/pemasukan.php` / `api/pengeluaran.php`; riwayat transaksi diambil lewat `GET`, dan setiap baris punya tombol hapus yang memanggil `DELETE`.
- **Grafik**: bar chart SVG dibangun ulang dari data `api/grafik.php` (6 bulan terakhir), jadi otomatis menyesuaikan data asli — garis target tabungan dihapus dari grafik karena datanya sekarang murni pemasukan vs pengeluaran (bukan target bulanan, itu ada di menu Target).
- **Target**: kalau user belum punya target, ditampilkan form "Buat Target"; kalau sudah ada, ditampilkan ring progres + tombol "Tambah Progres" untuk nambah tabungan (memanggil `api/target.php` dengan `action: tambah_tabungan`).
- **Laporan**: ada dropdown pemilih bulan (12 bulan terakhir), ringkasan dan rincian transaksi ikut berubah sesuai bulan yang dipilih dari `api/laporan.php?bulan=YYYY-MM`. Tombol unduh diganti jadi `window.print()` (print ke PDF lewat browser) karena belum ada generator PDF di backend.
- **Sidebar**: nama, NIM, dan inisial avatar diambil otomatis dari session yang sedang login (`dashboard.php` sekarang juga mengembalikan data `user`). Tombol logout memanggil `api/logout.php` lalu redirect ke `login.html`.
- Semua endpoint yang butuh login akan otomatis redirect ke `login.html` kalau sesi habis atau belum login (deteksi response status `401`).

### Yang perlu kamu sesuaikan

- Path fetch di dashboard.html pakai `../api/...` — pastikan struktur folder `public/` sejajar dengan `api/` di servermu (XAMPP/Laragon: taruh folder `sikeu-backend` langsung di `htdocs/`).
- Format input tanggal sekarang pakai `<input type="date">` (format `YYYY-MM-DD` bawaan HTML5) supaya lebih gampang divalidasi dan dikirim ke backend — beda dari mockup awal yang pakai teks bebas `DD/MM/YYYY`.
- Emoji ikon transaksi (💰🏠🍜 dst.) dipetakan otomatis berdasarkan `sumber`/`kategori` yang dipilih di form — kalau kamu tambah kategori baru di `pemasukan.php`/`pengeluaran.php`, tambahkan juga entri ikonnya di `ICON_SUMBER` / `ICON_KATEGORI` pada `<script>` dashboard.html.

## Halaman Login & Registrasi

`public/login.html` dan `public/register.html` sudah jadi dan langsung terhubung ke `api/login.php` / `api/register.php` lewat `fetch()`. Beberapa catatan:

- Desainnya konsisten dengan dashboard: aurora blur background, kartu panel, gradient biru-ungu (login) / ungu-pink (register), rounded corner besar.
- Setelah login/registrasi sukses, otomatis diarahkan ke `dashboard.html` — **kamu perlu memindahkan/menyimpan file dashboard (index HTML yang sudah dibuat sebelumnya) sebagai `public/dashboard.html`**, atau ubah nama file tujuan di `window.location.href` sesuai struktur foldermu.
- Validasi di frontend (NIM harus angka, password minimal 6 karakter, konfirmasi password harus cocok) dan validasi yang sama juga diulang di backend — jangan hanya mengandalkan validasi JS, karena bisa dilewati.
- Registrasi otomatis langsung membuat session login (`$_SESSION['user_id']`), jadi user tidak perlu login manual dua kali setelah daftar.
- Karena semua halaman butuh session PHP, pastikan `public/`, `api/`, dan `config/` berada dalam satu root server yang sama (bukan dibuka langsung sebagai file lokal `file://`).

## Setup

1. **Buat database**
   ```bash
   mysql -u root -p < database/schema.sql
   ```
2. **Atur koneksi** di `config/database.php` — sesuaikan `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
3. **Hash password** untuk user contoh. Data di `schema.sql` pakai placeholder hash, ganti dengan hasil:
   ```php
   php -r "echo password_hash('password_kamu', PASSWORD_DEFAULT);"
   ```
   lalu update kolom `password` di tabel `users`.
4. Jalankan server (contoh pakai PHP built-in server untuk dev lokal):
   ```bash
   php -S localhost:8000
   ```

## Cara pakai dari frontend (fetch API)

Semua endpoint mengembalikan JSON dengan format `{ "success": true/false, ... }`. Endpoint selain `login.php` membutuhkan sesi login aktif (`requireLogin()` akan menolak dengan status 401 kalau belum login).

### Login
```js
fetch('/api/login.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({ nim: '2500018060', password: 'rahasia' })
});
```

### Ambil data dashboard
```js
const res = await fetch('/api/dashboard.php');
const { data } = await res.json();
// data.saldo, data.pemasukan_bulan_ini, data.pengeluaran_bulan_ini,
// data.target, data.transaksi_terbaru
```

### Tambah pemasukan (form "Tambah Pemasukan" di frontend)
```js
fetch('/api/pemasukan.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    tanggal: '09/07/2026',
    sumber: 'Uang saku',
    keterangan: 'Uang saku dari orang tua',
    nominal: '1.500.000'
  })
});
```

### Tambah pengeluaran
```js
fetch('/api/pengeluaran.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    tanggal: '09/07/2026',
    kategori: 'Makan',
    keterangan: 'Makan siang di kantin',
    nominal: '25.000'
  })
});
```

### Data grafik 6 bulan
```js
const res = await fetch('/api/grafik.php');
const { data } = await res.json();
// data = [{ bulan: 'Feb', masuk: 1800000, keluar: 1200000 }, ...]
// tinggal masukkan ke variabel `data` yang sudah dipakai di skrip chart SVG frontend
```

### Target tabungan
```js
const res = await fetch('/api/target.php');
const { data } = await res.json();
// data.persen, data.rata_rata_bulan, data.estimasi_bulan_lagi, dst.
```

### Laporan bulanan
```js
const res = await fetch('/api/laporan.php?bulan=2026-07');
const { ringkasan, rincian } = await res.json();
```

## Catatan keamanan & pengembangan lanjutan

- Semua query pakai **prepared statement** (PDO), aman dari SQL injection.
- Validasi input sudah ada tapi masih dasar — cocok untuk tugas kuliah, tapi kalau mau produksi tambahkan validasi lebih ketat (misal CSRF token, rate limiting).
- `nominal` di frontend berformat `"1.500.000"` (titik ribuan ala Indonesia) — fungsi `parseNominal()` di `helpers.php` sudah menangani konversi ini ke angka murni.
- Struktur `user_id` sudah disiapkan untuk multi-user, jadi kalau nanti ingin lebih dari satu mahasiswa bisa login, backend sudah siap tanpa perlu ubah skema.
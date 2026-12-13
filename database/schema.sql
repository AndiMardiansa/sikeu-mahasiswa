-- =========================================================
-- SiKeu Mahasiswa - Skema Database
-- =========================================================

CREATE DATABASE IF NOT EXISTS sikeu_mahasiswa
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE sikeu_mahasiswa;

-- ---------------------------------------------------------
-- Tabel pengguna (mahasiswa)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  nim VARCHAR(30) NOT NULL UNIQUE,
  program_studi VARCHAR(100) DEFAULT 'Informatika',
  email VARCHAR(150) UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel pemasukan
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS pemasukan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  tanggal DATE NOT NULL,
  sumber ENUM('Uang saku','Freelance','Beasiswa','Lainnya') NOT NULL DEFAULT 'Lainnya',
  keterangan VARCHAR(255) NOT NULL,
  nominal DECIMAL(14,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel pengeluaran
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS pengeluaran (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  tanggal DATE NOT NULL,
  kategori ENUM('Makan','Transport','Kos','Kuota','Lainnya') NOT NULL DEFAULT 'Lainnya',
  keterangan VARCHAR(255) NOT NULL,
  nominal DECIMAL(14,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel target tabungan
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS target_tabungan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  nama_target VARCHAR(150) NOT NULL,
  nominal_target DECIMAL(14,2) NOT NULL,
  nominal_terkumpul DECIMAL(14,2) NOT NULL DEFAULT 0,
  target_selesai DATE,
  status ENUM('berjalan','tercapai','dibatalkan') DEFAULT 'berjalan',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Contoh data (sesuai tampilan dashboard di frontend)
-- ---------------------------------------------------------
INSERT INTO users (nama, nim, program_studi, email, password) VALUES
('Andi Mardiansa', '2500018060', 'Informatika', 'andi@example.com', '$2y$10$examplehashchangeit')
ON DUPLICATE KEY UPDATE nama = VALUES(nama);

INSERT INTO pemasukan (user_id, tanggal, sumber, keterangan, nominal) VALUES
(1, '2026-07-08', 'Uang saku', 'Uang saku bulanan', 1500000),
(1, '2026-07-06', 'Freelance', 'Freelance desain poster', 650000);

INSERT INTO pengeluaran (user_id, tanggal, kategori, keterangan, nominal) VALUES
(1, '2026-07-07', 'Kos', 'Bayar kos', 450000),
(1, '2026-07-05', 'Makan', 'Makan & jajan', 210000),
(1, '2026-07-04', 'Transport', 'Bensin motor', 149500),
(1, '2026-07-03', 'Kuota', 'Paket kuota internet', 100000);

INSERT INTO target_tabungan (user_id, nama_target, nominal_target, nominal_terkumpul, target_selesai) VALUES
(1, 'Laptop Baru', 5000000, 3100000, '2026-12-31');
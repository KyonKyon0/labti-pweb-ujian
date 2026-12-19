-- KampusTrack — Skema Database (4 Tabel Berelasi)
-- Engine: InnoDB | Charset: utf8mb4

CREATE DATABASE IF NOT EXISTS kampustrack
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE kampustrack;

-- 1. Tabel users (Autentikasi)
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel mata_kuliah
CREATE TABLE IF NOT EXISTS mata_kuliah (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_mk VARCHAR(20) NOT NULL UNIQUE,
    nama_mk VARCHAR(100) NOT NULL,
    dosen VARCHAR(100) NOT NULL,
    warna_label CHAR(7) NOT NULL DEFAULT '#2563EB'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel tugas (Relasi ke mata_kuliah)
CREATE TABLE IF NOT EXISTS tugas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_mk INT UNSIGNED NOT NULL,
    judul_tugas VARCHAR(150) NOT NULL,
    deskripsi TEXT NULL,
    deadline DATE NOT NULL,
    prioritas ENUM('Tinggi', 'Sedang', 'Rendah') NOT NULL DEFAULT 'Sedang',
    status ENUM('Belum', 'Proses', 'Selesai') NOT NULL DEFAULT 'Belum',
    CONSTRAINT fk_tugas_mk
        FOREIGN KEY (id_mk) REFERENCES mata_kuliah(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel catatan (Relasi ke mata_kuliah)
CREATE TABLE IF NOT EXISTS catatan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_mk INT UNSIGNED NOT NULL,
    judul VARCHAR(150) NOT NULL,
    isi TEXT NOT NULL,
    tanggal_dibuat DATE NOT NULL,
    CONSTRAINT fk_catatan_mk
        FOREIGN KEY (id_mk) REFERENCES mata_kuliah(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Akun login default: OSHAN
INSERT INTO users (username, password_hash, nama_lengkap)
VALUES ('OSHAN', '$2y$10$dMVZbCnzEamuiHBCZZeHue5.dtF7Ra486vS6xV/ZpAtQvZMfbRNHC', 'OSHAN')
ON DUPLICATE KEY UPDATE
    password_hash = VALUES(password_hash),
    nama_lengkap = VALUES(nama_lengkap);

-- Data contoh mata_kuliah
INSERT INTO mata_kuliah (kode_mk, nama_mk, dosen, warna_label) VALUES
    ('IF301', 'Pemrograman Web', 'Budi Santoso, M.Kom', '#2563EB'),
    ('IF302', 'Basis Data', 'Siti Aminah, M.T', '#16A34A'),
    ('IF303', 'Jaringan Komputer', 'Agus Wijaya, M.Kom', '#7C3AED')
ON DUPLICATE KEY UPDATE
    nama_mk = VALUES(nama_mk),
    dosen = VALUES(dosen),
    warna_label = VALUES(warna_label);

-- Data contoh tugas (idempotent hanya jika tabel masih kosong)
INSERT INTO tugas (id_mk, judul_tugas, deskripsi, deadline, prioritas, status)
SELECT mk.id, 'Buat Aplikasi CRUD KampusTrack', 'Implementasi PHP native + MySQL 4 tabel berelasi dan CSS flat solid.', DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Tinggi', 'Proses'
FROM mata_kuliah mk
WHERE mk.kode_mk = 'IF301'
  AND NOT EXISTS (SELECT 1 FROM tugas LIMIT 1);

INSERT INTO tugas (id_mk, judul_tugas, deskripsi, deadline, prioritas, status)
SELECT mk.id, 'Normalisasi Tabel hingga 3NF', 'Kerjakan studi kasus sistem akademik dan buat ERD.', DATE_ADD(CURDATE(), INTERVAL 6 DAY), 'Sedang', 'Belum'
FROM mata_kuliah mk
WHERE mk.kode_mk = 'IF302'
  AND NOT EXISTS (SELECT 1 FROM tugas WHERE judul_tugas = 'Normalisasi Tabel hingga 3NF');

INSERT INTO tugas (id_mk, judul_tugas, deskripsi, deadline, prioritas, status)
SELECT mk.id, 'Subnetting VLSM Lab 4', 'Hitung pembagian IP untuk 4 subnet kampus.', DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Rendah', 'Selesai'
FROM mata_kuliah mk
WHERE mk.kode_mk = 'IF303'
  AND NOT EXISTS (SELECT 1 FROM tugas WHERE judul_tugas = 'Subnetting VLSM Lab 4');

-- Data contoh catatan
INSERT INTO catatan (id_mk, judul, isi, tanggal_dibuat)
SELECT mk.id, 'Ringkasan Prepared Statement PHP', 'Selalu gunakan mysqli_prepare dan mysqli_stmt_bind_param untuk mencegah SQL injection.', CURDATE()
FROM mata_kuliah mk
WHERE mk.kode_mk = 'IF301'
  AND NOT EXISTS (SELECT 1 FROM catatan LIMIT 1);

INSERT INTO catatan (id_mk, judul, isi, tanggal_dibuat)
SELECT mk.id, 'Foreign Key ON DELETE CASCADE', 'Jika baris induk di mata_kuliah dihapus, seluruh tugas dan catatan yang merujuknya otomatis ikut terhapus.', CURDATE()
FROM mata_kuliah mk
WHERE mk.kode_mk = 'IF302'
  AND NOT EXISTS (SELECT 1 FROM catatan WHERE judul = 'Foreign Key ON DELETE CASCADE');

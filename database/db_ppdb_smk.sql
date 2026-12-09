CREATE DATABASE IF NOT EXISTS db_ppdb_smk
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_ppdb_smk;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS riwayat_status;
DROP TABLE IF EXISTS berkas;
DROP TABLE IF EXISTS pendaftaran;
DROP TABLE IF EXISTS jurusan;
DROP TABLE IF EXISTS siswa;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel users
CREATE TABLE users (
    id_user INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'siswa') NOT NULL DEFAULT 'siswa',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_users_email UNIQUE (email),
    INDEX idx_users_role (role)
) ENGINE=InnoDB;

-- 2. Tabel siswa (1:1 dengan users)
CREATE TABLE siswa (
    id_siswa INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNSIGNED NOT NULL,
    nisn VARCHAR(10) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    tempat_lahir VARCHAR(80) NOT NULL,
    tanggal_lahir DATE NOT NULL,
    alamat TEXT NOT NULL,
    asal_sekolah VARCHAR(120) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_siswa_user UNIQUE (id_user),
    CONSTRAINT uq_siswa_nisn UNIQUE (nisn),
    CONSTRAINT fk_siswa_user FOREIGN KEY (id_user)
        REFERENCES users(id_user) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_siswa_nama (nama_lengkap)
) ENGINE=InnoDB;

-- 3. Tabel jurusan
CREATE TABLE jurusan (
    id_jurusan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_jurusan VARCHAR(10) NOT NULL,
    nama_jurusan VARCHAR(100) NOT NULL,
    kuota INT UNSIGNED NOT NULL DEFAULT 36,
    deskripsi TEXT NOT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT uq_jurusan_kode UNIQUE (kode_jurusan),
    INDEX idx_jurusan_aktif (status_aktif)
) ENGINE=InnoDB;

-- 4. Tabel pendaftaran
CREATE TABLE pendaftaran (
    id_pendaftaran INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nomor_pendaftaran VARCHAR(30) NOT NULL,
    id_siswa INT UNSIGNED NOT NULL,
    id_jurusan INT UNSIGNED NOT NULL,
    tahun_ajaran VARCHAR(9) NOT NULL,
    tanggal_daftar DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak') NOT NULL DEFAULT 'Menunggu',
    CONSTRAINT uq_pendaftaran_nomor UNIQUE (nomor_pendaftaran),
    CONSTRAINT uq_pendaftaran_siswa_tahun UNIQUE (id_siswa, tahun_ajaran),
    CONSTRAINT fk_pendaftaran_siswa FOREIGN KEY (id_siswa)
        REFERENCES siswa(id_siswa) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pendaftaran_jurusan FOREIGN KEY (id_jurusan)
        REFERENCES jurusan(id_jurusan) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_pendaftaran_status (status),
    INDEX idx_pendaftaran_jurusan_status (id_jurusan, status),
    INDEX idx_pendaftaran_tahun (tahun_ajaran)
) ENGINE=InnoDB;

-- 5. Tabel berkas
CREATE TABLE berkas (
    id_berkas INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pendaftaran INT UNSIGNED NOT NULL,
    jenis_berkas ENUM('Kartu Keluarga', 'Akta Kelahiran', 'Rapor', 'Pas Foto') NOT NULL,
    nama_file VARCHAR(255) NOT NULL,
    nama_asli VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    ukuran_file INT UNSIGNED NOT NULL,
    tanggal_upload DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_berkas_pendaftaran_jenis UNIQUE (id_pendaftaran, jenis_berkas),
    CONSTRAINT fk_berkas_pendaftaran FOREIGN KEY (id_pendaftaran)
        REFERENCES pendaftaran(id_pendaftaran) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_berkas_pendaftaran (id_pendaftaran)
) ENGINE=InnoDB;

-- 6. Tabel riwayat_status
CREATE TABLE riwayat_status (
    id_riwayat INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pendaftaran INT UNSIGNED NOT NULL,
    status_sebelumnya ENUM('Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak') NULL,
    status_baru ENUM('Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak') NOT NULL,
    catatan TEXT NULL,
    id_admin INT UNSIGNED NOT NULL,
    tanggal_perubahan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_riwayat_pendaftaran FOREIGN KEY (id_pendaftaran)
        REFERENCES pendaftaran(id_pendaftaran) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_riwayat_admin FOREIGN KEY (id_admin)
        REFERENCES users(id_user) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_riwayat_pendaftaran (id_pendaftaran, tanggal_perubahan)
) ENGINE=InnoDB;

-- Seed Data: Akun Admin Awal
-- Email: admin@smknusantara.sch.id | Password awal: password
INSERT INTO users (nama, email, password, role) VALUES
('Administrator PPDB', 'admin@smknusantara.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Seed Data: 5 Jurusan Utama SMK Nusantara
INSERT INTO jurusan (kode_jurusan, nama_jurusan, kuota, deskripsi, status_aktif) VALUES
('RPL', 'Rekayasa Perangkat Lunak', 36, 'Kompetensi pengembangan aplikasi web, mobile, basis data, dan rekayasa perangkat lunak modern.', 1),
('TKJ', 'Teknik Komputer dan Jaringan', 36, 'Kompetensi infrastruktur jaringan, administrasi server, keamanan siber dasar, dan perakitan komputer.', 1),
('AKL', 'Akuntansi dan Keuangan Lembaga', 36, 'Kompetensi pencatatan keuangan, perpajakan, audit dasar, serta pengelolaan akuntansi berbasis komputer.', 1),
('TBG', 'Tata Boga', 36, 'Kompetensi pengolahan makanan kontinental dan nusantara, patiseri, keamanan pangan, dan layanan boga.', 1),
('TKR', 'Teknik Kendaraan Ringan', 36, 'Kompetensi perawatan, diagnosis, dan perbaikan sistem mesin, kelistrikan, serta sasis kendaraan ringan.', 1);

-- Database PPDB Online SMA Negeri 3 Denpasar
CREATE DATABASE IF NOT EXISTS db_ppdb_sman3;
USE db_ppdb_sman3;

CREATE TABLE users (
  id_user INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','siswa') NOT NULL DEFAULT 'siswa'
);

CREATE TABLE siswa (
  id_siswa INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL UNIQUE,
  nisn CHAR(10) NOT NULL UNIQUE,
  nama_lengkap VARCHAR(100) NOT NULL,
  jenis_kelamin ENUM('L','P') NOT NULL,
  tempat_lahir VARCHAR(50) NOT NULL,
  tanggal_lahir DATE NOT NULL,
  alamat TEXT NOT NULL,
  asal_sekolah VARCHAR(100) NOT NULL,
  no_hp VARCHAR(15) NOT NULL,
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);

CREATE TABLE jurusan (
  id_jurusan INT AUTO_INCREMENT PRIMARY KEY,
  kode_jurusan VARCHAR(10) NOT NULL UNIQUE,
  nama_jurusan VARCHAR(100) NOT NULL,
  kuota INT NOT NULL DEFAULT 0,
  deskripsi TEXT,
  aktif TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE pendaftaran (
  id_pendaftaran INT AUTO_INCREMENT PRIMARY KEY,
  no_pendaftaran VARCHAR(20) UNIQUE,
  id_siswa INT NOT NULL,
  id_jurusan INT NOT NULL,
  tahun_ajaran VARCHAR(9) NOT NULL,
  tanggal_daftar DATETIME DEFAULT CURRENT_TIMESTAMP,
  status ENUM('Menunggu','Diverifikasi','Diterima','Ditolak') NOT NULL DEFAULT 'Menunggu',
  UNIQUE (id_siswa, tahun_ajaran),
  FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE CASCADE,
  FOREIGN KEY (id_jurusan) REFERENCES jurusan(id_jurusan)
);

CREATE TABLE berkas (
  id_berkas INT AUTO_INCREMENT PRIMARY KEY,
  id_pendaftaran INT NOT NULL,
  jenis_berkas VARCHAR(30) NOT NULL,
  nama_file VARCHAR(100) NOT NULL,
  tanggal_upload DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran(id_pendaftaran) ON DELETE CASCADE
);

CREATE TABLE riwayat_status (
  id_riwayat INT AUTO_INCREMENT PRIMARY KEY,
  id_pendaftaran INT NOT NULL,
  status_sebelumnya VARCHAR(20),
  status_baru VARCHAR(20) NOT NULL,
  catatan TEXT,
  id_admin INT NULL,
  tanggal_perubahan DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran(id_pendaftaran) ON DELETE CASCADE,
  FOREIGN KEY (id_admin) REFERENCES users(id_user) ON DELETE SET NULL
);

-- pengaturan tahun ajaran dan periode PPDB (hanya 1 baris)
CREATE TABLE pengaturan (
  id INT PRIMARY KEY,
  tahun_ajaran VARCHAR(9) NOT NULL,
  tanggal_buka DATE NOT NULL,
  tanggal_tutup DATE NOT NULL,
  tanggal_pengumuman DATE NOT NULL,
  pengumuman_dibuka TINYINT(1) NOT NULL DEFAULT 0
);

-- Data awal
INSERT INTO pengaturan VALUES (1, '2027/2028', '2026-12-01', '2027-06-30', '2027-07-05', 0);

INSERT INTO jurusan (kode_jurusan, nama_jurusan, kuota, deskripsi) VALUES
('MIPA', 'Matematika dan Ilmu Pengetahuan Alam', 5, 'Fokus pada Matematika, Fisika, Kimia, dan Biologi.'),
('IPS',  'Ilmu Pengetahuan Sosial', 5, 'Fokus pada Ekonomi, Sosiologi, Geografi, dan Sejarah.'),
('BHS',  'Bahasa dan Budaya', 3, 'Fokus pada bahasa, sastra, dan budaya.');

-- Akun admin awal: admin@sman3denpasar.sch.id / admin123
INSERT INTO users (nama, email, password, role) VALUES
('Admin PPDB', 'admin@sman3denpasar.sch.id', '$2y$10$y0KC3OULZB0/PpKhOJEjW.idGFPSg2djAs2sXYShlkzUlOJZ3NqRy', 'admin');

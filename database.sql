CREATE DATABASE IF NOT EXISTS lacaklulus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lacaklulus;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  nisn VARCHAR(20) NULL UNIQUE,
  nip VARCHAR(25) NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  kontak VARCHAR(20) NULL,
  jurusan VARCHAR(30) NULL,
  tahun_lulus YEAR NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('alumni','bkk','kepsek') NOT NULL DEFAULT 'alumni',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 1 alumni = 1 data penelusuran (di-update setiap kali kirim ulang)
CREATE TABLE penelusuran (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  kondisi ENUM('bekerja','kuliah','wirausaha','mencari') NOT NULL,
  instansi VARCHAR(150) NULL,      -- universitas / perusahaan / nama usaha
  fakultas VARCHAR(100) NULL,
  prodi VARCHAR(100) NULL,
  semester VARCHAR(20) NULL,
  posisi VARCHAR(100) NULL,
  tahun_mulai VARCHAR(4) NULL,
  bidang_usaha VARCHAR(50) NULL,
  alamat_usaha TEXT NULL,
  status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  catatan_admin TEXT NULL,
  diajukan_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  diverifikasi_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Fitur "Ingat Saya"
CREATE TABLE remember_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  selector VARCHAR(18) NOT NULL UNIQUE,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

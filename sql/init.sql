CREATE DATABASE IF NOT EXISTS antrian_db;
USE antrian_db;

CREATE TABLE IF NOT EXISTS antrian (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  nomor         INT NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  poli          VARCHAR(50) NOT NULL DEFAULT 'Umum',
  status        ENUM('menunggu','dipanggil') DEFAULT 'menunggu',
  tanggal       DATE NOT NULL DEFAULT (CURDATE()),
  waktu_panggil DATETIME NULL,
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS pasien (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nama       VARCHAR(100) NOT NULL,
  username   VARCHAR(50) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS riwayat_harian (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  tanggal     DATE NOT NULL UNIQUE,
  total       INT DEFAULT 0,
  dipanggil   INT DEFAULT 0,
  menunggu    INT DEFAULT 0,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS rate_limit (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  ip         VARCHAR(45) NOT NULL,
  tanggal    DATE NOT NULL,
  poli       VARCHAR(50) NOT NULL DEFAULT 'Umum',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ip_tanggal (ip, tanggal)
);